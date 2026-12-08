<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token.');
        redirect('admin-users.php');
    }
    $targetId = (int)($_POST['user_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';

    if ($targetId === (int)$admin['id']) {
        set_flash('error', 'You cannot deactivate your own active administrator account.');
    } elseif ($targetId > 0 && in_array($newStatus, ['active', 'inactive'], true)) {
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $targetId]);
        set_flash('success', 'User status updated.');
    }
    redirect('admin-users.php');
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS booking_count
        FROM users u';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?';
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= ' ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$counts = $pdo->query(
    'SELECT COUNT(*) AS total,
            SUM(status = "active") AS active_cnt,
            SUM(status = "inactive") AS inactive_cnt,
            SUM(role = "admin") AS admin_cnt
     FROM users'
)->fetch();

render_admin_portal_start('Manage Users', 'users', $admin);
?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-card-info"><p>Total Accounts</p><h3><?= (int)$counts['total'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-users"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Active</p><h3><?= (int)$counts['active_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-check-circle"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Inactive</p><h3><?= (int)$counts['inactive_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-ban"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Administrators</p><h3><?= (int)$counts['admin_cnt'] ?></h3></div><div class="stat-card-icon"><i class="fa fa-shield"></i></div></div>
</div>

<div class="app-card">
  <form method="GET" action="admin-users.php" class="d-flex flex-wrap gap-2 mb-4">
    <input type="text" name="q" class="form-control-app mr-2" style="max-width:340px;" placeholder="Search name, email, or phone..." value="<?= e($search) ?>">
    <button type="submit" class="btn-navy btn-sm-app">Search</button>
  </form>

  <?php if ($users): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Role</th>
            <th>Bookings</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><strong><?= e($u['full_name']) ?></strong></td>
              <td><?= e($u['email']) ?></td>
              <td><?= e($u['phone']) ?></td>
              <td class="text-uppercase font-weight-bold"><?= e($u['role']) ?></td>
              <td><?= (int)$u['booking_count'] ?></td>
              <td><span class="status-badge status-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
              <td>
                <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                  <form method="POST" action="admin-users.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <input type="hidden" name="new_status" value="<?= $u['status'] === 'active' ? 'inactive' : 'active' ?>">
                    <button type="submit" class="<?= $u['status'] === 'active' ? 'btn-danger-soft' : 'btn-eventre btn-sm-app' ?>">
                      <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <span class="small text-muted">Current Session</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><i class="fa fa-users"></i><h4>No Users Found</h4></div>
  <?php endif; ?>
</div>

<?php render_admin_portal_end(); ?>
