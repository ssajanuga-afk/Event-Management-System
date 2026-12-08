<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

$errors = [];
$emailOld = '';
$resetToken = trim($_GET['token'] ?? $_POST['token'] ?? '');
$demoResetLink = null;
$pdo = db();

if ($resetToken !== '') {
    // Verify reset token exists and has not expired
    $tokenHash = hash('sha256', $resetToken);
    $stmt = $pdo->prepare(
        'SELECT pr.id, pr.user_id, u.email
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $resetRecord = $stmt->fetch();

    if (!$resetRecord) {
        set_flash('error', 'This password reset link is invalid or has expired. Please request a new one.');
        redirect('forgot-password.php');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $newPass = $_POST['password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!verify_csrf()) {
            $errors['form'] = 'Invalid security token. Please try again.';
        } else {
            [$okPass, $errPass] = validate_password_strength($newPass, 'New Password');
            if (!$okPass) $errors['password'] = $errPass;
            if ($confirmPass === '') {
                $errors['confirm_password'] = 'Please confirm your new password.';
            } elseif ($newPass !== $confirmPass) {
                $errors['confirm_password'] = 'Passwords do not match.';
            }

            if (!$errors) {
                $pdo->beginTransaction();
                try {
                    $upUser = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $upUser->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$resetRecord['user_id']]);

                    $upReset = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
                    $upReset->execute([(int)$resetRecord['id']]);
                    $pdo->commit();

                    set_flash('success', 'Your password has been reset successfully. You may now log in.');
                    redirect('login.php');
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    error_log('Reset failed: ' . $e->getMessage());
                    $errors['form'] = 'Unable to reset password right now. Please try again.';
                }
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailOld = $_POST['email'] ?? '';
    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        [$okEmail, $errEmail, $cleanEmail] = validate_email_address($emailOld, 'Email Address');
        if (!$okEmail) {
            $errors['email'] = $errEmail;
        } else {
            $uStmt = $pdo->prepare('SELECT id, role FROM users WHERE email = ? AND status = "active" LIMIT 1');
            $uStmt->execute([$cleanEmail]);
            $u = $uStmt->fetch();

            if ($u && $u['role'] === 'user') {
                $rawToken = bin2hex(random_bytes(24));
                $tokenHash = hash('sha256', $rawToken);
                $ins = $pdo->prepare(
                    'INSERT INTO password_resets (user_id, token_hash, expires_at)
                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
                );
                $ins->execute([(int)$u['id'], $tokenHash]);
                $demoResetLink = 'forgot-password.php?token=' . urlencode($rawToken);
            }
            set_flash('success', 'If an active user account exists for that email, reset instructions are ready below.');
        }
    }
}

$pageTitle = 'Forgot Password | Eventre';
$activeNav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-card-header">
      <div class="auth-icon"><i class="fa fa-key"></i></div>
      <h2><?= $resetToken !== '' ? 'Reset Password' : 'Forgot Password?' ?></h2>
      <p><?= $resetToken !== '' ? 'Choose a strong new password for your account.' : 'Enter your registered email address to reset your password.' ?></p>
    </div>

    <?php if (!empty($errors['form'])): ?>
      <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <?php if ($demoResetLink): ?>
      <div class="app-alert app-alert-info">
        <div>
          <strong>Local Reset Link Ready:</strong><br>
          <a href="<?= e($demoResetLink) ?>" style="color:var(--ev-primary);font-weight:700;">Click here to reset your password now</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($resetToken !== ''): ?>
      <form method="POST" action="forgot-password.php" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($resetToken) ?>">

        <div class="form-group-app">
          <label for="newPass">New Password</label>
          <div class="password-wrapper">
            <input type="password" id="newPass" name="password"
                   class="form-control-app <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                   placeholder="Minimum 8 characters" data-rule="password" data-strength-target="resetStrength" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <div class="strength-meter" id="resetStrength">
            <div class="strength-track"><div class="strength-bar"></div></div>
            <span class="strength-label"></span>
          </div>
          <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
        </div>

        <div class="form-group-app">
          <label for="confirmNewPass">Confirm New Password</label>
          <div class="password-wrapper">
            <input type="password" id="confirmNewPass" name="confirm_password"
                   class="form-control-app <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                   placeholder="Confirm new password" data-rule="confirm-password" data-match="newPass" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <?php if (isset($errors['confirm_password'])): ?><span class="field-error"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
        </div>

        <button type="submit" class="btn-eventre w-100">Update Password</button>
      </form>
    <?php else: ?>
      <form method="POST" action="forgot-password.php" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <div class="form-group-app">
          <label for="forgotEmail">Registered Email Address</label>
          <input type="email" id="forgotEmail" name="email"
                 class="form-control-app <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                 placeholder="Enter your registered email" value="<?= e($emailOld) ?>" data-rule="email" required>
          <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>

        <button type="submit" class="btn-eventre w-100">Send Reset Link</button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-4">
      <a href="login.php" class="small" style="color:var(--ev-primary);font-weight:600;">
        <i class="fa fa-arrow-left"></i> Back to Login
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
