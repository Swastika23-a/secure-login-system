<?php
ob_start();

require_once 'config.php';
require_once 'recaptcha_helper.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
    $recaptchaCheck = verifyRecaptcha($recaptchaToken, 'reset_password');

    if (!$recaptchaCheck['success']) {
        jsonResponse(false, $recaptchaCheck['message']);
    }

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $token = trim($_POST['token'] ?? '');

    if (empty($password) || empty($confirm_password) || empty($token)) {
        jsonResponse(false, 'All fields are required.');
    }

    if (strlen($password) < 8) {
        jsonResponse(false, 'Password must be at least 8 characters long.');
    }

    if ($password !== $confirm_password) {
        jsonResponse(false, 'Passwords do not match.');
    }

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        jsonResponse(false, 'Password must contain uppercase, lowercase, number, and special character.');
    }

    try {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("
            SELECT id, user_id, expires_at, used
            FROM password_reset_tokens
            WHERE token = ?
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reset) {
            jsonResponse(false, 'This reset link is invalid. Please request a new one.');
        }

        if ((int)$reset['used'] === 1) {
            jsonResponse(false, 'This reset link has already been used. Please request a new one.');
        }

        if (strtotime($reset['expires_at']) <= time()) {
            jsonResponse(false, 'This reset link has expired. Please request a new one.');
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users
            SET password_hash = ?, password_set_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$password_hash, $reset['user_id']]);

        $stmt = $pdo->prepare("UPDATE password_reset_tokens SET used = 1 WHERE id = ?");
        $stmt->execute([$reset['id']]);

        $stmt = $pdo->prepare("
            INSERT INTO password_reset_logs (user_id, ip_address, user_agent)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $reset['user_id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        jsonResponse(true, 'Password reset successful! You can now log in.', 'index.html');

    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage());
    }
}

if (empty($_GET['token'])) {
    die('Invalid access.');
}

$tokenFromUrl = htmlspecialchars($_GET['token'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reset Password - Secure Login System</title>
  <link rel="stylesheet" href="style.css" />
  <script src="https://www.google.com/recaptcha/api.js?render=6LeGp3IrAAAAAIibNNCnluHQiOP1Qh_wkXX2xSr9"></script>
</head>
<body>
  <main class="page-shell center-only">
    <section class="auth-card">
      <div class="card-header">
        <span class="section-badge">Reset Password</span>
        <h1>Create a new password</h1>
        <p>Enter your new password below.</p>
      </div>

      <form id="resetForm" class="login-form">
        <input type="hidden" id="token" name="token" value="<?php echo $tokenFromUrl; ?>">

        <div class="form-group">
          <label for="password">New Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" placeholder="Enter new password" required>
            <button type="button" class="password-toggle" onclick="togglePassword('password', this)">Show</button>
          </div>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm New Password</label>
          <div class="password-wrap">
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">Show</button>
          </div>
        </div>

        <input type="hidden" id="g-recaptcha-response" name="g-recaptcha-response">
        <button type="submit" class="btn-primary">Reset Password</button>
      </form>

      <div class="auth-footer">
        <a href="index.html">Back to Sign In</a>
      </div>
    </section>
  </main>

  <div id="toast" class="toast" style="display:none;"></div>

  <script>
    function togglePassword(inputId, btn) {
      const input = document.getElementById(inputId);
      if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Hide';
      } else {
        input.type = 'password';
        btn.textContent = 'Show';
      }
    }

    function showToast(message, type = 'error') {
      const toast = document.getElementById('toast');
      toast.textContent = message;
      toast.className = 'toast ' + type;
      toast.style.display = 'block';
      setTimeout(() => {
        toast.style.display = 'none';
      }, 4000);
    }

    window.addEventListener('load', function () {
      const resetForm = document.getElementById('resetForm');
      const recaptchaInput = document.getElementById('g-recaptcha-response');

      resetForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        if (typeof grecaptcha === 'undefined') {
          showToast('reCAPTCHA did not load. Refresh the page and try again.');
          return;
        }

        try {
          const token = await grecaptcha.execute(
            '6LeGp3IrAAAAAIibNNCnluHQiOP1Qh_wkXX2xSr9',
            { action: 'reset_password' }
          );

          recaptchaInput.value = token;

          const formData = new FormData(resetForm);

          const response = await fetch('reset-password.php', {
            method: 'POST',
            body: formData
          });

          const raw = await response.text();
          console.log('RESET RAW RESPONSE:', raw);

          let data;
          try {
            data = JSON.parse(raw);
          } catch {
            showToast('Server returned invalid response. Check console.');
            return;
          }

          if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => {
              window.location.href = data.redirect || 'index.html';
            }, 1000);
          } else {
            showToast(data.message, 'error');
          }
        } catch (error) {
          console.error(error);
          showToast('reCAPTCHA timed out or something went wrong. Refresh and try again.');
        }
      });
    });
  </script>
</body>
</html>