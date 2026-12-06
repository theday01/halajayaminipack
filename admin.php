<?php
declare(strict_types=1);

/**
 * لوحة الإدارة وإدارة الحجوزات — منصة السيدة هالة جاية.
 * كل الشكر والتقدير للأستاذ ياسين جاية والسيدة هالة جاية على الثقة الكريمة.
 */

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

/** رقم الهاتف بصيغة دولية للاتصال وواتساب. */
function admin_phone_digits(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }
    if (str_starts_with($digits, '0')) {
        $digits = '212' . substr($digits, 1);
    } elseif (strlen($digits) === 9) {
        $digits = '212' . $digits;
    }

    return $digits;
}

function admin_wa_link(string $phone, string $text): string
{
    $digits = admin_phone_digits($phone);

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
}

/** التحقق من تاريخ ووقت يختارهما الأدمن (دون حدّ أفق الحجز). */
function admin_check_slot(string $date, string $time): ?string
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return 'التاريخ غير صالح.';
    }
    if (!day_is_open($date)) {
        return 'هذا اليوم مغلق (عطلة أو يوم راحة). اختر يوم عمل مفتوح.';
    }
    if ($date < date('Y-m-d') || ($date === date('Y-m-d') && $time <= date('H:i'))) {
        return 'لا يمكن اختيار وقت ماضٍ.';
    }
    if (!in_array($time, slots_for($date), true)) {
        return 'هذا الوقت خارج أوقات العمل المتاحة. اختر وقتًا من القائمة.';
    }

    return null;
}

/* تصفية وبحث */
$q    = trim((string) ($_GET['q'] ?? ''));
$f    = (string) ($_GET['f'] ?? 'all');
if (!in_array($f, ['all', 'upcoming', 'today', 'past'], true)) {
    $f = 'all';
}
$back = http_build_query(array_filter(['q' => $q, 'f' => $f === 'all' ? '' : $f], static fn($v) => $v !== ''));

function admin_back(string $back): never
{
    header('Location: admin.php' . ($back !== '' ? '?' . $back : ''));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_ok()) {
        flash_set('err', 'انتهت صلاحية الصفحة، أعد المحاولة.');
        admin_back($back);
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'logout') {
        admin_logout();
        header('Location: admin.php');
        exit;
    }

    if ($action === 'login') {
        $locked = auth_locked_for();
        if ($locked > 0) {
            flash_set('err', 'محاولات كثيرة خاطئة. انتظر ' . (int) ceil($locked / 60) . ' دقيقة ثم أعد المحاولة.');
            header('Location: admin.php');
            exit;
        }
        if (check_password((string) ($_POST['name'] ?? ''), (string) ($_POST['pass'] ?? ''))) {
            auth_reset_fails();
            if (admin_meta()['totp_enabled']) {
                session_regenerate_id(true);
                $_SESSION['pending2fa'] = time();
                header('Location: admin.php?step=code');
                exit;
            }
            admin_enter();
        }
        auth_record_fail();
        flash_set('err', 'الاسم الكامل أو كلمة المرور غير صحيحة.');
        admin_back($back);
    }

    if ($action === 'verify') {
        if (!admin_pending()) {
            flash_set('err', 'انتهت مدة التحقق، أعد تسجيل الدخول.');
            header('Location: admin.php');
            exit;
        }
        if (check_second_factor((string) ($_POST['code'] ?? ''))) {
            auth_reset_fails();
            admin_enter();
        }
        auth_record_fail();
        flash_set('err', 'رمز التحقق غير صحيح.');
        header('Location: admin.php?step=code');
        exit;
    }

    if (admin_logged()) {
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'delete') {
            $st = db()->prepare('DELETE FROM bookings WHERE id = ?');
            $st->execute([$id]);
            flash_set('ok', $st->rowCount() > 0
                ? 'تم حذف الحجز، وأصبح الوقت متاحًا من جديد.'
                : 'الحجز غير موجود.');
            admin_back($back);
        }

        if ($action === 'reschedule') {
            $date = trim((string) ($_POST['date'] ?? ''));
            $time = trim((string) ($_POST['time'] ?? ''));
            $st = db()->prepare('SELECT name, bdate, btime FROM bookings WHERE id = ?');
            $st->execute([$id]);
            $row = $st->fetch();
            if (!$row) {
                flash_set('err', 'الحجز غير موجود.');
                admin_back($back);
            }
            $problem = admin_check_slot($date, $time);
            if ($problem !== null) {
                flash_set('err', $problem);
                admin_back($back);
            }
            try {
                db()->prepare('UPDATE bookings SET bdate = ?, btime = ? WHERE id = ?')->execute([$date, $time, $id]);
                flash_set('ok', 'تم نقل موعد ' . $row['name'] . ' إلى ' . ar_date($date) . ' على الساعة ' . $time . '.');
            } catch (PDOException $e) {
                flash_set('err', db_is_duplicate_error($e)
                    ? 'هذا الوقت محجوز لموعد آخر، اختر وقتًا مختلفًا.'
                    : 'تعذّر تحديث الموعد، أعد المحاولة.');
            }
            admin_back($back);
        }

        if ($action === 'add_booking') {
            $name  = clean_name((string) ($_POST['name'] ?? ''));
            $phone = clean_phone((string) ($_POST['phone'] ?? ''));
            $cin   = clean_cin((string) ($_POST['cin'] ?? ''));
            $date  = trim((string) ($_POST['date'] ?? ''));
            $time  = trim((string) ($_POST['time'] ?? ''));

            $nameLen = mb_strlen($name, 'UTF-8');
            $problem = null;
            if ($nameLen < 3 || $nameLen > 80) {
                $problem = 'اكتب الاسم الكامل (3 أحرف على الأقل).';
            } elseif (mb_strlen($phone, 'UTF-8') < 9 || mb_strlen($phone, 'UTF-8') > 15) {
                $problem = 'رقم الهاتف غير صالح.';
            } elseif (!preg_match('/^[A-Z]{1,2}\d{5,6}$/', $cin)) {
                $problem = 'رقم البطاقة الوطنية غير صالح (مثال: AB123456).';
            } else {
                $problem = admin_check_slot($date, $time);
            }

            if ($problem !== null) {
                flash_set('err', $problem);
                admin_back($back);
            }

            try {
                db()->prepare('INSERT INTO bookings (name, phone, cin, bdate, btime) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$name, $phone, $cin, $date, $time]);
                flash_set('ok', 'تمت إضافة حجز ' . $name . ' يوم ' . ar_date($date) . ' على الساعة ' . $time . '.');
            } catch (PDOException $e) {
                flash_set('err', db_is_duplicate_error($e)
                    ? 'هذا الوقت محجوز لموعد آخر، اختر وقتًا مختلفًا.'
                    : 'تعذّر إضافة الحجز، أعد المحاولة.');
            }
            admin_back($back);
        }
    }
}

$logged  = admin_logged();
$pending = admin_pending();

/* أول دخول: لا لوحة إدارة قبل تغيير كلمة المرور الافتراضية وتفعيل 2FA */
if (!$logged && admin_setup_pending()) {
    header('Location: admin-settings.php?t=security&first=1');
    exit;
}

$allRows  = [];
$upcoming = 0;
$todayN   = 0;
$today    = date('Y-m-d');

if ($logged) {
    $allRows = db()->query('SELECT id, name, phone, cin, bdate, btime FROM bookings ORDER BY bdate, btime')->fetchAll();
    foreach ($allRows as $r) {
        if ($r['bdate'] >= $today) {
            $upcoming++;
        }
        if ($r['bdate'] === $today) {
            $todayN++;
        }
    }
}

$filtered = array_values(array_filter($allRows, static function (array $r) use ($q, $f, $today): bool {
    if ($q !== '') {
        $hay = $r['name'] . ' ' . $r['phone'] . ' ' . $r['cin'];
        if (mb_stripos($hay, $q) === false) {
            return false;
        }
    }

    return match ($f) {
        'upcoming' => $r['bdate'] >= $today,
        'today'    => $r['bdate'] === $today,
        'past'     => $r['bdate'] < $today,
        default    => true,
    };
}));

$perPage = 50;
$total   = count($filtered);
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);
$rows    = array_slice($filtered, ($page - 1) * $perPage, $perPage);

$qs = array_filter(['q' => $q, 'f' => $f === 'all' ? '' : $f], static fn($v) => $v !== '');
$pageUrl = static fn(int $n): string => 'admin.php?' . http_build_query(array_merge($qs, ['p' => $n]));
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
  <p class="muted">مراسلة المريض، نقله إلى موعد آخر، أو إضافة حجز هاتفي — كل ذلك من هنا.</p>

  <?php admin_flash(); ?>

  <div class="stats">
    <div class="stat"><b><?= count($allRows) ?></b><span>كل الحجوزات</span></div>
    <div class="stat"><b><?= $upcoming ?></b><span>مواعيد قادمة</span></div>
    <div class="stat"><b><?= $todayN ?></b><span>اليوم</span></div>
  </div>

  <form method="get" action="admin.php" class="card filterbar">
    <div class="filters">
      <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="ابحث بالاسم أو الهاتف أو البطاقة الوطنية" aria-label="بحث">
      <select name="f" aria-label="تصفية">
        <option value="all"<?= $f === 'all' ? ' selected' : '' ?>>كل الحجوزات</option>
        <option value="upcoming"<?= $f === 'upcoming' ? ' selected' : '' ?>>مواعيد قادمة</option>
        <option value="today"<?= $f === 'today' ? ' selected' : '' ?>>مواعيد اليوم</option>
        <option value="past"<?= $f === 'past' ? ' selected' : '' ?>>مواعيد منتهية</option>
      </select>
      <button type="submit" class="btn small">بحث</button>
      <?php if ($q !== '' || $f !== 'all'): ?>
        <a class="btn ghost small" href="admin.php">إلغاء التصفية</a>
      <?php endif; ?>
    </div>
    <?php if ($q !== '' || $f !== 'all'): ?>
      <p class="hint" style="margin:8px 0 0">النتائج: <?= $total ?> من <?= count($allRows) ?> حجز.</p>
    <?php endif; ?>
  </form>

  <details class="card addbox">
    <summary>+ إضافة حجز يدوي</summary>
    <p class="hint" style="margin-top:8px">للمواعيد الهاتفية أو الحضورية. تُعرض الأوقات المتاحة حسب أوقات العمل، والأيام المغلقة لا تُقبل.</p>
    <form method="post" action="admin.php">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_booking">
      <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
      <div class="grid3">
        <div><label for="bname">الاسم الكامل</label><input id="bname" name="name" required minlength="3" maxlength="80"></div>
        <div><label for="bphone">رقم الهاتف</label><input id="bphone" name="phone" dir="ltr" required></div>
        <div><label for="bcin">البطاقة الوطنية</label><input id="bcin" name="cin" dir="ltr" placeholder="AB123456" required></div>
      </div>
      <div class="grid2">
        <div><label for="bdate">اليوم</label><input id="bdate" name="date" type="date" min="<?= $today ?>" value="<?= $today ?>" data-times="#btime" required></div>
        <div><label for="btime">الوقت</label><select id="btime" name="time" data-times-select required></select></div>
      </div>
      <p><button type="submit" class="btn small">إضافة الحجز</button></p>
    </form>
  </details>

  <div class="tbl">
    <table>
      <thead>
        <tr>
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
        <tr><td colspan="7" class="empty"><?= $total === 0 && count($allRows) > 0 ? 'لا توجد حجوزات مطابقة للبحث.' : 'لا توجد حجوزات بعد.' ?></td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): $next = $r['bdate'] >= $today; $digits = admin_phone_digits($r['phone']); ?>
        <?php
          $timeShort = substr((string) $r['btime'], 0, 5);
          $msg = 'السلام عليكم ' . $r['name'] . '، معك مركز الدعم النفسي والاجتماعي.'
              . "\n" . 'تذكير بموعدكم يوم ' . ar_date((string) $r['bdate']) . ' على الساعة ' . $timeShort . '.'
              . "\n" . 'لأي تعديل أو إلغاء راسلونا هنا. شكرًا.';
        ?>
        <tr>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td dir="ltr"><?= htmlspecialchars($r['phone']) ?></td>
          <td dir="ltr"><?= htmlspecialchars($r['cin']) ?></td>
          <td><?= htmlspecialchars(ar_date($r['bdate'])) ?></td>
          <td dir="ltr"><?= htmlspecialchars($timeShort) ?></td>
          <td><span class="badge<?= $next ? ' next' : '' ?>"><?= $next ? 'قادم' : 'منتهٍ' ?></span></td>
          <td class="acts">
            <div class="actrow">
              <?php if ($digits !== ''): ?>
                <a class="btn small" href="<?= htmlspecialchars(admin_wa_link((string) $r['phone'], $msg)) ?>" target="_blank" rel="noopener" title="مراسلة عبر واتساب">واتساب</a>
                <a class="btn ghost small" href="tel:+<?= htmlspecialchars($digits) ?>" title="اتصال هاتفي">اتصال</a>
                <button type="button" class="btn ghost small" data-copy="+<?= htmlspecialchars($digits) ?>" title="نسخ الرقم">نسخ</button>
              <?php else: ?>
                <span class="muted">لا رقم</span>
              <?php endif; ?>
            </div>
            <details class="more">
              <summary aria-label="إجراءات إضافية">⋯</summary>
              <div class="morebody">
                <form method="post" action="admin.php" class="resf">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="action" value="reschedule">
                  <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <label for="rd-<?= (int) $r['id'] ?>">إعادة الجدولة</label>
                  <input id="rd-<?= (int) $r['id'] ?>" name="date" type="date" min="<?= $today ?>" value="<?= htmlspecialchars((string) $r['bdate']) ?>" data-times="#rt-<?= (int) $r['id'] ?>" required>
                  <select id="rt-<?= (int) $r['id'] ?>" name="time" data-times-select required>
                    <option value="<?= htmlspecialchars($timeShort) ?>"><?= htmlspecialchars($timeShort) ?> (الحالي)</option>
                  </select>
                  <button type="submit" class="btn small">نقل الموعد</button>
                </form>
                <form method="post" action="admin.php" onsubmit="return confirm('حذف هذا الحجز؟ سيصبح الوقت متاحًا من جديد.');">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <button type="submit" class="btn danger">حذف الحجز</button>
                </form>
              </div>
            </details>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="صفحات الحجوزات">
    <?php if ($page > 1): ?>
      <a class="pg" href="<?= htmlspecialchars($pageUrl($page - 1)) ?>">→ السابق</a>
    <?php endif; ?>
    <?php
      $from = max(1, $page - 2);
      $to   = min($pages, $page + 2);
      if ($from > 1): ?><a class="pg" href="<?= htmlspecialchars($pageUrl(1)) ?>">1</a><?php if ($from > 2): ?><span class="pgs">…</span><?php endif; endif;
      for ($i = $from; $i <= $to; $i++): ?>
        <a class="pg<?= $i === $page ? ' on' : '' ?>" href="<?= htmlspecialchars($pageUrl($i)) ?>"><?= $i ?></a>
      <?php endfor;
      if ($to < $pages): if ($to < $pages - 1): ?><span class="pgs">…</span><?php endif; ?><a class="pg" href="<?= htmlspecialchars($pageUrl($pages)) ?>"><?= $pages ?></a><?php endif;
    ?>
    <span class="pginfo">صفحة <?= $page ?> من <?= $pages ?></span>
    <?php if ($page < $pages): ?>
      <a class="pg" href="<?= htmlspecialchars($pageUrl($page + 1)) ?>">التالي ←</a>
    <?php endif; ?>
  </nav>
  <?php endif; ?>

  <script>
  (function () {
    async function loadTimes(dateInput) {
      var sel = document.querySelector(dateInput.dataset.times);
      if (!sel) { return; }
      sel.innerHTML = '<option value="">—</option>';
      if (!dateInput.value) { return; }
      function add(label, value) {
        var o = document.createElement('option');
        o.value = value;
        o.textContent = label;
        sel.appendChild(o);
      }
      try {
        var res = await fetch('api/slots.php?date=' + encodeURIComponent(dateInput.value), { headers: { Accept: 'application/json' }, cache: 'no-store' });
        var json = await res.json();
        if (!json || !json.ok) {
          add(json && json.code === 'closed' ? 'هذا اليوم مغلق' : 'لا توجد أوقات متاحة', '');
          return;
        }
        var taken = new Set(json.taken || []);
        var free = (json.slots || []).filter(function (s) { return !taken.has(s); });
        if (!free.length) { add('كل الأوقات محجوزة', ''); return; }
        free.forEach(function (s) { add(s, s); });
      } catch (e) {
        add('تعذّر تحميل الأوقات', '');
      }
    }
    Array.prototype.forEach.call(document.querySelectorAll('input[data-times]'), function (inp) {
      inp.addEventListener('change', function () { loadTimes(inp); });
      loadTimes(inp);
    });
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-copy]');
      if (!btn) { return; }
      var value = btn.dataset.copy;
      var done = function () {
        var old = btn.textContent;
        btn.textContent = 'نُسخ';
        setTimeout(function () { btn.textContent = old; }, 1400);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(done).catch(function () {});
        return;
      }
      var ta = document.createElement('textarea');
      ta.value = value;
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); } catch (err) {}
      ta.remove();
      done();
    });
  })();
  </script>
</main>

<?php elseif ($pending): ?>

<main class="wrap narrow">
  <div class="card">
    <h1>التحقق بخطوتين</h1>
    <p class="muted">أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة، أو أحد رموز الاستعادة.</p>
    <?php admin_flash(); ?>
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
    <?php admin_flash(); ?>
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
