<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/user-sidebar.php';

$user = require_user();
$pdo = db();
$uid = (int)$user['id'];

$statsStmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM bookings WHERE user_id = ?) AS total_bookings,
        (SELECT COALESCE(SUM(quantity), 0) FROM tickets WHERE user_id = ? AND ticket_status = "active") AS active_tickets,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE user_id = ? AND payment_status = "paid") AS total_spent,
        (SELECT COUNT(*) FROM bookings WHERE user_id = ? AND booking_status = "pending") AS pending_bookings'
);
$statsStmt->execute([$uid, $uid, $uid, $uid]);
$stats = $statsStmt->fetch();

$recentStmt = $pdo->prepare(
    'SELECT b.*, e.title AS event_title, e.event_date, e.location, p.payment_status
     FROM bookings b
     JOIN events e ON e.id = b.event_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC
     LIMIT 5'
);
$recentStmt->execute([$uid]);
$recentBookings = $recentStmt->fetchAll();

render_user_portal_start('User Dashboard', 'dashboard', $user);
?>

<div class="app-card">
  <h3 class="mb-1" style="color:var(--ev-navy);">Welcome back, <?= e($user['full_name']) ?>!</h3>
  <p class="text-muted mb-0">Manage your event bookings, e-tickets, payments, and account profile from one place.</p>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card-info">
      <p>Total Bookings</p>
      <h3><?= (int)$stats['total_bookings'] ?></h3>
    </div>
    <div class="stat-card-icon"><i class="fa fa-calendar-check-o"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info">
      <p>Active Tickets</p>
      <h3><?= (int)$stats['active_tickets'] ?></h3>
    </div>
    <div class="stat-card-icon"><i class="fa fa-ticket"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info">
      <p>Pending Bookings</p>
      <h3><?= (int)$stats['pending_bookings'] ?></h3>
    </div>
    <div class="stat-card-icon"><i class="fa fa-clock-o"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info">
      <p>Total Paid</p>
      <h3><?= format_lkr($stats['total_spent']) ?></h3>
    </div>
    <div class="stat-card-icon"><i class="fa fa-credit-card"></i></div>
  </div>
</div>

<div class="row">
  <div class="col-lg-4 mb-4">
    <div class="app-card h-100 mb-0">
      <h4 class="form-section-title">My Profile</h4>
      <div class="d-flex align-items-center mb-3">
        <img src="<?= e($user['avatar']) ?>" alt="Profile" class="rounded-circle mr-3" style="width:60px;height:60px;object-fit:cover;border:2px solid var(--ev-primary);">
        <div>
          <strong class="d-block" style="color:var(--ev-navy);"><?= e($user['full_name']) ?></strong>
          <span class="small text-muted"><?= e($user['email']) ?></span>
        </div>
      </div>
      <p class="small mb-2"><strong>Phone:</strong> <?= e($user['phone']) ?></p>
      <p class="small mb-2"><strong>Country:</strong> <?= e($user['country']) ?></p>
      <p class="small mb-3"><strong>Address:</strong> <?= e($user['address'] ?: 'Not set') ?></p>
      <a href="edit-profile.php" class="btn-eventre btn-sm-app mr-2">Edit Profile</a>
      <a href="change-password.php" class="btn-eventre-outline btn-sm-app">Password</a>
    </div>
  </div>

  <div class="col-lg-8 mb-4">
    <div class="app-card h-100 mb-0">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0" style="color:var(--ev-navy);">Recent Bookings</h4>
        <a href="my-bookings.php" class="small" style="color:var(--ev-primary);font-weight:600;">View All &rarr;</a>
      </div>

      <?php if ($recentBookings): ?>
        <div class="table-responsive-wrap">
          <table class="app-table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Event</th>
                <th>Date</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentBookings as $b): ?>
                <tr>
                  <td><strong><?= e($b['booking_code']) ?></strong></td>
                  <td><?= e($b['event_title']) ?></td>
                  <td><?= date('d M Y', strtotime($b['event_date'])) ?></td>
                  <td><?= format_lkr($b['total_amount']) ?></td>
                  <td><span class="status-badge status-<?= e($b['booking_status']) ?>"><?= e($b['booking_status']) ?></span></td>
                  <td>
                    <?php if ($b['booking_status'] === 'confirmed'): ?>
                      <a href="ticket.php?booking_id=<?= (int)$b['id'] ?>" class="btn-eventre btn-sm-app">Ticket</a>
                    <?php elseif ($b['booking_status'] === 'pending'): ?>
                      <a href="payment.php?booking_id=<?= (int)$b['id'] ?>" class="btn-navy btn-sm-app">Pay</a>
                    <?php else: ?>
                      <a href="booking-confirmation.php?booking_id=<?= (int)$b['id'] ?>" class="btn-eventre-outline btn-sm-app">Details</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class="fa fa-calendar-o"></i>
          <h4>No Bookings Yet</h4>
          <p>Explore upcoming events and reserve your first ticket today.</p>
          <a href="events.php" class="btn-eventre btn-sm-app">Browse Events</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php render_user_portal_end(); ?>
