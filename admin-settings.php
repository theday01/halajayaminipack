<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/booking.php';
require_once __DIR__ . '/inc/admin-ui.php';
require_once __DIR__ . '/inc/uploads.php';

admin_boot();

if (!is_installed()) {
    setup_required_page();
}
require_admin();

const LANGS = ['ar' => 'العربية', 'fr' => 'الفرنسية', 'da' => 'الدارجة'];
const ICONS = ['user', 'people', 'smile', 'wind', 'refresh', 'eye', 'flame', 'moon', 'zap', 'compass', 'heart'];
const TABS  = [
    'general'  => 'الهوية والصور',
    'hours'    => 'أوقات العمل',
    'holidays' => 'العطل',
    'faq'      => 'الأسئلة والأجوبة',
    'services' => 'كيف يمكنني مساعدتك',
    'security' => 'الأمان',
];

$tab = (string) ($_GET['t'] ?? 'general');
if (!isset(TABS[$tab])) {
    $tab = 'general';
}

/* أول دخول: كل الصفحات مقفلة إلا تأمين الحساب */
if (admin_setup_pending()) {
    $tab = 'security';
}

function redirect_tab(string $tab): never
{
    header('Location: admin-settings.php?t=' . $tab);
    exit;
}

function post_id(): int
{
    return (int) ($_POST['id'] ?? 0);
}

function post_text(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_ok()) {
        flash_set('err', 'انتهت صلاحية الصفحة، أعد المحاولة.');
        redirect_tab($tab);
    }

    $action = (string) ($_POST['action'] ?? '');

    if (admin_setup_pending() && !in_array($action, ['password', '2fa_enable'], true)) {
        flash_set('err', 'أكمل تأمين الحساب أولًا: غيّر كلمة المرور الافتراضية وفعّل المصادقة الثنائية.');
        redirect_tab('security');
    }

    try {
        switch ($action) {
            case 'media':
                $kind = (string) ($_POST['kind'] ?? '');
                if (!in_array($kind, ['doctor', 'logo'], true)) {
                    throw new RuntimeException('نوع الصورة غير معروف.');
                }
                $media = (array) setting('media', []);
                $old   = (string) ($media[$kind] ?? '');
                $media[$kind] = save_image_upload($kind, $kind);
                save_setting('media', $media);
                delete_upload($old);
                flash_set('ok', 'تم تحديث الصورة.');
                break;

            case 'hours':
                $hours = [];
                for ($d = 0; $d < 7; $d++) {
                    $open = isset($_POST['open_' . $d]);
                    $from = hhmm(post_text('from_' . $d)) ?? '';
                    $to   = hhmm(post_text('to_' . $d)) ?? '';
                    if ($open && ($from === '' || $to === '' || hhmm_minutes($from) >= hhmm_minutes($to))) {
                        throw new RuntimeException('تحقق من ساعات العمل: البداية يجب أن تكون قبل النهاية.');
                    }
                    $hours[$d] = [
                        'open' => $open,
                        'from' => $from !== '' ? $from : '09:00',
                        'to'   => $to !== '' ? $to : '18:00',
                    ];
                }
                $session = (int) ($_POST['session_minutes'] ?? 60);
                $break   = (int) ($_POST['break_minutes'] ?? 30);
                $horizon = (int) ($_POST['horizon_days'] ?? 21);
                if ($session < 15 || $session > 240) {
                    throw new RuntimeException('مدة الجلسة يجب أن تكون بين 15 و 240 دقيقة.');
                }
                if ($break < 0 || $break > 120) {
                    throw new RuntimeException('مدة الراحة يجب أن تكون بين 0 و 120 دقيقة.');
                }
                if ($horizon < 1 || $horizon > 90) {
                    throw new RuntimeException('أجل الحجز يجب أن يكون بين 1 و 90 يومًا.');
                }
                save_setting('hours', $hours);
                save_setting('session_minutes', $session);
                save_setting('break_minutes', $break);
                save_setting('horizon_days', $horizon);
                flash_set('ok', 'تم حفظ أوقات العمل. تُطبَّق على المواعيد الجديدة مباشرة.');
                break;

            case 'holiday_save':
                $name  = post_text('name');
                $start = post_text('start_date');
                $days  = (int) ($_POST['days'] ?? 1);
                if (mb_strlen($name) < 2) {
                    throw new RuntimeException('اكتب اسم العطلة.');
                }
                $parsed = DateTime::createFromFormat('!Y-m-d', $start);
                if (!$parsed || $parsed->format('Y-m-d') !== $start) {
                    throw new RuntimeException('تاريخ بداية العطلة غير صالح.');
                }
                if ($days < 1 || $days > 60) {
                    throw new RuntimeException('مدة العطلة يجب أن تكون بين يوم واحد و 60 يومًا.');
                }
                if (post_id() > 0) {
                    $st = db()->prepare('UPDATE holidays SET name = ?, start_date = ?, days = ? WHERE id = ?');
                    $st->execute([$name, $start, $days, post_id()]);
                } else {
                    $st = db()->prepare('INSERT INTO holidays (name, start_date, days) VALUES (?, ?, ?)');
                    $st->execute([$name, $start, $days]);
                }
                flash_set('ok', 'تم حفظ العطلة، وأُغلقت تلك الأيام في الحجز.');
                break;

            case 'holiday_delete':
                db()->prepare('DELETE FROM holidays WHERE id = ?')->execute([post_id()]);
                flash_set('ok', 'تم حذف العطلة.');
                break;

            case 'faq_save':
                $qAr = post_text('q_ar');
                $aAr = post_text('a_ar');
                if (mb_strlen($qAr) < 4 || mb_strlen($aAr) < 4) {
                    throw new RuntimeException('السؤال والجواب بالعربية مطلوبان.');
                }
                $values = [
                    (int) ($_POST['sort_order'] ?? 0),
                    $qAr, $aAr,
                    post_text('q_fr'), post_text('a_fr'),
                    post_text('q_da'), post_text('a_da'),
                ];
                if (post_id() > 0) {
                    $values[] = post_id();
                    db()->prepare(
                        'UPDATE faq SET sort_order = ?, q_ar = ?, a_ar = ?, q_fr = ?, a_fr = ?, q_da = ?, a_da = ? WHERE id = ?'
                    )->execute($values);
                } else {
                    db()->prepare(
                        'INSERT INTO faq (sort_order, q_ar, a_ar, q_fr, a_fr, q_da, a_da) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    )->execute($values);
                }
                flash_set('ok', 'تم حفظ السؤال.');
                break;

            case 'faq_delete':
                db()->prepare('DELETE FROM faq WHERE id = ?')->execute([post_id()]);
                flash_set('ok', 'تم حذف السؤال.');
                break;

            case 'service_save':
                $titleAr = post_text('title_ar');
                $descAr  = post_text('desc_ar');
                if (mb_strlen($titleAr) < 3 || mb_strlen($descAr) < 5) {
                    throw new RuntimeException('اسم الخدمة ووصفها بالعربية مطلوبان.');
                }
                $icon = (string) ($_POST['icon'] ?? 'heart');
                if (!in_array($icon, ICONS, true)) {
                    $icon = 'heart';
                }
                $minutes = (int) ($_POST['minutes'] ?? 60);
                $price   = (int) ($_POST['price'] ?? 300);
                if ($minutes < 15 || $minutes > 240) {
                    throw new RuntimeException('مدة الخدمة يجب أن تكون بين 15 و 240 دقيقة.');
                }
                if ($price < 0 || $price > 10000) {
                    throw new RuntimeException('الثمن غير صالح.');
                }
                $values = [
                    (int) ($_POST['sort_order'] ?? 0), $icon, $minutes, $price,
                    $titleAr, $descAr, post_text('tag_ar'),
                    post_text('title_fr'), post_text('desc_fr'), post_text('tag_fr'),
                    post_text('title_da'), post_text('desc_da'), post_text('tag_da'),
                ];
                if (post_id() > 0) {
                    $values[] = post_id();
                    db()->prepare(
                        'UPDATE services SET sort_order = ?, icon = ?, minutes = ?, price = ?,
                            title_ar = ?, desc_ar = ?, tag_ar = ?,
                            title_fr = ?, desc_fr = ?, tag_fr = ?,
                            title_da = ?, desc_da = ?, tag_da = ? WHERE id = ?'
                    )->execute($values);
                } else {
                    db()->prepare(
                        'INSERT INTO services (sort_order, icon, minutes, price,
                            title_ar, desc_ar, tag_ar, title_fr, desc_fr, tag_fr, title_da, desc_da, tag_da)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute($values);
                }
                flash_set('ok', 'تم حفظ الخدمة.');
                break;

            case 'service_delete':
                db()->prepare('DELETE FROM services WHERE id = ?')->execute([post_id()]);
                flash_set('ok', 'تم حذف الخدمة.');
                break;

            case 'password':
                $meta = admin_meta();
                $cur  = (string) ($_POST['current'] ?? '');
                $new  = (string) ($_POST['new'] ?? '');
                $rep  = (string) ($_POST['repeat'] ?? '');
                if (!check_password((string) $meta['name'], $cur)) {
                    throw new RuntimeException('كلمة المرور الحالية غير صحيحة.');
                }
                if (mb_strlen($new) < 8) {
                    throw new RuntimeException('كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل.');
                }
                if ($new !== $rep) {
                    throw new RuntimeException('كلمتا المرور الجديدتان غير متطابقتين.');
                }
                if ($new === ADMIN_DEFAULT_PASSWORD) {
                    throw new RuntimeException('لا يمكن استعمال كلمة المرور الافتراضية، اختر كلمة مرور خاصة بك.');
                }
                if (password_verify($new, (string) $meta['pass'])) {
                    throw new RuntimeException('كلمة المرور الجديدة يجب أن تختلف عن الحالية.');
                }
                $meta['pass'] = password_hash($new, PASSWORD_DEFAULT);
                save_admin_meta($meta);
                auth_reset_fails();
                flash_set('ok', 'تم تغيير كلمة المرور.');
                break;

            case '2fa_enable':
                $meta = admin_meta();
                if ($meta['totp_enabled']) {
                    throw new RuntimeException('المصادقة الثنائية مفعّلة بالفعل.');
                }
                if (!totp_check((string) $meta['totp_secret'], (string) ($_POST['code'] ?? ''))) {
                    throw new RuntimeException('الرمز غير صحيح. تأكد أن ساعة الهاتف مضبوطة تلقائيًا ثم أعد المحاولة.');
                }
                $codes = recovery_codes();
                $meta['totp_enabled'] = true;
                $meta['recovery']     = hash_recovery($codes);
                save_admin_meta($meta);
                $_SESSION['new_recovery'] = $codes;
                flash_set('ok', 'تم تفعيل المصادقة الثنائية. احفظ رموز الاستعادة الآن.');
                break;

            case '2fa_disable':
                $meta = admin_meta();
                if (!check_password((string) $meta['name'], (string) ($_POST['password'] ?? ''))) {
                    throw new RuntimeException('كلمة المرور غير صحيحة.');
                }
                if (!check_second_factor((string) ($_POST['code'] ?? ''))) {
                    throw new RuntimeException('رمز التحقق غير صحيح.');
                }
                $meta['totp_enabled'] = false;
                $meta['totp_secret']  = '';
                $meta['recovery']     = [];
                save_admin_meta($meta);
                flash_set('ok', 'تم إيقاف المصادقة الثنائية.');
                break;

            case 'recovery_new':
                $meta = admin_meta();
                if (!check_password((string) $meta['name'], (string) ($_POST['password'] ?? ''))) {
                    throw new RuntimeException('كلمة المرور غير صحيحة.');
                }
                if (!$meta['totp_enabled']) {
                    throw new RuntimeException('فعّل المصادقة الثنائية أولًا.');
                }
                $codes = recovery_codes();
                $meta['recovery'] = hash_recovery($codes);
                save_admin_meta($meta);
                $_SESSION['new_recovery'] = $codes;
                flash_set('ok', 'تم إنشاء رموز استعادة جديدة. الرموز القديمة لم تعد تعمل.');
                break;

            default:
                throw new RuntimeException('إجراء غير معروف.');
        }
    } catch (Throwable $e) {
        flash_set('err', $e->getMessage());
    }

    if (admin_setup_pending() && admin_finish_setup()) {
        flash_set('ok', 'تم تأمين حساب الإدارة. مرحبًا بك في لوحة الإدارة.');
        header('Location: admin.php');
        exit;
    }

    redirect_tab($tab);
}

/* بيانات الصفحة */
$media     = (array) setting('media', []);
$hours     = hours_config();
$holidays  = db()->query('SELECT * FROM holidays ORDER BY start_date, id')->fetchAll();
$faqs      = faq_rows();
$services  = service_rows();
$meta      = admin_meta();
$newCodes  = $_SESSION['new_recovery'] ?? null;
$setupMode = admin_setup_pending();
$passChanged = (string) $meta['pass'] !== '' && !password_verify(ADMIN_DEFAULT_PASSWORD, (string) $meta['pass']);
unset($_SESSION['new_recovery']);

if ($tab === 'security' && !$meta['totp_enabled'] && (string) $meta['totp_secret'] === '') {
    $meta['totp_secret'] = totp_new_secret();
    save_admin_meta($meta);
}

admin_page_start(TABS[$tab], 'general');
?>
<?php if (!$setupMode): ?>
<div class="tabs">
  <?php foreach (TABS as $key => $label): ?>
    <a href="admin-settings.php?t=<?= $key ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php admin_flash(); ?>

<?php if ($setupMode): ?>
  <div class="card">
    <h1>تأمين الحساب قبل الاستعمال</h1>
    <p class="muted">هذا أول دخول. أكمل الخطوتين التاليتين لفتح لوحة الإدارة وبقية صفحاتها.</p>
    <ul>
      <li><?= $passChanged ? '✓' : '•' ?> تغيير كلمة المرور الافتراضية.</li>
      <li><?= $meta['totp_enabled'] ? '✓' : '•' ?> تفعيل المصادقة الثنائية (2FA) وحفظ رموز الاستعادة.</li>
    </ul>
  </div>
<?php endif; ?>

<?php if ($newCodes !== null): ?>
  <div class="card">
    <h2>رموز الاستعادة</h2>
    <p class="muted">احفظ هذه الرموز في مكان آمن. كل رمز يُستعمل مرة واحدة إذا فقدت الهاتف.</p>
    <ul class="codes">
      <?php foreach ((array) $newCodes as $code): ?><li><?= htmlspecialchars((string) $code) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($tab === 'general'): ?>

  <div class="card">
    <h2>صورة الطبيبة</h2>
    <div class="thumbs">
      <img src="<?= htmlspecialchars((string) ($media['doctor'] ?? 'assets/hala-web.png')) ?>" alt="صورة الطبيبة الحالية">
      <form method="post" enctype="multipart/form-data" action="admin-settings.php?t=general">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="media">
        <input type="hidden" name="kind" value="doctor">
        <input type="file" name="doctor" accept="image/jpeg,image/png,image/webp" required>
        <p class="hint">JPG أو PNG أو WebP، بحد أقصى 4 ميغابايت.</p>
        <p><button type="submit" class="btn small">تحديث الصورة</button></p>
      </form>
    </div>
  </div>

  <div class="card">
    <h2>شعار المنصة</h2>
    <div class="thumbs">
      <img src="<?= htmlspecialchars((string) ($media['logo'] ?? 'assets/logo-mark.png')) ?>" alt="الشعار الحالي">
      <form method="post" enctype="multipart/form-data" action="admin-settings.php?t=general">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="media">
        <input type="hidden" name="kind" value="logo">
        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required>
        <p class="hint">يفضّل شعار مربّع بخلفية شفافة.</p>
        <p><button type="submit" class="btn small">تحديث الشعار</button></p>
      </form>
    </div>
  </div>

<?php elseif ($tab === 'hours'): ?>

  <form method="post" action="admin-settings.php?t=hours" class="card">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="action" value="hours">
    <h2>أيام وساعات العمل</h2>
    <p class="muted">الأيام غير المفعّلة لا تظهر في الحجز. تُولَّد المواعيد تلقائيًا من بداية اليوم إلى نهايته.</p>
    <div class="tbl">
      <table>
        <thead><tr><th>اليوم</th><th>مفتوح</th><th>من</th><th>إلى</th></tr></thead>
        <tbody>
        <?php $names = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت']; ?>
        <?php foreach ($hours as $day => $cfg): ?>
          <tr>
            <td><?= $names[$day] ?></td>
            <td><input type="checkbox" name="open_<?= $day ?>" value="1"<?= $cfg['open'] ? ' checked' : '' ?> aria-label="<?= $names[$day] ?>"></td>
            <td><input type="time" name="from_<?= $day ?>" value="<?= htmlspecialchars($cfg['from']) ?>"></td>
            <td><input type="time" name="to_<?= $day ?>" value="<?= htmlspecialchars($cfg['to']) ?>"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2>إعدادات الحجز</h2>
    <div class="grid3">
      <div>
        <label for="session_minutes">مدة الجلسة (دقيقة)</label>
        <input id="session_minutes" name="session_minutes" type="number" min="15" max="240" value="<?= session_minutes() ?>">
      </div>
      <div>
        <label for="break_minutes">الراحة بين المواعيد (دقيقة)</label>
        <input id="break_minutes" name="break_minutes" type="number" min="0" max="120" value="<?= break_minutes() ?>">
      </div>
      <div>
        <label for="horizon_days">الحجز حتى كم يوم قادم</label>
        <input id="horizon_days" name="horizon_days" type="number" min="1" max="90" value="<?= horizon_days() ?>">
      </div>
    </div>
    <p><button type="submit" class="btn">حفظ الأوقات</button></p>
  </form>

<?php elseif ($tab === 'holidays'): ?>

  <div class="card">
    <h2>إضافة عطلة</h2>
    <p class="muted">حدّد عدد الأيام: يمكن جعل «رأس السنة» 3 أيام بدل يوم واحد.</p>
    <form method="post" action="admin-settings.php?t=holidays">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="holiday_save">
      <div class="grid3">
        <div><label for="name">اسم العطلة</label><input id="name" name="name" value="رأس السنة" required></div>
        <div><label for="start_date">أول يوم</label><input id="start_date" name="start_date" type="date" required></div>
        <div><label for="days">عدد الأيام</label><input id="days" name="days" type="number" min="1" max="60" value="1" required></div>
      </div>
      <p><button type="submit" class="btn">إضافة العطلة</button></p>
    </form>
  </div>

  <h2>العطل المسجّلة</h2>
  <?php if (!$holidays): ?>
    <div class="card"><p class="empty">لا توجد عطل مسجّلة.</p></div>
  <?php endif; ?>
  <?php foreach ($holidays as $h): ?>
    <?php $end = date('Y-m-d', strtotime($h['start_date'] . ' +' . ((int) $h['days'] - 1) . ' days')); ?>
    <details class="item">
      <summary><?= htmlspecialchars($h['name']) ?> — <?= htmlspecialchars($h['start_date']) ?><?= $h['days'] > 1 ? ' إلى ' . htmlspecialchars($end) : '' ?> (<?= (int) $h['days'] ?> يوم)</summary>
      <div class="body">
        <form method="post" action="admin-settings.php?t=holidays">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="holiday_save">
          <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
          <div class="grid3">
            <div><label>اسم العطلة</label><input name="name" value="<?= htmlspecialchars($h['name']) ?>" required></div>
            <div><label>أول يوم</label><input name="start_date" type="date" value="<?= htmlspecialchars($h['start_date']) ?>" required></div>
            <div><label>عدد الأيام</label><input name="days" type="number" min="1" max="60" value="<?= (int) $h['days'] ?>" required></div>
          </div>
          <div class="row">
            <button type="submit" class="btn small">حفظ التعديل</button>
          </div>
        </form>
        <form method="post" action="admin-settings.php?t=holidays" onsubmit="return confirm('حذف هذه العطلة؟');">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="holiday_delete">
          <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
          <button type="submit" class="btn danger">حذف العطلة</button>
        </form>
      </div>
    </details>
  <?php endforeach; ?>

<?php elseif ($tab === 'faq'): ?>

  <div class="card">
    <h2>إضافة سؤال</h2>
    <form method="post" action="admin-settings.php?t=faq">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="faq_save">
      <?php foreach (LANGS as $code => $label): ?>
        <details<?= $code === 'ar' ? ' open' : '' ?> class="item">
          <summary>السؤال والجواب — <?= $label ?><?= $code === 'ar' ? ' (مطلوب)' : '' ?></summary>
          <div class="body">
            <label>السؤال</label><input name="q_<?= $code ?>"<?= $code === 'ar' ? ' required' : '' ?>>
            <label>الجواب</label><textarea name="a_<?= $code ?>"<?= $code === 'ar' ? ' required' : '' ?>></textarea>
          </div>
        </details>
      <?php endforeach; ?>
      <label for="sort_order">الترتيب</label>
      <input id="sort_order" name="sort_order" type="number" value="<?= count($faqs) + 1 ?>" style="max-width:120px">
      <p class="hint">عند ترك ترجمة فارغة يُعرض النص العربي.</p>
      <p><button type="submit" class="btn">إضافة السؤال</button></p>
    </form>
  </div>

  <h2>الأسئلة الحالية (<?= count($faqs) ?>)</h2>
  <?php foreach ($faqs as $f): ?>
    <details class="item">
      <summary><?= htmlspecialchars($f['q_ar']) ?></summary>
      <div class="body">
        <form method="post" action="admin-settings.php?t=faq">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="faq_save">
          <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
          <?php foreach (LANGS as $code => $label): ?>
            <details class="item">
              <summary><?= $label ?></summary>
              <div class="body">
                <label>السؤال</label><input name="q_<?= $code ?>" value="<?= htmlspecialchars((string) $f['q_' . $code]) ?>">
                <label>الجواب</label><textarea name="a_<?= $code ?>"><?= htmlspecialchars((string) $f['a_' . $code]) ?></textarea>
              </div>
            </details>
          <?php endforeach; ?>
          <label>الترتيب</label>
          <input name="sort_order" type="number" value="<?= (int) $f['sort_order'] ?>" style="max-width:120px">
          <div class="row"><button type="submit" class="btn small">حفظ التعديل</button></div>
        </form>
        <form method="post" action="admin-settings.php?t=faq" onsubmit="return confirm('حذف هذا السؤال؟');">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="faq_delete">
          <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
          <button type="submit" class="btn danger">حذف السؤال</button>
        </form>
      </div>
    </details>
  <?php endforeach; ?>

<?php elseif ($tab === 'services'): ?>

  <div class="card">
    <h2>إضافة خدمة</h2>
    <form method="post" action="admin-settings.php?t=services">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="service_save">
      <div class="grid3">
        <div>
          <label for="icon">الأيقونة</label>
          <select id="icon" name="icon">
            <?php foreach (ICONS as $icon): ?><option value="<?= $icon ?>"><?= $icon ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label for="minutes">المدة (دقيقة)</label><input id="minutes" name="minutes" type="number" min="15" max="240" value="60"></div>
        <div><label for="price">الثمن (درهم)</label><input id="price" name="price" type="number" min="0" max="10000" value="300"></div>
      </div>
      <?php foreach (LANGS as $code => $label): ?>
        <details<?= $code === 'ar' ? ' open' : '' ?> class="item">
          <summary>محتوى الخدمة — <?= $label ?><?= $code === 'ar' ? ' (مطلوب)' : '' ?></summary>
          <div class="body">
            <label>اسم الخدمة</label><input name="title_<?= $code ?>"<?= $code === 'ar' ? ' required' : '' ?>>
            <label>الوصف</label><textarea name="desc_<?= $code ?>"<?= $code === 'ar' ? ' required' : '' ?>></textarea>
            <label>التصنيف</label><input name="tag_<?= $code ?>">
          </div>
        </details>
      <?php endforeach; ?>
      <label for="sort_order">الترتيب</label>
      <input id="sort_order" name="sort_order" type="number" value="<?= count($services) + 1 ?>" style="max-width:120px">
      <p><button type="submit" class="btn">إضافة الخدمة</button></p>
    </form>
  </div>

  <h2>الخدمات الحالية (<?= count($services) ?>)</h2>
  <?php foreach ($services as $s): ?>
    <details class="item">
      <summary><?= htmlspecialchars($s['title_ar']) ?> — <?= (int) $s['price'] ?> درهم</summary>
      <div class="body">
        <form method="post" action="admin-settings.php?t=services">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="service_save">
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <div class="grid3">
            <div>
              <label>الأيقونة</label>
              <select name="icon">
                <?php foreach (ICONS as $icon): ?>
                  <option value="<?= $icon ?>"<?= $s['icon'] === $icon ? ' selected' : '' ?>><?= $icon ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div><label>المدة (دقيقة)</label><input name="minutes" type="number" min="15" max="240" value="<?= (int) $s['minutes'] ?>"></div>
            <div><label>الثمن (درهم)</label><input name="price" type="number" min="0" max="10000" value="<?= (int) $s['price'] ?>"></div>
          </div>
          <?php foreach (LANGS as $code => $label): ?>
            <details class="item">
              <summary><?= $label ?></summary>
              <div class="body">
                <label>اسم الخدمة</label><input name="title_<?= $code ?>" value="<?= htmlspecialchars((string) $s['title_' . $code]) ?>">
                <label>الوصف</label><textarea name="desc_<?= $code ?>"><?= htmlspecialchars((string) $s['desc_' . $code]) ?></textarea>
                <label>التصنيف</label><input name="tag_<?= $code ?>" value="<?= htmlspecialchars((string) $s['tag_' . $code]) ?>">
              </div>
            </details>
          <?php endforeach; ?>
          <label>الترتيب</label>
          <input name="sort_order" type="number" value="<?= (int) $s['sort_order'] ?>" style="max-width:120px">
          <div class="row"><button type="submit" class="btn small">حفظ التعديل</button></div>
        </form>
        <form method="post" action="admin-settings.php?t=services" onsubmit="return confirm('حذف هذه الخدمة؟');">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="service_delete">
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <button type="submit" class="btn danger">حذف الخدمة</button>
        </form>
      </div>
    </details>
  <?php endforeach; ?>

<?php elseif ($tab === 'security'): ?>

  <div class="card">
    <h2>تغيير كلمة المرور</h2>
    <form method="post" action="admin-settings.php?t=security">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="password">
      <div class="grid3">
        <div><label for="current">كلمة المرور الحالية</label><input id="current" name="current" type="password" autocomplete="current-password" required></div>
        <div><label for="new">كلمة المرور الجديدة</label><input id="new" name="new" type="password" autocomplete="new-password" minlength="8" required></div>
        <div><label for="repeat">تأكيد كلمة المرور</label><input id="repeat" name="repeat" type="password" autocomplete="new-password" minlength="8" required></div>
      </div>
      <p><button type="submit" class="btn">تغيير كلمة المرور</button></p>
    </form>
  </div>

  <div class="card">
    <h2>المصادقة الثنائية (2FA)
      <span class="badge<?= $meta['totp_enabled'] ? ' next' : '' ?>"><?= $meta['totp_enabled'] ? 'مفعّلة' : 'غير مفعّلة' ?></span>
    </h2>

    <?php if ($meta['totp_enabled']): ?>
      <p class="muted">حساب الإدارة محمي برمز متغيّر كل 30 ثانية من تطبيق المصادقة، إضافة إلى كلمة المرور.</p>
      <div class="grid2">
        <form method="post" action="admin-settings.php?t=security">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="recovery_new">
          <label for="rp">كلمة المرور</label>
          <input id="rp" name="password" type="password" autocomplete="current-password" required>
          <p><button type="submit" class="btn ghost">إنشاء رموز استعادة جديدة</button></p>
        </form>
        <form method="post" action="admin-settings.php?t=security" onsubmit="return confirm('إيقاف المصادقة الثنائية يجعل الحساب محميًا بكلمة المرور فقط. متابعة؟');">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="2fa_disable">
          <label for="dp">كلمة المرور</label>
          <input id="dp" name="password" type="password" autocomplete="current-password" required>
          <label for="dc">رمز التحقق الحالي</label>
          <input id="dc" name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" required>
          <p><button type="submit" class="btn danger">إيقاف 2FA</button></p>
        </form>
      </div>
    <?php else: ?>
      <p class="muted">امسح رمز QR بتطبيق Google Authenticator أو Microsoft Authenticator، ثم أدخل الرمز الظاهر لتأكيد التفعيل.</p>
      <?php $uri = totp_uri((string) $meta['totp_secret'], (string) $meta['name'], 'Hala Jaya'); ?>
      <div class="thumbs">
        <span class="qr">
          <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&amp;data=<?= rawurlencode($uri) ?>"
               alt="رمز QR للمصادقة الثنائية" width="180" height="180" referrerpolicy="no-referrer">
        </span>
        <div>
          <p class="muted">أو أدخل هذا الرمز يدويًا:</p>
          <span class="secret"><?= htmlspecialchars((string) $meta['totp_secret']) ?></span>
        </div>
      </div>
      <form method="post" action="admin-settings.php?t=security">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="2fa_enable">
        <label for="code">الرمز المكوّن من 6 أرقام</label>
        <input id="code" name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" required style="max-width:200px">
        <p><button type="submit" class="btn">تفعيل المصادقة الثنائية</button></p>
      </form>
      <p class="hint">بعد التفعيل ستظهر رموز استعادة تُستعمل مرة واحدة عند فقدان الهاتف.</p>
    <?php endif; ?>
  </div>

<?php endif; ?>

<?php admin_page_end(); ?>
