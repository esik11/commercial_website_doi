<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

require_admin();
$admin = get_current_admin();

$success = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $currentPassword = $_POST['current_password'] ?? '';
  $newPassword = $_POST['new_password'] ?? '';
  $confirmPassword = $_POST['confirm_password'] ?? '';
  
  if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
    $error = 'All fields are required.';
  } elseif ($newPassword !== $confirmPassword) {
    $error = 'New passwords do not match.';
  } elseif (strlen($newPassword) < 6) {
    $error = 'New password must be at least 6 characters.';
  } else {
    // Verify current password
    $db = getDB();
    $stmt = $db->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
    $stmt->execute([$admin['id']]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($currentPassword, $user['password_hash'])) {
      if (change_admin_password($admin['id'], $newPassword)) {
        $success = 'Password changed successfully!';
      } else {
        $error = 'Failed to update password.';
      }
    } else {
      $error = 'Current password is incorrect.';
    }
  }
}

// Get last login
$db = getDB();
$stmt = $db->prepare('SELECT last_login FROM admin_users WHERE id = ?');
$stmt->execute([$admin['id']]);
$lastLogin = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
</head>
<body>
  <?php include 'header.php'; ?>
  
  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <h1 class="h3 mb-0">Profile & Security</h1>
        <p class="text-muted">Manage your account settings</p>
      </div>
    </div>
    
    <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    
    <div class="row">
      <div class="col-lg-6">
        <!-- Account Info -->
        <div class="card mb-4">
          <div class="card-header">
            <h5 class="mb-0">👤 Account Information</h5>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Username</label>
              <input type="text" class="form-control" value="<?= e($admin['username']) ?>" readonly>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Full Name</label>
              <input type="text" class="form-control" value="<?= e($admin['name']) ?>" readonly>
            </div>
            <div class="mb-0">
              <label class="form-label fw-semibold">Last Login</label>
              <input type="text" class="form-control" value="<?= $lastLogin ? date('M j, Y g:i A', strtotime($lastLogin)) : 'Never' ?>" readonly>
            </div>
          </div>
        </div>
        
        <!-- Change Password -->
        <div class="card">
          <div class="card-header">
            <h5 class="mb-0">🔐 Change Password</h5>
          </div>
          <div class="card-body">
            <form method="POST">
<?= admin_csrf_input() ?>
              <div class="mb-3">
                <label for="current_password" class="form-label">Current Password</label>
                <input type="password" 
                       class="form-control" 
                       id="current_password" 
                       name="current_password" 
                       required>
              </div>
              
              <div class="mb-3">
                <label for="new_password" class="form-label">New Password</label>
                <input type="password" 
                       class="form-control" 
                       id="new_password" 
                       name="new_password" 
                       required
                       minlength="6">
                <small class="form-text text-muted">At least 6 characters</small>
              </div>
              
              <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" 
                       class="form-control" 
                       id="confirm_password" 
                       name="confirm_password" 
                       required
                       minlength="6">
              </div>
              
              <button type="submit" class="btn btn-primary">
                Update Password
              </button>
            </form>
          </div>
        </div>
      </div>
      
      <div class="col-lg-6">
        <!-- Security Tips -->
        <div class="card mb-3">
          <div class="card-body">
            <h6 class="card-title">🛡️ Security Tips</h6>
            <ul class="small mb-0">
              <li>Use a strong, unique password</li>
              <li>Don't share your login credentials</li>
              <li>Change password regularly (every 3-6 months)</li>
              <li>Use combination of letters, numbers, and symbols</li>
              <li>Avoid common words or personal information</li>
            </ul>
          </div>
        </div>
        
        <!-- Password Strength -->
        <div class="card">
          <div class="card-body">
            <h6 class="card-title">✅ Good Password Examples</h6>
            <ul class="small mb-3">
              <li><code>DoiPC2024!Secure</code></li>
              <li><code>MyComputer$hop99</code></li>
              <li><code>Build@Gensan2024</code></li>
            </ul>
            <h6 class="card-title">❌ Avoid These</h6>
            <ul class="small mb-0">
              <li><code>admin123</code> (too common)</li>
              <li><code>password</code> (too weak)</li>
              <li><code>12345678</code> (too predictable)</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Password strength indicator
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    confirmPassword.addEventListener('input', function() {
      if (this.value !== newPassword.value) {
        this.setCustomValidity('Passwords do not match');
      } else {
        this.setCustomValidity('');
      }
    });
  </script>
</body>
</html>
