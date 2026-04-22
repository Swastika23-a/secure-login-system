# Secure Login System

A comprehensive, secure PHP-based login system with advanced security features, session management, and audit logging.

## 🛡️ Security Features

### Core Security
- **reCAPTCHA v3 Integration** - Bot protection with invisible verification
- **Password Hashing** - Bcrypt with cost factor 12
- **Session Management** - Secure session handling with timeout
- **Brute Force Protection** - Account lockout after 5 failed attempts (15-minute lockout)
- **SQL Injection Prevention** - Prepared statements throughout
- **XSS Protection** - Input sanitization and output escaping
- **CSRF Protection** - Session-based token validation

### Security Headers
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`

### Session Security
- Session fixation prevention
- Automatic session regeneration
- 30-minute session timeout
- Secure session cookie handling
- Session refresh mechanism

## 📋 Features

### User Management
- User registration with **email OTP verification**
- Secure login with password hashing
- Password strength validation
- Username and email uniqueness checks
- Account lockout protection
- **Mandatory MFA (OTP) on registration**

### Dashboard
- User profile information
- Login history tracking
- Security status display
- Session management
- Secure logout functionality

### Audit Logging
- Login attempts (success/failure)
- Logout activity tracking
- Registration logging
- IP address and user agent tracking
- Session duration monitoring

## 🚀 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- reCAPTCHA v3 API keys
- SMTP email account (for OTP delivery)

### Setup Instructions

1. **Clone/Download the project**
   ```bash
   git clone <repository-url>
   cd secure-login-system
   ```

2. **Database Setup**
   - Create a MySQL database
   - Import the `database_setup.sql` file
   - Update database credentials in `config.php`

3. **reCAPTCHA Configuration**
   - Get reCAPTCHA v3 keys from [Google reCAPTCHA](https://www.google.com/recaptcha/admin)
   - Update the site key in HTML files
   - Update the secret key in `config.php`

4. **Email (PHPMailer) Configuration**
   - Open `config.php` and set your SMTP credentials:
     ```php
     define('EMAIL_FROM', 'your_email@example.com');
     define('EMAIL_FROM_NAME', 'Secure Login System');
     // In register.php and generate-mfa-secret.php, set your SMTP username and app password
     $mail->Username = 'your_email@example.com';
     $mail->Password = 'your_app_password';
     ```
   - Use an app password if using Gmail or similar providers.

5. **Web Server Configuration**
   - Place files in your web server directory
   - Ensure PHP has write permissions for sessions
   - Configure your web server to serve the application

6. **Default Login Credentials**
   - Email: `admin@example.com`
   - Password: `Admin123!`
   - **Important**: Change these credentials after first login

## 📁 File Structure

```
secure-login-system/
├── index.html              # Login page
├── login.php               # Login processing
├── register.html           # Registration page
├── register.php            # Registration processing
├── verify-register-otp.html # OTP verification page (registration)
├── verify-register-otp.php  # OTP verification backend
├── dashboard.php           # User dashboard
├── logout.php              # Logout processing
├── refresh_session.php     # Session refresh
├── style.css               # Styling
├── database_setup.sql      # Database schema
└── README.md               # This file
```

## 🔐 Registration and Login Flow

1. **User Registration**
   - User fills out the registration form.
   - A 6-digit OTP is sent to the user's email address.
   - User must enter the OTP on the verification page (`verify-register-otp.html`).
   - Only after correct OTP entry is registration completed and MFA enabled.
   - User is then redirected to the login page.

2. **Login**
   - User enters email and password.
   - If MFA is enabled, a 6-digit OTP is sent to the user's email for verification.
   - User must enter the OTP to complete login.

## 🔧 Configuration

### Database Configuration
Update these values in `config.php`:
```php
// config.php
define('DB_HOST', 'localhost:3306');
define('DB_NAME', 'secure_login');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```
**All PHP files must use these credentials for database access.**

### reCAPTCHA Configuration
Update these keys in HTML and `config.php`:
```javascript
// HTML files
grecaptcha.execute('YOUR_SITE_KEY', { action: 'login' })
// config.php
define('RECAPTCHA_SECRET_KEY', 'YOUR_SECRET_KEY');
```

### Email (PHPMailer) Configuration
- In `register.php` and `generate-mfa-secret.php`, set your SMTP credentials:
  ```php
  $mail->Host = 'smtp.gmail.com';
  $mail->SMTPAuth = true;
  $mail->Username = 'your_email@example.com';
  $mail->Password = 'your_app_password';
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port = 587;
  $mail->setFrom('your_email@example.com', 'Secure Login System');
  ```
- Use an app password for Gmail or similar providers.

## 🛠️ Customization

### Adding New Features
- Password reset functionality (table structure included)
- Email verification
- Two-factor authentication (OTP via email)
- User roles and permissions
- API endpoints

### Styling
- Modern, responsive CSS included
- Easy to customize colors and layout
- Mobile-friendly design

## 🔍 Monitoring

### Database Tables
- `users` - User accounts and authentication data
- `login_logs` - Login attempt history
- `logout_logs` - Logout activity tracking
- `registration_logs` - User registration logs
- `password_reset_tokens` - Password reset functionality (ready for implementation)

### Security Monitoring
- Failed login attempts
- IP address tracking
- User agent logging
- Session duration monitoring
- Account lockout events

## ⚠️ Security Best Practices

1. **Always use HTTPS in production**
2. **Regularly update dependencies**
3. **Monitor login logs for suspicious activity**
4. **Implement rate limiting for production use**
5. **Use strong, unique passwords**
6. **Regular security audits**
7. **Keep PHP and MySQL updated**

## 🐛 Troubleshooting

### Common Issues
- **Database connection errors**: Check credentials in `config.php` and database existence
- **reCAPTCHA errors**: Verify API keys and domain configuration
- **Session issues**: Check PHP session configuration and permissions
- **Password validation**: Ensure password meets complexity requirements
- **OTP/email not received**: Check SMTP credentials, spam folder, and email sending limits
- **OTP invalid/expired**: OTPs are valid for 10 minutes (registration) or 30 seconds (login); request a new OTP if expired

### Debug Mode
For development, you can enable error reporting by adding:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📄 License

This project is open source and available under the MIT License.

## 🤝 Contributing

Contributions are welcome! Please feel free to submit pull requests or open issues for bugs and feature requests.

## 📞 Support

For support or questions, please open an issue in the repository or contact the development team. 