<?php
session_start();
require_once 'config/database.php';
require_once 'config/routes.php';

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    redirectRoute('dashboard');
}

$error = '';
$success = '';
$attempts_key = 'login_attempts';
$lockout_key = 'lockout_until';

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Check lockout
if (isset($_SESSION[$lockout_key]) && time() < $_SESSION[$lockout_key]) {
    $remaining = $_SESSION[$lockout_key] - time();
    $error = "Too many failed attempts. Please wait {$remaining} seconds.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
  // validate CSRF
  if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $error = 'Invalid request (CSRF token mismatch).';
  }

  if (empty($error)) {
  $action = $_POST['action'] ?? 'login';

  // Registration flow
  if ($action === 'register') {
    $full_name = trim($_POST['full_name'] ?? '');
    $full_name = strip_tags($full_name);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // basic username validation
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
      $error = 'Username must be 3-30 characters and contain only letters, numbers, or underscores.';
    }

    if ($username === '' || $password === '' || $full_name === '') {
      $error = 'Please fill all registration fields.';
    } elseif ($password !== $password_confirm) {
      $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
      $error = 'Password must be at least 6 characters.';
    } else {
      $db = getDB();
      $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
      $stmt->bind_param('s', $username);
      $stmt->execute();
      $res = $stmt->get_result();
      if ($res && $res->num_rows > 0) {
        $error = 'Username already taken. Please choose another.';
      } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (username, password_hash, full_name) VALUES (?,?,?)");
        $stmt->bind_param('sss', $username, $hash, $full_name);
        if ($stmt->execute()) {
          // Auto-login the new user
          $_SESSION['logged_in'] = true;
          $_SESSION['user_id'] = $db->insert_id;
          $_SESSION['full_name'] = $full_name;
          $_SESSION['username'] = $username;
          $_SESSION[$attempts_key] = 0;
          unset($_SESSION[$lockout_key]);
          // regenerate CSRF token
          $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
          redirectRoute('dashboard');
        } else {
          $error = 'Failed to create account. Try again later.';
        }
      }
    }

  // Login flow
  } else {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
      $error = 'Please enter both username and password.';
    } else {
      $db = getDB();
      $stmt = $db->prepare("SELECT id, password_hash, full_name FROM users WHERE username = ?");
      $stmt->bind_param('s', $username);
      $stmt->execute();
      $result = $stmt->get_result();
      $user = $result->fetch_assoc();

      if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['username'] = $username;
        $_SESSION[$attempts_key] = 0;
        unset($_SESSION[$lockout_key]);
        // regenerate CSRF token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        redirectRoute('dashboard');
      } else {
        $_SESSION[$attempts_key] = ($_SESSION[$attempts_key] ?? 0) + 1;
        if ($_SESSION[$attempts_key] >= 5) {
          $_SESSION[$lockout_key] = time() + 300; // 5 min lockout
          $error = 'Too many failed attempts. Locked for 5 minutes.';
        } else {
          $remaining_attempts = 5 - $_SESSION[$attempts_key];
          $error = "Invalid username or password. {$remaining_attempts} attempt(s) remaining.";
        }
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
<title>Uduvi Shop — Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --dark-blue: #0a1628;
    --mid-blue: #112240;
    --accent-blue: #1a3a6b;
    --bright-blue: #2563eb;
    --light-blue: #3b82f6;
    --white: #ffffff;
    --off-white: #f0f4f8;
    --text-muted: #8899bb;
    --border: rgba(255,255,255,0.08);
    --error: #ef4444;
    --success: #22c55e;
    --gold: #f59e0b;
  }

  body {
    min-height: 100vh;
    background: var(--dark-blue);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'DM Sans', sans-serif;
    overflow: hidden;
    position: relative;
  }

  /* Animated background */
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
      radial-gradient(ellipse 80% 60% at 20% 10%, rgba(37,99,235,0.18) 0%, transparent 60%),
      radial-gradient(ellipse 60% 80% at 80% 90%, rgba(26,58,107,0.25) 0%, transparent 60%),
      linear-gradient(135deg, #0a1628 0%, #0d1f3c 50%, #0a1628 100%);
    z-index: 0;
  }

  /* Floating grid lines */
  body::after {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
      linear-gradient(rgba(37,99,235,0.06) 1px, transparent 1px),
      linear-gradient(90deg, rgba(37,99,235,0.06) 1px, transparent 1px);
    background-size: 60px 60px;
    z-index: 0;
  }

  .login-wrapper {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 460px;
    padding: 24px;
  }

  /* Logo area */
  .brand {
    text-align: center;
    margin-bottom: 40px;
  }

  .brand-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--bright-blue), var(--accent-blue));
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
    box-shadow: 0 20px 60px rgba(37,99,235,0.4), 0 0 0 1px rgba(255,255,255,0.1);
    animation: float 4s ease-in-out infinite;
  }

  @keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-8px); }
  }

  .brand-icon i {
    font-size: 36px;
    color: white;
  }

  .brand-name {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    font-weight: 800;
    color: var(--white);
    letter-spacing: -0.5px;
    line-height: 1;
  }

  .brand-name span {
    color: var(--light-blue);
  }

  .brand-subtitle {
    font-size: 13px;
    color: var(--text-muted);
    margin-top: 6px;
    font-weight: 400;
    letter-spacing: 0.5px;
    text-transform: uppercase;
  }

  /* Card */
  .login-card {
    background: rgba(17, 34, 64, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 40px;
    box-shadow:
      0 40px 80px rgba(0,0,0,0.4),
      0 0 0 1px rgba(255,255,255,0.04),
      inset 0 1px 0 rgba(255,255,255,0.08);
    animation: slideUp 0.6s cubic-bezier(0.22,1,0.36,1);
  }

  @keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .card-title {
    font-size: 20px;
    font-weight: 600;
    color: var(--white);
    margin-bottom: 4px;
  }

  .card-desc {
    font-size: 14px;
    color: var(--text-muted);
    margin-bottom: 32px;
  }

  /* Alert */
  .alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    border-radius: 12px;
    margin-bottom: 24px;
    font-size: 13.5px;
    animation: shake 0.4s ease;
  }

  @keyframes shake {
    0%,100%{transform:translateX(0)}
    20%{transform:translateX(-6px)}
    40%{transform:translateX(6px)}
    60%{transform:translateX(-4px)}
    80%{transform:translateX(4px)}
  }

  .alert-error {
    background: rgba(239,68,68,0.12);
    border: 1px solid rgba(239,68,68,0.3);
    color: #fca5a5;
  }

  .alert i { font-size: 15px; flex-shrink: 0; }

  /* Form */
  .form-group {
    margin-bottom: 20px;
  }

  .form-label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-bottom: 8px;
  }

  .input-wrapper {
    position: relative;
  }

  .input-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    font-size: 15px;
    pointer-events: none;
    transition: color 0.2s;
  }

  .form-input {
    width: 100%;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px;
    padding: 14px 16px 14px 46px;
    color: var(--white);
    font-size: 15px;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s;
    outline: none;
  }

  .form-input::placeholder { color: rgba(136,153,187,0.5); }

  .form-input:focus {
    border-color: var(--bright-blue);
    background: rgba(37,99,235,0.08);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
  }

  .form-input:focus + .input-icon,
  .input-wrapper:focus-within .input-icon {
    color: var(--light-blue);
  }

  /* Password toggle */
  .pw-toggle {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    padding: 4px;
    font-size: 15px;
    transition: color 0.2s;
  }

  .pw-toggle:hover { color: var(--white); }

  /* Submit button */
  .btn-login {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, var(--bright-blue), #1d4ed8);
    border: none;
    border-radius: 12px;
    color: white;
    font-size: 15px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.2s;
    box-shadow: 0 8px 24px rgba(37,99,235,0.35);
    margin-top: 8px;
    position: relative;
    overflow: hidden;
  }

  .btn-login::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
    opacity: 0;
    transition: opacity 0.2s;
  }

  .btn-login:hover::before { opacity: 1; }
  .btn-login:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(37,99,235,0.45); }
  .btn-login:active { transform: translateY(0); }

  /* Divider */
  .divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 28px 0 20px;
    color: var(--text-muted);
    font-size: 12px;
  }

  .divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(255,255,255,0.08);
  }

  /* Default credentials hint */
  .default-hint {
    background: rgba(245,158,11,0.08);
    border: 1px solid rgba(245,158,11,0.2);
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    color: rgba(245,158,11,0.9);
  }

  .default-hint strong { color: var(--gold); }

  .footer-text {
    text-align: center;
    margin-top: 24px;
    font-size: 12px;
    color: rgba(136,153,187,0.5);
  }
</style>
</head>
<body>

<div class="login-wrapper">
  <div class="brand">
    <div class="brand-icon">
      <i class="fas fa-store"></i>
    </div>
    <div class="brand-name">Uduvi <span>Shop</span></div>
    <div class="brand-subtitle">Management System</div>
  </div>

  <div class="login-card">
    <div class="card-title">Welcome back</div>
    <div class="card-desc">Sign in to access your shop dashboard</div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-error">
      <i class="fas fa-exclamation-circle"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="form-group">
        <label class="form-label">Username</label>
        <div class="input-wrapper">
          <input
            type="text"
            name="username"
            class="form-input"
            placeholder="Enter your username"
            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
            autocomplete="username"
            required
          >
          <i class="fas fa-user input-icon"></i>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrapper">
          <input
            type="password"
            name="password"
            id="passwordInput"
            class="form-input"
            placeholder="Enter your password"
            autocomplete="current-password"
            required
          >
          <i class="fas fa-lock input-icon"></i>
          <button type="button" class="pw-toggle" onclick="togglePassword()">
            <i class="fas fa-eye" id="pwIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-login">
        <i class="fas fa-sign-in-alt"></i>
        Sign In to Dashboard
      </button>
    </form>

    <div class="divider">Default Credentials</div>

    <div class="default-hint">
      <i class="fas fa-info-circle"></i>
      <span>Username: <strong>admin</strong> &nbsp;|&nbsp; Password: <strong>admin123</strong></span>
    </div>
    
    <div class="divider" style="margin-top:18px;">Don't have an account?</div>
    <div style="text-align:center; margin-top:12px;">
      <button type="button" class="btn-login" style="max-width:280px; padding:12px 16px;" onclick="toggleRegister()">
        <i class="fas fa-user-plus"></i>&nbsp; Create New Account
      </button>
    </div>

    <div id="registerForm" style="display:none; margin-top:18px;">
      <form method="POST" autocomplete="off">
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="form-group">
          <label class="form-label">Full Name</label>
          <div class="input-wrapper">
            <input type="text" name="full_name" class="form-input" placeholder="Your full name" required>
            <i class="fas fa-id-card input-icon"></i>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Username</label>
          <div class="input-wrapper">
            <input type="text" name="username" class="form-input" placeholder="Choose a username" required>
            <i class="fas fa-user input-icon"></i>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-wrapper">
            <input type="password" name="password" class="form-input" placeholder="Choose a password" required>
            <i class="fas fa-lock input-icon"></i>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <div class="input-wrapper">
            <input type="password" name="password_confirm" class="form-input" placeholder="Repeat password" required>
            <i class="fas fa-lock input-icon"></i>
          </div>
        </div>

        <div style="display:flex; gap:10px; justify-content:flex-end;">
          <button type="button" class="btn btn-secondary" onclick="toggleRegister()" style="padding:10px 14px; border-radius:10px;">Cancel</button>
          <button type="submit" class="btn-login" style="max-width:200px; padding:12px 14px;">Create Account</button>
        </div>
      </form>
    </div>
  </div>

  <div class="footer-text">
    <i class="fas fa-shield-halved"></i> &nbsp;Secured &amp; Encrypted — Uduvi Shop &copy; <?= date('Y') ?>
  </div>
</div>

<script>
function togglePassword() {
  const input = document.getElementById('passwordInput');
  const icon = document.getElementById('pwIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
}
function toggleRegister() {
  const el = document.getElementById('registerForm');
  if (!el) return;
  el.style.display = el.style.display === 'none' ? 'block' : 'none';
  window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
}
</script>
</body>
</html>
