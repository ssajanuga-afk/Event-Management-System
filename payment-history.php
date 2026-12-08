<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/user-sidebar.php';

$user = require_user();
$uid = (int)$user['id'];

$stmt = db()->prepare(
    'SELECT p.*, b.booking_code, e.title AS event_title
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     JOIN events e ON e.id = b.event_id
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC'
);
$stmt->execute([$uid]);
$payments = $stmt->fetchAll();

$totalPaid = 0;
$paidCount = 0;
$pendingCount = 0;
foreach ($payments as $p) {
    if ($p['payment_status'] === 'paid') {
        $totalPaid += (float)$p['amount'];
        $paidCount++;
    } elseif ($p['payment_status'] === 'pending') {
        $pendingCount++;
    }
}

render_user_portal_start('Payment History', 'payments', $user);
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card-info"><p>Total Paid</p><h3><?= format_lkr($totalPaid) ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-money"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info"><p>Confirmed Payments</p><h3><?= $paidCount ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-check-circle"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info"><p>Pending Payments</p><h3><?= $pendingCount ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-clock-o"></i></div>
  </div>
</div>

<div class="app-card">
  <h4 class="form-section-title">Transaction Records</h4>
  <?php if ($payments): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Payment ID</th>
            <th>Booking</th>
            <th>Event</th>
            <th>Method</th>
            <th>Reference</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><strong><?= e($p['payment_code']) ?></strong></td>
              <td><?= e($p['booking_code']) ?></td>
              <td><?= e($p['event_title']) ?></td>
              <td class="text-uppercase"><?= e($p['payment_method']) ?></td>
              <td><?= e($p['transaction_ref'] ?: '-') ?></td>
              <td><strong><?= format_lkr($p['amount']) ?></strong></td>
              <td><span class="status-badge status-<?= e($p['payment_status']) ?>"><?= e($p['payment_status']) ?></span></td>
              <td><?= date('d M Y', strtotime($p['created_at'])) ?></td>
              <td>
                <a href="booking-confirmation.php?booking_id=<?= (int)$p['booking_id'] ?>" class="btn-eventre-outline btn-sm-app">
                  View
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fa fa-credit-card"></i>
      <h4>No Payments Recorded</h4>
      <p>Your payment transactions will appear here once you book an event.</p>
      <a href="events.php" class="btn-eventre">Browse Events</a>
    </div>
  <?php endif; ?>
</div>

<?php render_user_portal_end(); ?>
