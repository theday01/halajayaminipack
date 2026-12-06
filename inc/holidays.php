<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * تقويم العطل.
 *
 * تُولَّد عطل كل سنة تلقائيًا عند أول عرض لها:
 *   - الأعياد الوطنية ثابتة التاريخ.
 *   - المناسبات الدينية محسوبة بتقويم هجري حسابي، فهي تقديرية ويمكن للطبيبة
 *     تعديل تاريخها حسب الإعلان الرسمي.
 * ثم تُقرأ العطل من قاعدة البيانات، وأي تعديل تقوم به الطبيبة يبقى محفوظًا
 * ولا يعود المولّد ليكتب فوقه.
 */

/** تاريخ ميلادي بصيغة Y-m-d انطلاقًا من تاريخ هجري (تقويم حسابي). */
function hijri_to_gregorian(int $y, int $m, int $d): string
{
    $jdn = intdiv(11 * $y + 3, 30) + 354 * $y + 30 * $m - intdiv($m - 1, 2) + $d + 1948440 - 385;

    $l = $jdn + 68569;
    $n = intdiv(4 * $l, 146097);
    $l -= intdiv(146097 * $n + 3, 4);
    $i = intdiv(4000 * ($l + 1), 1461001);
    $l -= intdiv(1461 * $i, 4) - 31;
    $j = intdiv(80 * $l, 2447);
    $day = $l - intdiv(2447 * $j, 80);
    $l = intdiv($j, 11);
    $month = $j + 2 - 12 * $l;
    $year = 100 * ($n - 49) + $i + $l;

    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

/** العطل الافتراضية لسنة ميلادية معيّنة. */
function holiday_defaults_for_year(int $year): array
{
    $out = [];

    $national = [
        ['new_year', 'رأس السنة الميلادية', '01-01', 1],
        ['manifesto', 'ذكرى تقديم وثيقة الاستقلال', '01-11', 1],
        ['labour', 'عيد الشغل', '05-01', 1],
        ['throne', 'عيد العرش', '07-30', 1],
        ['eddahab', 'ذكرى استرجاع وادي الذهب', '08-14', 1],
        ['revolution', 'ذكرى ثورة الملك والشعب', '08-20', 1],
        ['youth', 'عيد الشباب', '08-21', 1],
        ['green_march', 'ذكرى المسيرة الخضراء', '11-06', 1],
        ['independence', 'عيد الاستقلال', '11-18', 1],
    ];
    foreach ($national as [$key, $name, $md, $days]) {
        $out[] = [
            'key'        => $key,
            'name'       => $name,
            'start_date' => $year . '-' . $md,
            'days'       => $days,
            'kind'       => 'national',
        ];
    }

    /* عيد الفطر، عيد الأضحى، فاتح محرم، المولد النبوي */
    $religious = [
        ['eid_fitr', 'عيد الفطر', 10, 1, 1],
        ['eid_adha', 'عيد الأضحى', 12, 10, 2],
        ['muharram', 'فاتح محرم', 1, 1, 1],
        ['mawlid', 'عيد المولد النبوي', 3, 12, 2],
    ];
    $hijriYears = [(int) floor(($year - 622) * 33 / 32), (int) floor(($year - 622) * 33 / 32) + 1];
    foreach (array_unique($hijriYears) as $hy) {
        foreach ($religious as [$key, $name, $hm, $hd, $days]) {
            $date = hijri_to_gregorian($hy, $hm, $hd);
            if ((int) substr($date, 0, 4) !== $year) {
                continue;
            }
            $out[] = [
                'key'        => $key . '-' . $hy,
                'name'       => $name,
                'start_date' => $date,
                'days'       => $days,
                'kind'       => 'religious',
            ];
        }
    }

    usort($out, static fn(array $a, array $b): int => strcmp($a['start_date'], $b['start_date']));

    return $out;
}

/** إضافة الأعمدة الجديدة لقاعدة موجودة مسبقًا (تعمل مرة واحدة فقط). */
function holidays_ensure_schema(): void
{
    static $done = false;
    if ($done || (int) setting('holidays_schema_v', 0) >= 2) {
        $done = true;
        return;
    }
    $done = true;

    $pdo = db();

    /* MySQL لا يدعم ADD COLUMN IF NOT EXISTS، لذا نتحقق من information_schema أولًا */
    $columns = [
        'key'    => "VARCHAR(190) NOT NULL DEFAULT ''",
        'year'   => 'SMALLINT NULL',
        'kind'   => "VARCHAR(20) NOT NULL DEFAULT 'national'",
        'active' => 'TINYINT(1) NOT NULL DEFAULT 1',
        'note'   => "VARCHAR(255) NOT NULL DEFAULT ''",
    ];
    foreach ($columns as $column => $definition) {
        if (!db_column_exists($pdo, 'holidays', $column)) {
            $pdo->exec('ALTER TABLE holidays ADD COLUMN `' . $column . '` ' . $definition);
        }
    }

    $pdo->exec("UPDATE holidays SET `key` = CONCAT('custom-', id) WHERE `key` = ''");
    $pdo->exec('UPDATE holidays SET year = YEAR(start_date) WHERE year IS NULL OR year = 0');
    if (!db_index_exists($pdo, 'holidays', 'holidays_year_key_uniq')) {
        try {
            $pdo->exec('CREATE UNIQUE INDEX holidays_year_key_uniq ON holidays (year, `key`)');
        } catch (PDOException $e) {
            /* صفوف قديمة مكرّرة تمنع إنشاء الفهرس؛ لا نوقف الموقع بسببها */
        }
    }

    save_setting('holidays_schema_v', 2);
}

/** إدراج العطل الافتراضية لسنة في قاعدة معيّنة (يستعملها المثبّت والمولّد). */
function holidays_seed_year(PDO $pdo, int $year): void
{
    $st = $pdo->prepare(
        'INSERT IGNORE INTO holidays (`key`, year, name, start_date, days, recurring, kind, active)
         VALUES (?, ?, ?, ?, ?, 0, ?, 1)'
    );
    foreach (holiday_defaults_for_year($year) as $h) {
        $st->execute([$h['key'], $year, $h['name'], $h['start_date'], $h['days'], $h['kind']]);
    }
}

/** توليد عطل سنة معيّنة إن لم تُولَّد بعد، دون المساس بأي تعديل سابق. */
function holidays_sync_year(int $year, bool $force = false): void
{
    holidays_ensure_schema();

    $synced = (array) setting('holidays_synced', []);
    if (!$force && (int) ($synced[(string) $year] ?? 0) === 1) {
        return;
    }

    holidays_seed_year(db(), $year);

    $synced[(string) $year] = 1;
    /* نحتفظ فقط بالعلم على آخر 5 سنوات لتفادي تضخّم الإعدادات */
    if (count($synced) > 5) {
        krsort($synced);
        $synced = array_slice($synced, 0, 5, true);
    }
    save_setting('holidays_synced', $synced);
}

/** كل عطل سنة (بما فيها المتكرّرة القديمة)، مرتبة. */
function holiday_rows(int $year): array
{
    holidays_sync_year($year);

    $st = db()->prepare(
        'SELECT id, `key`, year, name, start_date, days,
                recurring, kind, active, note
         FROM holidays
         WHERE year = ? OR recurring = 1
         ORDER BY start_date, id'
    );
    $st->execute([$year]);

    return $st->fetchAll();
}

/** هل التاريخ داخل عطلة نشطة؟ يُرجع صف العطلة أو null. */
function holiday_for_date(string $date): ?array
{
    static $cache = [];

    $year = (int) substr($date, 0, 4);
    if (!isset($cache[$year])) {
        $rows = [];
        foreach (holiday_rows($year) as $h) {
            if ((int) $h['active'] === 1) {
                $rows[] = $h;
            }
        }
        $cache[$year] = $rows;
    }

    $md = substr($date, 5);
    foreach ($cache[$year] as $h) {
        $start = new DateTime((string) $h['start_date']);
        $end   = (clone $start)->modify('+' . ((int) $h['days'] - 1) . ' days');

        /* صفوف قديمة كانت مسجّلة كعطلة سنوية متكرّرة */
        if (!empty($h['recurring'])) {
            $sms = $start->format('m-d');
            $ems = $end->format('m-d');
            $hit = $sms <= $ems ? ($md >= $sms && $md <= $ems) : ($md >= $sms || $md <= $ems);
            if ($hit) {
                return $h;
            }
            continue;
        }

        if ($date >= (string) $h['start_date'] && $date <= $end->format('Y-m-d')) {
            return $h;
        }
    }

    return null;
}

/** اسم العطلة إن كان التاريخ داخلها. */
function holiday_name(string $date): ?string
{
    $h = holiday_for_date($date);

    return $h === null ? null : (string) $h['name'];
}

/** تسمية نوع العطلة. */
function holiday_kind_label(string $kind): string
{
    return match ($kind) {
        'national'  => 'وطنية',
        'religious' => 'دينية',
        'custom'    => 'خاصة',
        default     => 'عطلة',
    };
}

/** آخر يوم من العطلة. */
function holiday_end_date(array $h): string
{
    $start = DateTime::createFromFormat('!Y-m-d', (string) $h['start_date']);

    return $start
        ? $start->modify('+' . max(0, (int) $h['days'] - 1) . ' days')->format('Y-m-d')
        : (string) $h['start_date'];
}
