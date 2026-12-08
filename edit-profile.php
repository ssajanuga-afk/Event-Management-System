<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';
require_once __DIR__ . '/includes/user-sidebar.php';

$user = require_user();
$pdo = db();
$errors = [];

$avatars = [
    'images/speakers/speaker-thumb-one.jpg',
    'images/speakers/speaker-thumb-two.jpg',
    'images/speakers/speaker-thumb-three.jpg',
    'images/speakers/speaker-thumb-four.jpg',
    'images/speakers/speaker-thumb-five.jpg',
    'images/speakers/speaker-thumb-six.jpg',
];

$old = [
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'phone' => $user['phone'],
    'country' => $user['country'],
    'address' => $user['address'] ?? '',
    'avatar' => $user['avatar'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = $_POST['full_name'] ?? '';
    $old['email'] = $_POST['email'] ?? '';
    $old['phone'] = $_POST['phone'] ?? '';
    $old['country'] = $_POST['country'] ?? 'Sri Lanka';
    $old['address'] = $_POST['address'] ?? '';
    $old['avatar'] = $_POST['avatar'] ?? $user['avatar'];

    if (!verify_csrf()) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        [$okName, $errName, $cleanName] = validate_name($old['full_name'], 'Full Name');
        [$okEmail, $errEmail, $cleanEmail] = validate_email_address($old['email'], 'Email Address');
        [$okPhone, $errPhone, $cleanPhone] = validate_phone($old['phone'], 'Phone Number');
        [$okCountry, $errCountry, $cleanCountry] = validate_required_text($old['country'], 'Country', 2, 80);

        if (!$okName) $errors['full_name'] = $errName;
        if (!$okEmail) $errors['email'] = $errEmail;
        if (!$okPhone) $errors['phone'] = $errPhone;
        if (!$okCountry) $errors['country'] = $errCountry;

        $cleanAddr = trim($old['address']);
        if ($cleanAddr !== '' && mb_strlen($cleanAddr) > 255) {
            $errors['address'] = 'Address cannot exceed 255 characters.';
        }

        if (!in_array($old['avatar'], $avatars, true)) {
            $old['avatar'] = $avatars[0];
        }

        if (!$errors) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$cleanEmail, (int)$user['id']]);
            if ($dup->fetch()) {
                $errors['email'] = 'That email address is already registered to another user.';
            } else {
                $upd = $pdo->prepare(
                    'UPDATE users SET full_name = ?, email = ?, phone = ?, country = ?, address = ?, avatar = ? WHERE id = ?'
                );
                $upd->execute([$cleanName, $cleanEmail, $cleanPhone, $cleanCountry, $cleanAddr ?: null, $old['avatar'], (int)$user['id']]);
                $_SESSION['user_name'] = $cleanName;
                set_flash('success', 'Your profile has been updated successfully.');
                redirect('edit-profile.php');
            }
        }
    }
}

render_user_portal_start('Edit Profile', 'profile', $user);
?>

<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="app-card">
      <h4 class="form-section-title">Update Personal Information</h4>
      <?php if (!empty($errors['form'])): ?>
        <div class="app-alert app-alert-error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="POST" action="edit-profile.php" data-validate="true" novalidate>
        <?= csrf_field() ?>

        <div class="form-group-app">
          <label>Select Profile Avatar</label>
          <div class="d-flex flex-wrap gap-3">
            <?php foreach ($avatars as $idx => $av): ?>
              <label class="mr-3 mb-2 text-center" style="cursor:pointer;">
                <input type="radio" name="avatar" value="<?= e($av) ?>" class="d-none" <?= $old['avatar'] === $av ? 'checked' : '' ?>>
                <img src="<?= e($av) ?>" alt="Avatar <?= $idx + 1 ?>" class="rounded-circle avatar-choice"
                     style="width:62px;height:62px;object-fit:cover;border:3px solid <?= $old['avatar'] === $av ? 'var(--ev-primary)' : '#cbd5e1' ?>;">
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 form-group-app">
            <label for="profileName">Full Name</label>
            <input type="text" id="profileName" name="full_name"
                   class="form-control-app <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['full_name']) ?>" data-rule="name" required>
            <?php if (isset($errors['full_name'])): ?><span class="field-error"><?= e($errors['full_name']) ?></span><?php endif; ?>
          </div>

          <div class="col-md-6 form-group-app">
            <label for="profileEmail">Email Address</label>
            <input type="email" id="profileEmail" name="email"
                   class="form-control-app <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['email']) ?>" data-rule="email" required>
            <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 form-group-app">
            <label for="profilePhone">Phone Number (Sri Lanka)</label>
            <input type="tel" id="profilePhone" name="phone" maxlength="11"
                   class="form-control-app <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                   placeholder="0771234567 or 94771234567"
                   value="<?= e($old['phone']) ?>" data-rule="phone" required>
            <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
          </div>

          <div class="col-md-6 form-group-app">
            <label for="profileCountry">Country</label>
            <select id="profileCountry" name="country" class="form-control-app" data-rule="required" required>
              <?php foreach (['Sri Lanka', 'India', 'United Kingdom', 'United States', 'Australia', 'Other'] as $c): ?>
                <option value="<?= e($c) ?>" <?= $old['country'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group-app">
          <label for="profileAddress">Address</label>
          <textarea id="profileAddress" name="address" rows="3"
                    class="form-control-app <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                    placeholder="Street address, city"><?= e($old['address']) ?></textarea>
          <?php if (isset($errors['address'])): ?><span class="field-error"><?= e($errors['address']) ?></span><?php endif; ?>
        </div>

        <button type="submit" class="btn-eventre mr-2">Save Changes</button>
        <a href="dashboard.php" class="btn-eventre-outline">Back to Dashboard</a>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>
document.querySelectorAll("input[name=\'avatar\']").forEach(function (radio) {
  radio.addEventListener("change", function () {
    document.querySelectorAll(".avatar-choice").forEach(function (img) {
      img.style.borderColor = "#cbd5e1";
    });
    var img = this.parentElement.querySelector("img");
    if (img) img.style.borderColor = "var(--ev-primary)";
  });
});
</script>';
render_user_portal_end($extraScripts);
?>
