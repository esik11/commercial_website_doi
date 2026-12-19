<?php
/**
 * Simplified Authentication System
 * Clean, secure, easy to understand
 */

// Start session if not already started
function start_session() {
  if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
  }
}

// Check if user is logged in
function is_logged_in(): bool {
  start_session();
  return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

// Require admin login (redirect if not logged in)
function require_admin() {
  if (!is_logged_in()) {
    header('Location: login_simple.php'); // relative: works whatever the site folder is called
    exit;
  }
  admin_csrf_guard(); // every admin form POST must carry the session token
}

// ---- CSRF protection for all admin forms ----
function admin_csrf_input(): string {
  return '<input type="hidden" name="csrf" value="' . htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
function admin_csrf_guard(): void {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
  if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    http_response_code(413);
    exit('That upload is larger than the server allows. Raise upload_max_filesize and post_max_size in php.ini, or upload smaller files.');
  }
  if (!verify_csrf_token((string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Security check failed (your session may have expired). Go back, refresh the page and try again.');
  }
}

// ---- Login brute-force lockout: 5 wrong attempts per IP, then 15 minutes locked ----
function login_attempts_table(PDO $db): void {
  $db->exec('CREATE TABLE IF NOT EXISTS admin_login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip, attempted_at)
  ) ENGINE=InnoDB');
}
function login_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function login_is_locked(): bool {
  try {
    require_once __DIR__ . '/db_simple.php';
    $db = getDB(); login_attempts_table($db);
    $st = $db->prepare('SELECT COUNT(*) FROM admin_login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([login_ip()]);
    return (int)$st->fetchColumn() >= 5;
  } catch (Throwable $e) { return false; }
}
function login_record_fail(): void {
  try {
    require_once __DIR__ . '/db_simple.php';
    $db = getDB(); login_attempts_table($db);
    $db->prepare('INSERT INTO admin_login_attempts (ip) VALUES (?)')->execute([login_ip()]);
    $db->exec('DELETE FROM admin_login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
  } catch (Throwable $e) { error_log('login attempt log failed: ' . $e->getMessage()); }
  usleep(400000); // slow down guessing
}
function login_clear_fails(): void {
  try { require_once __DIR__ . '/db_simple.php'; getDB()->prepare('DELETE FROM admin_login_attempts WHERE ip = ?')->execute([login_ip()]); } catch (Throwable $e) {}
}

// Login function
function admin_login(string $username, string $password): bool {
  require_once __DIR__ . '/db_simple.php';
  $db = getDB();
  
  $stmt = $db->prepare('SELECT id, username, password_hash, full_name FROM admin_users WHERE username = ?');
  $stmt->execute([$username]);
  $user = $stmt->fetch();
  
  if ($user && password_verify($password, $user['password_hash'])) {
    start_session();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Store user info in session
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_name'] = $user['full_name'];
    
    // Update last login
    $updateStmt = $db->prepare('UPDATE admin_users SET last_login = NOW() WHERE id = ?');
    $updateStmt->execute([$user['id']]);
    
    return true;
  }
  
  return false;
}

// Logout function
function admin_logout() {
  start_session();
  $_SESSION = [];
  
  if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params['path'], $params['domain'],
      $params['secure'], $params['httponly']
    );
  }
  
  session_destroy();
}

// Get current admin user info
function get_current_admin(): ?array {
  if (!is_logged_in()) {
    return null;
  }
  
  return [
    'id' => $_SESSION['admin_id'],
    'username' => $_SESSION['admin_username'],
    'name' => $_SESSION['admin_name'] ?? 'Admin'
  ];
}

// CSRF Token functions
function generate_csrf_token(): string {
  start_session();
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

function verify_csrf_token(string $token): bool {
  start_session();
  return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Password change function
function change_admin_password(int $adminId, string $newPassword): bool {
  require_once __DIR__ . '/db_simple.php';
  $db = getDB();
  
  $hash = password_hash($newPassword, PASSWORD_DEFAULT);
  $stmt = $db->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
  return $stmt->execute([$hash, $adminId]);
}
