ASS<?php
session_start();

// Security headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Log logout if user was logged in
if (isset($_SESSION['user_id'])) {
    try {
        $dsn = "mysql:host=localhost:3306;dbname=secure_login;charset=utf8mb4";
        $dbUser = "root";
        $dbPass = "";
        
        $pdo = new PDO($dsn, $dbUser, $dbPass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Log logout activity
        $stmt = $pdo->prepare("INSERT INTO logout_logs (user_id, ip_address, user_agent, session_duration) VALUES (?, ?, ?, ?)");
        $sessionDuration = isset($_SESSION['login_time']) ? (time() - $_SESSION['login_time']) : 0;
        $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'], $sessionDuration]);
        
    } catch (PDOException $e) {
        // Continue with logout even if logging fails
        error_log("Logout DB error: " . $e->getMessage());
    }
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: index.html?msg=logged_out");
exit();
?> 