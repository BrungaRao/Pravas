<?php
$page_title = 'Forgot Password';
require_once 'includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($conn, $_POST['email'] ?? '');

    if (!$email) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            // Log the request so the admin can see it in the admin panel.
            $logStmt = $conn->prepare("INSERT INTO password_reset_requests (user_id, email) VALUES (?, ?)");
            $logStmt->bind_param("is", $user['id'], $email);
            $logStmt->execute();
        }

        // Always show the same message, whether or not the email exists.
        // This avoids confirming/denying which emails are registered.
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password | Pravas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Syne:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
  <style>
    .auth-container { min-height: 100vh; display: flex; align-items: center; background: var(--gradient-dark); }
    .auth-box { background: var(--gradient-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 2.5rem; max-width: 460px; width: 100%; margin: 0 auto; box-shadow: var(--shadow-lg); }
  </style>
</head>
<body>

<div style="position:fixed; top:1.5rem; left:1.5rem; z-index:100;">
  <a href="<?= SITE_URL ?>/index.php" style="
    background: var(--bg-card); border: 1px solid var(--border);
    color: var(--text-secondary); padding: 0.5rem 1rem; border-radius: 50px;
    font-size: 0.85rem; text-decoration: none; display: flex; align-items: center; gap: 6px;
    transition: all 0.3s;">
    <i class="fas fa-arrow-left"></i> Back to Home
  </a>
</div>

<div class="auth-container">
  <div class="container">
    <div class="row g-4 align-items-center justify-content-center">
      <div class="col-lg-5 col-md-8">
        <div class="auth-box">

          <?php if ($success): ?>
            <h3 style="font-family:var(--font-display); font-weight:700; margin-bottom:0.3rem;">Check With Admin</h3>
            <p style="color:var(--text-muted); font-size:0.87rem; margin-bottom:1.5rem;">
              If that email is registered, your request has been noted.
            </p>
            <div class="alert-custom alert-success-custom mb-3">
              <i class="fas fa-info-circle"></i>
              <div>
                Please contact the admin directly at
                <strong>admin@gmail.com</strong> with your registered email address, and they'll guide you.
              </div>
            </div>
            <p style="text-align:center; font-size:0.87rem; color:var(--text-secondary);">
              <a href="login.php" style="color:var(--primary); font-weight:600;">← Back to Login</a>
            </p>

          <?php else: ?>
            <h3 style="font-family:var(--font-display); font-weight:700; margin-bottom:0.3rem;">Forgot Password?</h3>
            <p style="color:var(--text-muted); font-size:0.87rem; margin-bottom:2rem;">
              Enter your registered email. We'll let you know how to proceed.
            </p>

            <?php if ($error): ?>
              <div class="alert-custom alert-danger-custom mb-3">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
              </div>
            <?php endif; ?>

            <form method="POST">
              <div class="mb-4">
                <label class="form-label">Email Address</label>
                <div style="position:relative;">
                  <input type="email" name="email" class="form-control"
                         value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required style="padding-left:2.5rem!important;">
                  <i class="fas fa-envelope" style="position:absolute;left:0.9rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:0.85rem;"></i>
                </div>
              </div>
              <button type="submit" class="btn-primary-custom w-100 justify-content-center" style="padding:0.85rem;">
                <i class="fas fa-paper-plane"></i> Submit Request
              </button>
            </form>

            <div class="divider" style="margin:1.5rem 0; position:relative;">
              <span style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:var(--bg-card);padding:0 0.8rem;font-size:0.8rem;color:var(--text-muted);">OR</span>
            </div>
            <p style="text-align:center; font-size:0.87rem; color:var(--text-secondary);">
              Remembered your password? <a href="login.php" style="color:var(--primary); font-weight:600;">Sign In</a>
            </p>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>