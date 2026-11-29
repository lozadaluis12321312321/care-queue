<?php
$user = current_user();
$unread = 0;
if ($user) {
    $n = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $n->execute([$user['id']]);
    $unread = (int)$n->fetchColumn();
}
$pageTitle = $pageTitle ?? APP_NAME;
$here = basename($_SERVER['SCRIPT_NAME']);
function nav_link(string $href, string $label, string $here, string $icon = ''): string {
    $isActive = basename($href) === $here;
    $active = $isActive ? ' active' : '';
    $aria = $isActive ? ' aria-current="page"' : '';
    return '<a class="nav-link' . $active . '"' . $aria . ' href="' . root_url($href) . '">' . $icon . ' ' . e($label) . '</a>';
}
$inStaff = strpos($_SERVER['SCRIPT_NAME'], '/staff/') !== false;
$inPatient = strpos($_SERVER['SCRIPT_NAME'], '/patient/') !== false;
$showCrumb = !in_array($here, ['index.php', 'login.php', 'register.php'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if (!empty($refresh)): ?><meta http-equiv="refresh" content="<?= (int)$refresh ?>"><?php endif; ?>
<title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= root_url('assets/style.css') ?>?v=<?= time() ?>">
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= root_url('index.php') ?>">
      <span class="brand-mark" aria-hidden="true">CQ</span> <span>Care<strong>Queue</strong></span>
    </a>
    <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="mainNav">
      <?= ui_icon('menu') ?>
    </button>
    <nav class="nav" id="mainNav" aria-label="Primary navigation">
      <?php if (!$user): ?>
        <?= nav_link('index.php', 'Home', $here) ?>
        <?= nav_link('display.php', 'Queue board', $here) ?>
        <a class="btn btn-secondary btn-sm" href="<?= root_url('login.php') ?>">Login</a>
        <a class="btn btn-primary btn-sm" href="<?= root_url('register.php') ?>">Register</a>
      <?php elseif (is_staff()): ?>
        <?= nav_link('staff/dashboard.php', 'Dashboard', $here) ?>
        <?= nav_link('staff/queue.php', 'Queue', $here) ?>
        <?= nav_link('staff/appointments.php', 'Appointments', $here) ?>
        <?= nav_link('staff/walkin.php', 'Walk-in', $here) ?>
        <?= nav_link('staff/schedules.php', 'Schedules', $here) ?>
        <?= nav_link('staff/patients.php', 'Patients', $here) ?>
        <?= nav_link('staff/reports.php', 'Reports', $here) ?>
        <?= nav_link('display.php', 'Queue board', $here) ?>
      <?php else: ?>
        <?= nav_link('patient/dashboard.php', 'Dashboard', $here) ?>
        <a class="btn btn-primary btn-sm" href="<?= root_url('patient/book.php') ?>"<?= $here === 'book.php' ? ' aria-current="page"' : '' ?>>Book a visit</a>
        <?= nav_link('patient/join_queue.php', 'Join queue', $here) ?>
        <?= nav_link('patient/queue_status.php', 'My queue', $here) ?>
        <?= nav_link('patient/history.php', 'My appointments', $here) ?>
        <a class="nav-link<?= $here === 'notifications.php' ? ' active' : '' ?>"<?= $here === 'notifications.php' ? ' aria-current="page"' : '' ?> href="<?= root_url('patient/notifications.php') ?>">
          Reminders <?php if ($unread): ?><span class="pill" aria-label="<?= $unread ?> unread"><?= $unread ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <?php if ($user): ?>
        <span class="nav-user"><?= e($user['full_name']) ?> <small><?= e($user['role']) ?></small></span>
        <a class="btn btn-secondary btn-sm" href="<?= root_url('logout.php') ?>">Logout</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php if ($showCrumb): ?>
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= root_url($inStaff ? 'staff/dashboard.php' : ($inPatient ? 'patient/dashboard.php' : 'index.php')) ?>"><?= $inStaff || $inPatient ? 'Dashboard' : 'Home' ?></a>
    <span class="breadcrumb-sep" aria-hidden="true">/</span>
    <span aria-current="page"><?= e($pageTitle) ?></span>
  </nav>
<?php endif; ?>
<?php render_flash(); ?>
