<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Admin Dashboard | Eventre';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

$stats = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM events) AS total_events,
        (SELECT COUNT(*) FROM bookings) AS total_bookings,
        (SELECT COUNT(*) FROM users WHERE role = "user") AS total_users,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = "paid") AS total_revenue,
        (SELECT COUNT(*) FROM payments WHERE payment_status = "pending") AS pending_payments,
        (SELECT COUNT(*) FROM contact_messages WHERE status = "new") AS new_messages'
)->fetch();

$recentBookings = $pdo->query(
    'SELECT b.id, b.booking_code, b.attendee_name, b.ticket_type, b.quantity, b.total_amount, b.booking_status, b.created_at,
            e.title AS event_title
     FROM bookings b
     JOIN events e ON e.id = b.event_id
     ORDER BY b.created_at DESC
     LIMIT 6'
)->fetchAll();

render_admin_portal_start('Admin Dashboard', 'dashboard', $admin);
?>

<div class="app-card" style="background: linear-gradient(120deg, var(--ev-navy) 0%, var(--ev-navy-light) 100%); color: #fff;">
  <h3 class="text-white mb-1">Welcome Back, <?= e($admin['full_name']) ?></h3>
  <p class="text-light mb-0">Monitor live ticket sales, review pending payments, and manage Eventre operations.</p>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card-info"><p>Total Events</p><h3><?= (int)$stats['total_events'] ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-calendar"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info"><p>Total Bookings</p><h3><?= (int)$stats['total_bookings'] ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-bookmark"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info"><p>Registered Users</p><h3><?= (int)$stats['total_users'] ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-users"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-info"><p>Confirmed Revenue</p><h3><?= format_lkr($stats['total_revenue']) ?></h3></div>
    <div class="stat-card-icon"><i class="fa fa-money"></i></div>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-4 mb-3 mb-md-0">
    <a href="admin-events.php?action=add" class="btn-eventre w-100"><i class="fa fa-plus"></i> Add New Event</a>
  </div>
  <div class="col-md-4 mb-3 mb-md-0">
    <a href="admin-payments.php?status=pending" class="btn-navy w-100">
      <i class="fa fa-clock-o"></i> Review Pending Payments (<?= (int)$stats['pending_payments'] ?>)
    </a>
  </div>
  <div class="col-md-4">
    <a href="admin-reports.php" class="btn-eventre-outline w-100"><i class="fa fa-bar-chart"></i> View Analytics Reports</a>
  </div>
</div>

<div class="app-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0" style="color:var(--ev-navy);">Recent Bookings</h4>
    <a href="admin-bookings.php" class="small" style="color:var(--ev-primary);font-weight:600;">Manage All &rarr;</a>
  </div>

  <?php if ($recentBookings): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Attendee</th>
            <th>Event</th>
            <th>Tier &amp; Qty</th>
            <th>Total</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentBookings as $b): ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td><?= e($b['attendee_name']) ?></td>
              <td><?= e($b['event_title']) ?></td>
              <td><?= e($b['ticket_type']) ?> &times; <?= (int)$b['quantity'] ?></td>
              <td><?= format_lkr($b['total_amount']) ?></td>
              <td><span class="status-badge status-<?= e($b['booking_status']) ?>"><?= e($b['booking_status']) ?></span></td>
              <td><?= date('d M Y', strtotime($b['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fa fa-inbox"></i>
      <h4>No Bookings Yet</h4>
      <p>Bookings placed by customers will appear here automatically.</p>
    </div>
  <?php endif; ?>
</div>

<?php render_admin_portal_end(); ?>
