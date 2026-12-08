<?php
require_once __DIR__ . '/includes/auth.php';

logout_user();
start_secure_session();
set_flash('success', 'You have been logged out securely.');
redirect('login.php');
