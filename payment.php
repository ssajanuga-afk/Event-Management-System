<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

$user = require_user();
$pdo = db();
$settings = get_site_settings();

$bookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
if ($bookingId <= 0) {
    set_flash('error', 'No booking selected for payment.');
    redirect('my-bookings.php');
}

$stmt = $pdo->prepare(
    'SELECT b.*, e.title AS event_title, e.event_date, e.event_time, e.location, e.available_tickets, e.status AS event_status
     FROM bookings b
     JOIN events e ON e.id = b.event_id
     WHERE b.id = ? AND b.user_id = ? LIMIT 1'
);
$stmt->execute([$bookingId, (int)$user['id']]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Booking not found.');
    redirect('my-bookings.php');
}

// Check if payment already exists
$payStmt = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1');
$payStmt->execute([$bookingId]);
$existingPayment = $payStmt->fetch();

if ($existingPayment && $existingPayment['payment_status'] === 'paid') {
    redirect('booking-confirmation.php?booking_id=' . $bookingId);
}

$errors = [];
$selectedMethod = $_POST['payment_method'] ?? 'card';
$bankRefOld = $_POST['bank_ref'] ?? '';
$cardNameOld = $_POST['card_name'] ?? $user['full_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        $allowedMethods = ['card', 'bank', 'cash'];
        if (!in_array($selectedMethod, $allowedMethods, true)) {
            $errors['payment_method'] = 'Please choose a valid payment method.';
        }

        if ($selectedMethod === 'card') {
            [$okCardName, $errCardName] = validate_name($cardNameOld, 'Cardholder Name');
            if (!$okCardName) $errors['card_name'] = $errCardName;

            $rawCard = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
            if (!preg_match('/^\d{16}$/', $rawCard)) {
                $errors['card_number'] = 'Enter a valid 16-digit card number.';
            }

            $expiry = trim($_POST['expiry'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}$/', $expiry)) {
                $errors['expiry'] = 'Select a valid expiry month.';
            } elseif ($expiry < date('Y-m')) {
                $errors['expiry'] = 'Card expiry date has passed.';
            }

            $cvv = trim($_POST['cvv'] ?? '');
            if (!preg_match('/^\d{3,4}$/', $cvv)) {
                $errors['cvv'] = 'Enter a valid 3 or 4 digit CVV.';
            }
        } elseif ($selectedMethod === 'bank') {
            [$okRef, $errRef, $cleanRef] = validate_required_text($bankRefOld, 'Bank Transfer Reference', 4, 60);
            if (!$okRef) $errors['bank_ref'] = $errRef;
        }

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                // Lock event row & re-verify ticket stock before confirming
                $evLock = $pdo->prepare('SELECT available_tickets, status FROM events WHERE id = ? FOR UPDATE');
                $evLock->execute([(int)$booking['event_id']]);
                $evRow = $evLock->fetch();

                if (!$evRow || $evRow['status'] !== 'upcoming' || (int)$evRow['available_tickets'] < (int)$booking['quantity']) {
                    throw new RuntimeException('Sorry, enough tickets are no longer available for this event.');
                }

                $paymentCode = 'PAY-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                // NEVER store card number, CVV, or expiry! Only safe reference & method.
                if ($selectedMethod === 'card') {
                    $txRef = 'CARD-AUTH-' . strtoupper(bin2hex(random_bytes(4)));
                    $payStatus = 'paid';
                    $bookStatus = 'confirmed';
                    $paidAt = date('Y-m-d H:i:s');
                } elseif ($selectedMethod === 'bank') {
                    $txRef = $cleanRef;
                    $payStatus = 'pending';
                    $bookStatus = 'pending';
                    $paidAt = null;
                } else {
                    $txRef = 'DOOR-' . $booking['booking_code'];
                    $payStatus = 'pending';
                    $bookStatus = 'pending';
                    $paidAt = null;
                }

                // Update existing pending payment or insert new one
                if ($existingPayment) {
                    $upPay = $pdo->prepare(
                        'UPDATE payments
                         SET payment_method = ?, transaction_ref = ?, payment_status = ?, paid_at = ?
                         WHERE id = ?'
                    );
                    $upPay->execute([$selectedMethod, $txRef, $payStatus, $paidAt, (int)$existingPayment['id']]);
                } else {
                    $insPay = $pdo->prepare(
                        'INSERT INTO payments
                         (payment_code, booking_id, user_id, payment_method, transaction_ref, amount, payment_status, paid_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $insPay->execute([
                        $paymentCode,
                        $bookingId,
                        (int)$user['id'],
                        $selectedMethod,
                        $txRef,
                        $booking['total_amount'],
                        $payStatus,
                        $paidAt,
                    ]);
                }

                $upBook = $pdo->prepare('UPDATE bookings SET booking_status = ? WHERE id = ?');
                $upBook->execute([$bookStatus, $bookingId]);

                if ($payStatus === 'paid') {
                    // Deduct available tickets and issue E-Ticket immediately
                    $decEv = $pdo->prepare('UPDATE events SET available_tickets = available_tickets - ? WHERE id = ?');
                    $decEv->execute([(int)$booking['quantity'], (int)$booking['event_id']]);

                    $tktCheck = $pdo->prepare('SELECT id FROM tickets WHERE booking_id = ? LIMIT 1');
                    $tktCheck->execute([$bookingId]);
                    if (!$tktCheck->fetch()) {
                        $ticketCode = 'TKT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        $insTkt = $pdo->prepare(
                            'INSERT INTO tickets (ticket_code, booking_id, user_id, event_id, ticket_type, quantity, ticket_status)
                             VALUES (?, ?, ?, ?, ?, ?, "active")'
                        );
                        $insTkt->execute([
                            $ticketCode,
                            $bookingId,
                            (int)$user['id'],
                            (int)$booking['event_id'],
                            $booking['ticket_type'],
                            (int)$booking['quantity'],
                        ]);
                    }
                }

                $pdo->commit();
                redirect('booking-confirmation.php?booking_id=' . $bookingId);
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors['form'] = $e instanceof RuntimeException ? $e->getMessage() : 'Payment processing failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Secure Payment | Eventre';
$activeNav = 'events';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Payment</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item"><a href="events.php">Events</a></li>
          <li class="breadcrumb-item active">Payment</li>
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
          <h4 class="form-section-title">Select Payment Method</h4>

          <form method="POST" action="payment.php" id="paymentForm" data-validate="true" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">

            <?php if (($settings['enable_card'] ?? '1') === '1'): ?>
              <label class="payment-option-card <?= $selectedMethod === 'card' ? 'selected' : '' ?>">
                <input type="radio" name="payment_method" value="card" <?= $selectedMethod === 'card' ? 'checked' : '' ?>>
                <div>
                  <strong>Credit / Debit Card (Demo Gateway Simulation)</strong>
                  <div class="small text-muted">Simulated local test confirmation &amp; E-Ticket generation (no real card charged).</div>
                </div>
              </label>

              <div id="cardFields" class="border rounded p-3 mb-3 bg-light" style="<?= $selectedMethod === 'card' ? '' : 'display:none;' ?>">
                <div class="form-group-app">
                  <label for="cardName">Cardholder Name</label>
                  <input type="text" id="cardName" name="card_name"
                         class="form-control-app <?= isset($errors['card_name']) ? 'is-invalid' : '' ?>"
                         value="<?= e($cardNameOld) ?>" data-rule="name" required>
                  <?php if (isset($errors['card_name'])): ?><span class="field-error"><?= e($errors['card_name']) ?></span><?php endif; ?>
                </div>

                <div class="form-group-app">
                  <label for="cardNumber">Demo Card Number (16 digits)</label>
                  <input type="text" id="cardNumber" name="card_number" maxlength="19" inputmode="numeric"
                         class="form-control-app <?= isset($errors['card_number']) ? 'is-invalid' : '' ?>"
                         placeholder="4242 4242 4242 4242" data-rule="card" required>
                  <?php if (isset($errors['card_number'])): ?><span class="field-error"><?= e($errors['card_number']) ?></span><?php endif; ?>
                </div>

                <div class="row">
                  <div class="col-md-6 form-group-app mb-md-0">
                    <label for="expiry">Expiry Month</label>
                    <input type="month" id="expiry" name="expiry" min="<?= date('Y-m') ?>"
                           class="form-control-app <?= isset($errors['expiry']) ? 'is-invalid' : '' ?>"
                           data-rule="expiry" required>
                    <?php if (isset($errors['expiry'])): ?><span class="field-error"><?= e($errors['expiry']) ?></span><?php endif; ?>
                  </div>
                  <div class="col-md-6 form-group-app mb-0">
                    <label for="cvv">CVV</label>
                    <input type="password" id="cvv" name="cvv" maxlength="4" inputmode="numeric"
                           class="form-control-app <?= isset($errors['cvv']) ? 'is-invalid' : '' ?>"
                           placeholder="123" data-rule="cvv" required>
                    <?php if (isset($errors['cvv'])): ?><span class="field-error"><?= e($errors['cvv']) ?></span><?php endif; ?>
                  </div>
                </div>
                <p class="small text-muted mt-2 mb-0"><i class="fa fa-lock mr-1"></i> Demo simulation only: card numbers, expiry dates, and CVV are never stored in our database.</p>
              </div>
            <?php endif; ?>

            <?php if (($settings['enable_bank'] ?? '1') === '1'): ?>
              <label class="payment-option-card <?= $selectedMethod === 'bank' ? 'selected' : '' ?>">
                <input type="radio" name="payment_method" value="bank" <?= $selectedMethod === 'bank' ? 'checked' : '' ?>>
                <div>
                  <strong>Bank Transfer (Admin Verification)</strong>
                  <div class="small text-muted">Booking remains pending until transfer is verified by admin.</div>
                </div>
              </label>

              <div id="bankFields" class="border rounded p-3 mb-3 bg-light" style="<?= $selectedMethod === 'bank' ? '' : 'display:none;' ?>">
                <p class="small mb-1"><strong>Bank:</strong> <?= e($settings['bank_name'] ?? 'Commercial Bank of Ceylon') ?></p>
                <p class="small mb-1"><strong>Account Name:</strong> <?= e($settings['bank_account_name'] ?? 'Eventre Events') ?></p>
                <p class="small mb-1"><strong>Account No:</strong> <?= e($settings['bank_account_number'] ?? '1000456789') ?></p>
                <p class="small mb-3"><strong>Branch:</strong> <?= e($settings['bank_branch'] ?? 'Colombo Fort') ?></p>
                <div class="form-group-app mb-0">
                  <label for="bankRef">Transfer Reference / Slip Number</label>
                  <input type="text" id="bankRef" name="bank_ref"
                         class="form-control-app <?= isset($errors['bank_ref']) ? 'is-invalid' : '' ?>"
                         placeholder="e.g. TXN982341" value="<?= e($bankRefOld) ?>" data-rule="required" required>
                  <?php if (isset($errors['bank_ref'])): ?><span class="field-error"><?= e($errors['bank_ref']) ?></span><?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if (($settings['enable_cash'] ?? '1') === '1'): ?>
              <label class="payment-option-card <?= $selectedMethod === 'cash' ? 'selected' : '' ?>">
                <input type="radio" name="payment_method" value="cash" <?= $selectedMethod === 'cash' ? 'checked' : '' ?>>
                <div>
                  <strong>Pay at Event Entrance</strong>
                  <div class="small text-muted">Booking status stays pending until payment is collected at the venue.</div>
                </div>
              </label>
            <?php endif; ?>

            <button type="submit" class="btn-eventre w-100 mt-3">
              <i class="fa fa-check-circle"></i> Submit Payment
            </button>
          </form>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="app-card">
          <h4 class="form-section-title">Booking Summary</h4>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Booking ID</span>
            <strong><?= e($booking['booking_code']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Event</span>
            <strong><?= e($booking['event_title']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Event Date</span>
            <strong><?= date('d M Y', strtotime($booking['event_date'])) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Ticket Type</span>
            <strong><?= e($booking['ticket_type']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Quantity</span>
            <strong><?= (int)$booking['quantity'] ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Subtotal</span>
            <strong><?= format_lkr($booking['subtotal']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Booking Fee</span>
            <strong><?= format_lkr($booking['booking_fee']) ?></strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between align-items-center">
            <strong style="font-size:18px;color:var(--ev-navy);">Total Payable</strong>
            <strong style="font-size:20px;color:var(--ev-primary);"><?= format_lkr($booking['total_amount']) ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = '<script>
(function () {
  var radios = document.querySelectorAll("input[name=\'payment_method\']");
  var cardBox = document.getElementById("cardFields");
  var bankBox = document.getElementById("bankFields");
  var cardNum = document.getElementById("cardNumber");

  function syncMethod() {
    var sel = document.querySelector("input[name=\'payment_method\']:checked").value;
    document.querySelectorAll(".payment-option-card").forEach(function (lbl) {
      var r = lbl.querySelector("input[type=\'radio\']");
      lbl.classList.toggle("selected", r && r.checked);
    });
    if (cardBox) cardBox.style.display = sel === "card" ? "block" : "none";
    if (bankBox) bankBox.style.display = sel === "bank" ? "block" : "none";
  }

  radios.forEach(function (r) { r.addEventListener("change", syncMethod); });
  if (cardNum) {
    cardNum.addEventListener("input", function () {
      var d = this.value.replace(/\D/g, "").slice(0, 16);
      this.value = d.replace(/(.{4})/g, "$1 ").trim();
    });
  }
  syncMethod();
})();
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
