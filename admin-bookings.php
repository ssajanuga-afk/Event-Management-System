<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token.');
        redirect('admin-bookings.php');
    }
    $bid = (int)($_POST['booking_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';

    if (in_array($newStatus, ['confirmed', 'pending', 'cancelled'], true) && $bid > 0) {
        $pdo->beginTransaction();
        try {
            $bStmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
            $bStmt->execute([$bid]);
            $bk = $bStmt->fetch();
            if ($bk) {
                $oldStatus = $bk['booking_status'];
                if ($oldStatus !== 'confirmed' && $newStatus === 'confirmed') {
                    $evStmt = $pdo->prepare('SELECT available_tickets FROM events WHERE id = ? FOR UPDATE');
                    $evStmt->execute([(int)$bk['event_id']]);
                    $avail = (int)$evStmt->fetchColumn();
                    if ($avail < (int)$bk['quantity']) {
                        throw new RuntimeException('Insufficient available tickets to confirm this booking.');
                    }
                    $pdo->prepare('UPDATE events SET available_tickets = available_tickets - ? WHERE id = ?')
                        ->execute([(int)$bk['quantity'], (int)$bk['event_id']]);
                    $pdo->prepare('UPDATE payments SET payment_status = "paid", paid_at = COALESCE(paid_at, NOW()) WHERE booking_id = ?')
                        ->execute([$bid]);
                    $tCheck = $pdo->prepare('SELECT id FROM tickets WHERE booking_id = ? LIMIT 1');
                    $tCheck->execute([$bid]);
                    if (!$tCheck->fetch()) {
                        $tCode = 'TKT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        $pdo->prepare(
                            'INSERT INTO tickets (ticket_code, booking_id, user_id, event_id, ticket_type, quantity, ticket_status)
                             VALUES (?, ?, ?, ?, ?, ?, "active")'
                        )->execute([$tCode, $bid, (int)$bk['user_id'], (int)$bk['event_id'], $bk['ticket_type'], (int)$bk['quantity']]);
                    }
                } elseif ($oldStatus === 'confirmed' && in_array($newStatus, ['pending', 'cancelled'], true)) {
                    $pdo->prepare('UPDATE events SET available_tickets = available_tickets + ? WHERE id = ?')
                        ->execute([(int)$bk['quantity'], (int)$bk['event_id']]);
                    $pdo->prepare('UPDATE tickets SET ticket_status = "cancelled" WHERE booking_id = ?')
                        ->execute([$bid]);
                }

                $pdo->prepare('UPDATE bookings SET booking_status = ? WHERE id = ?')->execute([$newStatus, $bid]);
            }
            $pdo->commit();
            set_flash('success', 'Booking status updated to ' . ucfirst($newStatus) . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update booking.');
        }
    }
    redirect('admin-bookings.php');
}

$statusFilter = $_GET['status'] ?? 'all';
$search = trim($_GET['q'] ?? '');
$where = [];
$params = [];
if (in_array($statusFilter, ['confirmed', 'pending', 'cancelled'], true)) {
    $where[] = 'b.booking_status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(b.booking_code LIKE ? OR b.attendee_name LIKE ? OR e.title LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql = 'SELECT b.*, e.title AS event_title, p.payment_status
        FROM bookings b
        JOIN events e ON e.id = b.event_id
        LEFT JOIN payments p ON p.booking_id = b.id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY b.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$counts = $pdo->query(
    'SELECT COUNT(*) AS total,
            SUM(booking_status = "confirmed") AS confirmed,
            SUM(booking_status = "pending") AS pending,
            SUM(booking_status = "cancelled") AS cancelled
     FROM bookings'
)->fetch();

render_admin_portal_start('Manage Bookings', 'bookings', $admin);
?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-card-info"><p>Total Bookings</p><h3><?= (int)$counts['total'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-bookmark"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Confirmed</p><h3><?= (int)$counts['confirmed'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-check-circle"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Pending</p><h3><?= (int)$counts['pending'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-clock-o"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Cancelled</p><h3><?= (int)$counts['cancelled'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-times-circle"></i></div></div>
</div>

<div class="app-card">
  <form method="GET" action="admin-bookings.php" class="row align-items-end mb-4">
    <div class="col-md-5 form-group-app mb-md-0">
      <label for="bkSearch">Search Bookings</label>
      <input type="text" id="bkSearch" name="q" class="form-control-app" placeholder="Booking code, attendee, or event..." value="<?= e($search) ?>">
    </div>
    <div class="col-md-4 form-group-app mb-md-0">
      <label for="bkStatus">Status</label>
      <select id="bkStatus" name="status" class="form-control-app">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
        <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
      </select>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn-navy w-100">Filter Bookings</button>
    </div>
  </form>

  <?php if ($bookings): ?>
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
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td><?= e($b['attendee_name']) ?><br><small class="text-muted"><?= e($b['attendee_email']) ?></small></td>
              <td><?= e($b['event_title']) ?></td>
              <td><?= e($b['ticket_type']) ?> &times; <?= (int)$b['quantity'] ?></td>
              <td><?= format_lkr($b['total_amount']) ?></td>
              <td><span class="status-badge status-<?= e($b['booking_status']) ?>"><?= e($b['booking_status']) ?></span></td>
              <td>
                <form method="POST" action="admin-bookings.php" class="d-flex align-items-center gap-1">
                  <?= csrf_field() ?>
                  <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                  <select name="new_status" class="form-control-app mr-1" style="padding:5px 8px;width:auto;">
                    <?php foreach (['pending', 'confirmed', 'cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $b['booking_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn-eventre btn-sm-app">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><i class="fa fa-bookmark-o"></i><h4>No Bookings Found</h4></div>
  <?php endif; ?>
</div>

<?php render_admin_portal_end(); ?>
