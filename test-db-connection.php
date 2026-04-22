<?php
$dsn = "mysql:host=<localhost:3306></localhost:3306>;dbname=secure_login;charset=utf8mb4";
$user = "admin";
$pass = "Test@123";

try {
    $pdo = new PDO($dsn, $user, $pass);
    echo "✅ Database connection successful!";
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage();
}
?>
// Default test credentials: username 'admin', email 'admin@example.com'