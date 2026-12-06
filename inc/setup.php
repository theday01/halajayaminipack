<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/holidays.php';

/**
 * التثبيت الكامل عبر المتصفح:
 *  - فحص المتطلبات.
 *  - اختبار اتصال MySQL قبل الحفظ.
 *  - إنشاء القاعدة إن لم توجد وكان ذلك مسموحًا، ثم الجداول والبيانات الافتراضية
 *    (الأسئلة، الخدمات، وعطل السنة الحالية والقادمة).
 *  - إنشاء حساب الإدارة وكتابة inc/local.php.
 *
 * ملاحظة: على الاستضافة المشتركة (InfinityFree) تُنشأ القاعدة من لوحة التحكم
 * أولًا، ويمنع الخادم إنشاء قواعد جديدة، لذا يُتصل بالقاعدة الموجودة مباشرة.
 */

function setup_options(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
    ];
}

function setup_input(array $in): array
{
    return [
        'host' => trim((string) ($in['host'] ?? '')) ?: '127.0.0.1',
        'port' => trim((string) ($in['port'] ?? '')) ?: '3306',
        'name' => trim((string) ($in['name'] ?? '')),
        'user' => trim((string) ($in['user'] ?? '')),
        'pass' => (string) ($in['pass'] ?? ''),
    ];
}

function setup_dsn(array $c, bool $withDatabase = true): string
{
    $dsn = 'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';charset=utf8mb4';

    return $withDatabase ? $dsn . ';dbname=' . $c['name'] : $dsn;
}

/** رمز خطأ MySQL (مثل 1049 لقاعدة غير موجودة). */
function setup_error_code(PDOException $e): int
{
    return (int) ($e->errorInfo[1] ?? 0);
}

/** فحص مدخلات قاعدة البيانات دون كتابة أي شيء. */
function setup_test_connection(array $in): array
{
    $c = setup_input($in);

    if (!preg_match('/^\d{2,5}$/', $c['port'])) {
        return ['ok' => false, 'message' => 'منفذ قاعدة البيانات غير صالح.'];
    }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $c['name'])) {
        return ['ok' => false, 'message' => 'اسم قاعدة البيانات غير صالح. استعمل حروفًا إنجليزية وأرقامًا وشرطة سفلية فقط.'];
    }
    if ($c['user'] === '') {
        return ['ok' => false, 'message' => 'اسم مستخدم قاعدة البيانات مطلوب.'];
    }

    try {
        $pdo = new PDO(setup_dsn($c), $c['user'], $c['pass'], setup_options());
        $pdo->query('SELECT 1');

        return [
            'ok'      => true,
            'exists'  => true,
            'message' => 'الاتصال ناجح، والقاعدة «' . $c['name'] . '» موجودة. سيُحدَّث هيكلها دون حذف بياناتك.',
        ];
    } catch (PDOException $e) {
        if (setup_error_code($e) === 1049) {
            try {
                $root = new PDO(setup_dsn($c, false), $c['user'], $c['pass'], setup_options());
                $root->query('SELECT 1');

                return [
                    'ok'      => true,
                    'exists'  => false,
                    'message' => 'الاتصال ناجح باسم المستخدم، لكن القاعدة «' . $c['name'] . '» غير موجودة بعد. تُنشأ عند التثبيت إن كانت الصلاحية تسمح، وإلا أنشئها من لوحة الاستضافة.',
                ];
            } catch (PDOException $e2) {
                return ['ok' => false, 'message' => 'تعذّر الاتصال بـ MySQL: ' . $e2->getMessage()];
            }
        }

        return ['ok' => false, 'message' => 'تعذّر الاتصال بـ MySQL: ' . $e->getMessage()];
    }
}

/** تثبيت كامل: قاعدة البيانات + الجداول + البيانات الافتراضية + حساب الإدارة. */
function setup_database(array $in): array
{
    $test = setup_test_connection($in);
    if (!$test['ok']) {
        throw new RuntimeException($test['message']);
    }

    $c         = setup_input($in);
    $name      = $c['name'];
    $adminName = trim((string) ($in['admin_name'] ?? '')) ?: 'hala jaya';
    $adminPass = (string) ($in['admin_pass'] ?? '');
    if (mb_strlen($adminPass) < 8) {
        throw new RuntimeException('كلمة مرور الإدارة يجب أن تكون 8 أحرف على الأقل.');
    }
    if ((string) ($in['admin_pass2'] ?? '') !== $adminPass) {
        throw new RuntimeException('كلمتا مرور الإدارة غير متطابقتين.');
    }

    $created = false;
    try {
        $pdo = new PDO(setup_dsn($c), $c['user'], $c['pass'], setup_options());
        $pdo->query('SELECT 1');
    } catch (PDOException $e) {
        if (setup_error_code($e) !== 1049) {
            throw new RuntimeException('تعذّر الاتصال بـ MySQL: ' . $e->getMessage());
        }

        /* القاعدة غير موجودة: نحاول إنشاءها، وهو مسموح محليًا فقط غالبًا */
        try {
            $root = new PDO(setup_dsn($c, false), $c['user'], $c['pass'], setup_options());
            $root->exec(
                'CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
            $root = null;
            $created = true;
        } catch (PDOException $e2) {
            throw new RuntimeException(
                'قاعدة البيانات «' . $name . '» غير موجودة وتعذّر إنشاؤها تلقائيًا على هذه الاستضافة. '
                . 'أنشئها من لوحة التحكم (MySQL Databases) ثم أدخل اسمها هنا بالضبط.'
            );
        }

        try {
            $pdo = new PDO(setup_dsn($c), $c['user'], $c['pass'], setup_options());
        } catch (PDOException $e3) {
            throw new RuntimeException('تعذّر الاتصال بالقاعدة «' . $name . '»: ' . $e3->getMessage());
        }
    }

    try {
        db_set_timezone($pdo);

        foreach (db_statements() as $sql) {
            $pdo->exec($sql);
        }

        seed_settings($pdo, $adminName, $adminPass);
        seed_faq($pdo);
        seed_services($pdo);

        /* عطل السنة الحالية والقادمة تُحمَّل مباشرة عند التثبيت */
        $years = [(int) date('Y'), (int) date('Y') + 1];
        foreach ($years as $year) {
            holidays_seed_year($pdo, $year);
        }

        $json = (string) json_encode(array_fill_keys(array_map('strval', $years), 1));
        $pdo->prepare(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `value` = ?'
        )->execute(['holidays_synced', $json, $json]);
    } catch (PDOException $e) {
        throw new RuntimeException('تعذّر تهيئة قاعدة البيانات: ' . $e->getMessage());
    }

    $config = "<?php\ndeclare(strict_types=1);\n\n// بيانات اتصال MySQL — يكتبها install.php. لا تشارك هذا الملف.\nreturn "
        . var_export([
            'host' => $c['host'],
            'port' => $c['port'],
            'name' => $name,
            'user' => $c['user'],
            'pass' => $c['pass'],
        ], true)
        . ";\n";

    if (file_put_contents(__DIR__ . '/local.php', $config) === false) {
        throw new RuntimeException('تعذّر كتابة inc/local.php. تحقق من صلاحيات الكتابة.');
    }

    $lockDir = dirname(UPLOAD_DIR);
    if (!is_dir($lockDir) && !mkdir($lockDir, 0775, true) && !is_dir($lockDir)) {
        throw new RuntimeException('تعذّر إنشاء مجلد storage.');
    }
    file_put_contents($lockDir . '/installed.lock', date('c') . PHP_EOL);

    return [
        'host'    => $c['host'],
        'port'    => $c['port'],
        'name'    => $name,
        'admin'   => $adminName,
        'created' => $created,
        'years'   => $years,
    ];
}
