<?php
// Comprehensive Environment Test Script
echo "<h1>Secure Login System - Environment Test</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .warning { color: orange; }
    .info { color: blue; }
    .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
</style>";

// Test 1: PHP Version
echo "<div class='section'>";
echo "<h2>1. PHP Environment</h2>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
    echo "<p class='success'>✅ PHP version is compatible (7.4+ required)</p>";
} else {
    echo "<p class='error'>❌ PHP version is too old. Please upgrade to 7.4 or higher.</p>";
}

// Test 2: Required Extensions
echo "<h3>Required Extensions:</h3>";
$required_extensions = ['pdo', 'pdo_mysql', 'openssl', 'json'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='success'>✅ $ext extension is loaded</p>";
    } else {
        echo "<p class='error'>❌ $ext extension is missing</p>";
    }
}
echo "</div>";

// Test 3: Database Connection
echo "<div class='section'>";
echo "<h2>2. Database Connection</h2>";
$dsn = "mysql:host=localhost;dbname=secure_login;charset=utf8mb4";
$dbUser = "root";
$dbPass = "";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='success'>✅ Database connection successful!</p>";
    
    // Check if database exists
    $stmt = $pdo->query("SELECT DATABASE()");
    $currentDb = $stmt->fetchColumn();
    echo "<p class='info'>📊 Current database: $currentDb</p>";
    
    // Check tables
    $tables = ['users', 'login_logs', 'logout_logs', 'registration_logs', 'password_reset_tokens', 'password_reset_logs', 'mfa_logs'];
    echo "<h3>Database Tables:</h3>";
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->fetch()) {
            echo "<p class='success'>✅ Table '$table' exists</p>";
        } else {
            echo "<p class='error'>❌ Table '$table' missing</p>";
        }
    }
    
    // Check for users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    echo "<p class='info'>👥 Total users in database: $userCount</p>";
    
} catch (PDOException $e) {
    echo "<p class='error'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p class='warning'>💡 Make sure MySQL is running and the database 'secure_login' exists.</p>";
}
echo "</div>";

// Test 4: File Permissions
echo "<div class='section'>";
echo "<h2>3. File Permissions</h2>";
$files_to_check = ['login.php', 'register.php', 'dashboard.php', 'style.css', 'index.html'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        if (is_readable($file)) {
            echo "<p class='success'>✅ $file is readable</p>";
        } else {
            echo "<p class='error'>❌ $file is not readable</p>";
        }
    } else {
        echo "<p class='error'>❌ $file does not exist</p>";
    }
}
echo "</div>";

// Test 5: reCAPTCHA Configuration
echo "<div class='section'>";
echo "<h2>4. reCAPTCHA Configuration</h2>";
$index_content = file_get_contents('index.html');
$login_content = file_get_contents('login.php');

if (preg_match('/6LeUGW8rAAAAANx_IWH-yK3aMQMxfd3LjMV8S7SG/', $index_content)) {
    echo "<p class='success'>✅ reCAPTCHA site key found in index.html</p>";
} else {
    echo "<p class='error'>❌ reCAPTCHA site key not found in index.html</p>";
}

if (preg_match('/6LeUGW8rAAAAALv-68qSGNNAvJ6CcmTcCk3jLf4i/', $login_content)) {
    echo "<p class='success'>✅ reCAPTCHA secret key found in login.php</p>";
} else {
    echo "<p class='error'>❌ reCAPTCHA secret key not found in login.php</p>";
}

echo "<p class='warning'>⚠️ Make sure your reCAPTCHA keys are valid and configured for your domain.</p>";
echo "</div>";

// Test 6: Session Support
echo "<div class='section'>";
echo "<h2>5. Session Support</h2>";
if (session_status() === PHP_SESSION_DISABLED) {
    echo "<p class='error'>❌ Sessions are disabled</p>";
} else {
    echo "<p class='success'>✅ Sessions are enabled</p>";
}

$session_save_path = session_save_path();
echo "<p class='info'>📁 Session save path: $session_save_path</p>";
if (is_writable($session_save_path)) {
    echo "<p class='success'>✅ Session directory is writable</p>";
} else {
    echo "<p class='error'>❌ Session directory is not writable</p>";
}
echo "</div>";

// Test 7: Mail Function
echo "<div class='section'>";
echo "<h2>6. Mail Function</h2>";
if (function_exists('mail')) {
    echo "<p class='success'>✅ PHP mail() function is available</p>";
} else {
    echo "<p class='error'>❌ PHP mail() function is not available</p>";
}

// Check if PHPMailer is available
if (file_exists('PHPMailer/src/PHPMailer.php')) {
    echo "<p class='success'>✅ PHPMailer is available</p>";
} else {
    echo "<p class='warning'>⚠️ PHPMailer not found (MFA email functionality may not work)</p>";
}
echo "</div>";

// Test 8: Security Headers
echo "<div class='section'>";
echo "<h2>7. Security Features</h2>";
if (function_exists('password_hash')) {
    echo "<p class='success'>✅ password_hash() function available</p>";
} else {
    echo "<p class='error'>❌ password_hash() function not available</p>";
}

if (function_exists('filter_var')) {
    echo "<p class='success'>✅ filter_var() function available</p>";
} else {
    echo "<p class='error'>❌ filter_var() function not available</p>";
}

if (function_exists('hash_hmac')) {
    echo "<p class='success'>✅ hash_hmac() function available (for MFA)</p>";
} else {
    echo "<p class='error'>❌ hash_hmac() function not available</p>";
}
echo "</div>";

// Summary and Recommendations
echo "<div class='section'>";
echo "<h2>Summary & Recommendations</h2>";
echo "<p><strong>To get your system working:</strong></p>";
echo "<ol>";
echo "<li>Install PHP 7.4+ and add it to your system PATH</li>";
echo "<li>Install and start MySQL/MariaDB server</li>";
echo "<li>Create the 'secure_login' database and import database_setup.sql</li>";
echo "<li>Configure your reCAPTCHA keys for your domain</li>";
echo "<li>Start a web server (Apache, Nginx, or PHP built-in server)</li>";
echo "<li>Test with the default admin account: admin@example.com / Admin123!</li>";
echo "</ol>";

echo "<p><strong>Quick Start with XAMPP:</strong></p>";
echo "<ol>";
echo "<li>Download and install XAMPP from https://www.apachefriends.org/</li>";
echo "<li>Copy your project files to htdocs folder</li>";
echo "<li>Start Apache and MySQL services</li>";
echo "<li>Import database_setup.sql through phpMyAdmin</li>";
echo "<li>Access your project at http://localhost/secure-login-system</li>";
echo "</ol>";
echo "</div>";
?> 