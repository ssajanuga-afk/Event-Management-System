<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

$user = require_user();
$pdo = db();
$settings = get_site_settings();
$bookingFee = (float)($settings['booking_fee'] ?? 200);

$eventId = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);
if ($eventId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
} else {
    $event = $pdo->query('SELECT * FROM events WHERE status = "upcoming" AND available_tickets > 0 ORDER BY event_date ASC LIMIT 1')->fetch();
}

if (!$event || $event['status'] !== 'upcoming' || (int)$event['available_tickets'] < 1) {
    set_flash('error', 'This event is not currently open for ticket bookings.');
    redirect('events.php');
}

$maxQty = min(10, (int)$event['available_tickets']);
$errors = [];
$old = [
    'attendee_name' => $user['full_name'],
    'attendee_email' => $user['email'],
    'attendee_phone' => $user['phone'],
    'country' => $user['country'] ?: 'Sri Lanka',
    'address' => $user['address'] ?: '',
    'ticket_type' => 'Standard',
    'quantity' => '1',
    'terms' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['attendee_name'] = $_POST['attendee_name'] ?? '';
    $old['attendee_email'] = $_POST['attendee_email'] ?? '';
    $old['attendee_phone'] = $_POST['attendee_phone'] ?? '';
    $old['country'] = $_POST['country'] ?? '';
    $old['address'] = $_POST['address'] ?? '';
    $old['ticket_type'] = $_POST['ticket_type'] ?? 'Standard';
    $old['quantity'] = $_POST['quantity'] ?? '1';
    $old['terms'] = $_POST['terms'] ?? '';

    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please refresh and try again.';
    } else {
        [$okName, $errName, $cleanName] = validate_name($old['attendee_name'], 'Full Name');
        [$okEmail, $errEmail, $cleanEmail] = validate_email_address($old['attendee_email'], 'Email Address');
        [$okPhone, $errPhone, $cleanPhone] = validate_phone($old['attendee_phone'], 'Phone Number');
        [$okCountry, $errCountry, $cleanCountry] = validate_required_text($old['country'], 'Country', 2, 80);
        [$okAddr, $errAddr, $cleanAddr] = validate_required_text($old['address'], 'Address', 4, 255);

        if (!$okName) $errors['attendee_name'] = $errName;
        if (!$okEmail) $errors['attendee_email'] = $errEmail;
        if (!$okPhone) $errors['attendee_phone'] = $errPhone;
        if (!$okCountry) $errors['country'] = $errCountry;
        if (!$okAddr) $errors['address'] = $errAddr;

        $allowedTiers = ['VIP', 'Standard', 'General'];
        if (!in_array($old['ticket_type'], $allowedTiers, true)) {
            $errors['ticket_type'] = 'Please select a valid ticket type.';
        }

        $qty = filter_var($old['quantity'], FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 1 || $qty > $maxQty) {
            $errors['quantity'] = "Please choose between 1 and {$maxQty} tickets.";
        }

        if (empty($old['terms'])) {
            $errors['terms'] = 'You must agree to the booking terms and conditions.';
        }

        if (!$errors) {
            $unitPrice = match ($old['ticket_type']) {
                'VIP' => (float)$event['vip_price'],
                'Standard' => (float)$event['standard_price'],
                default => (float)$event['general_price'],
            };
            $subtotal = $unitPrice * $qty;
            $totalAmount = $subtotal + $bookingFee;
            $bookingCode = 'EVT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $ins = $pdo->prepare(
                'INSERT INTO bookings
                 (booking_code, user_id, event_id, attendee_name, attendee_email, attendee_phone,
                  country, address, ticket_type, unit_price, quantity, subtotal, booking_fee, total_amount, booking_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
            );
            $ins->execute([
                $bookingCode,
                (int)$user['id'],
                (int)$event['id'],
                $cleanName,
                $cleanEmail,
                $cleanPhone,
                $cleanCountry,
                $cleanAddr,
                $old['ticket_type'],
                $unitPrice,
                $qty,
                $subtotal,
                $bookingFee,
                $totalAmount,
            ]);

            $bookingId = (int)$pdo->lastInsertId();
            redirect('payment.php?booking_id=' . $bookingId);
        }
    }
}

$pageTitle = 'Checkout | Eventre';
$activeNav = 'events';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Checkout</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item"><a href="event-details.php?id=<?= (int)$event['id'] ?>"><?= e($event['title']) ?></a></li>
          <li class="breadcrumb-item active">Checkout</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!empty($errors['form'])): ?>
      <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <div class="row">
      <div class="col-lg-7 mb-4">
        <div class="app-card">
          <h4 class="form-section-title">Attendee &amp; Ticket Details</h4>

          <form method="POST" action="checkout.php" id="checkoutForm" data-validate="true" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">

            <div class="row">
              <div class="col-md-6 form-group-app">
                <label for="attendeeName">Full Name</label>
                <input type="text" id="attendeeName" name="attendee_name"
                       class="form-control-app <?= isset($errors['attendee_name']) ? 'is-invalid' : '' ?>"
                       value="<?= e($old['attendee_name']) ?>" data-rule="name" required>
                <?php if (isset($errors['attendee_name'])): ?><span class="field-error"><?= e($errors['attendee_name']) ?></span><?php endif; ?>
              </div>

              <div class="col-md-6 form-group-app">
                <label for="attendeeEmail">Email Address</label>
                <input type="email" id="attendeeEmail" name="attendee_email"
                       class="form-control-app <?= isset($errors['attendee_email']) ? 'is-invalid' : '' ?>"
                       value="<?= e($old['attendee_email']) ?>" data-rule="email" required>
                <?php if (isset($errors['attendee_email'])): ?><span class="field-error"><?= e($errors['attendee_email']) ?></span><?php endif; ?>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 form-group-app">
                <label for="attendeePhone">Phone Number (Sri Lanka)</label>
                <input type="tel" id="attendeePhone" name="attendee_phone" maxlength="11"
                       class="form-control-app <?= isset($errors['attendee_phone']) ? 'is-invalid' : '' ?>"
                       placeholder="0771234567 or 94771234567" value="<?= e($old['attendee_phone']) ?>" data-rule="phone" required>
                <?php if (isset($errors['attendee_phone'])): ?><span class="field-error"><?= e($errors['attendee_phone']) ?></span><?php endif; ?>
              </div>

              <div class="col-md-6 form-group-app">
                <label for="country">Country</label>
                <select id="country" name="country" class="form-control-app <?= isset($errors['country']) ? 'is-invalid' : '' ?>" data-rule="required" required>
                  <option value="">Select Country</option>
                  <?php foreach (['Sri Lanka', 'India', 'United Kingdom', 'United States', 'Australia', 'Other'] as $c): ?>
                    <option value="<?= e($c) ?>" <?= $old['country'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['country'])): ?><span class="field-error"><?= e($errors['country']) ?></span><?php endif; ?>
              </div>
            </div>

            <div class="form-group-app">
              <label for="address">Address</label>
              <textarea id="address" name="address" rows="2"
                        class="form-control-app <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                        placeholder="Enter your billing/street address" data-rule="required" required><?= e($old['address']) ?></textarea>
              <?php if (isset($errors['address'])): ?><span class="field-error"><?= e($errors['address']) ?></span><?php endif; ?>
            </div>

            <h4 class="form-section-title mt-4">Ticket Selection</h4>

            <div class="row">
              <div class="col-md-6 form-group-app">
                <label for="ticketType">Ticket Type</label>
                <select id="ticketType" name="ticket_type" class="form-control-app">
                  <option value="VIP" <?= $old['ticket_type'] === 'VIP' ? 'selected' : '' ?>>VIP - <?= format_lkr($event['vip_price']) ?></option>
                  <option value="Standard" <?= $old['ticket_type'] === 'Standard' ? 'selected' : '' ?>>Standard - <?= format_lkr($event['standard_price']) ?></option>
                  <option value="General" <?= $old['ticket_type'] === 'General' ? 'selected' : '' ?>>General - <?= format_lkr($event['general_price']) ?></option>
                </select>
              </div>

              <div class="col-md-6 form-group-app">
                <label for="quantity">Quantity (Max <?= $maxQty ?>)</label>
                <input type="number" id="quantity" name="quantity" min="1" max="<?= $maxQty ?>"
                       class="form-control-app <?= isset($errors['quantity']) ? 'is-invalid' : '' ?>"
                       value="<?= e($old['quantity']) ?>" data-rule="number" required>
                <?php if (isset($errors['quantity'])): ?><span class="field-error"><?= e($errors['quantity']) ?></span><?php endif; ?>
              </div>
            </div>

            <div class="form-group-app">
              <label class="d-flex align-items-start gap-2" style="font-weight:400;cursor:pointer;">
                <input type="checkbox" id="terms" name="terms" value="1" class="mt-1 mr-2"
                       <?= !empty($old['terms']) ? 'checked' : '' ?> data-rule="required" required>
                <span>I confirm the attendee details are accurate and agree to Eventre booking policies.</span>
              </label>
              <?php if (isset($errors['terms'])): ?><span class="field-error"><?= e($errors['terms']) ?></span><?php endif; ?>
            </div>

            <button type="submit" class="btn-eventre w-100">
              Continue to Payment <i class="fa fa-arrow-right"></i>
            </button>
          </form>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="app-card">
          <h4 class="form-section-title">Order Summary</h4>
          <div class="d-flex gap-3 align-items-center mb-3">
            <img src="<?= e($event['image_path']) ?>" alt="<?= e($event['title']) ?>"
                 class="rounded mr-3" style="width:96px;height:78px;object-fit:cover;">
            <div>
              <h5 class="mb-1" style="color:var(--ev-navy);"><?= e($event['title']) ?></h5>
              <p class="small text-muted mb-1"><i class="fa fa-calendar mr-1"></i> <?= date('d M Y', strtotime($event['event_date'])) ?> at <?= date('g:i A', strtotime($event['event_time'])) ?></p>
              <p class="small text-muted mb-0"><i class="fa fa-map-marker mr-1"></i> <?= e($event['location']) ?></p>
            </div>
          </div>

          <hr>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Ticket Tier</span>
            <strong id="summaryType"><?= e($old['ticket_type']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Unit Price</span>
            <strong id="ticketPrice">LKR 0.00</strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Quantity</span>
            <strong id="summaryQuantity"><?= e($old['quantity']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Subtotal</span>
            <strong id="subtotal">LKR 0.00</strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Booking Fee</span>
            <strong><?= format_lkr($bookingFee) ?></strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between align-items-center">
            <strong style="font-size:18px;color:var(--ev-navy);">Total Amount</strong>
            <strong id="totalAmount" style="font-size:20px;color:var(--ev-primary);">LKR 0.00</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = '<script>
(function () {
  var prices = {
    VIP: ' . json_encode((float)$event['vip_price']) . ',
    Standard: ' . json_encode((float)$event['standard_price']) . ',
    General: ' . json_encode((float)$event['general_price']) . '
  };
  var fee = ' . json_encode($bookingFee) . ';
  var maxQty = ' . json_encode($maxQty) . ';
  var typeEl = document.getElementById("ticketType");
  var qtyEl = document.getElementById("quantity");

  function fmt(n) {
    return "LKR " + Number(n).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function update() {
    var tier = typeEl.value;
    var unit = prices[tier] || 0;
    var q = parseInt(qtyEl.value, 10);
    if (isNaN(q) || q < 1) q = 1;
    if (q > maxQty) q = maxQty;
    var sub = unit * q;
    document.getElementById("summaryType").textContent = tier;
    document.getElementById("ticketPrice").textContent = fmt(unit);
    document.getElementById("summaryQuantity").textContent = q;
    document.getElementById("subtotal").textContent = fmt(sub);
    document.getElementById("totalAmount").textContent = fmt(sub + fee);
  }

  typeEl.addEventListener("change", update);
  qtyEl.addEventListener("input", update);
  update();
})();
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
