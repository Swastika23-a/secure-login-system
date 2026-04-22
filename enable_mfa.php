<?php
// Temporary script to enable MFA for a user
// DELETE THIS FILE AFTER USE!

function generateSecret($length = 32) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $secret;
}

$dsn = "mysql:host=localhost:3306;dbname=secure_login;charset=utf8mb4";
$dbUser = "root";
$dbPass = "";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $email = "thapaswastika0@gmail.com";
    $secret = generateSecret();
    
    // Update user to enable MFA
    $stmt = $pdo->prepare("UPDATE users SET mfa_enabled = 1, mfa_secret = 'secret' WHERE email = ?");
    $stmt->execute([$secret, $email]);
    
    if ($stmt->rowCount() > 0) {
        echo "MFA enabled for $email<br>";
        echo "MFA Secret (add to your authenticator app): <b>$secret</b><br>";
        echo "You can now use MFA for this user.";
    } else {
        echo "User not found or already enabled.";
    }
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?> 