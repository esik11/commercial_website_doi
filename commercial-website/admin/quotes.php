<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';
require_once __DIR__ . '/../includes/quotes_table.php';

require_admin();
$admin = get_current_admin();
$db = getDB();
ensure_quote_table($db);

// Actions: mark status / delete (POST + CSRF, then redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (verify_csrf_token((string)($_POST['csrf'] ?? ''))) {
    $id = (int)($_POST['id'] ?? 0);
    $act = (string)($_POST['action'] ?? '');
    if ($id && in_array($act, ['New', 'Contacted', 'Closed'], true)) {
      $db->prepare('UPDATE quote_requests SET status = ? WHERE id = ?')->execute([$act, $id]);
    } elseif ($id && $act === 'delete') {
      $db->prepare('DELETE FROM quote_requests WHERE id = ?')->execute([$id]);
    }
  }
  header('Location: quotes.php' . (($_GET['show'] ?? '') === 'all' ? '?show=all' : ''));
  exit;
}

$show = ($_GET['show'] ?? '') === 'all' ? 'all' : 'open';
$sql = 'SELECT * FROM quote_requests' . ($show === 'open' ? " WHERE status IN ('New','Contacted')" : '') . ' ORDER BY created_at DESC, id DESC LIMIT 200';
$rows = $db->query($sql)->fetchAll();
$newCount = (int)$db->query("SELECT COUNT(*) FROM quote_requests WHERE status = 'New'")->fetchColumn();
$csrf = generate_csrf_token();
$badge = ['New' => 'bg-danger', 'Contacted' => 'bg-warning text-dark', 'Quoted' => 'bg-info text-dark', 'Converted' => 'bg-success', 'Closed' => 'bg-secondary'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="60">
  <title>Quotes - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
</head>
<body>
  <?php include 'header.php'; ?>
  <div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h3 mb-0">Quote requests</h1>
        <p class="text-muted mb-0"><?= $newCount ?> new &middot; this page refreshes itself every minute</p>
      </div>
      <div class="btn-group">
        <a href="quotes.php" class="btn btn-sm <?= $show === 'open' ? 'btn-primary' : 'btn-outline-primary' ?>">Open</a>
        <a href="quotes.php?show=all" class="btn btn-sm <?= $show === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
      </div>
    </div>

    <?php if (!$rows): ?>
      <div class="card"><div class="card-body text-center text-muted py-5">No quote requests yet.</div></div>
    <?php else: foreach ($rows as $q): $tel = preg_replace('/[^+\d]/', '', (string)$q['phone']); ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <strong><?= e($q['name']) ?></strong>
              <span class="badge <?= $badge[$q['status']] ?? 'bg-secondary' ?> ms-2"><?= e($q['status']) ?></span>
              <div class="small text-muted"><?= e(date('M j, Y g:i A', strtotime((string)$q['created_at']))) ?></div>
            </div>
            <div class="text-md-end">
              <a href="tel:<?= e($tel) ?>"><?= e($q['phone']) ?></a>
              <?php if (!empty($q['email'])): ?><br><a href="mailto:<?= e($q['email']) ?>"><?= e($q['email']) ?></a><?php endif; ?>
            </div>
          </div>
          <div class="mt-2 small">
            <strong>Interested in:</strong> <?= e($q['bundle_name'] ?: $q['build_type']) ?>
            <?php if (!empty($q['budget'])): ?> &middot; <strong>Budget:</strong> <?= e($q['budget']) ?><?php endif; ?>
          </div>
          <?php if (!empty($q['message'])): ?><p class="mt-2 mb-2" style="white-space:pre-wrap"><?= e($q['message']) ?></p><?php endif; ?>
          <form method="post" class="d-flex flex-wrap gap-2 mt-2">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
            <?php if ($q['status'] === 'New'): ?><button name="action" value="Contacted" class="btn btn-sm btn-warning">Mark contacted</button><?php endif; ?>
            <?php if ($q['status'] !== 'Closed'): ?><button name="action" value="Closed" class="btn btn-sm btn-success">Done / close</button>
            <?php else: ?><button name="action" value="New" class="btn btn-sm btn-outline-secondary">Reopen</button><?php endif; ?>
            <button name="action" value="delete" class="btn btn-sm btn-outline-danger ms-auto" onclick="return confirm('Delete this request permanently?')">Delete</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
