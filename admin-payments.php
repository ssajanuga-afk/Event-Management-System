<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token.');
        redirect('admin-payments.php');
    }

    $payId = (int)($_POST['payment_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';

    if ($payId > 0 && in_array($newStatus, ['paid', 'pending', 'failed', 'refunded'], true)) {
        $pdo->beginTransaction();
        try {
            $pStmt = $pdo->prepare('SELECT * FROM payments WHERE id = ? FOR UPDATE');
            $pStmt->execute([$payId]);
            $pay = $pStmt->fetch();

            if ($pay) {
                $bStmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
                $bStmt->execute([(int)$pay['booking_id']]);
                $bk = $bStmt->fetch();

                $oldPay = $pay['payment_status'];
                if ($oldPay !== 'paid' && $newStatus === 'paid' && $bk) {
                    $evStmt = $pdo->prepare('SELECT available_tickets FROM events WHERE id = ? FOR UPDATE');
                    $evStmt->execute([(int)$bk['event_id']]);
                    if ((int)$evStmt->fetchColumn() < (int)$bk['quantity']) {
                        throw new RuntimeException('Not enough tickets left to confirm this payment.');
                    }
                    $pdo->prepare('UPDATE events SET available_tickets = available_tickets - ? WHERE id = ?')
                        ->execute([(int)$bk['quantity'], (int)$bk['event_id']]);
                    $pdo->prepare('UPDATE bookings SET booking_status = "confirmed" WHERE id = ?')
                        ->execute([(int)$bk['id']]);

                    $tCheck = $pdo->prepare('SELECT id FROM tickets WHERE booking_id = ? LIMIT 1');
                    $tCheck->execute([(int)$bk['id']]);
                    if (!$tCheck->fetch()) {
                        $tCode = 'TKT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        $pdo->prepare(
                            'INSERT INTO tickets (ticket_code, booking_id, user_id, event_id, ticket_type, quantity, ticket_status)
                             VALUES (?, ?, ?, ?, ?, ?, "active")'
                        )->execute([$tCode, (int)$bk['id'], (int)$bk['user_id'], (int)$bk['event_id'], $bk['ticket_type'], (int)$bk['quantity']]);
                    }
                    $pdo->prepare('UPDATE payments SET payment_status = "paid", paid_at = NOW() WHERE id = ?')->execute([$payId]);
                } else {
                    if ($oldPay === 'paid' && $newStatus === 'refunded' && $bk) {
                        $pdo->prepare('UPDATE events SET available_tickets = available_tickets + ? WHERE id = ?')
                            ->execute([(int)$bk['quantity'], (int)$bk['event_id']]);
                        $pdo->prepare('UPDATE bookings SET booking_status = "cancelled" WHERE id = ?')->execute([(int)$bk['id']]);
                        $pdo->prepare('UPDATE tickets SET ticket_status = "cancelled" WHERE booking_id = ?')->execute([(int)$bk['id']]);
                    } elseif ($newStatus === 'failed' && $bk && $bk['booking_status'] === 'pending') {
                        $pdo->prepare('UPDATE bookings SET booking_status = "cancelled" WHERE id = ?')->execute([(int)$bk['id']]);
                    }
                    $pdo->prepare('UPDATE payments SET payment_status = ? WHERE id = ?')->execute([$newStatus, $payId]);
                }
            }
            $pdo->commit();
            set_flash('success', 'Payment status updated to ' . ucfirst($newStatus) . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update payment.');
        }
    }
    redirect('admin-payments.php');
}

$statusFilter = $_GET['status'] ?? 'all';
$where = [];
$params = [];
if (in_array($statusFilter, ['paid', 'pending', 'failed', 'refunded'], true)) {
    $where[] = 'p.payment_status = ?';
    $params[] = $statusFilter;
}

$sql = 'SELECT p.*, b.booking_code, u.full_name, e.title AS event_title
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        JOIN users u ON u.id = p.user_id
        JOIN events e ON e.id = b.event_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY p.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$summary = $pdo->query(
    'SELECT COALESCE(SUM(CASE WHEN payment_status = "paid" THEN amount ELSE 0 END), 0) AS revenue,
            SUM(payment_status = "paid") AS paid_cnt,
            SUM(payment_status = "pending") AS pending_cnt,
            SUM(payment_status IN ("failed", "refunded")) AS issue_cnt
     FROM payments'
)->fetch();

render_admin_portal_start('Manage Payments', 'payments', $admin);
?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-card-info"><p>Confirmed Revenue</p><h3><?= format_lkr($summary['revenue']) ?></h3></div><div class="stat-card-icon"><i class="fa fa-money"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Paid</p><h3><?= (int)$summary['paid_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-check-circle"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Pending Verification</p><h3><?= (int)$summary['pending_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-clock-o"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Failed / Refunded</p><h3><?= (int)$summary['issue_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-exclamation-triangle"></i></div></div>
</div>

<div class="app-card">
  <div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach (['all' => 'All', 'paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $k => $lbl): ?>
      <a href="admin-payments.php?status=<?= $k ?>"
         class="<?= $statusFilter === $k ? 'btn-eventre' : 'btn-eventre-outline' ?> btn-sm-app mr-1">
        <?= $lbl ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($payments): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Payment ID</th>
            <th>Customer</th>
            <th>Event</th>
            <th>Method / Ref</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><strong><?= e($p['payment_code']) ?></strong><br><small class="text-muted"><?= e($p['booking_code']) ?></small></td>
              <td><?= e($p['full_name']) ?></td>
              <td><?= e($p['event_title']) ?></td>
              <td><span class="text-uppercase font-weight-bold"><?= e($p['payment_method']) ?></span><br><small class="text-muted"><?= e($p['transaction_ref'] ?: '-') ?></small></td>
              <td><strong><?= format_lkr($p['amount']) ?></strong></td>
              <td><span class="status-badge status-<?= e($p['payment_status']) ?>"><?= e($p['payment_status']) ?></span></td>
              <td>
                <form method="POST" action="admin-payments.php" class="d-flex align-items-center">
                  <?= csrf_field() ?>
                  <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                  <select name="new_status" class="form-control-app mr-1" style="padding:5px 8px;width:auto;">
                    <?php foreach (['paid', 'pending', 'failed', 'refunded'] as $st): ?>
                      <option value="<?= $st ?>" <?= $p['payment_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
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
    <div class="empty-state"><i class="fa fa-credit-card"></i><h4>No Payments Found</h4></div>
  <?php endif; ?>
</div>

<?php render_admin_portal_end(); ?>
