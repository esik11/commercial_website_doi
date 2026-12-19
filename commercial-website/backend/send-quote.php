<?php
declare(strict_types=1);

// Production error handling
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/smtp.php';
require __DIR__ . '/../includes/quotes_table.php';
app_session();
header('Content-Type: application/json');

function out(bool $ok, string $msg, int $code = 200): never {
  http_response_code($code);
  echo json_encode(['ok' => $ok, 'message' => $msg]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request.', 405);
if (!csrf_valid()) out(false, 'Session expired. Please refresh the page and try again.', 403);
if (!empty($_POST['website'])) out(true, 'Thanks! We will contact you soon.'); // honeypot: pretend success
if (time() - (int)($_SESSION['last_quote'] ?? 0) < 30) out(false, 'Please wait a moment before sending again.', 429);

$clean = fn(string $k, int $max) => mb_substr(trim(strip_tags((string)($_POST[$k] ?? ''))), 0, $max);
$name = $clean('name', 80); $phone = $clean('phone', 30); $email = $clean('email', 120);
$usecase = $clean('usecase', 40); $budget = $clean('budget', 30); $message = $clean('message', 1500);

$errors = [];
if ($name === '') $errors[] = 'name';
if (!preg_match('/^[+\d][\d\s\-()]{6,}$/', $phone)) $errors[] = 'a valid phone number';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'a valid email';
if ($usecase === '') $errors[] = 'what you need';
if ($errors) out(false, 'Please provide: ' . implode(', ', $errors) . '.', 422);

try {
  $db = getDB();
  ensure_quote_table($db);
  $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

  $st = $db->prepare('SELECT COUNT(*) FROM quote_requests WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
  $st->execute([$ip]);
  if ((int)$st->fetchColumn() >= 10) out(false, 'Too many requests from your connection. Please message us on Messenger.', 429);

  $bundleId = (int)($_POST['bundle_id'] ?? 0); $bundleName = null;
  if ($bundleId) {
    $st = $db->prepare('SELECT name FROM bundles WHERE id = ? AND is_active = 1');
    $st->execute([$bundleId]);
    $bundleName = $st->fetchColumn() ?: null;
    if ($bundleName) $bundleName = mb_substr((string)$bundleName, 0, 100); else $bundleId = 0;
  }

  $db->prepare('INSERT INTO quote_requests (name, email, phone, build_type, budget, message, bundle_id, bundle_name, ip) VALUES (?,?,?,?,?,?,?,?,?)')
     ->execute([$name, $email ?: null, $phone, $usecase, $budget, $message, $bundleId ?: null, $bundleName, $ip]);
} catch (Throwable $ex) {
  error_log('Quote save failed: ' . $ex->getMessage());
  out(false, 'We could not save your request right now. Please message us on Messenger instead.', 500);
}

$_SESSION['last_quote'] = time();

// Email the owner. The request is already saved, so a mail failure is only logged.
$mail = cfg('mail', []);
if (!empty($mail['to'])) {
  $subject = 'New quote request: ' . preg_replace('/[\r\n]+/', ' ', $name) . ' (' . ($bundleName ?: $usecase) . ')';
  $body = "New quote request\n\nName: $name\nPhone: $phone\nEmail: " . ($email ?: '-') . "\nInterested in: " . ($bundleName ?: $usecase) . "\nBudget: " . ($budget ?: '-') . "\n\n" . ($message ?: '(no message)') . "\n\nAll requests: see Admin > Quotes.\n";
  $sent = false;
  if (!empty($mail['smtp']['user'])) {
    $sent = smtp_send($mail['smtp'], (string)$mail['to'], $subject, $body, $email);
  } else {
    $headers = 'From: ' . ($mail['from'] ?? 'noreply@localhost') . "\r\n" . ($email ? "Reply-To: $email\r\n" : '');
    $sent = @mail((string)$mail['to'], $subject, $body, $headers);
  }
  if (!$sent) error_log('Quote email could not be sent (check mail settings in config/config.php).');
}

// Auto-reply to the customer (only if they gave an email and Gmail SMTP is set up). Failures are only logged.
if ($email !== '' && !empty($mail['smtp']['user'])) {
  $ack = "Hi $name,\n\nThank you for your quote request! We received it and will get back to you soon.\n\n"
       . "Your request\n  Interested in: " . ($bundleName ?: $usecase) . "\n  Budget: " . ($budget ?: '-') . "\n\n"
       . "If you want to add details, just reply to this email.\n\n- DOi PC\n";
  if (!smtp_send($mail['smtp'], $email, 'We received your quote request - DOi PC', $ack, (string)($mail['to'] ?? ''))) {
    error_log('Auto-reply to customer could not be sent.');
  }
}
out(true, 'Thanks! We received your request and will contact you soon.');
