<?php
/**
 * Backend Form Validation Helpers
 * Mirrors frontend rules so every form is validated on both client and server.
 */

/**
 * Validate person/display name: letters and spaces only, 2-100 chars.
 */
function validate_name(string $value, string $label = 'Full Name'): array
{
    $clean = trim(preg_replace('/\s+/', ' ', $value));
    if ($clean === '') {
        return [false, $label . ' is required.', $clean];
    }
    if (!preg_match('/^[A-Za-z\s]+$/', $clean)) {
        return [false, $label . ' must contain letters and spaces only (no numbers or symbols).', $clean];
    }
    if (mb_strlen($clean) < 2 || mb_strlen($clean) > 100) {
        return [false, $label . ' must be between 2 and 100 characters.', $clean];
    }
    return [true, '', $clean];
}

/**
 * Validate Sri Lankan phone number:
 * - Numbers only (no spaces, dashes, or '+')
 * - Mobile formats: 07XXXXXXXX (10 digits) or 947XXXXXXXX (11 digits)
 * - Optional landline support (e.g. 0112345678 / 94112345678) for business contact settings
 */
function validate_phone(string $value, string $label = 'Phone Number', bool $allowLandline = false): array
{
    $clean = trim($value);
    if ($clean === '') {
        return [false, $label . ' is required.', $clean];
    }
    if (!preg_match('/^\d+$/', $clean)) {
        return [false, $label . ' must contain numbers only (no letters, spaces, or special characters).', $clean];
    }

    $mobilePattern = '/^(?:07\d{8}|947\d{8})$/';
    $landlinePattern = '/^(?:0[1-9]\d{8}|94[1-9]\d{8})$/';

    if ($allowLandline) {
        if (!preg_match($mobilePattern, $clean) && !preg_match($landlinePattern, $clean)) {
            return [false, 'Enter a valid Sri Lankan phone number (07XXXXXXXX, 947XXXXXXXX, or 10-digit landline).', $clean];
        }
    } else {
        if (!preg_match($mobilePattern, $clean)) {
            return [false, 'Enter a valid Sri Lankan mobile number: 07XXXXXXXX (10 digits) or 947XXXXXXXX (11 digits).', $clean];
        }
    }

    return [true, '', $clean];
}

/**
 * Validate email address format.
 */
function validate_email_address(string $value, string $label = 'Email Address'): array
{
    $clean = trim(strtolower($value));
    if ($clean === '') {
        return [false, $label . ' is required.', $clean];
    }
    if (strlen($clean) > 150 || !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Please enter a valid email address.', $clean];
    }
    return [true, '', $clean];
}

/**
 * Validate password strength: >= 8 chars, uppercase, lowercase, digit, special char.
 */
function validate_password_strength(string $value, string $label = 'Password'): array
{
    if ($value === '') {
        return [false, $label . ' is required.'];
    }
    if (strlen($value) < 8) {
        return [false, $label . ' must be at least 8 characters long.'];
    }
    if (!preg_match('/[A-Z]/', $value)) {
        return [false, $label . ' must include at least one uppercase letter.'];
    }
    if (!preg_match('/[a-z]/', $value)) {
        return [false, $label . ' must include at least one lowercase letter.'];
    }
    if (!preg_match('/\d/', $value)) {
        return [false, $label . ' must include at least one number.'];
    }
    if (!preg_match('/[^A-Za-z0-9]/', $value)) {
        return [false, $label . ' must include at least one special character.'];
    }
    return [true, ''];
}

/**
 * Validate required text within min/max length.
 */
function validate_required_text(string $value, string $label, int $min = 1, int $max = 255): array
{
    $clean = trim($value);
    if ($clean === '') {
        return [false, $label . ' is required.', $clean];
    }
    $len = mb_strlen($clean);
    if ($len < $min || $len > $max) {
        return [false, $label . " must be between {$min} and {$max} characters.", $clean];
    }
    return [true, '', $clean];
}

/**
 * Validate YYYY-MM-DD date string.
 */
function validate_date_value(string $value, string $label = 'Date', bool $mustBeFutureOrToday = false): array
{
    $clean = trim($value);
    if ($clean === '') {
        return [false, $label . ' is required.', $clean];
    }
    $dt = DateTime::createFromFormat('Y-m-d', $clean);
    if (!$dt || $dt->format('Y-m-d') !== $clean) {
        return [false, 'Please enter a valid ' . strtolower($label) . '.', $clean];
    }
    if ($mustBeFutureOrToday) {
        $today = new DateTime('today');
        if ($dt < $today) {
            return [false, $label . ' cannot be in the past.', $clean];
        }
    }
    return [true, '', $clean];
}
