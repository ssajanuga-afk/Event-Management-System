<?php
/**
 * Shared Admin Portal Shell (Header + Sidebar)
 * Strictly separated from public navigation and accessible only after require_admin().
 */

function render_admin_portal_start(string $pageTitle, string $activeNav, array $admin): void
{
    $flash = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Eventre Admin</title>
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
      <a href="admin-dashboard.php"><i class="fa fa-shield ev-accent"></i> Eventre <span class="brand-dot">Admin</span></a>
    </div>
    <ul class="portal-nav">
      <li><a href="admin-dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>"><i class="fa fa-tachometer"></i> Dashboard</a></li>
      <li><a href="admin-events.php" class="<?= $activeNav === 'events' ? 'active' : '' ?>"><i class="fa fa-calendar"></i> Manage Events</a></li>
      <li><a href="admin-bookings.php" class="<?= $activeNav === 'bookings' ? 'active' : '' ?>"><i class="fa fa-bookmark"></i> Manage Bookings</a></li>
      <li><a href="admin-users.php" class="<?= $activeNav === 'users' ? 'active' : '' ?>"><i class="fa fa-users"></i> Manage Users</a></li>
      <li><a href="admin-tickets.php" class="<?= $activeNav === 'tickets' ? 'active' : '' ?>"><i class="fa fa-ticket"></i> Manage Tickets</a></li>
      <li><a href="admin-payments.php" class="<?= $activeNav === 'payments' ? 'active' : '' ?>"><i class="fa fa-credit-card"></i> Payments</a></li>
      <li><a href="admin-reports.php" class="<?= $activeNav === 'reports' ? 'active' : '' ?>"><i class="fa fa-bar-chart"></i> Reports</a></li>
      <li><a href="admin-settings.php" class="<?= $activeNav === 'settings' ? 'active' : '' ?>"><i class="fa fa-cog"></i> Settings</a></li>
      <li><a href="index.php"><i class="fa fa-globe"></i> View Website</a></li>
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
        <i class="fa fa-user-secret ev-accent"></i>
        <span><?= e($admin['full_name']) ?> (Admin)</span>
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

function render_admin_portal_end(string $extraScripts = ''): void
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
