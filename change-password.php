<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';
require_once __DIR__ . '/includes/user-sidebar.php';

$user = require_user();
$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        if ($current === '') {
            $errors['current_password'] = 'Current password is required.';
        }
        [$okNew, $errNew] = validate_password_strength($newPass, 'New Password');
        if (!$okNew) $errors['new_password'] = $errNew;

        if ($confirm === '') {
            $errors['confirm_password'] = 'Please confirm your new password.';
        } elseif ($newPass !== $confirm) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$user['id']]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($current, $row['password_hash'])) {
                $errors['current_password'] = 'Your current password is incorrect.';
            } elseif (password_verify($newPass, $row['password_hash'])) {
                $errors['new_password'] = 'New password must be different from your current password.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$user['id']]);
                set_flash('success', 'Your password has been updated securely.');
                redirect('change-password.php');
            }
        }
    }
}

render_user_portal_start('Change Password', 'password', $user);
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="app-card">
      <h4 class="form-section-title">Update Account Password</h4>
      <?php if (!empty($errors['form'])): ?>
        <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="POST" action="change-password.php" data-validate="true" novalidate>
        <?= csrf_field() ?>

        <div class="form-group-app">
          <label for="currentPassword">Current Password</label>
          <div class="password-wrapper">
            <input type="password" id="currentPassword" name="current_password"
                   class="form-control-app <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                   placeholder="Enter current password" data-rule="required" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <?php if (isset($errors['current_password'])): ?><span class="field-error"><?= e($errors['current_password']) ?></span><?php endif; ?>
        </div>

        <div class="form-group-app">
          <label for="newPassword">New Password</label>
          <div class="password-wrapper">
            <input type="password" id="newPassword" name="new_password"
                   class="form-control-app <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                   placeholder="Minimum 8 characters" data-rule="password" data-strength-target="cpStrength" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <div class="strength-meter" id="cpStrength">
            <div class="strength-track"><div class="strength-bar"></div></div>
            <span class="strength-label"></span>
          </div>
          <span class="field-hint">Must be 8+ characters with uppercase, lowercase, number, and symbol.</span>
          <?php if (isset($errors['new_password'])): ?><span class="field-error"><?= e($errors['new_password']) ?></span><?php endif; ?>
        </div>

        <div class="form-group-app">
          <label for="confirmPassword">Confirm New Password</label>
          <div class="password-wrapper">
            <input type="password" id="confirmPassword" name="confirm_password"
                   class="form-control-app <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                   placeholder="Confirm new password" data-rule="confirm-password" data-match="newPassword" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <?php if (isset($errors['confirm_password'])): ?><span class="field-error"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
        </div>

        <button type="submit" class="btn-eventre mr-2">Update Password</button>
        <a href="dashboard.php" class="btn-eventre-outline">Cancel</a>
      </form>
    </div>
  </div>
</div>

<?php render_user_portal_end(); ?>
