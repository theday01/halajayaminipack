<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/totp.php';

/**
 * جلسة الإدارة، كلمة المرور، المصادقة الثنائية (2FA) وحدّ المحاولات.
 */

const ADMIN_IDLE_SECONDS     = 7200;
const ADMIN_SETUP_SECONDS   = 900;
const AUTH_MAX_FAILS        = 5;
const AUTH_LOCK_SECONDS     = 300;
const ADMIN_DEFAULT_PASSWORD = '1234567890';

function admin_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
        'path'     => '/',
    ]);
    session_start();
}

function admin_meta(): array
{
    $meta = setting('admin', []);

    return array_merge([
        'name'         => 'hala jaya',
        'pass'         => '',
        'totp_secret'  => '',
        'totp_enabled' => false,
        'recovery'     => [],
        'setup_done'   => false,
    ], is_array($meta) ? $meta : []);
}

function save_admin_meta(array $meta): void
{
    save_setting('admin', $meta);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return (string) $_SESSION['csrf'];
}

function csrf_ok(): bool
{
    return hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''));
}

function admin_logged(): bool
{
    $at = (int) ($_SESSION['admin_at'] ?? 0);
    return $at > 0 && (time() - $at) < ADMIN_IDLE_SECONDS;
}

function admin_pending(): bool
{
    $at = (int) ($_SESSION['pending2fa'] ?? 0);
    return $at > 0 && (time() - $at) < 600;
}

/** تسجيل الدخول الناجح (بعد كلمة المرور، وبعد 2FA إن كانت مفعّلة). */
function admin_login(): void
{
    session_regenerate_id(true);
    $_SESSION['admin_at']    = time();
    $_SESSION['csrf']        = bin2hex(random_bytes(16));
    unset($_SESSION['pending2fa'], $_SESSION['setup_at']);
}

/** جلسة إعداد أول دخول: تغيير كلمة المرور الافتراضية وتفعيل 2FA. */
function admin_setup_pending(): bool
{
    $at = (int) ($_SESSION['setup_at'] ?? 0);

    return $at > 0 && (time() - $at) < ADMIN_SETUP_SECONDS && !admin_meta()['setup_done'];
}

function admin_start_setup(): never
{
    session_regenerate_id(true);
    $_SESSION['setup_at'] = time();
    $_SESSION['csrf']     = bin2hex(random_bytes(16));
    header('Location: admin-settings.php?t=security&first=1');
    exit;
}

/** هل تم تأمين الحساب؟ (كلمة مرور غير افتراضية + مصادقة ثنائية). */
function admin_setup_ready(): bool
{
    $meta = admin_meta();

    return $meta['totp_enabled']
        && (string) $meta['pass'] !== ''
        && !password_verify(ADMIN_DEFAULT_PASSWORD, (string) $meta['pass']);
}

/** إنهاء الإعداد وفتح جلسة الإدارة الكاملة. */
function admin_finish_setup(): bool
{
    if (!admin_setup_ready()) {
        return false;
    }

    $meta = admin_meta();
    $meta['setup_done'] = true;
    save_admin_meta($meta);
    admin_login();

    return true;
}

/** بعد كلمة المرور (و2FA إن كانت مفعّلة): إعداد أول دخول أو دخول كامل. */
function admin_enter(): never
{
    if (!admin_meta()['setup_done']) {
        admin_start_setup();
    }

    admin_login();
    header('Location: admin.php');
    exit;
}

function admin_logout(): void
{
    $_SESSION = [];
    session_destroy();
}

function auth_locked_for(): int
{
    $lock = setting('auth_lock', []);
    $until = (int) (is_array($lock) ? ($lock['until'] ?? 0) : 0);

    return max(0, $until - time());
}

function auth_record_fail(): void
{
    $lock  = setting('auth_lock', []);
    $fails = (int) (is_array($lock) ? ($lock['fails'] ?? 0) : 0) + 1;
    save_setting('auth_lock', [
        'fails' => $fails,
        'until' => $fails >= AUTH_MAX_FAILS ? time() + AUTH_LOCK_SECONDS : 0,
    ]);
}

function auth_reset_fails(): void
{
    save_setting('auth_lock', ['fails' => 0, 'until' => 0]);
}

/** التحقق من الاسم وكلمة المرور. */
function check_password(string $name, string $password): bool
{
    $meta = admin_meta();
    if (mb_strtolower(trim($name), 'UTF-8') !== mb_strtolower($meta['name'], 'UTF-8')) {
        return false;
    }
    if ($meta['pass'] === '') {
        return false;
    }

    return password_verify($password, $meta['pass']);
}

/** رمز TOTP أو أحد رموز الاستعادة. عند استعمال رمز استعادة يُستهلك. */
function check_second_factor(string $code): bool
{
    $meta = admin_meta();
    if (totp_check((string) $meta['totp_secret'], $code)) {
        return true;
    }

    $clean = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $code) ?? '');
    if (strlen($clean) < 8) {
        return false;
    }

    foreach ((array) $meta['recovery'] as $i => $hash) {
        if (password_verify($clean, (string) $hash)) {
            unset($meta['recovery'][$i]);
            $meta['recovery'] = array_values($meta['recovery']);
            save_admin_meta($meta);
            return true;
        }
    }

    return false;
}

function recovery_codes(int $count = 6): array
{
    $codes = [];
    for ($i = 0; $i < $count; $i++) {
        $codes[] = strtoupper(bin2hex(random_bytes(4)));
    }

    return $codes;
}

function hash_recovery(array $codes): array
{
    return array_map(static fn(string $c): string => password_hash($c, PASSWORD_DEFAULT), $codes);
}

function require_admin(): void
{
    if (!admin_logged() && !admin_setup_pending()) {
        header('Location: admin.php');
        exit;
    }
}
