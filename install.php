<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/setup.php';

$installed = is_installed() && is_file(__DIR__ . '/storage/installed.lock');
$done      = null;
$error     = null;

/* اختبار الاتصال من المتصفح قبل التثبيت */
if (($_POST['action'] ?? '') === 'test') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(setup_test_connection($_POST), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $done = setup_database($_POST);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$checks = [
    'إصدار PHP 8.1 أو أحدث'            => version_compare(PHP_VERSION, '8.1.0', '>='),
    'إضافة pdo_mysql'                  => extension_loaded('pdo_mysql'),
    'إضافة GD للصور'                   => extension_loaded('gd'),
    'إضافة mbstring'                   => extension_loaded('mbstring'),
    'المجلد storage قابل للكتابة'      => is_dir(__DIR__ . '/storage') && is_writable(__DIR__ . '/storage'),
    'المجلد inc قابل للكتابة'          => is_dir(__DIR__ . '/inc') && is_writable(__DIR__ . '/inc'),
];
$allOk = !in_array(false, $checks, true);

$val = static fn(string $key, string $default = ''): string => htmlspecialchars((string) ($_POST[$key] ?? $default));
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>تثبيت الموقع — مركز الدعم النفسي</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="wrap narrow install">
  <header class="insthead">
    <img src="assets/logo-mark.png" alt="">
    <div>
      <h1>تثبيت الموقع</h1>
      <p class="muted">إعداد قاعدة بيانات MySQL وحساب الإدارة في خطوات.</p>
    </div>
  </header>

<?php if ($installed): ?>

  <div class="msg ok">الموقع مثبّت بالفعل ومربوط بقاعدة البيانات.</div>
  <div class="card">
    <h2>ما التالي؟</h2>
    <p>يمكنك الدخول مباشرة إلى الموقع أو إلى لوحة الإدارة.</p>
    <p><a class="btn" href="index.php">فتح الموقع</a> <a class="btn ghost" href="admin.php">لوحة الإدارة</a></p>
    <p class="hint">لأسباب أمنية، احذف أو أعد تسمية <code>install.php</code> بعد انتهاء التثبيت. لإعادة التثبيت لاحقًا احذف <code>inc/local.php</code> و <code>storage/installed.lock</code>؛ الحجوزات تبقى محفوظة.</p>
    <p class="hint">النسخة المثبّتة: <code><?php $c = config_db(); echo htmlspecialchars((string) ($c['host'] ?? '') . ':' . (string) ($c['port'] ?? '') . ' / ' . (string) ($c['name'] ?? '')); ?></code></p>
  </div>

<?php elseif ($done !== null): ?>

  <div class="msg ok">
    تم التثبيت بنجاح على قاعدة <strong><?= htmlspecialchars($done['name']) ?></strong>
    <?= $done['created'] ? '(أُنشئت الآن)' : '(قاعدة موجودة، حُدّث هيكلها)' ?>.
  </div>
  <ol class="steps done">
    <li class="step ok">المتطلبات ✔</li>
    <li class="step ok">قاعدة البيانات ✔</li>
    <li class="step ok">حساب الإدارة ✔</li>
    <li class="step ok">جاهز ✔</li>
  </ol>
  <div class="card">
    <h2>تمّ كل شيء</h2>
    <ul class="checks">
      <li class="ok">✔ الجداول والبيانات الافتراضية (الأسئلة والخدمات) جاهزة.</li>
      <li class="ok">✔ عطل سنوات <?= implode(' و ', array_map('intval', $done['years'])) ?> محمّلة تلقائيًا.</li>
      <li class="ok">✔ حساب الإدارة: <strong><?= htmlspecialchars($done['admin']) ?></strong></li>
    </ul>
    <p class="muted">عند أول دخول ستُطلب منك تغيير كلمة المرور الافتراضية وتفعيل المصادقة الثنائية (2FA) قبل فتح لوحة الإدارة.</p>
    <p><a class="btn" href="admin.php">الدخول إلى لوحة الإدارة</a> <a class="btn ghost" href="index.php">فتح الموقع</a></p>
    <p class="hint">خطوة أخيرة مهمة: احذف <code>install.php</code> من الخادم بعد التثبيت.</p>
  </div>

<?php else: ?>

  <ol class="steps">
    <li class="step<?= $allOk ? ' ok' : '' ?>">1. المتطلبات</li>
    <li class="step">2. قاعدة البيانات</li>
    <li class="step">3. حساب الإدارة</li>
  </ol>

  <?php if ($error !== null): ?><div class="msg err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="card">
    <h2>المتطلبات</h2>
    <ul class="checks">
      <?php foreach ($checks as $label => $ok): ?>
        <li class="<?= $ok ? 'ok' : 'no' ?>"><?= $ok ? '✔' : '✖' ?> <?= htmlspecialchars($label) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$allOk): ?>
      <p class="hint">▶ في الاستضافة المشتركة، أنشئ قاعدة MySQL من لوحة التحكم وأضف مستخدمًا لها بكل الصلاحيات، ثم أدخل بياناتها هنا.</p>
    <?php endif; ?>
  </div>

  <form method="post" class="card" id="inst" autocomplete="off">
    <h2>قاعدة البيانات (MySQL)</h2>
    <p class="hint" style="margin-top:0">على الاستضافة المشتركة أنشئ القاعدة من لوحة التحكم أولًا، ثم انسخ إليها بيانات الاتصال (الخادم، اسم القاعدة، المستخدم).</p>
    <div class="grid2">
      <div><label for="host">الخادم</label><input id="host" name="host" value="<?= $val('host', 'localhost') ?>" required></div>
      <div><label for="port">المنفذ</label><input id="port" name="port" value="<?= $val('port', '3306') ?>" required></div>
      <div><label for="name">اسم القاعدة</label><input id="name" name="name" value="<?= $val('name', '') ?>" placeholder="if0_12345678_hala" required></div>
      <div><label for="user">المستخدم</label><input id="user" name="user" value="<?= $val('user', '') ?>" placeholder="if0_12345678" required></div>
      <div><label for="pass">كلمة مرور القاعدة</label><input id="pass" name="pass" type="password" value="<?= $val('pass', '') ?>"></div>
    </div>
    <div class="testbar">
      <button type="button" class="btn ghost small" id="testdb">اختبار الاتصال</button>
      <span class="dbstatus" id="dbres" role="status" aria-live="polite"></span>
    </div>

    <h2>حساب الإدارة</h2>
    <div class="grid3">
      <div><label for="admin_name">الاسم الكامل</label><input id="admin_name" name="admin_name" value="<?= $val('admin_name', 'hala jaya') ?>" required></div>
      <div><label for="admin_pass">كلمة المرور</label><input id="admin_pass" name="admin_pass" type="password" autocomplete="new-password" minlength="8" required></div>
      <div><label for="admin_pass2">تأكيد كلمة المرور</label><input id="admin_pass2" name="admin_pass2" type="password" autocomplete="new-password" minlength="8" required></div>
    </div>
    <p class="hint">8 أحرف على الأقل. تُخزَّن مشفّرة، وعند أول دخول تُطلب منك كلمة مرور جديدة وتفعيل المصادقة الثنائية قبل فتح اللوحة.</p>
    <p class="hint mute">إذا كانت القاعدة موجودة مسبقًا في الاستضافة فاتركها كما هي؛ سيُنشئ المثبّت الجداول داخلها فقط.</p>

    <p><button type="submit" class="btn" <?= $allOk ? '' : 'disabled' ?>>تثبيت الآن</button></p>
  </form>

  <script>
  (function () {
    var form = document.getElementById('inst');
    var btn = document.getElementById('testdb');
    var box = document.getElementById('dbres');
    btn.addEventListener('click', async function () {
      var data = new FormData(form);
      data.set('action', 'test');
      btn.disabled = true;
      box.className = 'dbstatus';
      box.textContent = 'جارٍ اختبار الاتصال…';
      try {
        var res = await fetch('install.php', { method: 'POST', body: data, headers: { Accept: 'application/json' } });
        var json = await res.json();
        box.className = 'dbstatus ' + (json.ok ? 'ok' : 'err');
        box.textContent = json.message || (json.ok ? 'الاتصال ناجح.' : 'فشل الاتصال.');
      } catch (e) {
        box.className = 'dbstatus err';
        box.textContent = 'تعذّر تنفيذ الاختبار، أعد المحاولة.';
      }
      btn.disabled = false;
    });
  })();
  </script>

<?php endif; ?>
</div>
</body>
</html>
