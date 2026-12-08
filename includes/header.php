<?php
/**
 * Shared Public Header & Responsive Navigation Bar
 * Admin links are strictly excluded from public navigation.
 */
require_once __DIR__ . '/auth.php';

$pageTitle  = $pageTitle ?? 'Eventre | Event Management & Ticket Booking';
$activeNav  = $activeNav ?? '';
$bodyClass  = $bodyClass ?? 'body-wrapper app-page';
$useSpacer  = $useSpacer ?? true;
$extraHead  = $extraHead ?? '';
$user       = current_user();
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>

  <!-- Bootstrap -->
  <link href="plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="plugins/font-awsome/css/font-awesome.min.css" rel="stylesheet">
  <!-- Magnific Popup -->
  <link href="plugins/magnific-popup/magnific-popup.css" rel="stylesheet">
  <!-- Slick Carousel -->
  <link href="plugins/slick/slick.css" rel="stylesheet">
  <link href="plugins/slick/slick-theme.css" rel="stylesheet">
  <!-- Eventre Main & App CSS -->
  <link href="css/style.css" rel="stylesheet">
  <link href="css/app.css" rel="stylesheet">
  <link href="images/favicon.png" rel="shortcut icon">
  <?= $extraHead ?>
</head>
<body class="<?= e($bodyClass) ?>">

<nav class="navbar main-nav border-less fixed-top navbar-expand-lg p-0">
  <div class="container-fluid p-0">
    <a class="navbar-brand" href="index.php">
      <img src="images/logo.png" alt="Eventre">
    </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="fa fa-bars"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item <?= $activeNav === 'home' ? 'active' : '' ?>">
          <a class="nav-link" href="index.php">Home<span>/</span></a>
        </li>
        <li class="nav-item <?= $activeNav === 'events' ? 'active' : '' ?>">
          <a class="nav-link" href="events.php">Events<span>/</span></a>
        </li>
        <li class="nav-item <?= $activeNav === 'schedule' ? 'active' : '' ?>">
          <a class="nav-link" href="schedule.php">Schedule<span>/</span></a>
        </li>
        <li class="nav-item <?= $activeNav === 'pricing' ? 'active' : '' ?>">
          <a class="nav-link" href="pricing.php">Pricing<span>/</span></a>
        </li>
        <li class="nav-item dropdown dropdown-slide <?= in_array($activeNav, ['about', 'gallery', 'faq'], true) ? 'active' : '' ?>">
          <a class="nav-link" href="#" data-toggle="dropdown">Explore<span>/</span></a>
          <div class="dropdown-menu">
            <a class="dropdown-item" href="about-us.php">About Us</a>
            <a class="dropdown-item" href="gallery.php">Gallery</a>
            <a class="dropdown-item" href="FAQ.php">FAQ</a>
          </div>
        </li>
        <li class="nav-item <?= $activeNav === 'contact' ? 'active' : '' ?>">
          <a class="nav-link" href="contact.php">Contact</a>
        </li>
      </ul>

      <div class="nav-actions">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'admin'): ?>
            <a href="admin-dashboard.php" class="nav-user-pill">
              <i class="fa fa-shield"></i> Admin Panel
            </a>
          <?php else: ?>
            <div class="dropdown d-inline-block">
              <a href="#" class="nav-user-pill dropdown-toggle" data-toggle="dropdown">
                <i class="fa fa-user-circle"></i> <?= e(explode(' ', $user['full_name'])[0]) ?>
              </a>
              <div class="dropdown-menu dropdown-menu-right">
                <a class="dropdown-item" href="dashboard.php"><i class="fa fa-tachometer mr-2"></i>Dashboard</a>
                <a class="dropdown-item" href="my-bookings.php"><i class="fa fa-calendar-check-o mr-2"></i>My Bookings</a>
                <a class="dropdown-item" href="my-tickets.php"><i class="fa fa-ticket mr-2"></i>My Tickets</a>
                <a class="dropdown-item" href="payment-history.php"><i class="fa fa-credit-card mr-2"></i>Payment History</a>
                <a class="dropdown-item" href="edit-profile.php"><i class="fa fa-user mr-2"></i>Edit Profile</a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item text-danger" href="logout.php"><i class="fa fa-sign-out mr-2"></i>Logout</a>
              </div>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <a href="login.php" class="nav-user-pill"><i class="fa fa-sign-in"></i> Login</a>
        <?php endif; ?>

        <a href="events.php" class="ticket">
          <img src="images/icon/ticket.png" alt="ticket">
          <span>Buy Ticket</span>
        </a>
      </div>
    </div>
  </div>
</nav>

<?php if ($useSpacer): ?>
  <div class="nav-spacer"></div>
<?php endif; ?>

<main class="app-page-main">
<?php if ($flash): ?>
  <div class="container mt-3">
    <div class="app-alert app-alert-<?= e($flash['type']) ?>" role="alert">
      <span><?= e($flash['message']) ?></span>
      <button type="button" class="alert-close" aria-label="Close">&times;</button>
    </div>
  </div>
<?php endif; ?>
