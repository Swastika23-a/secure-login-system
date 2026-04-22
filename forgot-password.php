<?php
ob_start();

require_once 'config.php';
require_once 'recaptcha_helper.php';
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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
$recaptchaCheck = verifyRecaptcha($recaptchaToken, 'forgot_password');

if (!$recaptchaCheck['success']) {
    jsonResponse(false, $recaptchaCheck['message']);
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.');
}

try {
    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Don't reveal whether email exists
    if (!$user) {
        jsonResponse(true, 'If that email exists, a password reset link has been sent.', 'index.html');
    }

    // Invalidate all old unused tokens for this user
    $stmt = $pdo->prepare("UPDATE password_reset_tokens SET used = 1 WHERE user_id = ? AND used = 0");
    $stmt->execute([$user['id']]);

    // Create fresh token
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + 3600);

    $stmt = $pdo->prepare("
        INSERT INTO password_reset_tokens (user_id, token, expires_at, used)
        VALUES (?, ?, ?, 0)
    ");
    $stmt->execute([$user['id'], $token, $expiresAt]);

    $resetLink = "http://localhost:8000/reset-password.php?token=" . urlencode($token);

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'thapaswastika0@gmail.com';
    $mail->Password = 'gvonwvjuqdcxuwro';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom('thapaswastika0@gmail.com', 'Secure Login System');
    $mail->addAddress($email, $user['username']);
    $mail->isHTML(true);
    $mail->Subject = 'Password Reset Link';
    $mail->Body = "
        <p>Hello " . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . ",</p>
        <p>Click the link below to reset your password:</p>
        <p><a href='{$resetLink}'>{$resetLink}</a></p>
        <p>This link will expire in 1 hour. Only the latest reset link will work.</p>
    ";
    $mail->AltBody = "Reset your password using this link: {$resetLink}. This link expires in 1 hour.";

    $mail->send();

    jsonResponse(true, 'Password reset link sent to your email.', 'index.html');

} catch (Exception $e) {
    jsonResponse(false, 'Mail Error: ' . $e->getMessage());
} catch (PDOException $e) {
    jsonResponse(false, 'Database Error: ' . $e->getMessage());
}