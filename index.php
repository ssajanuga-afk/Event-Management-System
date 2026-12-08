<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$featuredEvents = $pdo->query(
    'SELECT e.*, c.name AS category_name
     FROM events e
     JOIN categories c ON c.id = e.category_id
     WHERE e.status = "upcoming"
     ORDER BY e.is_featured DESC, e.event_date ASC
     LIMIT 3'
)->fetchAll();

$heroEvent = $featuredEvents[0] ?? null;

$pageTitle = 'Eventre | Event Management & Ticket Booking';
$activeNav = 'home';
$useSpacer = false;
require_once __DIR__ . '/includes/header.php';
?>

<!--============================
=            Banner            =
=============================-->
<section class="banner bg-banner-one overlay">
  <div class="container">
    <div class="row">
      <div class="col-lg-12">
        <div class="block">
          <div class="timer"></div>
          <h1><?= $heroEvent ? e(explode(' ', $heroEvent['title'])[0]) : 'Music' ?></h1>
          <h2><?= $heroEvent ? e($heroEvent['title']) : 'Festival 2027' ?></h2>
          <h6>
            <?= $heroEvent ? date('d F Y', strtotime($heroEvent['event_date'])) . ' &bull; ' . e($heroEvent['location']) : '20 January 2027 &bull; Colombo, Sri Lanka' ?>
          </h6>
          <a href="<?= $heroEvent ? 'event-details.php?id=' . (int)$heroEvent['id'] : 'events.php' ?>" class="btn btn-white-md">get ticket now</a>
        </div>
      </div>
    </div>
  </div>
</section>
<!--====  End of Banner  ====-->

<!--===========================
=            About            =
============================-->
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
              Eventre is Sri Lanka's modern event discovery, booking, and digital ticketing platform connecting attendees with unforgettable concerts, technology summits, business conferences, and creative workshops.
            </p>
          </div>
          <div class="description-two">
            <p>Browse live ticket availability, reserve VIP, Standard, or General passes in seconds, manage your bookings from a personal dashboard, and check in smoothly with printable E-Tickets.</p>
          </div>
          <ul class="list-inline">
            <li class="list-inline-item">
              <a href="events.php" class="btn btn-main-md">Buy ticket</a>
            </li>
            <li class="list-inline-item">
              <a href="about-us.php" class="btn btn-transparent-md">Read more</a>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
<!--====  End of About  ====-->

<!--=====================================
=            Upcoming Events            =
======================================-->
<section class="section bg-light">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Upcoming <span class="alternate">Events</span></h3>
          <p>Explore our featured upcoming events and reserve your seats before tickets sell out.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <?php if ($featuredEvents): ?>
        <?php foreach ($featuredEvents as $ev): ?>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="event-card">
              <div class="event-card-media">
                <img src="<?= e($ev['image_path']) ?>" alt="<?= e($ev['title']) ?>">
                <span class="event-category-badge"><?= e($ev['category_name']) ?></span>
                <span class="event-price-badge">From LKR <?= number_format((float)$ev['general_price'], 0) ?></span>
              </div>
              <div class="event-card-body">
                <h4><?= e($ev['title']) ?></h4>
                <ul class="event-meta-list">
                  <li><i class="fa fa-calendar"></i> <?= date('d M Y', strtotime($ev['event_date'])) ?> at <?= date('g:i A', strtotime($ev['event_time'])) ?></li>
                  <li><i class="fa fa-map-marker"></i> <?= e($ev['location']) ?></li>
                  <li><i class="fa fa-ticket"></i> <?= (int)$ev['available_tickets'] ?> tickets available</li>
                </ul>
                <div class="event-card-footer">
                  <a href="event-details.php?id=<?= (int)$ev['id'] ?>" class="btn-eventre btn-sm-app w-100">
                    View Details &amp; Book <i class="fa fa-arrow-right"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12">
          <div class="empty-state">
            <i class="fa fa-calendar-o"></i>
            <h4>No Upcoming Events Yet</h4>
            <p>Check back soon for new concerts, conferences, and workshops.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <div class="text-center mt-3">
      <a href="events.php" class="btn btn-main-md">View All Events</a>
    </div>
  </div>
</section>
<!--====  End of Upcoming Events  ====-->

<!--==============================
=            Schedule            =
===============================-->
<section class="section schedule">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Event <span class="alternate">Schedule</span></h3>
          <p>Preview our flagship 2027 event calendar and session highlights.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-12">
        <div class="schedule-tab">
          <ul class="nav nav-pills text-center">
            <li class="nav-item">
              <a class="nav-link active" href="#nov20" data-toggle="pill">
                Colombo <span>20 January 2027</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#nov21" data-toggle="pill">
                Jaffna <span>15 February 2027</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#nov22" data-toggle="pill">
                Kandy <span>10 March 2027</span>
              </a>
            </li>
          </ul>
        </div>
        <div class="schedule-contents bg-schedule">
          <div class="tab-content" id="pills-tabContent">
            <div class="tab-pane fade show active schedule-item" id="nov20">
              <ul class="m-0 p-0">
                <li class="headings">
                  <div class="time">Time</div>
                  <div class="speaker">Category</div>
                  <div class="subject">Program</div>
                  <div class="venue">Venue</div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">6:00 PM</span></div>
                    <div class="speaker"><span class="name">Music &amp; Concerts</span></div>
                    <div class="subject">Opening Night &amp; Acoustic Showcase</div>
                    <div class="venue">Galle Face Stage A</div>
                  </div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">8:00 PM</span></div>
                    <div class="speaker"><span class="name">Main Stage</span></div>
                    <div class="subject">Music Festival 2027 Headliner</div>
                    <div class="venue">Galle Face Green</div>
                  </div>
                </li>
              </ul>
            </div>
            <div class="tab-pane fade schedule-item" id="nov21">
              <ul class="m-0 p-0">
                <li class="headings">
                  <div class="time">Time</div>
                  <div class="speaker">Category</div>
                  <div class="subject">Program</div>
                  <div class="venue">Venue</div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">9:30 AM</span></div>
                    <div class="speaker"><span class="name">Technology &amp; AI</span></div>
                    <div class="subject">Applied AI &amp; Cloud Scaling Summit</div>
                    <div class="venue">Jaffna Cultural Hall</div>
                  </div>
                </li>
              </ul>
            </div>
            <div class="tab-pane fade schedule-item" id="nov22">
              <ul class="m-0 p-0">
                <li class="headings">
                  <div class="time">Time</div>
                  <div class="speaker">Category</div>
                  <div class="subject">Program</div>
                  <div class="venue">Venue</div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">9:00 AM</span></div>
                    <div class="speaker"><span class="name">Business</span></div>
                    <div class="subject">Digital Commerce &amp; Leadership Summit</div>
                    <div class="venue">Earl's Regency, Kandy</div>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>
        <div class="text-center mt-4">
          <a href="schedule.php" class="btn btn-transparent-md">Full Schedule</a>
        </div>
      </div>
    </div>
  </div>
</section>
<!--====  End of Schedule  ====-->

<!--==================================
=            Registration CTA        =
===================================-->
<section class="registration">
  <div class="container-fluid p-0">
    <div class="row no-gutters">
      <div class="col-lg-6 col-md-12 p-0">
        <div class="service-block bg-service overlay-primary text-center">
          <div class="row no-gutters">
            <div class="col-6">
              <div class="service-item">
                <i class="fa fa-calendar-check-o"></i>
                <h5>Curated Events</h5>
              </div>
            </div>
            <div class="col-6">
              <div class="service-item">
                <i class="fa fa-flag"></i>
                <h5>1,000+ Seats</h5>
              </div>
            </div>
            <div class="col-6">
              <div class="service-item">
                <i class="fa fa-ticket"></i>
                <h5>Instant E-Tickets</h5>
              </div>
            </div>
            <div class="col-6">
              <div class="service-item">
                <i class="fa fa-shield"></i>
                <h5>Secure Bookings</h5>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6 col-md-12 p-0">
        <div class="registration-block bg-registration overlay-dark">
          <div class="block">
            <div class="title text-left">
              <h3>Create Your <span class="alternate">Eventre</span> Account</h3>
              <p>Sign up in under a minute to book tickets and track all your passes in one place.</p>
            </div>
            <div class="row">
              <div class="col-md-12 mb-3">
                <p class="text-light">Enjoy live ticket availability, instant booking summaries, printable QR E-Tickets, and complete payment history.</p>
              </div>
              <div class="col-12">
                <a href="signup.php" class="btn btn-white-md mr-2 mb-2">Register Now</a>
                <a href="events.php" class="btn btn-main-md mb-2">Browse Events</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<!--====  End of Registration  ====-->

<!--===================================
=            Pricing Table            =
====================================-->
<section class="section pricing">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Get <span class="alternate">ticket</span></h3>
          <p>Flexible pass tiers designed for every attendee experience.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
        <div class="pricing-item">
          <div class="pricing-heading">
            <div class="title"><h6>General</h6></div>
            <div class="price"><h2>1,500<span>LKR</span></h2><p>/Person</p></div>
          </div>
          <div class="pricing-body">
            <ul class="feature-list m-0 p-0">
              <li><p><span class="fa fa-check-circle available"></span>General Arena Entry</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Digital QR E-Ticket</p></li>
              <li><p><span class="fa fa-times-circle unavailable"></span>Priority Check-in</p></li>
              <li><p><span class="fa fa-times-circle unavailable"></span>VIP Lounge Access</p></li>
            </ul>
          </div>
          <div class="pricing-footer text-center">
            <a href="events.php" class="btn btn-transparent-md">Buy a ticket</a>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
        <div class="pricing-item featured">
          <div class="pricing-heading">
            <div class="title"><h6>Standard</h6></div>
            <div class="price"><h2>2,500<span>LKR</span></h2><p>/Person</p></div>
          </div>
          <div class="pricing-body">
            <ul class="feature-list m-0 p-0">
              <li><p><span class="fa fa-check-circle available"></span>Reserved Seating Area</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Digital QR E-Ticket</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Priority Check-in Lane</p></li>
              <li><p><span class="fa fa-times-circle unavailable"></span>VIP Lounge Access</p></li>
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
            <div class="price"><h2>5,000<span>LKR</span></h2><p>/Person</p></div>
          </div>
          <div class="pricing-body">
            <ul class="feature-list m-0 p-0">
              <li><p><span class="fa fa-check-circle available"></span>Front-Row Premium Seating</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Digital QR E-Ticket</p></li>
              <li><p><span class="fa fa-check-circle available"></span>Fast-Track Entry</p></li>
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
<!--====  End of Pricing Table  ====-->

<!--===========================================
=            Call to Action Ticket            =
============================================-->
<section class="cta-ticket bg-ticket overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-md-8">
        <div class="content-block">
          <h2>Get Ticket <span class="alternate">Now!</span></h2>
          <p>Limited seats available across Colombo, Kandy, and Jaffna events. Reserve your tickets today.</p>
          <a href="events.php" class="btn btn-main-md">Buy ticket</a>
        </div>
      </div>
    </div>
  </div>
</section>
<!--====  End of Call to Action Ticket  ====-->

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>

<!--================================
=            Venue Info            =
=================================-->
<section class="py-5" style="background: var(--ev-white); border-top: 1px solid var(--ev-border);">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-7 mb-3 mb-md-0">
        <h3 class="mb-2" style="color: var(--ev-navy);">Eventre Main Venue &amp; Box Office</h3>
        <p class="text-muted mb-0">Visit our Colombo headquarters for corporate group bookings, event partner inquiries, and customer support.</p>
      </div>
      <div class="col-md-5">
        <div class="app-card mb-0">
          <h4 class="mb-3" style="color: var(--ev-navy);">BMICH Convention Precinct</h4>
          <ul class="event-meta-list mb-3">
            <li><i class="fa fa-home"></i> Bauddhaloka Mawatha, Colombo 07, Sri Lanka</li>
            <li><i class="fa fa-phone"></i> 0112345678</li>
          </ul>
          <a href="contact.php" class="btn-eventre btn-sm-app">Contact Venue Desk</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
