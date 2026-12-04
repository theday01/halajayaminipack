<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** واجهة موحّدة بسيطة لصفحات الإدارة. */

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $message];
}

function flash_take(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function admin_page_start(string $title, string $active = ''): void
{
    $media = (array) setting('media', []);
    $logo  = htmlspecialchars((string) ($media['logo'] ?? 'assets/logo-mark.png'));
    $setup = admin_setup_pending();
    $links = $setup
        ? ['security' => ['admin-settings.php?t=security', 'تأمين الحساب']]
        : [
            'bookings' => ['admin.php', 'الحجوزات'],
            'general'  => ['admin-settings.php?t=general', 'الإعدادات'],
        ];
    $active = $setup ? 'security' : $active;
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= htmlspecialchars($title) ?> — لوحة الإدارة</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<header class="top">
  <div class="wrap wide">
    <a class="brand" href="index.php"><img src="<?= $logo ?>" alt="الشعار"><b>لوحة الإدارة</b></a>
    <nav class="nav">
      <?php foreach ($links as $key => [$href, $label]): ?>
        <a href="<?= $href ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
      <a href="index.php" target="_blank" rel="noopener">الموقع</a>
      <form method="post" action="admin.php" class="inline">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="link">خروج</button>
      </form>
    </nav>
  </div>
</header>
<main class="wrap wide">
<?php
}

function admin_page_end(): void
{
    ?>
</main>
</body>
</html>
<?php
}

function admin_flash(): void
{
    $flash = flash_take();
    if ($flash === null) {
        return;
    }
    $class = $flash['type'] === 'ok' ? 'ok' : 'err';
    echo '<div class="msg ' . $class . '">' . htmlspecialchars($flash['text']) . '</div>';
}
