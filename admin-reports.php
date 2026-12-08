<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

$bookingBreakdown = $pdo->query(
    'SELECT booking_status, COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total
     FROM bookings GROUP BY booking_status'
)->fetchAll();

$paymentBreakdown = $pdo->query(
    'SELECT payment_status, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total
     FROM payments GROUP BY payment_status'
)->fetchAll();

$monthlyRevenue = $pdo->query(
    'SELECT DATE_FORMAT(COALESCE(paid_at, created_at), "%Y-%m") AS month_key,
            COUNT(*) AS tx_count,
            COALESCE(SUM(amount), 0) AS total_amount
     FROM payments
     WHERE payment_status = "paid"
     GROUP BY month_key
     ORDER BY month_key DESC
     LIMIT 12'
)->fetchAll();

$eventPerformance = $pdo->query(
    'SELECT e.title, e.event_date, e.total_tickets, e.available_tickets,
            (e.total_tickets - e.available_tickets) AS tickets_sold,
            COALESCE(SUM(CASE WHEN b.booking_status = "confirmed" THEN b.total_amount ELSE 0 END), 0) AS confirmed_revenue
     FROM events e
     LEFT JOIN bookings b ON b.event_id = e.id
     GROUP BY e.id
     ORDER BY confirmed_revenue DESC, e.event_date ASC'
)->fetchAll();

$totals = $pdo->query(
    'SELECT
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = "paid") AS total_rev,
        (SELECT COUNT(*) FROM bookings WHERE booking_status = "confirmed") AS confirmed_bookings,
        (SELECT COALESCE(SUM(quantity), 0) FROM bookings WHERE booking_status = "confirmed") AS tickets_sold,
        (SELECT COUNT(*) FROM newsletter_subscribers) AS subscribers'
)->fetch();

render_admin_portal_start('Reports & Analytics', 'reports', $admin);
?>

<div class="d-flex justify-content-end mb-3 no-print">
  <button type="button" onclick="window.print()" class="btn-navy btn-sm-app">
    <i class="fa fa-print"></i> Print / Export PDF Report
  </button>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-card-info"><p>Total Confirmed Revenue</p><h3><?= format_lkr($totals['total_rev']) ?></h3></div><div class="stat-card-icon"><i class="fa fa-line-chart"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Confirmed Bookings</p><h3><?= (int)$totals['confirmed_bookings'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-check"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Tickets Sold</p><h3><?= (int)$totals['tickets_sold'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-ticket"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Newsletter Subscribers</p><h3><?= (int)$totals['subscribers'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-envelope"></i></div></div>
</div>

<div class="row">
  <div class="col-lg-6 mb-4">
    <div class="app-card h-100 mb-0">
      <h4 class="form-section-title">Booking Status Report</h4>
      <?php if ($bookingBreakdown): ?>
        <div class="table-responsive-wrap">
          <table class="app-table" style="min-width:100%;">
            <thead><tr><th>Status</th><th>Count</th><th>Total Value</th></tr></thead>
            <tbody>
              <?php foreach ($bookingBreakdown as $row): ?>
                <tr>
                  <td><span class="status-badge status-<?= e($row['booking_status']) ?>"><?= e($row['booking_status']) ?></span></td>
                  <td><?= (int)$row['cnt'] ?></td>
                  <td><strong><?= format_lkr($row['total']) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-muted mb-0">No booking records yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6 mb-4">
    <div class="app-card h-100 mb-0">
      <h4 class="form-section-title">Payment Status Report</h4>
      <?php if ($paymentBreakdown): ?>
        <div class="table-responsive-wrap">
          <table class="app-table" style="min-width:100%;">
            <thead><tr><th>Status</th><th>Transactions</th><th>Total Amount</th></tr></thead>
            <tbody>
              <?php foreach ($paymentBreakdown as $row): ?>
                <tr>
                  <td><span class="status-badge status-<?= e($row['payment_status']) ?>"><?= e($row['payment_status']) ?></span></td>
                  <td><?= (int)$row['cnt'] ?></td>
                  <td><strong><?= format_lkr($row['total']) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-muted mb-0">No payment records yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="app-card">
  <h4 class="form-section-title">Monthly Revenue Report</h4>
  <?php if ($monthlyRevenue): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead><tr><th>Month</th><th>Confirmed Transactions</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($monthlyRevenue as $m): ?>
            <tr>
              <td><strong><?= e($m['month_key']) ?></strong></td>
              <td><?= (int)$m['tx_count'] ?></td>
              <td><strong><?= format_lkr($m['total_amount']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="text-muted mb-0">No confirmed monthly revenue recorded yet.</p>
  <?php endif; ?>
</div>

<div class="app-card">
  <h4 class="form-section-title">Event Performance Report</h4>
  <div class="table-responsive-wrap">
    <table class="app-table">
      <thead>
        <tr>
          <th>Event</th>
          <th>Date</th>
          <th>Capacity</th>
          <th>Sold</th>
          <th>Remaining</th>
          <th>Confirmed Revenue</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($eventPerformance as $ep): ?>
          <tr>
            <td><strong><?= e($ep['title']) ?></strong></td>
            <td><?= date('d M Y', strtotime($ep['event_date'])) ?></td>
            <td><?= (int)$ep['total_tickets'] ?></td>
            <td><?= (int)$ep['tickets_sold'] ?></td>
            <td><?= (int)$ep['available_tickets'] ?></td>
            <td><strong><?= format_lkr($ep['confirmed_revenue']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_admin_portal_end(); ?>
