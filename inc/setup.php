<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/schema.php';

/**
 * تثبيت قاعدة البيانات PostgreSQL: إنشاء القاعدة عند الحاجة،
 * إنشاء الجداول، تعبئة البيانات الافتراضية، وكتابة inc/local.php.
 */
function setup_database(array $in): array
{
    $host = trim((string) ($in['host'] ?? '')) ?: '127.0.0.1';
    $port = trim((string) ($in['port'] ?? '')) ?: '5432';
    if (!preg_match('/^\d{2,5}$/', $port)) {
        throw new RuntimeException('منفذ قاعدة البيانات غير صالح.');
    }

    $name = trim((string) ($in['name'] ?? ''));
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,62}$/', $name)) {
        throw new RuntimeException('اسم قاعدة البيانات غير صالح. استعمل حروفًا إنجليزية وأرقامًا وشرطة سفلية فقط.');
    }

    $user = trim((string) ($in['user'] ?? ''));
    if ($user === '') {
        throw new RuntimeException('اسم مستخدم قاعدة البيانات مطلوب.');
    }
    $pass = (string) ($in['pass'] ?? '');

    $adminName = trim((string) ($in['admin_name'] ?? '')) ?: 'hala jaya';
    $adminPass = (string) ($in['admin_pass'] ?? '');
    if (mb_strlen($adminPass) < 8) {
        throw new RuntimeException('كلمة مرور الإدارة يجب أن تكون 8 أحرف على الأقل.');
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    try {
        $root = new PDO("pgsql:host={$host};port={$port};dbname=postgres", $user, $pass, $options);
        $st   = $root->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
        $st->execute([$name]);
        if ($st->fetchColumn() === false) {
            $root->exec('CREATE DATABASE "' . $name . '" WITH ENCODING \'UTF8\' TEMPLATE template0');
        }
        $root = null;

        $pdo = new PDO("pgsql:host={$host};port={$port};dbname={$name}", $user, $pass, $options);
        $pdo->exec("SET TIME ZONE 'Africa/Casablanca'");

        foreach (db_statements() as $sql) {
            $pdo->exec($sql);
        }

        seed_settings($pdo, $adminName, $adminPass);
        seed_faq($pdo);
        seed_services($pdo);
    } catch (PDOException $e) {
        throw new RuntimeException('تعذّر الاتصال بـ PostgreSQL أو تهيئة القاعدة: ' . $e->getMessage());
    }

    $config = "<?php\ndeclare(strict_types=1);\n\n// بيانات اتصال PostgreSQL — يكتبها install.php. لا تشارك هذا الملف.\nreturn "
        . var_export([
            'host' => $host,
            'port' => $port,
            'name' => $name,
            'user' => $user,
            'pass' => $pass,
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

    return ['host' => $host, 'port' => $port, 'name' => $name, 'admin' => $adminName];
}
