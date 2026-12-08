<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Frequently Asked Questions | Eventre';
$activeNav = 'faq';
require_once __DIR__ . '/includes/header.php';

$leftFaqs = [
    ['How do I book event tickets on Eventre?', 'Browse upcoming events on the Events page, open the event details, click Book Tickets Now, choose your ticket tier and quantity, and complete checkout and payment.'],
    ['What payment methods are supported?', 'You can pay using Credit/Debit Card (instant confirmation), Bank Transfer, or Pay at Event Entrance depending on the event settings.'],
    ['Do I receive a digital E-Ticket immediately?', 'Yes. Once your booking and payment are confirmed, your E-Ticket with a unique ticket code and QR code is available in My Tickets and can be printed or saved as PDF.'],
    ['Can I book multiple tickets in one order?', 'Yes, you can reserve up to 10 tickets per booking (subject to remaining ticket availability for that event).'],
];

$rightFaqs = [
    ['Are my card details stored on Eventre?', 'No. Eventre never stores credit/debit card numbers, CVV codes, or expiry dates in our database. Only a safe payment reference and status are recorded.'],
    ['How do I view or print my past bookings?', 'Log in to your account and open the Dashboard, My Bookings, My Tickets, or Payment History pages from the user menu.'],
    ['What if I forget my account password?', 'Use the Forgot Password link on the Login page to request a password reset for your registered email address.'],
    ['How can I contact Eventre for group or partner inquiries?', 'Visit our Contact page and submit the inquiry form, or reach our Colombo support desk at +94 11 234 5678.'],
];
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Frequently Asked Questions</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">FAQ</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section faq">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Our <span class="alternate">FAQ</span></h3>
          <p>Answers to common questions about booking tickets, payments, and digital passes.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-6">
        <div class="accordion-block">
          <div id="accordionLeft">
            <?php foreach ($leftFaqs as $i => $faq): ?>
              <div class="card">
                <div class="card-header" id="headingLeft<?= $i ?>">
                  <h5 class="mb-0">
                    <a data-toggle="collapse" href="#collapseLeft<?= $i ?>">
                      <span class="fa fa-plus-circle"></span><?= e($faq[0]) ?>
                    </a>
                  </h5>
                </div>
                <div id="collapseLeft<?= $i ?>" class="collapse <?= $i === 0 ? 'show' : '' ?>" data-parent="#accordionLeft">
                  <div class="card-body"><?= e($faq[1]) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="accordion-block">
          <div id="accordionRight">
            <?php foreach ($rightFaqs as $i => $faq): ?>
              <div class="card">
                <div class="card-header" id="headingRight<?= $i ?>">
                  <h5 class="mb-0">
                    <a data-toggle="collapse" href="#collapseRight<?= $i ?>">
                      <span class="fa fa-plus-circle"></span><?= e($faq[0]) ?>
                    </a>
                  </h5>
                </div>
                <div id="collapseRight<?= $i ?>" class="collapse <?= $i === 0 ? 'show' : '' ?>" data-parent="#accordionRight">
                  <div class="card-body"><?= e($faq[1]) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
