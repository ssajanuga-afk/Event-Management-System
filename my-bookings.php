<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/user-sidebar.php';

$user = require_user();
$pdo = db();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token.');
        redirect('my-bookings.php');
    }
    $cancelId = (int)($_POST['booking_id'] ?? 0);
    $upd = $pdo->prepare('UPDATE bookings SET booking_status = "cancelled" WHERE id = ? AND user_id = ? AND booking_status = "pending"');
    $upd->execute([$cancelId, $uid]);
    if ($upd->rowCount() > 0) {
        set_flash('success', 'Pending booking cancelled.');
    } else {
        set_flash('error', 'Only pending bookings can be cancelled.');
    }
    redirect('my-bookings.php');
}

$statusFilter = $_GET['status'] ?? 'all';
$where = ['b.user_id = ?'];
$params = [$uid];
if (in_array($statusFilter, ['confirmed', 'pending', 'cancelled'], true)) {
    $where[] = 'b.booking_status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare(
    'SELECT b.*, e.title AS event_title, e.event_date, e.event_time, e.location, e.image_path,
            p.payment_status, p.payment_method
     FROM bookings b
     JOIN events e ON e.id = b.event_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY b.created_at DESC'
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

render_user_portal_start('My Bookings', 'bookings', $user);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div class="btn-group">
    <?php foreach (['all' => 'All', 'confirmed' => 'Confirmed', 'pending' => 'Pending', 'cancelled' => 'Cancelled'] as $k => $lbl): ?>
      <a href="my-bookings.php?status=<?= $k ?>"
         class="<?= $statusFilter === $k ? 'btn-eventre' : 'btn-eventre-outline' ?> btn-sm-app mr-1">
        <?= $lbl ?>
      </a>
    <?php endforeach; ?>
  </div>
  <a href="events.php" class="btn-eventre btn-sm-app"><i class="fa fa-plus"></i> Book Another Event</a>
</div>

<?php if ($bookings): ?>
  <?php foreach ($bookings as $b): ?>
    <div class="app-card">
      <div class="row align-items-center">
        <div class="col-md-3 mb-3 mb-md-0">
          <img src="<?= e($b['image_path']) ?>" alt="<?= e($b['event_title']) ?>"
               class="rounded w-100" style="height:145px;object-fit:cover;">
        </div>
        <div class="col-md-6 mb-3 mb-md-0">
          <div class="mb-2">
            <span class="status-badge status-<?= e($b['booking_status']) ?>"><?= e($b['booking_status']) ?></span>
            <span class="small text-muted ml-2">Booking: <strong><?= e($b['booking_code']) ?></strong></span>
          </div>
          <h4 style="color:var(--ev-navy);"><?= e($b['event_title']) ?></h4>
          <p class="small text-muted mb-1"><i class="fa fa-calendar mr-1"></i> <?= date('d F Y', strtotime($b['event_date'])) ?> at <?= date('g:i A', strtotime($b['event_time'])) ?></p>
          <p class="small text-muted mb-1"><i class="fa fa-map-marker mr-1"></i> <?= e($b['location']) ?></p>
          <p class="small mb-0">
            <strong><?= e($b['ticket_type']) ?></strong> &times; <?= (int)$b['quantity'] ?> &bull;
            Total: <strong><?= format_lkr($b['total_amount']) ?></strong> &bull;
            Payment: <span class="status-badge status-<?= e($b['payment_status'] ?? 'pending') ?>"><?= e($b['payment_status'] ?? 'unpaid') ?></span>
          </p>
        </div>
        <div class="col-md-3 text-md-right">
          <?php if ($b['booking_status'] === 'confirmed'): ?>
            <a href="ticket.php?booking_id=<?= (int)$b['id'] ?>" class="btn-eventre btn-sm-app mb-2 w-100">
              <i class="fa fa-ticket"></i> View E-Ticket
            </a>
          <?php elseif ($b['booking_status'] === 'pending'): ?>
            <a href="payment.php?booking_id=<?= (int)$b['id'] ?>" class="btn-eventre btn-sm-app mb-2 w-100">
              <i class="fa fa-credit-card"></i> Complete Payment
            </a>
            <form method="POST" action="my-bookings.php" onsubmit="return confirm('Cancel this pending booking?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel_booking">
              <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
              <button type="submit" class="btn-danger-soft w-100">Cancel Booking</button>
            </form>
          <?php else: ?>
            <a href="booking-confirmation.php?booking_id=<?= (int)$b['id'] ?>" class="btn-eventre-outline btn-sm-app w-100">View Summary</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php else: ?>
  <div class="empty-state">
    <i class="fa fa-calendar-times-o"></i>
    <h4>No Bookings Found</h4>
    <p>You don't have any bookings matching this filter yet.</p>
    <a href="events.php" class="btn-eventre">Browse Events</a>
  </div>
<?php endif; ?>

<?php render_user_portal_end(); ?>
