<?php
require_once 'config.php';
require_once 'recaptcha_helper.php';
session_start();

// Security headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}

// Check MFA session
if (!isset($_SESSION['mfa_pending']) || !$_SESSION['mfa_pending']) {
    header("Location: index.html");
    exit();
}

// reCAPTCHA
$recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
$recaptchaCheck = verifyRecaptcha($recaptchaToken, 'mfa_verify');

if (!$recaptchaCheck['success']) {
    die($recaptchaCheck['message']);
}

// Validate OTP
$code = trim($_POST['code'] ?? '');

if (!preg_match('/^\d{6}$/', $code)) {
    die("Invalid code.");
}

if (!isset($_SESSION['mfa_otp'], $_SESSION['mfa_otp_time'])) {
    die("No OTP found.");
}

if (time() - $_SESSION['mfa_otp_time'] > 60) {
    unset($_SESSION['mfa_otp'], $_SESSION['mfa_otp_time']);
    die("OTP expired.");
}

if ($code !== $_SESSION['mfa_otp']) {
    die("Invalid OTP.");
}

// Success
unset($_SESSION['mfa_otp'], $_SESSION['mfa_otp_time']);
$_SESSION['mfa_pending'] = false;
$_SESSION['mfa_verified'] = true;

echo "success";
exit();
?>