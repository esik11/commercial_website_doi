<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
  header('Location: dashboard.php');
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  
  if (!verify_csrf_token((string)($_POST['csrf'] ?? ''))) {
    $error = 'Your session expired. Please try again.';
  } elseif (login_is_locked()) {
    $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
  } elseif (empty($username) || empty($password)) {
    $error = 'Please enter both username and password.';
  } elseif (admin_login($username, $password)) {
    login_clear_fails();
    header('Location: dashboard.php');
    exit;
  } else {
    login_record_fail();
    $error = 'Invalid username or password.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - DOi PC</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
  <style>
    body {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .login-card {
      --cut: 18px;
      background: var(--ink-2);
      border: 1px solid var(--line-green);
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.7), 0 0 60px -20px rgba(126, 209, 59, .35);
      max-width: 420px;
      width: 100%;
      overflow: hidden;
      clip-path: polygon(0 var(--cut), var(--cut) 0, 100% 0, 100% calc(100% - var(--cut)), calc(100% - var(--cut)) 100%, 0 100%);
    }
    .login-header {
      background: linear-gradient(160deg, #101a12, var(--ink-2));
      border-bottom: 1px solid var(--line-green);
      padding: 2rem;
      text-align: center;
    }
    .login-header h1 {
      font-size: 2.4rem;
      font-weight: 800;
      font-style: italic;
      margin: 0;
      color: var(--doi-green);
      text-shadow: 0 0 24px rgba(126, 209, 59, .5);
    }
    .login-header h1::after { display: none; }
    .login-header .subtitle {
      font: 600 .74rem/1 'JetBrains Mono', monospace;
      text-transform: uppercase;
      letter-spacing: .16em;
      color: var(--muted);
      margin-top: .75rem;
    }
    .login-body { padding: 2rem; }
    .btn-login {
      background: linear-gradient(180deg, #8BE04A, #6FBF2E);
      border: none;
      color: #071005;
      font-weight: 700;
      padding: 0.75rem;
      width: 100%;
      box-shadow: 0 10px 28px -12px rgba(126, 209, 59, .7), inset 0 1px 0 rgba(255, 255, 255, .35);
    }
    .btn-login:hover {
      background: linear-gradient(180deg, #9DF05A, #7ED13B);
      color: #071005;
      transform: translateY(-2px);
    }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="login-header">
      <h1>DOi PC</h1>
      <div class="subtitle">Admin Panel</div>
    </div>
    <div class="login-body">
      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>
      
      <form method="POST">
<?= admin_csrf_input() ?>
        <div class="mb-3">
          <label for="username" class="form-label fw-semibold">Username</label>
          <input type="text" class="form-control" id="username" name="username" required autofocus>
        </div>
        <div class="mb-4">
          <label for="password" class="form-label fw-semibold">Password</label>
          <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-login">Sign In</button>
      </form>

    </div>
  </div>
  <script src="admin-ui.js?v=20261116c" defer></script>
</body>
</html>
