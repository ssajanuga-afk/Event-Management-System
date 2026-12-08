<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Us | Eventre';
$activeNav = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>About Us</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">About Us</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section about">
  <div class="container">
    <div class="row">
      <div class="col-lg-4 col-md-6 align-self-center mb-4 mb-md-0">
        <div class="image-block bg-about">
          <img class="img-fluid" src="images/gallery/gallery-one.jpg" alt="About Eventre">
        </div>
      </div>
      <div class="col-lg-8 col-md-6 align-self-center">
        <div class="content-block">
          <h2>About The <span class="alternate">Eventre</span></h2>
          <div class="description-one">
            <p>
              Eventre is a full-service event management and digital ticketing platform built for organizers and attendees across Sri Lanka.
            </p>
          </div>
          <div class="description-two">
            <p>From live music festivals in Colombo to technology conferences in Jaffna and executive summits in Kandy, we make discovering events, reserving seats, and checking in with E-Tickets effortless and secure.</p>
          </div>
          <ul class="list-inline">
            <li class="list-inline-item"><a href="events.php" class="btn btn-main-md">Explore Events</a></li>
            <li class="list-inline-item"><a href="contact.php" class="btn btn-transparent-md">Contact Us</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section bg-light">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Why Choose <span class="alternate">Eventre?</span></h3>
          <p>Built for reliable ticket reservations, transparent pricing, and fast digital check-in.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="app-card h-100 text-center">
          <div class="stat-card-icon mx-auto mb-3"><i class="fa fa-calendar-check-o"></i></div>
          <h4 style="color:var(--ev-navy);">Live Ticket Availability</h4>
          <p class="mb-0 text-muted">View real-time remaining seats and tier pricing across VIP, Standard, and General categories before booking.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="app-card h-100 text-center">
          <div class="stat-card-icon mx-auto mb-3"><i class="fa fa-qrcode"></i></div>
          <h4 style="color:var(--ev-navy);">Instant Digital E-Tickets</h4>
          <p class="mb-0 text-muted">Confirmed bookings generate printable E-Tickets with unique verification codes right inside your dashboard.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-12 mb-4">
        <div class="app-card h-100 text-center">
          <div class="stat-card-icon mx-auto mb-3"><i class="fa fa-shield"></i></div>
          <h4 style="color:var(--ev-navy);">Secure Account Portal</h4>
          <p class="mb-0 text-muted">Track every booking, review your payment history, and update your profile safely anytime.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
