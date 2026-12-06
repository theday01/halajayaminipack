<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * اتصال MySQL واحد لكل طلب.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = config_db();
    if (($c['name'] ?? '') === '') {
        throw new RuntimeException('not_installed');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $c['host'] ?? '127.0.0.1',
        $c['port'] ?? '3306',
        $c['name']
    );

    $pdo = new PDO($dsn, (string) ($c['user'] ?? ''), (string) ($c['pass'] ?? ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
    ]);
    db_set_timezone($pdo);

    return $pdo;
}

/** ضبط منطقة زمنية ثابتة للاتصال دون افتراض صلاحية تغيير الإعدادات. */
function db_set_timezone(PDO $pdo): void
{
    try {
        $pdo->exec("SET time_zone = '+01:00'");
    } catch (Throwable $e) {
        /* بعض الاستضافات تمنع تغيير المنطقة الزمنية؛ التواريخ تُحسب في PHP */
    }
}

/** هل الخطأ ناتج عن خرق قيد فريد (وقت محجوز أو مفتاح مكرّر)؟ */
function db_is_duplicate_error(PDOException $e): bool
{
    $driverCode = (int) ($e->errorInfo[1] ?? 0);

    return in_array($e->getCode(), ['23000', '23505'], true)
        || in_array($driverCode, [1062, 1586], true);
}

/** هل يوجد عمود في جدول قاعدة البيانات الحالية؟ */
function db_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

/** هل يوجد فهرس في جدول قاعدة البيانات الحالية؟ */
function db_index_exists(PDO $pdo, string $table, string $index): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $index]);

    return (int) $st->fetchColumn() > 0;
}

/** كل الإعدادات المخزّنة (تُقرأ مرة واحدة لكل طلب). */
function all_settings(): array
{
    if (!isset($GLOBALS['hala_settings'])) {
        $rows = db()->query('SELECT `key`, `value` FROM settings')->fetchAll();
        $out  = [];
        foreach ($rows as $row) {
            $out[$row['key']] = json_decode((string) $row['value'], true);
        }
        $GLOBALS['hala_settings'] = $out;
    }

    return $GLOBALS['hala_settings'];
}

function setting(string $key, mixed $default = null): mixed
{
    $all = all_settings();

    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function save_setting(string $key, mixed $value): void
{
    $json = (string) json_encode($value, JSON_UNESCAPED_UNICODE);
    $st = db()->prepare(
        'INSERT INTO settings (`key`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = ?'
    );
    $st->execute([$key, $json, $json]);
    /* لا تُبنى ذاكرة جزئية: إن لم تُقرأ الإعدادات بعد، تُقرأ كاملة في الطلب التالي */
    if (isset($GLOBALS['hala_settings'])) {
        $GLOBALS['hala_settings'][$key] = $value;
    }
}

/** إظهار صفحة «غير مثبّت» بدل خطأ خام. */
function setup_required_page(): never
{
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    $hasInstaller = is_file(__DIR__ . '/../install.php');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>الموقع غير مثبّت</title>'
        . '<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#F4F7FB;'
        . 'font-family:Tahoma,Arial,sans-serif;color:#0A1F36;padding:24px">'
        . '<div style="max-width:520px;background:#fff;border:1px solid #D6E2EF;border-radius:16px;padding:28px;line-height:1.9">'
        . '<h1 style="font-size:22px;margin:0 0 10px">الموقع غير مثبّت بعد</h1>'
        . '<p style="margin:0 0 18px;color:#51657D">لم يتم ربط الموقع بقاعدة بيانات MySQL. '
        . 'شغّل ملف التثبيت لإتمام الإعداد.</p>'
        . ($hasInstaller
            ? '<a href="install.php" style="display:inline-block;background:#0A2F5C;color:#fff;padding:10px 20px;'
              . 'border-radius:10px;text-decoration:none">فتح ملف التثبيت install.php</a>'
            : '<p style="color:#B42318">ملف install.php غير موجود.</p>')
        . '</div></body></html>';
    exit;
}
