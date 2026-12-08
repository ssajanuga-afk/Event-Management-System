<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/user-sidebar.php';

$user = require_user();
$stmt = db()->prepare(
    'SELECT t.*, b.booking_code, e.title AS event_title, e.event_date, e.event_time, e.location, e.image_path
     FROM tickets t
     JOIN bookings b ON b.id = t.booking_id
     JOIN events e ON e.id = t.event_id
     WHERE t.user_id = ?
     ORDER BY t.issued_at DESC'
);
$stmt->execute([(int)$user['id']]);
$tickets = $stmt->fetchAll();

render_user_portal_start('My Tickets', 'tickets', $user);
?>

<?php if ($tickets): ?>
  <?php foreach ($tickets as $t): ?>
    <div class="app-card">
      <div class="row align-items-center">
        <div class="col-md-3 mb-3 mb-md-0">
          <img src="<?= e($t['image_path']) ?>" alt="<?= e($t['event_title']) ?>"
               class="rounded w-100" style="height:145px;object-fit:cover;">
        </div>
        <div class="col-md-6 mb-3 mb-md-0">
          <span class="status-badge status-<?= e($t['ticket_status']) ?> mb-2"><?= e($t['ticket_status']) ?></span>
          <h4 style="color:var(--ev-navy);"><?= e($t['event_title']) ?></h4>
          <p class="small text-muted mb-1"><strong>Ticket Code:</strong> <?= e($t['ticket_code']) ?> &bull; <strong>Booking:</strong> <?= e($t['booking_code']) ?></p>
          <p class="small text-muted mb-1"><i class="fa fa-calendar mr-1"></i> <?= date('d F Y', strtotime($t['event_date'])) ?> at <?= date('g:i A', strtotime($t['event_time'])) ?></p>
          <p class="small text-muted mb-0"><i class="fa fa-map-marker mr-1"></i> <?= e($t['location']) ?> &bull; <strong><?= e($t['ticket_type']) ?> (&times;<?= (int)$t['quantity'] ?>)</strong></p>
        </div>
        <div class="col-md-3 text-md-right">
          <a href="ticket.php?id=<?= (int)$t['id'] ?>" class="btn-eventre btn-sm-app w-100">
            <i class="fa fa-qrcode"></i> View &amp; Print Ticket
          </a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php else: ?>
  <div class="empty-state">
    <i class="fa fa-ticket"></i>
    <h4>No E-Tickets Issued Yet</h4>
    <p>Once your event booking payment is confirmed, your E-Tickets will appear here.</p>
    <a href="events.php" class="btn-eventre">Explore Events</a>
  </div>
<?php endif; ?>

<?php render_user_portal_end(); ?>
