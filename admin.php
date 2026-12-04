<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/booking.php';
require_once __DIR__ . '/inc/admin-ui.php';

admin_boot();

if (!is_installed()) {
    setup_required_page();
}

const AR_DAYS   = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
const AR_MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'ماي', 'يونيو', 'يوليوز', 'غشت', 'شتنبر', 'أكتوبر', 'نونبر', 'دجنبر'];

function ar_date(string $iso): string
{
    $d = DateTime::createFromFormat('!Y-m-d', $iso);
    if (!$d) {
        return $iso;
    }

    return AR_DAYS[(int) $d->format('w')] . ' ' . $d->format('d') . ' ' . AR_MONTHS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_ok()) {
        $error = 'انتهت صلاحية الصفحة، أعد المحاولة.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'logout') {
            admin_logout();
            header('Location: admin.php');
            exit;
        }

        if ($action === 'login') {
            $locked = auth_locked_for();
            if ($locked > 0) {
                $error = 'محاولات كثيرة خاطئة. انتظر ' . (int) ceil($locked / 60) . ' دقيقة ثم أعد المحاولة.';
            } elseif (check_password((string) ($_POST['name'] ?? ''), (string) ($_POST['pass'] ?? ''))) {
                auth_reset_fails();
                if (admin_meta()['totp_enabled']) {
                    session_regenerate_id(true);
                    $_SESSION['pending2fa'] = time();
                    header('Location: admin.php?step=code');
                    exit;
                }
                admin_enter();
            } else {
                auth_record_fail();
                $error = 'الاسم الكامل أو كلمة المرور غير صحيحة.';
            }
        }

        if ($action === 'verify') {
            if (!admin_pending()) {
                $error = 'انتهت مدة التحقق، أعد تسجيل الدخول.';
            } elseif (check_second_factor((string) ($_POST['code'] ?? ''))) {
                auth_reset_fails();
                admin_enter();
            } else {
                auth_record_fail();
                $error = 'رمز التحقق غير صحيح.';
            }
        }

        if ($action === 'delete' && admin_logged()) {
            $st = db()->prepare('DELETE FROM bookings WHERE id = ?');
            $st->execute([(int) ($_POST['id'] ?? 0)]);
            flash_set('ok', $st->rowCount() > 0
                ? 'تم حذف الحجز، وأصبح الوقت متاحًا من جديد.'
                : 'الحجز غير موجود.');
            header('Location: admin.php');
            exit;
        }
    }
}

$logged   = admin_logged();
$pending  = admin_pending();

/* أول دخول: لا لوحة إدارة قبل تغيير كلمة المرور الافتراضية وتفعيل 2FA */
if (!$logged && admin_setup_pending()) {
    header('Location: admin-settings.php?t=security&first=1');
    exit;
}

$rows     = [];
$upcoming = 0;
$todayN   = 0;

if ($logged) {
    $rows  = db()->query('SELECT id, name, phone, cin, bdate, btime FROM bookings ORDER BY bdate, btime')->fetchAll();
    $today = date('Y-m-d');
    foreach ($rows as $r) {
        if ($r['bdate'] >= $today) {
            $upcoming++;
        }
        if ($r['bdate'] === $today) {
            $todayN++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>لوحة الإدارة — الحجوزات</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<?php if ($logged): ?>

<header class="top">
  <div class="wrap wide">
    <a class="brand" href="index.php"><img src="<?= htmlspecialchars(((array) setting('media', []))['logo'] ?? 'assets/logo-mark.png') ?>" alt="الشعار"><b>لوحة الإدارة</b></a>
    <nav class="nav">
      <a href="admin.php" aria-current="page">الحجوزات</a>
      <a href="admin-settings.php?t=general">الإعدادات</a>
      <a href="index.php" target="_blank" rel="noopener">الموقع</a>
      <form method="post" class="inline">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="link">خروج</button>
      </form>
    </nav>
  </div>
</header>

<main class="wrap wide">
  <h1>الحجوزات</h1>
  <p class="muted">المواعيد المسجّلة من الموقع، من الأحدث إلى الأقدم حسب اليوم.</p>

  <?php admin_flash(); ?>
  <?php if ($error !== ''): ?><div class="msg err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="stats">
    <div class="stat"><b><?= count($rows) ?></b><span>كل الحجوزات</span></div>
    <div class="stat"><b><?= $upcoming ?></b><span>مواعيد قادمة</span></div>
    <div class="stat"><b><?= $todayN ?></b><span>اليوم</span></div>
  </div>

  <div class="tbl">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>الاسم الكامل</th>
          <th>الهاتف</th>
          <th>البطاقة الوطنية</th>
          <th>التاريخ</th>
          <th>الوقت</th>
          <th>الحالة</th>
          <th>إجراء</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="8" class="empty">لا توجد حجوزات بعد.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $i => $r): $next = $r['bdate'] >= date('Y-m-d'); ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td dir="ltr"><?= htmlspecialchars($r['phone']) ?></td>
          <td dir="ltr"><?= htmlspecialchars($r['cin']) ?></td>
          <td><?= htmlspecialchars(ar_date($r['bdate'])) ?></td>
          <td dir="ltr"><?= htmlspecialchars(substr($r['btime'], 0, 5)) ?></td>
          <td><span class="badge<?= $next ? ' next' : '' ?>"><?= $next ? 'قادم' : 'منتهٍ' ?></span></td>
          <td>
            <form method="post" onsubmit="return confirm('حذف هذا الحجز؟ سيصبح الوقت متاحًا من جديد.');">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button type="submit" class="btn danger">حذف</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<?php elseif ($pending): ?>

<main class="wrap narrow">
  <div class="card">
    <h1>التحقق بخطوتين</h1>
    <p class="muted">أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة، أو أحد رموز الاستعادة.</p>
    <?php if ($error !== ''): ?><div class="msg err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="verify">
      <label for="code">رمز التحقق</label>
      <input id="code" name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" autofocus required>
      <p><button type="submit" class="btn">تحقق ودخول</button></p>
    </form>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="logout">
      <button type="submit" class="btn ghost small">إلغاء</button>
    </form>
  </div>
</main>

<?php else: ?>

<main class="wrap narrow">
  <div class="card">
    <h1>لوحة الإدارة</h1>
    <p class="muted">الدخول لعرض الحجوزات وإعدادات الموقع.</p>
    <?php if ($error !== ''): ?><div class="msg err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="login">
      <label for="name">الاسم الكامل</label>
      <input id="name" name="name" autocomplete="username" required>
      <label for="pass">كلمة المرور</label>
      <input id="pass" name="pass" type="password" autocomplete="current-password" required>
      <p><button type="submit" class="btn">دخول</button></p>
    </form>
  </div>
</main>

<?php endif; ?>
</body>
</html>
