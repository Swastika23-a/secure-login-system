<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'config.php';
require_once 'recaptcha_helper.php';
session_start();

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

function jsonResponse($success, $message, $redirect = null) {
    header('Content-Type: application/json');
    $response = [
        'success' => $success,
        'message' => $message
    ];

    if ($redirect) {
        $response['redirect'] = $redirect;
    }

    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
$recaptchaCheck = verifyRecaptcha($recaptchaToken, 'verify_register_otp');

if (!$recaptchaCheck['success']) {
    jsonResponse(false, $recaptchaCheck['message']);
}

$otp = trim($_POST['otp'] ?? '');

if (!preg_match('/^\d{6}$/', $otp)) {
    jsonResponse(false, 'Please enter a valid 6-digit OTP.');
}

if (!isset($_SESSION['register_otp'], $_SESSION['register_otp_time'], $_SESSION['user_id'])) {
    jsonResponse(false, 'No OTP session found. Please register again.');
}

if (time() - $_SESSION['register_otp_time'] > 600) {
    unset($_SESSION['register_otp'], $_SESSION['register_otp_time']);
    jsonResponse(false, 'OTP expired. Please register again.');
}

if ($otp !== $_SESSION['register_otp']) {
    jsonResponse(false, 'Invalid OTP. Please check your email and try again.');
}

try {
    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Optional: mark user as verified instead of enabling MFA here if your DB supports it.
    $stmt = $pdo->prepare('UPDATE users SET mfa_enabled = TRUE WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);

    unset(
        $_SESSION['register_otp'],
        $_SESSION['register_otp_time'],
        $_SESSION['register_email'],
        $_SESSION['user_id']
    );

    jsonResponse(true, 'Registration verified successfully. You can now log in.', 'index.html?msg=registered');
} catch (PDOException $e) {
    jsonResponse(false, 'Database error occurred: ' . $e->getMessage());
}