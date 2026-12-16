<?php
// ============================================================
// CancerHallmarkRx â€” register.php
// ============================================================

session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!$username || !$email || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters in length.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db = getDB();
        
        // Check uniqueness
        $check = $db->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $check->execute([$email, $username]);
        if ($check->fetch()) {
            $error = 'A user with that email or username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $st = $db->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
            $st->execute([$username, $email, $hash]);

            $_SESSION['user_id']  = $db->lastInsertId();
            $_SESSION['username'] = $username;
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register Account â€” CancerHallmarkRx</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .auth-page-wrap {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      position: relative;
      z-index: 1;
    }
    .auth-card-shell {
      background: var(--surface-card);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid var(--border-mid);
      border-radius: var(--radius-lg);
      padding: 40px;
      width: 100%;
      max-width: 440px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
    }
    .auth-header-block {
      text-align: center;
      margin-bottom: 28px;
    }
    .auth-logo-badge {
      width: 58px;
      height: 58px;
      margin: 0 auto 14px;
      font-size: 30px;
      background: linear-gradient(135deg, #0ea5e9, #8b5cf6);
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 0 25px rgba(14, 165, 233, 0.45);
    }
    .auth-title {
      font-family: var(--font-display);
      font-size: 24px;
      font-weight: 700;
      color: #fff;
    }
    .auth-sub {
      color: var(--text-dim);
      font-size: 13px;
      margin-top: 4px;
      font-family: var(--font-mono);
    }
    .field-group {
      margin-bottom: 16px;
    }
    .field-label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--text-muted);
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .field-input {
      width: 100%;
      background: var(--bg-deep);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-sm);
      color: #fff;
      padding: 11px 15px;
      font-size: 13px;
      outline: none;
      transition: all 0.2s ease;
    }
    .field-input:focus {
      border-color: var(--cyan);
      box-shadow: 0 0 15px rgba(0, 240, 255, 0.2);
    }
    .alert-banner {
      background: rgba(255, 77, 109, 0.12);
      border: 1px solid rgba(255, 77, 109, 0.3);
      color: #ff6b84;
      padding: 12px 16px;
      border-radius: var(--radius-sm);
      font-size: 13px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .auth-switch-link {
      text-align: center;
      margin-top: 24px;
      font-size: 13px;
      color: var(--text-dim);
    }
    .auth-switch-link a {
      color: var(--cyan);
      text-decoration: none;
      font-weight: 600;
    }
    .auth-switch-link a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="auth-page-wrap">
  <div class="auth-card-shell">
    
    <div class="auth-header-block">
      <div class="auth-logo-badge">ðŸ§¬</div>
      <h1 class="auth-title">Create Account</h1>
      <p class="auth-sub">Access Patient History &amp; Saved Dossiers</p>
    </div>

    <?php if ($error): ?>
      <div class="alert-banner">
        <span>âš ï¸</span>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <div class="field-group">
        <label class="field-label" for="username">Username / Researcher Handle</label>
        <input 
          type="text" 
          id="username" 
          name="username" 
          class="field-input" 
          placeholder="dr_watson" 
          required 
          autocomplete="username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
        >
      </div>

      <div class="field-group">
        <label class="field-label" for="email">Work Email</label>
        <input 
          type="email" 
          id="email" 
          name="email" 
          class="field-input" 
          placeholder="researcher@lab.org" 
          required 
          autocomplete="email"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
        >
      </div>

      <div class="field-group">
        <label class="field-label" for="password">Password (Min 6 Characters)</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          class="field-input" 
          placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢" 
          required 
          autocomplete="new-password"
        >
      </div>

      <div class="field-group">
        <label class="field-label" for="confirm_password">Confirm Password</label>
        <input 
          type="password" 
          id="confirm_password" 
          name="confirm_password" 
          class="field-input" 
          placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢" 
          required 
          autocomplete="new-password"
        >
      </div>

      <button type="submit" class="btn-primary-glow" style="width:100%;margin-top:10px;">
        <span>ðŸš€</span> Register &amp; Open Profiler
      </button>
    </form>

    <div class="auth-switch-link">
      Already have an account? <a href="login.php">Sign In</a>
      <div style="margin-top:12px;">
        <a href="index.php" style="color:var(--text-dim);font-size:12px;">â† Return to Hallmark Profiler</a>
      </div>
    </div>

  </div>
</div>

</body>
</html>
