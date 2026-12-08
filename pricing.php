<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Ticket Pricing | Eventre';
$activeNav = 'pricing';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Pricing Table</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">Pricing</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section pricing">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Ticket <span class="alternate">Packages</span></h3>
          <p>Transparent LKR pricing tiers across our concerts, summits, and workshops.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-lg-4 col-md-6">
        <div class="pricing-item">
          <div class="pricing-heading">
            <div class="title"><h6>General</h6></div>
            <div class="price"><h2>1,500<span>LKR</span></h2><p>/Person (Starting)</p></div>
          </div>
          <div class="pricing-body">
            <ul class="feature-list m-0 p-0">
              <li><p><span class="fa fa-check-circle available"></span>General Arena Entry</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Instant QR E-Ticket</p></li>
              <li><p><span class="fa fa-times-circle unavailable"></span>Priority Check-in</p></li>
              <li><p><span class="fa fa-times-circle unavailable"></span>VIP Lounge &amp; Refreshments</p></li>
            </ul>
          </div>
          <div class="pricing-footer text-center">
            <a href="events.php" class="btn btn-transparent-md">Buy a ticket</a>
          </div>
        </div>
      </div>

      <div class="col-lg-4 col-md-6">
        <div class="pricing-item featured">
          <div class="pricing-heading">
            <div class="title"><h6>Standard</h6></div>
            <div class="price"><h2>2,500<span>LKR</span></h2><p>/Person (Starting)</p></div>
          </div>
          <div class="pricing-body">
            <ul class="feature-list m-0 p-0">
              <li><p><span class="fa fa-check-circle available"></span>Reserved Main Seating</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Instant QR E-Ticket</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Priority Check-in Lane</p></li>
              <li><p><span class="fa fa-times-circle unavailable"></span>VIP Lounge &amp; Refreshments</p></li>
            </ul>
          </div>
          <div class="pricing-footer text-center">
            <a href="events.php" class="btn btn-main-md">Buy a ticket</a>
          </div>
        </div>
      </div>

      <div class="col-lg-4 col-md-6 m-auto">
        <div class="pricing-item">
          <div class="pricing-heading">
            <div class="title"><h6>VIP</h6></div>
            <div class="price"><h2>5,000<span>LKR</span></h2><p>/Person (Starting)</p></div>
          </div>
          <div class="pricing-body">
            <ul class="feature-list m-0 p-0">
              <li><p><span class="fa fa-check-circle available"></span>Front-Row Premium Seating</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Instant QR E-Ticket</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Fast-Track Entrance</p></li>
              <li><p><span class="fa fa-check-circle available"></span>VIP Lounge &amp; Refreshments</p></li>
            </ul>
          </div>
          <div class="pricing-footer text-center">
            <a href="events.php" class="btn btn-transparent-md">Buy a ticket</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
