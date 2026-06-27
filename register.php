<?php
$page_title = 'Register';
require_once 'includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // --- FULL NAME ---
    if ($full_name === '') {
        $error = 'Full name is required.';
    } elseif (mb_strlen($full_name) < 2) {
        $error = 'Full name must be at least 2 characters.';
    } elseif (mb_strlen($full_name) > 100) {
        $error = 'Full name cannot exceed 100 characters.';
    } elseif (!preg_match("/^[a-zA-Z\s.'-]+$/u", $full_name)) {
        $error = 'Full name can only contain letters, spaces, apostrophes, periods, and hyphens.';
    }

    // --- EMAIL ---
    elseif ($email === '') {
        $error = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $error = 'Email address is too long (max 150 characters).';
    }

    // --- PHONE ---
    elseif ($phone === '') {
        $error = 'Phone number is required.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Phone number must be exactly 10 digits, with no spaces or symbols.';
    }

    // --- PASSWORD ---
    elseif ($password === '') {
        $error = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $error = 'Password cannot exceed 72 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one letter and one number.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    }

    // --- ALL FIELDS VALID -> check uniqueness + insert ---
    if (!$error) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Email already registered. Please login.';
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
            $stmt->bind_param("s", $phone);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'This phone number is already registered.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $full_name, $email, $phone, $hashed);
                if ($stmt->execute()) {
                    $success = 'Account created successfully.';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register | Pravas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Syne:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
  <style>
    .auth-container { min-height: 100vh; display: flex; align-items: center; background: var(--gradient-dark); padding: 2rem 0; }
    .auth-box { background: var(--gradient-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 2.5rem; max-width: 520px; width: 100%; margin: 0 auto; box-shadow: var(--shadow-lg); }

    /* === INLINE FIELD VALIDATION (matches existing theme variables) === */
    .field-error {
      display: none;
      font-size: 0.78rem;
      color: var(--danger);
      margin-top: 5px;
      align-items: center;
      gap: 5px;
    }
    .field-error.show { display: flex; }

    .form-control.field-invalid {
      border-color: var(--danger) !important;
      box-shadow: 0 0 0 3px rgba(239,68,68,0.12) !important;
    }
    .form-control.field-valid {
      border-color: var(--success) !important;
    }

    .password-wrapper { position: relative; }
    .password-wrapper input { padding-right: 2.6rem !important; }
    .password-toggle-btn {
      position: absolute;
      right: 0.9rem;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--text-muted);
      cursor: pointer;
      font-size: 0.9rem;
      padding: 0;
    }
    .password-toggle-btn:hover { color: var(--text-secondary); }
  </style>
</head>
<body>
<div style="position:fixed; top:1.5rem; left:1.5rem; z-index:100;">
  <a href="<?= SITE_URL ?>/index.php" style="background:var(--bg-card); border:1px solid var(--border); color:var(--text-secondary); padding:0.5rem 1rem; border-radius:50px; font-size:0.85rem; text-decoration:none; display:flex; align-items:center; gap:6px; transition:all 0.3s;">
    <i class="fas fa-arrow-left"></i> Back to Home
  </a>
</div>

<div class="auth-container">
  <div class="container">
    <div class="auth-box mx-auto">
      <h3 style="font-family:var(--font-display); font-weight:700; margin-bottom:0.3rem;">Create Account </h3>
      <p style="color:var(--text-muted); font-size:0.87rem; margin-bottom:2rem;">Start booking today</p>

      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom mb-3"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert-custom alert-success-custom mb-3"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
          <a href="login.php" style="color:var(--success); font-weight:700;"> Login Now →</a>
        </div>
      <?php endif; ?>

      <form method="POST" id="registerForm" novalidate>
        <div class="row g-3">

          <div class="col-12">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" id="full_name" class="form-control"
                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            <div class="field-error" id="err_full_name"><i class="fas fa-exclamation-circle"></i> <span></span></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" id="email" class="form-control"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            <div class="field-error" id="err_email"><i class="fas fa-exclamation-circle"></i> <span></span></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" id="phone" class="form-control" inputmode="numeric"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
            <div class="field-error" id="err_phone"><i class="fas fa-exclamation-circle"></i> <span></span></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Password</label>
            <div class="password-wrapper">
              <input type="password" name="password" id="password" class="form-control" required>
              <button type="button" class="password-toggle-btn" data-target="password">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div class="field-error" id="err_password"><i class="fas fa-exclamation-circle"></i> <span></span></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <div class="password-wrapper">
              <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
              <button type="button" class="password-toggle-btn" data-target="confirm_password">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div class="field-error" id="err_confirm_password"><i class="fas fa-exclamation-circle"></i> <span></span></div>
          </div>

          <div class="col-12">
            <button type="submit" class="btn-primary-custom w-100 justify-content-center" style="padding:0.85rem;">
              <i class="fas fa-user-plus"></i> Create Account
            </button>
          </div>
        </div>
      </form>

      <div class="divider" style="margin:1.5rem 0; position:relative;">
        <span style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:var(--bg-card);padding:0 0.8rem;font-size:0.8rem;color:var(--text-muted);">OR</span>
      </div>
      <p style="text-align:center; font-size:0.87rem; color:var(--text-secondary);">
        Already have an account? <a href="login.php" style="color:var(--primary); font-weight:600;">Sign In</a>
      </p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// === SHOW/HIDE PASSWORD TOGGLES ===
document.querySelectorAll('.password-toggle-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    const input = document.getElementById(this.dataset.target);
    const icon = this.querySelector('i');
    if (input.type === 'password') {
      input.type = 'text';
      icon.className = 'fas fa-eye-slash';
    } else {
      input.type = 'password';
      icon.className = 'fas fa-eye';
    }
  });
});

// === INLINE FIELD VALIDATION ===
function setFieldError(id, message) {
  const input = document.getElementById(id);
  const errBox = document.getElementById('err_' + id);
  if (message) {
    input.classList.add('field-invalid');
    input.classList.remove('field-valid');
    errBox.querySelector('span').textContent = message;
    errBox.classList.add('show');
  } else {
    input.classList.remove('field-invalid');
    input.classList.add('field-valid');
    errBox.classList.remove('show');
  }
}

function validateFullName() {
  const v = document.getElementById('full_name').value.trim();
  if (v === '') return setFieldError('full_name', 'Full name is required.'), false;
  if (v.length < 2) return setFieldError('full_name', 'Must be at least 2 characters.'), false;
  if (v.length > 100) return setFieldError('full_name', 'Cannot exceed 100 characters.'), false;
  if (!/^[A-Za-z\s.'-]+$/.test(v)) return setFieldError('full_name', 'Letters only.'), false;
  setFieldError('full_name', null);
  return true;
}

function validateEmail() {
  const v = document.getElementById('email').value.trim();
  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (v === '') return setFieldError('email', 'Email address is required.'), false;
  if (!emailPattern.test(v)) return setFieldError('email', 'Please enter a valid email address.'), false;
  if (v.length > 150) return setFieldError('email', 'Cannot exceed 150 characters.'), false;
  setFieldError('email', null);
  return true;
}

function validatePhone() {
  const v = document.getElementById('phone').value.trim();
  if (v === '') return setFieldError('phone', 'Phone number is required.'), false;
  if (!/^[0-9]{10}$/.test(v)) return setFieldError('phone', 'Must be numbers and exactly 10 digits.'), false;
  setFieldError('phone', null);
  return true;
}

function validatePassword() {
  const v = document.getElementById('password').value;
  if (v === '') return setFieldError('password', 'Password is required.'), false;
  if (v.length < 8) return setFieldError('password', 'Must be at least 8 characters.'), false;
  if (v.length > 72) return setFieldError('password', 'Cannot exceed 72 characters.'), false;
  if (!/[A-Za-z]/.test(v) || !/[0-9]/.test(v)) return setFieldError('password', 'Must contain at least one letter and one number.'), false;
  setFieldError('password', null);
  // re-check confirm field in case it was already filled
  if (document.getElementById('confirm_password').value !== '') validateConfirmPassword();
  return true;
}

function validateConfirmPassword() {
  const pw = document.getElementById('password').value;
  const cpw = document.getElementById('confirm_password').value;
  if (cpw === '') return setFieldError('confirm_password', 'Please confirm your password.'), false;
  if (cpw !== pw) return setFieldError('confirm_password', 'Passwords do not match.'), false;
  setFieldError('confirm_password', null);
  return true;
}

document.getElementById('full_name').addEventListener('blur', validateFullName);
document.getElementById('email').addEventListener('blur', validateEmail);
document.getElementById('phone').addEventListener('blur', validatePhone);
document.getElementById('password').addEventListener('blur', validatePassword);
document.getElementById('confirm_password').addEventListener('blur', validateConfirmPassword);

// Also validate live as the user types, once a field has been touched once
['full_name','email','phone','password','confirm_password'].forEach(function(id) {
  const input = document.getElementById(id);
  let touched = false;
  input.addEventListener('blur', function() { touched = true; });
  input.addEventListener('input', function() {
    if (!touched) return;
    if (id === 'full_name') validateFullName();
    if (id === 'email') validateEmail();
    if (id === 'phone') validatePhone();
    if (id === 'password') validatePassword();
    if (id === 'confirm_password') validateConfirmPassword();
  });
});

// Final guard on submit - run every check, block submit if any fail
document.getElementById('registerForm').addEventListener('submit', function(e) {
  const checks = [validateFullName(), validateEmail(), validatePhone(), validatePassword(), validateConfirmPassword()];
  if (checks.includes(false)) {
    e.preventDefault();
  }
});
</script>
</body>
</html>