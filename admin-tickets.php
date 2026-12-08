<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token.');
        redirect('admin-tickets.php');
    }
    $tid = (int)($_POST['ticket_id'] ?? 0);
    $st = $_POST['ticket_status'] ?? '';
    if ($tid > 0 && in_array($st, ['active', 'used', 'cancelled'], true)) {
        $pdo->prepare('UPDATE tickets SET ticket_status = ? WHERE id = ?')->execute([$st, $tid]);
        set_flash('success', 'Ticket status updated.');
    }
    redirect('admin-tickets.php');
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT t.*, b.booking_code, u.full_name, e.title AS event_title
        FROM tickets t
        JOIN bookings b ON b.id = t.booking_id
        JOIN users u ON u.id = t.user_id
        JOIN events e ON e.id = t.event_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE t.ticket_code LIKE ? OR u.full_name LIKE ? OR e.title LIKE ?';
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= ' ORDER BY t.issued_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$counts = $pdo->query(
    'SELECT COUNT(*) AS total,
            SUM(ticket_status = "active") AS active_cnt,
            SUM(ticket_status = "used") AS used_cnt,
            SUM(ticket_status = "cancelled") AS cancel_cnt
     FROM tickets'
)->fetch();

render_admin_portal_start('Manage Tickets', 'tickets', $admin);
?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-card-info"><p>Issued Tickets</p><h3><?= (int)$counts['total'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-ticket"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Active</p><h3><?= (int)$counts['active_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-check"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Checked-In / Used</p><h3><?= (int)$counts['used_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-qrcode"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Cancelled</p><h3><?= (int)$counts['cancel_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-ban"></i></div></div>
</div>

<div class="app-card">
  <form method="GET" action="admin-tickets.php" class="d-flex flex-wrap gap-2 mb-4">
    <input type="text" name="q" class="form-control-app mr-2" style="max-width:340px;" placeholder="Search ticket code, attendee, event..." value="<?= e($search) ?>">
    <button type="submit" class="btn-navy btn-sm-app">Search</button>
  </form>

  <?php if ($tickets): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Ticket Code</th>
            <th>Booking</th>
            <th>Attendee</th>
            <th>Event</th>
            <th>Tier &amp; Qty</th>
            <th>Status</th>
            <th>Update Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tickets as $t): ?>
            <tr>
              <td><strong><?= e($t['ticket_code']) ?></strong></td>
              <td><?= e($t['booking_code']) ?></td>
              <td><?= e($t['full_name']) ?></td>
              <td><?= e($t['event_title']) ?></td>
              <td><?= e($t['ticket_type']) ?> &times; <?= (int)$t['quantity'] ?></td>
              <td><span class="status-badge status-<?= e($t['ticket_status']) ?>"><?= e($t['ticket_status']) ?></span></td>
              <td>
                <form method="POST" action="admin-tickets.php" class="d-flex align-items-center">
                  <?= csrf_field() ?>
                  <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                  <select name="ticket_status" class="form-control-app mr-1" style="padding:5px 8px;width:auto;">
                    <?php foreach (['active', 'used', 'cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $t['ticket_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn-eventre btn-sm-app">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><i class="fa fa-ticket"></i><h4>No Tickets Issued Yet</h4></div>
  <?php endif; ?>
</div>

<?php render_admin_portal_end(); ?>
