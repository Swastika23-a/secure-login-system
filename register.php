<?php
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();

require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'config.php';
require_once 'recaptcha_helper.php';

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

function jsonResponse($success, $message, $redirect = null) {
    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: application/json');

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
$recaptchaCheck = verifyRecaptcha($recaptchaToken, 'register');

if (!$recaptchaCheck['success']) {
    jsonResponse(false, $recaptchaCheck['message']);
}

$username = trim($_POST['username'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

$username = filter_var($username, FILTER_SANITIZE_SPECIAL_CHARS);
$email = filter_var($email, FILTER_SANITIZE_EMAIL);

if (!$username || !$email || !$password || !$confirm_password) {
    jsonResponse(false, 'All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Invalid email format.');
}

if (strlen($password) < 8) {
    jsonResponse(false, 'Password must be at least 8 characters long.');
}

if ($password !== $confirm_password) {
    jsonResponse(false, 'Passwords do not match.');
}

if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
    jsonResponse(false, 'Password must include uppercase, lowercase, number, and special character.');
}

try {
    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'Email already registered.');
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'Username already taken.');
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password_hash, password_set_at, created_at)
        VALUES (?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([$username, $email, $password_hash]);

    $user_id = $pdo->lastInsertId();

    $_SESSION['user_id'] = $user_id;
    $_SESSION['register_email'] = $email;
    $_SESSION['register_otp'] = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['register_otp_time'] = time();

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'thapaswastika0@gmail.com';
        $mail->Password = 'gqlarwnnoozxyunx';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom('thapaswastika0@gmail.com', 'Secure Login System');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Your Registration OTP Code';
        $mail->Body = '
            <p>Your OTP is: <b>' . htmlspecialchars($_SESSION['register_otp'], ENT_QUOTES, 'UTF-8') . '</b></p>
            <p>This code is valid for 10 minutes.</p>
        ';
        $mail->AltBody = 'Your OTP is: ' . $_SESSION['register_otp'] . '. This code is valid for 10 minutes.';

        $mail->send();

        jsonResponse(true, 'Registration successful. OTP sent to your email.', 'verify-register-otp.html');
    } catch (Exception $e) {
        jsonResponse(false, 'Mail Error: ' . $mail->ErrorInfo);
    }

} catch (PDOException $e) {
    jsonResponse(false, 'Database Error: ' . $e->getMessage());
}

ob_end_flush();