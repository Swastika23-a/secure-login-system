<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    session_start();

    require_once 'config.php';
    require_once 'recaptcha_helper.php';

    // Default session values
    $_SESSION['mfa_verified'] = $_SESSION['mfa_verified'] ?? false;

    // Security headers
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");

    // Prevent session fixation
    if (!isset($_SESSION['initiated'])) {
        session_regenerate_id(true);
        $_SESSION['initiated'] = true;
    }

    function jsonResponse($success, $message, $redirect = null) {
        header('Content-Type: application/json');
        $res = [
            'success' => $success,
            'message' => $message
        ];

        if ($redirect) {
            $res['redirect'] = $redirect;
        }

        echo json_encode($res);
        exit();
    }

    $mfaVerified = $_SESSION['mfa_verified'] ?? false;

    // Already logged in
    if (!empty($_SESSION['user_id']) && $mfaVerified) {
        jsonResponse(true, 'Already logged in.', 'dashboard.php');
    }

    // Only allow POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Invalid request method.');
    }

    // reCAPTCHA check
    $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
    if (!$recaptchaToken) {
        jsonResponse(false, 'Missing reCAPTCHA token.');
    }

    $recaptchaCheck = verifyRecaptcha($recaptchaToken, 'login');
    if (!$recaptchaCheck['success']) {
        jsonResponse(false, $recaptchaCheck['message']);
    }

    // Input validation
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        jsonResponse(false, 'Email and password are required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Invalid email format.');
    }

    // DB connection
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $dbUser = DB_USER;
    $dbPass = DB_PASS;

    $pdo = new PDO($dsn, $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch user
    $stmt = $pdo->prepare("
        SELECT id, username, email, password_hash, login_attempts, last_attempt, mfa_enabled, password_set_at
        FROM users
        WHERE email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        jsonResponse(false, 'Invalid email or password.');
    }

    // Password expiry check
    if (!empty($user['password_set_at']) && strtotime($user['password_set_at']) < strtotime('-90 days')) {
        jsonResponse(false, 'Your password has expired. Please reset your password.');
    }

    // Brute-force protection
    if (
        (int)$user['login_attempts'] >= MAX_LOGIN_ATTEMPTS &&
        !empty($user['last_attempt']) &&
        strtotime($user['last_attempt']) > time() - LOCKOUT_DURATION
    ) {
        $wait = ceil((LOCKOUT_DURATION - (time() - strtotime($user['last_attempt']))) / 60);
        jsonResponse(false, "Account locked. Try again in {$wait} minute(s).");
    }

    // Password check
    if (!password_verify($password, $user['password_hash'])) {
        $stmt = $pdo->prepare("
            UPDATE users
            SET login_attempts = login_attempts + 1, last_attempt = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$user['id']]);

        $stmt = $pdo->prepare("
            INSERT INTO login_logs (user_id, ip_address, user_agent, status)
            VALUES (?, ?, ?, 'failed')
        ");
        $stmt->execute([
            $user['id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        jsonResponse(false, 'Invalid email or password.');
    }

    // Reset login attempts
    $stmt = $pdo->prepare("
        UPDATE users
        SET login_attempts = 0, last_login = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$user['id']]);

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['login_time'] = time();

    // Log success
    $stmt = $pdo->prepare("
        INSERT INTO login_logs (user_id, ip_address, user_agent, status)
        VALUES (?, ?, ?, 'success')
    ");
    $stmt->execute([
        $user['id'],
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);

    // MFA flow
    if (!empty($user['mfa_enabled'])) {
        $otp = random_int(100000, 999999);

        $_SESSION['mfa_otp'] = (string)$otp;
        $_SESSION['mfa_otp_time'] = time();
        $_SESSION['mfa_pending'] = true;
        $_SESSION['mfa_verified'] = false;

        // Temporary local testing method
        // Replace with PHPMailer if you want real email sending here
        mail($user['email'], "Your OTP Code", "Your OTP code is $otp. Valid for 5 minutes.");

        jsonResponse(true, 'OTP sent to your email.', 'mfa-verify.html');
    }

    $_SESSION['mfa_verified'] = true;
    jsonResponse(true, 'Login successful!', 'dashboard.php');

} catch (Throwable $e) {
    error_log("Login error: " . $e->getMessage());

    http_response_code(500);
    header('Content-Type: application/json');

    echo json_encode([
        'success' => false,
        'message' => 'Internal Server Error.'
    ]);
    exit();
}
?>