<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * محتوى الموقع القادم من قاعدة البيانات، وتوليد أوقات المواعيد.
 */

function languages(): array
{
    return ['ar', 'fr', 'da'];
}

/** قيمة حقل بلغة معيّنة مع الرجوع إلى العربية عند الفراغ. */
function lang_value(array $row, string $field, string $lang): string
{
    $value = trim((string) ($row[$field . '_' . $lang] ?? ''));
    if ($value !== '') {
        return $value;
    }

    return trim((string) ($row[$field . '_ar'] ?? ''));
}

function hhmm(?string $value): ?string
{
    if (!is_string($value) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $value, $m)) {
        return null;
    }

    return $m[1] . ':' . $m[2];
}

function hhmm_minutes(string $value): int
{
    [$h, $m] = array_map('intval', explode(':', $value));

    return $h * 60 + $m;
}

/** جدول أوقات العمل لكل يوم (0 = الأحد). */
function hours_config(): array
{
    $saved = setting('hours', []);
    $out   = [];

    for ($day = 0; $day < 7; $day++) {
        $row = is_array($saved) && isset($saved[$day]) && is_array($saved[$day]) ? $saved[$day] : [];
        $out[$day] = [
            'open' => (bool) ($row['open'] ?? ($day !== 0)),
            'from' => hhmm($row['from'] ?? null) ?? '09:00',
            'to'   => hhmm($row['to'] ?? null) ?? '18:00',
        ];
    }

    return $out;
}

function session_minutes(): int
{
    return max(15, min(240, (int) setting('session_minutes', SESSION_MINUTES_DEFAULT)));
}

function break_minutes(): int
{
    return max(0, min(120, (int) setting('break_minutes', BREAK_MINUTES_DEFAULT)));
}

function horizon_days(): int
{
    return max(1, min(90, (int) setting('horizon_days', HORIZON_DAYS_DEFAULT)));
}

/** اسم العطلة إن كان التاريخ داخلها. */
function holiday_name(string $date): ?string
{
    $st = db()->prepare(
        'SELECT name FROM holidays
         WHERE ?::date BETWEEN start_date AND start_date + (days - 1)
         ORDER BY start_date LIMIT 1'
    );
    $st->execute([$date]);
    $name = $st->fetchColumn();

    return $name === false ? null : (string) $name;
}

function day_is_open(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return false;
    }

    $cfg = hours_config()[(int) $d->format('w')];
    if (!$cfg['open']) {
        return false;
    }

    return holiday_name($date) === null;
}

function date_in_horizon(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return false;
    }

    $today = new DateTime('today');

    return $d >= $today && $d <= (clone $today)->modify('+' . horizon_days() . ' days');
}

/** أوقات يوم معيّن حسب أوقات العمل ومدة الجلسة والراحة. */
function slots_for(string $date): array
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d) {
        return [];
    }

    $cfg = hours_config()[(int) $d->format('w')];
    if (!$cfg['open'] || holiday_name($date) !== null) {
        return [];
    }

    $start = hhmm_minutes($cfg['from']);
    $end   = hhmm_minutes($cfg['to']);
    $step  = session_minutes() + break_minutes();
    if ($step <= 0 || $end <= $start) {
        return [];
    }

    $slots = [];
    for ($m = $start; $m + session_minutes() <= $end; $m += $step) {
        $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }

    return $slots;
}

/** أول قائمة أوقات متاحة ابتداءً من اليوم (لعرض شبكة الحجز قبل اختيار اليوم). */
function first_open_slots(): array
{
    $slots = slots_for(date('Y-m-d'));
    for ($i = 1; !$slots && $i <= horizon_days(); $i++) {
        $slots = slots_for(date('Y-m-d', strtotime('+' . $i . ' day')));
    }

    return $slots;
}

function taken_times(string $date): array
{
    $st = db()->prepare('SELECT btime FROM bookings WHERE bdate = ? ORDER BY btime');
    $st->execute([$date]);

    return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** الأيام المغلقة القادمة (العطل وأيام الإغلاق الأسبوعي). */
function closed_dates(int $days): array
{
    $out   = [];
    $today = new DateTime('today');
    for ($i = 0; $i < $days; $i++) {
        $date = (clone $today)->modify('+' . $i . ' days')->format('Y-m-d');
        if (!day_is_open($date)) {
            $out[] = $date;
        }
    }

    return $out;
}

function faq_rows(): array
{
    return db()->query('SELECT * FROM faq ORDER BY sort_order, id')->fetchAll();
}

function service_rows(): array
{
    return db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
}

/** ما يحتاجه الموقع العام: النصوص بثلاث لغات + أوقات العمل + الصور. */
function site_content(): array
{
    $faq  = [];
    $svc  = [];
    $faqs = faq_rows();
    $rows = service_rows();

    foreach (languages() as $lang) {
        $faq[$lang] = array_map(static fn(array $r): array => [
            'q' => lang_value($r, 'q', $lang),
            'a' => lang_value($r, 'a', $lang),
        ], $faqs);

        $svc[$lang] = array_map(static fn(array $r): array => [
            'icon'    => (string) $r['icon'],
            'tag'     => lang_value($r, 'tag', $lang),
            'title'   => lang_value($r, 'title', $lang),
            'desc'    => lang_value($r, 'desc', $lang),
            'minutes' => (int) $r['minutes'],
            'price'   => (int) $r['price'],
        ], $rows);
    }

    $media = (array) setting('media', []);
    $slots = first_open_slots();

    return [
        'faq'      => $faq,
        'services' => $svc,
        'hours'    => hours_config(),
        'closed'   => closed_dates(horizon_days()),
        'slots'    => $slots,
        'media'    => [
            'doctor' => (string) ($media['doctor'] ?? 'assets/hala-web.png'),
            'logo'   => (string) ($media['logo'] ?? 'assets/logo-mark.png'),
        ],
        'horizon'  => horizon_days(),
        'session'  => session_minutes(),
        'whatsapp' => WHATSAPP,
    ];
}
