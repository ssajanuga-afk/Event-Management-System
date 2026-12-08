<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();
$settings = get_site_settings();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        $section = $_POST['section'] ?? 'site';

        if ($section === 'site') {
            [$okSite, $errSite, $siteName] = validate_required_text($_POST['site_name'] ?? '', 'Website Name', 2, 80);
            [$okEmail, $errEmail, $contactEmail] = validate_email_address($_POST['contact_email'] ?? '', 'Contact Email');
            [$okPhone, $errPhone, $contactPhone] = validate_phone($_POST['contact_phone'] ?? '', 'Contact Phone', true);
            [$okAddr, $errAddr, $contactAddr] = validate_required_text($_POST['contact_address'] ?? '', 'Address', 5, 255);
            $bookingFee = filter_var($_POST['booking_fee'] ?? '', FILTER_VALIDATE_FLOAT);

            if (!$okSite) $errors['site_name'] = $errSite;
            if (!$okEmail) $errors['contact_email'] = $errEmail;
            if (!$okPhone) $errors['contact_phone'] = $errPhone;
            if (!$okAddr) $errors['contact_address'] = $errAddr;
            if ($bookingFee === false || $bookingFee < 0) $errors['booking_fee'] = 'Booking fee must be 0 or greater.';

            if (!$errors) {
                $pairs = [
                    'site_name' => $siteName,
                    'contact_email' => $contactEmail,
                    'contact_phone' => $contactPhone,
                    'contact_address' => $contactAddr,
                    'booking_fee' => (string)$bookingFee,
                    'enable_card' => !empty($_POST['enable_card']) ? '1' : '0',
                    'enable_bank' => !empty($_POST['enable_bank']) ? '1' : '0',
                    'enable_cash' => !empty($_POST['enable_cash']) ? '1' : '0',
                    'bank_name' => trim($_POST['bank_name'] ?? 'Commercial Bank of Ceylon'),
                    'bank_account_name' => trim($_POST['bank_account_name'] ?? 'Eventre Events'),
                    'bank_account_number' => trim($_POST['bank_account_number'] ?? '1000456789'),
                    'bank_branch' => trim($_POST['bank_branch'] ?? 'Colombo Fort'),
                ];
                $stmt = $pdo->prepare(
                    'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
                );
                foreach ($pairs as $k => $v) {
                    $stmt->execute([$k, $v]);
                }
                set_flash('success', 'Website & payment settings saved to database.');
                redirect('admin-settings.php');
            }
        } elseif ($section === 'password') {
            $cur = $_POST['current_password'] ?? '';
            $newP = $_POST['new_password'] ?? '';
            $conf = $_POST['confirm_password'] ?? '';
            [$okNew, $errNew] = validate_password_strength($newP, 'New Password');
            if (!$okNew) $errors['new_password'] = $errNew;
            if ($newP !== $conf) $errors['confirm_password'] = 'Passwords do not match.';

            if (!$errors) {
                $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
                $st->execute([(int)$admin['id']]);
                $hash = $st->fetchColumn();
                if (!$hash || !password_verify($cur, $hash)) {
                    $errors['current_password'] = 'Current password is incorrect.';
                } else {
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                        ->execute([password_hash($newP, PASSWORD_DEFAULT), (int)$admin['id']]);
                    set_flash('success', 'Administrator password updated.');
                    redirect('admin-settings.php');
                }
            }
        }
    }
}

render_admin_portal_start('Admin Settings', 'settings', $admin);
?>

<?php if (!empty($errors['form'])): ?>
  <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
<?php endif; ?>

<div class="row">
  <div class="col-lg-7 mb-4">
    <div class="app-card h-100 mb-0">
      <h4 class="form-section-title">Website &amp; Payment Settings</h4>
      <form method="POST" action="admin-settings.php" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="site">

        <div class="row">
          <div class="col-md-6 form-group-app">
            <label for="siteName">Website Name</label>
            <input type="text" id="siteName" name="site_name" class="form-control-app <?= isset($errors['site_name']) ? 'is-invalid' : '' ?>"
                   value="<?= e($settings['site_name'] ?? 'Eventre') ?>" data-rule="required" required>
            <?php if (isset($errors['site_name'])): ?><span class="field-error"><?= e($errors['site_name']) ?></span><?php endif; ?>
          </div>
          <div class="col-md-6 form-group-app">
            <label for="bookingFee">Booking Fee (LKR)</label>
            <input type="number" step="0.01" min="0" id="bookingFee" name="booking_fee" class="form-control-app <?= isset($errors['booking_fee']) ? 'is-invalid' : '' ?>"
                   value="<?= e($settings['booking_fee'] ?? '200') ?>" data-rule="number" required>
            <?php if (isset($errors['booking_fee'])): ?><span class="field-error"><?= e($errors['booking_fee']) ?></span><?php endif; ?>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 form-group-app">
            <label for="contactEmail">Support Email</label>
            <input type="email" id="contactEmail" name="contact_email" class="form-control-app <?= isset($errors['contact_email']) ? 'is-invalid' : '' ?>"
                   value="<?= e($settings['contact_email'] ?? 'info@eventre.lk') ?>" data-rule="email" required>
            <?php if (isset($errors['contact_email'])): ?><span class="field-error"><?= e($errors['contact_email']) ?></span><?php endif; ?>
          </div>
          <div class="col-md-6 form-group-app">
            <label for="contactPhone">Support Phone (Sri Lanka)</label>
            <input type="tel" id="contactPhone" name="contact_phone" maxlength="11" class="form-control-app <?= isset($errors['contact_phone']) ? 'is-invalid' : '' ?>"
                   value="<?= e($settings['contact_phone'] ?? '0112345678') ?>" data-rule="phone" data-allow-landline="true" required>
            <?php if (isset($errors['contact_phone'])): ?><span class="field-error"><?= e($errors['contact_phone']) ?></span><?php endif; ?>
          </div>
        </div>

        <div class="form-group-app">
          <label for="contactAddr">Office Address</label>
          <input type="text" id="contactAddr" name="contact_address" class="form-control-app"
                 value="<?= e($settings['contact_address'] ?? '') ?>" data-rule="required" required>
        </div>

        <h5 class="mt-4 mb-3" style="color:var(--ev-navy);">Enabled Payment Methods</h5>
        <div class="d-flex flex-wrap gap-3 mb-3">
          <label class="mr-4"><input type="checkbox" name="enable_card" value="1" <?= ($settings['enable_card'] ?? '1') === '1' ? 'checked' : '' ?>> Credit / Debit Card</label>
          <label class="mr-4"><input type="checkbox" name="enable_bank" value="1" <?= ($settings['enable_bank'] ?? '1') === '1' ? 'checked' : '' ?>> Bank Transfer</label>
          <label><input type="checkbox" name="enable_cash" value="1" <?= ($settings['enable_cash'] ?? '1') === '1' ? 'checked' : '' ?>> Pay at Entrance</label>
        </div>

        <div class="row">
          <div class="col-md-6 form-group-app">
            <label for="bankName">Bank Name</label>
            <input type="text" id="bankName" name="bank_name" class="form-control-app" value="<?= e($settings['bank_name'] ?? '') ?>">
          </div>
          <div class="col-md-6 form-group-app">
            <label for="bankAcct">Account Number</label>
            <input type="text" id="bankAcct" name="bank_account_number" class="form-control-app" value="<?= e($settings['bank_account_number'] ?? '') ?>">
          </div>
        </div>

        <button type="submit" class="btn-eventre">Save Website Settings</button>
      </form>
    </div>
  </div>

  <div class="col-lg-5 mb-4">
    <div class="app-card h-100 mb-0">
      <h4 class="form-section-title">Change Admin Password</h4>
      <form method="POST" action="admin-settings.php" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="password">

        <div class="form-group-app">
          <label for="admCur">Current Password</label>
          <div class="password-wrapper">
            <input type="password" id="admCur" name="current_password" class="form-control-app <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" data-rule="required" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <?php if (isset($errors['current_password'])): ?><span class="field-error"><?= e($errors['current_password']) ?></span><?php endif; ?>
        </div>

        <div class="form-group-app">
          <label for="admNew">New Password</label>
          <div class="password-wrapper">
            <input type="password" id="admNew" name="new_password" class="form-control-app <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" data-rule="password" data-strength-target="admStrength" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <div class="strength-meter" id="admStrength"><div class="strength-track"><div class="strength-bar"></div></div><span class="strength-label"></span></div>
          <?php if (isset($errors['new_password'])): ?><span class="field-error"><?= e($errors['new_password']) ?></span><?php endif; ?>
        </div>

        <div class="form-group-app">
          <label for="admConf">Confirm New Password</label>
          <div class="password-wrapper">
            <input type="password" id="admConf" name="confirm_password" class="form-control-app <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" data-rule="confirm-password" data-match="admNew" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye"></i></button>
          </div>
          <?php if (isset($errors['confirm_password'])): ?><span class="field-error"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
        </div>

        <button type="submit" class="btn-navy w-100">Update Admin Password</button>
      </form>
    </div>
  </div>
</div>

<?php render_admin_portal_end(); ?>
