<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = $_POST['name'] ?? '';
    $old['email'] = $_POST['email'] ?? '';
    $old['phone'] = $_POST['phone'] ?? '';
    $old['message'] = $_POST['message'] ?? '';

    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please refresh and try again.';
    } else {
        [$okName, $errName, $cleanName] = validate_name($old['name'], 'Name');
        [$okEmail, $errEmail, $cleanEmail] = validate_email_address($old['email'], 'Email');
        [$okPhone, $errPhone, $cleanPhone] = validate_phone($old['phone'], 'Phone Number');
        [$okMsg, $errMsg, $cleanMsg] = validate_required_text($old['message'], 'Message', 10, 2000);

        if (!$okName) $errors['name'] = $errName;
        if (!$okEmail) $errors['email'] = $errEmail;
        if (!$okPhone) $errors['phone'] = $errPhone;
        if (!$okMsg) $errors['message'] = $errMsg;

        if (!$errors) {
            $stmt = db()->prepare(
                'INSERT INTO contact_messages (name, email, phone, message) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$cleanName, $cleanEmail, $cleanPhone, $cleanMsg]);
            set_flash('success', 'Thank you! Your message has been sent. Our team will respond shortly.');
            redirect('contact.php');
        }
    }
}

$settings = get_site_settings();
$pageTitle = 'Contact Us | Eventre';
$activeNav = 'contact';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Contact Us</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">Contact Us</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section contact-form">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Get in <span class="alternate">Touch</span></h3>
          <p>Have questions about tickets, group bookings, or hosting an event? Send us a message.</p>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-8 mb-4">
        <div class="app-card">
          <?php if (!empty($errors['form'])): ?>
            <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
          <?php endif; ?>

          <form method="POST" action="contact.php" data-validate="true" novalidate>
            <?= csrf_field() ?>
            <div class="row">
              <div class="col-md-6 form-group-app">
                <label for="contactName">Full Name</label>
                <input type="text" id="contactName" name="name"
                       class="form-control-app <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                       placeholder="Letters and spaces only"
                       value="<?= e($old['name']) ?>" data-rule="name" required>
                <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
              </div>

              <div class="col-md-6 form-group-app">
                <label for="contactEmail">Email Address</label>
                <input type="email" id="contactEmail" name="email"
                       class="form-control-app <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       placeholder="you@example.com"
                       value="<?= e($old['email']) ?>" data-rule="email" required>
                <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
              </div>

              <div class="col-md-12 form-group-app">
                <label for="contactPhone">Phone Number (Sri Lanka)</label>
                <input type="tel" id="contactPhone" name="phone"
                       class="form-control-app <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                       placeholder="0771234567 or 94771234567" maxlength="11"
                       value="<?= e($old['phone']) ?>" data-rule="phone" required>
                <span class="field-hint">Numbers only: 07XXXXXXXX (10 digits) or 947XXXXXXXX (11 digits).</span>
                <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
              </div>

              <div class="col-md-12 form-group-app">
                <label for="contactMessage">Message</label>
                <textarea id="contactMessage" name="message" rows="6"
                          class="form-control-app <?= isset($errors['message']) ? 'is-invalid' : '' ?>"
                          placeholder="Write your inquiry (at least 10 characters)..."
                          data-rule="required" minlength="10" required><?= e($old['message']) ?></textarea>
                <?php if (isset($errors['message'])): ?><span class="field-error"><?= e($errors['message']) ?></span><?php endif; ?>
              </div>

              <div class="col-12">
                <button type="submit" class="btn-eventre">
                  <i class="fa fa-paper-plane"></i> Send Message
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="app-card">
          <h4 class="form-section-title">Office Information</h4>
          <ul class="event-meta-list">
            <li><i class="fa fa-home"></i> <span><?= e($settings['contact_address'] ?? 'Colombo 07, Sri Lanka') ?></span></li>
            <li><i class="fa fa-phone"></i> <span><?= e($settings['contact_phone'] ?? '0112345678') ?></span></li>
            <li><i class="fa fa-envelope"></i> <span><?= e($settings['contact_email'] ?? 'info@eventre.lk') ?></span></li>
            <li><i class="fa fa-clock-o"></i> <span>Mon - Sat: 9:00 AM - 6:00 PM</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
