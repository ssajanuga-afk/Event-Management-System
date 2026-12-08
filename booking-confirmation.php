<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_user();
$pdo = db();

$bookingId = (int)($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
    redirect('my-bookings.php');
}

$stmt = $pdo->prepare(
    'SELECT b.*, e.title AS event_title, e.event_date, e.event_time, e.location,
            p.payment_code, p.payment_method, p.payment_status, p.transaction_ref, p.paid_at,
            t.ticket_code
     FROM bookings b
     JOIN events e ON e.id = b.event_id
     LEFT JOIN payments p ON p.booking_id = b.id
     LEFT JOIN tickets t ON t.booking_id = b.id
     WHERE b.id = ? AND b.user_id = ?
     ORDER BY p.id DESC LIMIT 1'
);
$stmt->execute([$bookingId, (int)$user['id']]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('error', 'Booking record not found.');
    redirect('my-bookings.php');
}

$isPaid = ($row['payment_status'] ?? '') === 'paid' && $row['booking_status'] === 'confirmed';

$pageTitle = $isPaid ? 'Booking Confirmed | Eventre' : 'Booking Reserved | Eventre';
$activeNav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="app-card text-center">
          <?php if ($isPaid): ?>
            <div class="mb-3">
              <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                    style="width:76px;height:76px;background:var(--ev-success-bg);color:var(--ev-success);font-size:36px;">
                <i class="fa fa-check"></i>
              </span>
            </div>
            <h2 style="color:var(--ev-success);">Booking Confirmed!</h2>
            <p class="text-muted mb-3">Your booking is confirmed and your E-Ticket has been issued.</p>
            <?php if (($row['payment_method'] ?? '') === 'card'): ?>
              <div class="app-alert app-alert-info text-left">
                <span><strong>Demo Payment Mode:</strong> Recorded via local test simulation (no live payment gateway was charged, and no card details were stored).</span>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="mb-3">
              <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                    style="width:76px;height:76px;background:var(--ev-warning-bg);color:var(--ev-warning);font-size:36px;">
                <i class="fa fa-clock-o"></i>
              </span>
            </div>
            <h2 style="color:var(--ev-warning);">Booking Reserved — Payment Pending</h2>
            <p class="text-muted mb-4">
              Your reservation has been recorded. Your booking and E-Ticket will be confirmed once payment is verified or completed.
            </p>
          <?php endif; ?>

          <div class="border rounded p-4 text-left bg-light mb-4">
            <h5 class="mb-3" style="color:var(--ev-navy);">Booking Summary</h5>
            <div class="d-flex justify-content-between py-2 border-bottom">
              <span class="text-muted">Booking Reference</span>
              <strong><?= e($row['booking_code']) ?></strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
              <span class="text-muted">Event</span>
              <strong><?= e($row['event_title']) ?></strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
              <span class="text-muted">Date &amp; Venue</span>
              <strong><?= date('d M Y', strtotime($row['event_date'])) ?> &bull; <?= e($row['location']) ?></strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
              <span class="text-muted">Ticket Type &amp; Qty</span>
              <strong><?= e($row['ticket_type']) ?> &times; <?= (int)$row['quantity'] ?></strong>
            </div>
            <?php if (!empty($row['ticket_code'])): ?>
              <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">E-Ticket Code</span>
                <strong><?= e($row['ticket_code']) ?></strong>
              </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between py-2 border-bottom">
              <span class="text-muted">Payment Method</span>
              <strong class="text-uppercase"><?= e($row['payment_method'] ?? 'Not Selected') ?></strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
              <span class="text-muted">Payment Status</span>
              <span class="status-badge status-<?= e($row['payment_status'] ?? 'pending') ?>">
                <?= e($row['payment_status'] ?? 'pending') ?>
              </span>
            </div>
            <div class="d-flex justify-content-between pt-3">
              <span class="font-weight-bold">Total Amount</span>
              <strong style="color:var(--ev-primary);font-size:18px;"><?= format_lkr($row['total_amount']) ?></strong>
            </div>
          </div>

          <div class="d-flex flex-wrap justify-content-center gap-2 no-print">
            <?php if ($isPaid && !empty($row['ticket_code'])): ?>
              <a href="ticket.php?booking_id=<?= $bookingId ?>" class="btn-eventre mr-2 mb-2">
                <i class="fa fa-ticket"></i> View E-Ticket
              </a>
            <?php else: ?>
              <a href="payment.php?booking_id=<?= $bookingId ?>" class="btn-eventre mr-2 mb-2">
                <i class="fa fa-credit-card"></i> Complete / Change Payment
              </a>
            <?php endif; ?>
            <a href="my-bookings.php" class="btn-navy mr-2 mb-2">
              <i class="fa fa-list"></i> My Bookings
            </a>
            <button type="button" onclick="window.print()" class="btn-eventre-outline mb-2">
              <i class="fa fa-print"></i> Print Summary
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
