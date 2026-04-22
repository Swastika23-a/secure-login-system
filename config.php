<?php
// Configuration file for the Secure Login System

// reCAPTCHA Configuration
define('RECAPTCHA_SITE_KEY', '6LeGp3IrAAAAAIibNNCnluHQiOP1Qh_wkXX2xSr9');
define('RECAPTCHA_SECRET_KEY', '6LeGp3IrAAAAAJ18Q_ygKcN6N6Ch-fSdaI7OaPlW');
define('RECAPTCHA_ENABLED', true);

// Database Configuration
define('DB_HOST', 'localhost:3306');
define('DB_NAME', 'secure_login');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_DSN', 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4');

// Security Configuration
define('SESSION_TIMEOUT', 1800);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 600);

// Email Configuration
define('EMAIL_FROM', 'noreply@yourdomain.com');
define('EMAIL_FROM_NAME', 'Secure Login System');

// MFA Configuration
define('MFA_OTP_EXPIRY', 30);
define('MFA_OTP_LENGTH', 6);

// Development/Testing Mode
define('DEV_MODE', true);