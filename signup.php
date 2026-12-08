<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin-dashboard.php' : 'dashboard.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = $_POST['full_name'] ?? '';
    $old['email'] = $_POST['email'] ?? '';
    $old['phone'] = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please refresh and try again.';
    } else {
        [$okName, $errName, $cleanName] = validate_name($old['full_name'], 'Full Name');
        [$okEmail, $errEmail, $cleanEmail] = validate_email_address($old['email'], 'Email Address');
        [$okPhone, $errPhone, $cleanPhone] = validate_phone($old['phone'], 'Phone Number');
        [$okPass, $errPass] = validate_password_strength($password, 'Password');

        if (!$okName) $errors['full_name'] = $errName;
        if (!$okEmail) $errors['email'] = $errEmail;
        if (!$okPhone) $errors['phone'] = $errPhone;
        if (!$okPass) $errors['password'] = $errPass;

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Please confirm your password.';
        } elseif ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if (!$errors) {
            $pdo = db();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$cleanEmail]);
            if ($check->fetch()) {
                $errors['email'] = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare(
                    'INSERT INTO users (full_name, email, phone, password_hash, role, status)
                     VALUES (?, ?, ?, ?, "user", "active")'
                );
                $ins->execute([$cleanName, $cleanEmail, $cleanPhone, $hash]);
                $newId = (int)$pdo->lastInsertId();

                login_user([
                    'id' => $newId,
                    'full_name' => $cleanName,
                    'role' => 'user',
                ]);

                set_flash('success', 'Welcome to Eventre, ' . $cleanName . '! Your account has been created.');
                redirect('dashboard.php');
            }
        }
    }
}

$pageTitle = 'Sign Up | Eventre';
$activeNav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-card-header">
      <div class="auth-icon"><i class="fa fa-user-plus"></i></div>
      <h2>Create Account</h2>
      <p>Join Eventre to book tickets and manage your event passes.</p>
    </div>

    <?php if (!empty($errors['form'])): ?>
      <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="POST" action="signup.php" data-validate="true" novalidate>
      <?= csrf_field() ?>

      <div class="form-group-app">
        <label for="fullName">Full Name</label>
        <input type="text" id="fullName" name="full_name"
               class="form-control-app <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
               placeholder="e.g. Kasun Perera" value="<?= e($old['full_name']) ?>"
               data-rule="name" required>
        <span class="field-hint">Letters and spaces only.</span>
        <?php if (isset($errors['full_name'])): ?><span class="field-error"><?= e($errors['full_name']) ?></span><?php endif; ?>
      </div>

      <div class="form-group-app">
        <label for="signupEmail">Email Address</label>
        <input type="email" id="signupEmail" name="email"
               class="form-control-app <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               placeholder="you@example.com" value="<?= e($old['email']) ?>"
               data-rule="email" required>
        <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
      </div>

      <div class="form-group-app">
        <label for="signupPhone">Phone Number (Sri Lanka)</label>
        <input type="tel" id="signupPhone" name="phone"
               class="form-control-app <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
               placeholder="0771234567 or 94771234567" maxlength="11" value="<?= e($old['phone']) ?>"
               data-rule="phone" required>
        <span class="field-hint">Numbers only: 07XXXXXXXX (10 digits) or 947XXXXXXXX (11 digits).</span>
        <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
      </div>

      <div class="form-group-app">
        <label for="signupPassword">Password</label>
        <div class="password-wrapper">
          <input type="password" id="signupPassword" name="password"
                 class="form-control-app <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                 placeholder="Minimum 8 characters"
                 data-rule="password" data-strength-target="signupStrength" required>
          <button type="button" class="password-toggle-btn" aria-label="Show password">
            <i class="fa fa-eye"></i>
          </button>
        </div>
        <div class="strength-meter" id="signupStrength">
          <div class="strength-track"><div class="strength-bar"></div></div>
          <span class="strength-label"></span>
        </div>
        <span class="field-hint">At least 8 characters with uppercase, lowercase, number, and symbol.</span>
        <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
      </div>

      <div class="form-group-app">
        <label for="confirmPassword">Confirm Password</label>
        <div class="password-wrapper">
          <input type="password" id="confirmPassword" name="confirm_password"
                 class="form-control-app <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                 placeholder="Re-enter your password"
                 data-rule="confirm-password" data-match="signupPassword" required>
          <button type="button" class="password-toggle-btn" aria-label="Show password">
            <i class="fa fa-eye"></i>
          </button>
        </div>
        <?php if (isset($errors['confirm_password'])): ?><span class="field-error"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
      </div>

      <button type="submit" class="btn-eventre w-100 mt-2">Create Account</button>
    </form>

    <div class="text-center mt-4">
      <p class="small mb-0">
        Already have an account?
        <a href="login.php" style="color:var(--ev-primary);font-weight:600;">Login here</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
