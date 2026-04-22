<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

$username = $_SESSION['username'] ?? 'User';
$email = $_SESSION['email'] ?? 'Not available';
$loginTime = $_SESSION['login_time'] ?? time();
$mfaVerified = $_SESSION['mfa_verified'] ?? false;

$lastLoginFormatted = date('M d, Y h:i A', $loginTime);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard - Secure Login System</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>

<main class="dashboard-shell">
  <div class="dashboard-top">
    <div class="dashboard-hero">
      <span class="section-badge">Secure Dashboard</span>
      <h1>Welcome back, <?php echo htmlspecialchars($username); ?> 👋</h1>
      <p>
        Your account is active and protected. From here you can review your login details,
        security status, and manage your account settings.
      </p>

      <div class="actions">
        <a href="forgot-password.html" class="btn-secondary">Reset Password</a>
        <a href="logout.php" class="btn">Logout</a>
      </div>
    </div>
  </div>

  <div class="dashboard-grid">
    <div class="stack">
      <div class="dashboard-card">
        <h3 class="section-title">Account Overview</h3>
        <p class="section-subtitle">Your profile and current session details</p>

        <div class="data-list">
          <div class="data-row">
            <span class="data-label">Username</span>
            <span class="data-value"><?php echo htmlspecialchars($username); ?></span>
          </div>

          <div class="data-row">
            <span class="data-label">Email</span>
            <span class="data-value"><?php echo htmlspecialchars($email); ?></span>
          </div>

          <div class="data-row">
            <span class="data-label">Last Login</span>
            <span class="data-value"><?php echo htmlspecialchars($lastLoginFormatted); ?></span>
          </div>

          <div class="data-row">
            <span class="data-label">Session Status</span>
            <span class="data-value status-badge status-success">Active</span>
          </div>
        </div>
      </div>

      <div class="dashboard-card">
        <h3 class="section-title">Security Center</h3>
        <p class="section-subtitle">Your login and authentication protection</p>

        <div class="data-list">
          <div class="data-row">
            <span class="data-label">MFA Verification</span>
            <span class="data-value <?php echo $mfaVerified ? 'status-badge status-success' : 'status-badge status-failed'; ?>">
              <?php echo $mfaVerified ? 'Verified' : 'Not Verified'; ?>
            </span>
          </div>

          <div class="data-row">
            <span class="data-label">Password Protection</span>
            <span class="data-value status-badge status-success">Enabled</span>
          </div>

          <div class="data-row">
            <span class="data-label">Session Security</span>
            <span class="data-value status-badge status-success">Protected</span>
          </div>
        </div>
      </div>
    </div>

    <div class="stack">
      <div class="dashboard-card">
        <h3 class="section-title">Quick Actions</h3>
        <p class="section-subtitle">Manage your account faster</p>

        <div class="actions">
          <a href="forgot-password.html" class="btn-secondary">Change Password</a>
          <a href="mfa-verify.html" class="btn-secondary">Verify MFA</a>
          <a href="logout.php" class="btn">Sign Out</a>
        </div>
      </div>

      <div class="dashboard-card">
        <h3 class="section-title">Security Tips</h3>
        <p class="section-subtitle">Keep your account safe</p>

        <div class="data-list">
          <div class="history-item">
            <span class="data-label">Use a strong password</span>
            <span class="data-value">Done</span>
          </div>

          <div class="history-item">
            <span class="data-label">Enable MFA regularly</span>
            <span class="data-value">Recommended</span>
          </div>

          <div class="history-item">
            <span class="data-label">Review recent logins</span>
            <span class="data-value">Important</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

</body>
</html>