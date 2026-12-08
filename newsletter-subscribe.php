<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

$redirectTo = basename($_POST['redirect_to'] ?? 'index.php');
if (!preg_match('/^[A-Za-z0-9_-]+\.php$/', $redirectTo)) {
    $redirectTo = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($redirectTo);
}

if (!verify_csrf()) {
    set_flash('error', 'Invalid form submission. Please try again.');
    redirect($redirectTo);
}

[$ok, $err, $email] = validate_email_address($_POST['newsletter_email'] ?? '', 'Email');
if (!$ok) {
    set_flash('error', $err);
    redirect($redirectTo);
}

try {
    $check = db()->prepare('SELECT id FROM newsletter_subscribers WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        set_flash('info', 'You are already subscribed to Eventre updates.');
    } else {
        $ins = db()->prepare('INSERT INTO newsletter_subscribers (email) VALUES (?)');
        $ins->execute([$email]);
        set_flash('success', 'Thank you for subscribing to Eventre event updates!');
    }
} catch (Throwable $e) {
    error_log('Newsletter error: ' . $e->getMessage());
    set_flash('error', 'Unable to save subscription right now. Please try again.');
}

redirect($redirectTo);
