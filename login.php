<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin-dashboard.php' : 'dashboard.php');
}

$errors = [];
$emailOld = $_COOKIE['eventre_remember_email'] ?? '';
$nextUrl = $_GET['next'] ?? $_POST['next'] ?? '';

if ($nextUrl !== '' && (str_contains($nextUrl, '://') || str_starts_with($nextUrl, '//'))) {
    $nextUrl = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailOld = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please refresh and try again.';
    } else {
        [$okEmail, $errEmail, $cleanEmail] = validate_email_address($emailOld, 'Email Address');
        if (!$okEmail) $errors['email'] = $errEmail;
        if ($password === '') $errors['password'] = 'Password is required.';

        if (!$errors) {
            $stmt = db()->prepare(
                'SELECT id, full_name, email, password_hash, role, status
                 FROM users WHERE email = ? LIMIT 1'
            );
            $stmt->execute([$cleanEmail]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors['form'] = 'Invalid email address or password.';
            } elseif ($user['status'] !== 'active') {
                $errors['form'] = 'Your account is currently inactive. Please contact support.';
            } else {
                if ($remember) {
                    setcookie('eventre_remember_email', $cleanEmail, time() + (86400 * 30), '/', '', false, true);
                } else {
                    setcookie('eventre_remember_email', '', time() - 3600, '/');
                }

                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

                if ($user['role'] === 'admin') {
                    $isAdminTarget = $nextUrl !== '' && str_starts_with(basename(parse_url($nextUrl, PHP_URL_PATH) ?: ''), 'admin-');
                    redirect($isAdminTarget ? $nextUrl : 'admin-dashboard.php');
                }

                $isUserTarget = $nextUrl !== '' && !str_starts_with(basename(parse_url($nextUrl, PHP_URL_PATH) ?: ''), 'admin-');
                redirect($isUserTarget ? $nextUrl : 'dashboard.php');
            }
        }
    }
}

$pageTitle = 'Login | Eventre';
$activeNav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-card-header">
      <div class="auth-icon"><i class="fa fa-sign-in"></i></div>
      <h2>Welcome Back</h2>
      <p>Sign in to manage your Eventre bookings and e-tickets.</p>
    </div>

    <?php if (!empty($errors['form'])): ?>
      <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

      <div class="form-group-app">
        <label for="loginEmail">Email Address</label>
        <input type="email" id="loginEmail" name="email"
               class="form-control-app <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               placeholder="Enter your email" value="<?= e($emailOld) ?>"
               data-rule="email" required>
        <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
      </div>

      <div class="form-group-app">
        <label for="loginPassword">Password</label>
        <div class="password-wrapper">
          <input type="password" id="loginPassword" name="password"
                 class="form-control-app <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                 placeholder="Enter your password" data-rule="required" required>
          <button type="button" class="password-toggle-btn" aria-label="Show password">
            <i class="fa fa-eye"></i>
          </button>
        </div>
        <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-4">
        <label class="mb-0 small d-flex align-items-center gap-2" style="cursor:pointer;">
          <input type="checkbox" name="remember" value="1" <?= $emailOld !== '' ? 'checked' : '' ?> class="mr-2">
          Remember my email
        </label>
        <a href="forgot-password.php" class="small" style="color:var(--ev-primary);font-weight:600;">Forgot Password?</a>
      </div>

      <button type="submit" class="btn-eventre w-100">Login</button>
    </form>

    <div class="text-center mt-4">
      <p class="small mb-2">
        Don't have an account?
        <a href="signup.php" style="color:var(--ev-primary);font-weight:600;">Create Account</a>
      </p>
      <p class="small text-muted mb-0">
        Demo User: <code>user@eventre.lk</code> / <code>User@1234</code>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
