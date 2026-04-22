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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Not authenticated.");
}

// reCAPTCHA verification
$recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
$recaptchaCheck = verifyRecaptcha($recaptchaToken, 'mfa_setup');
if (!$recaptchaCheck['success']) {
    die($recaptchaCheck['message']);
}

// Input validation
$code = trim($_POST['code'] ?? '');

if (empty($code)) {
    die("OTP is required.");
}

if (!preg_match('/^\d{6}$/', $code)) {
    die("Please enter a valid 6-digit OTP.");
}

if (!isset($_SESSION['mfa_otp']) || !isset($_SESSION['mfa_otp_time'])) {
    die("No OTP session found. Please request a new OTP.");
}

if (time() - $_SESSION['mfa_otp_time'] > 600) {
    unset($_SESSION['mfa_otp'], $_SESSION['mfa_otp_time']);
    die("OTP expired. Please request a new OTP.");
}

if ($code !== $_SESSION['mfa_otp']) {
    die("Invalid OTP. Please check your email and try again.");
}

// Database connection
$dsn = "mysql:host=localhost:3306;dbname=secure_login;charset=utf8mb4";
$dbUser = "root";
$dbPass = "";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("UPDATE users SET mfa_enabled = TRUE WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);

    unset($_SESSION['mfa_otp'], $_SESSION['mfa_otp_time']);

    echo "Two-factor authentication has been enabled successfully!";
} catch (PDOException $e) {
    die("Database error occurred: " . $e->getMessage());
}
?>