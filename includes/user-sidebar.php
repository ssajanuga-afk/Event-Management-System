<?php
/**
 * Shared User Portal Shell (Header + Sidebar)
 */

function render_user_portal_start(string $pageTitle, string $activeNav, array $user): void
{
    $flash = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Eventre</title>
  <link href="plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="plugins/font-awsome/css/font-awesome.min.css" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet">
  <link href="css/app.css" rel="stylesheet">
  <link href="images/favicon.png" rel="shortcut icon">
</head>
<body class="app-page">
<div class="portal-shell">
  <aside class="portal-sidebar" id="portalSidebar">
    <div class="portal-brand">
      <a href="index.php"><i class="fa fa-ticket ev-accent"></i> Event<span class="brand-dot">re</span></a>
    </div>
    <ul class="portal-nav">
      <li><a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>"><i class="fa fa-tachometer"></i> Dashboard</a></li>
      <li><a href="events.php"><i class="fa fa-search"></i> Browse Events</a></li>
      <li><a href="my-bookings.php" class="<?= $activeNav === 'bookings' ? 'active' : '' ?>"><i class="fa fa-calendar-check-o"></i> My Bookings</a></li>
      <li><a href="my-tickets.php" class="<?= $activeNav === 'tickets' ? 'active' : '' ?>"><i class="fa fa-ticket"></i> My Tickets</a></li>
      <li><a href="payment-history.php" class="<?= $activeNav === 'payments' ? 'active' : '' ?>"><i class="fa fa-credit-card"></i> Payment History</a></li>
      <li><a href="edit-profile.php" class="<?= $activeNav === 'profile' ? 'active' : '' ?>"><i class="fa fa-user"></i> Edit Profile</a></li>
      <li><a href="change-password.php" class="<?= $activeNav === 'password' ? 'active' : '' ?>"><i class="fa fa-lock"></i> Change Password</a></li>
      <li><a href="index.php"><i class="fa fa-globe"></i> Back to Website</a></li>
      <li><a href="logout.php" class="portal-logout"><i class="fa fa-sign-out"></i> Logout</a></li>
    </ul>
  </aside>

  <div class="portal-main">
    <header class="portal-topbar no-print">
      <div class="portal-topbar-left">
        <button type="button" class="portal-menu-toggle" id="portalSidebarToggle" aria-label="Toggle Menu">
          <i class="fa fa-bars"></i>
        </button>
        <h1><?= e($pageTitle) ?></h1>
      </div>
      <div class="portal-user-badge">
        <img src="<?= e($user['avatar'] ?: 'images/speakers/speaker-thumb-one.jpg') ?>" alt="Avatar">
        <span><?= e($user['full_name']) ?></span>
      </div>
    </header>
    <div class="portal-content">
      <?php if ($flash): ?>
        <div class="app-alert app-alert-<?= e($flash['type']) ?>" role="alert">
          <span><?= e($flash['message']) ?></span>
          <button type="button" class="alert-close" aria-label="Close">&times;</button>
        </div>
      <?php endif; ?>
    <?php
}

function render_user_portal_end(string $extraScripts = ''): void
{
    ?>
    </div>
  </div>
</div>
<script src="plugins/jquery/jquery.js"></script>
<script src="plugins/popper/popper.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.min.js"></script>
<script src="js/app.js"></script>
<?= $extraScripts ?>
</body>
</html>
    <?php
}
