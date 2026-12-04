<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/setup.php';

$installed = is_installed() && is_file(__DIR__ . '/storage/installed.lock');
$done      = null;
$error     = null;

if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $done = setup_database($_POST);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$checks = [
    'إصدار PHP 8.1 أو أحدث' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'إضافة pdo_pgsql'       => extension_loaded('pdo_pgsql'),
    'إضافة GD للصور'        => extension_loaded('gd'),
    'إضافة mbstring'        => extension_loaded('mbstring'),
    'المجلد storage قابل للكتابة' => is_dir(__DIR__ . '/storage') && is_writable(__DIR__ . '/storage') && is_writable(__DIR__),
];

$val = static fn(string $key, string $default = ''): string => htmlspecialchars((string) ($_POST[$key] ?? $default));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>تثبيت الموقع — PostgreSQL</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="wrap narrow">
  <h1>تثبيت الموقع</h1>
  <p class="muted">إعداد قاعدة بيانات PostgreSQL لأول مرة. لن تُحذف بيانات موجودة.</p>

<?php if ($installed): ?>
  <div class="msg ok">الموقع مثبّت بالفعل ومربوط بقاعدة البيانات.</div>
  <p><a class="btn" href="index.php">فتح الموقع</a> <a class="btn ghost" href="admin.php">لوحة الإدارة</a></p>
  <p class="muted">لإعادة التثبيت لاحقًا: احذف الملفين <code>inc/local.php</code> و <code>storage/installed.lock</code>. الحجوزات الموجودة في قاعدة البيانات تبقى محفوظة.</p>

<?php elseif ($done !== null): ?>
  <div class="msg ok">
    تم التثبيت بنجاح على قاعدة <strong><?= htmlspecialchars($done['name']) ?></strong> (PostgreSQL).
  </div>
  <div class="card">
    <p>الاسم الكامل للإدارة: <strong><?= htmlspecialchars($done['admin']) ?></strong><br>
       كلمة المرور: التي اخترتها في النموذج.</p>
    <p class="muted">احذف أو أعد تسمية <code>install.php</code> بعد إنهاء التثبيت لمنع أي شخص من إعادة تشغيله.</p>
    <p><a class="btn" href="admin.php">الدخول إلى لوحة الإدارة</a> <a class="btn ghost" href="index.php">فتح الموقع</a></p>
  </div>

<?php else: ?>
  <?php if ($error !== null): ?><div class="msg err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="card">
    <h2>المتطلبات</h2>
    <ul class="checks">
      <?php foreach ($checks as $label => $ok): ?>
        <li class="<?= $ok ? 'ok' : 'no' ?>"><?= $ok ? '✔' : '✖' ?> <?= htmlspecialchars($label) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>

  <form method="post" class="card">
    <h2>قاعدة البيانات (PostgreSQL)</h2>
    <div class="grid2">
      <div><label for="host">الخادم</label><input id="host" name="host" value="<?= $val('host', '127.0.0.1') ?>" required></div>
      <div><label for="port">المنفذ</label><input id="port" name="port" value="<?= $val('port', '5432') ?>" required></div>
      <div><label for="name">اسم القاعدة</label><input id="name" name="name" value="<?= $val('name', 'hala_clinic') ?>" required></div>
      <div><label for="user">المستخدم</label><input id="user" name="user" value="<?= $val('user', 'postgres') ?>" required></div>
      <div><label for="pass">كلمة مرور القاعدة</label><input id="pass" name="pass" type="password" value="<?= $val('pass', 'postgres') ?>"></div>
    </div>

    <h2>حساب الإدارة</h2>
    <div class="grid2">
      <div><label for="admin_name">الاسم الكامل</label><input id="admin_name" name="admin_name" value="<?= $val('admin_name', 'hala jaya') ?>" required></div>
      <div><label for="admin_pass">كلمة المرور</label><input id="admin_pass" name="admin_pass" type="text" value="<?= $val('admin_pass', '1234567890') ?>" minlength="8" required></div>
    </div>
    <p class="muted">تُخزَّن كلمة المرور مشفّرة، ويمكن تغييرها وتفعيل المصادقة الثنائية من الإعدادات بعد الدخول.</p>

    <p><button type="submit" class="btn" <?= in_array(false, $checks, true) ? 'disabled' : '' ?>>تثبيت الآن</button></p>
  </form>
<?php endif; ?>
</div>
</body>
</html>
