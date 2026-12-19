<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';
require_once __DIR__ . '/../includes/testimonials_table.php';

require_admin();

$db = getDB();
ensure_testimonials_table($db);

$success = '';
$error = '';
$formName = $formDetail = $formQuote = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = (string)$_POST['action'];
  $name   = mb_substr(trim(strip_tags((string)($_POST['name'] ?? ''))), 0, 80);
  $detail = mb_substr(trim(strip_tags((string)($_POST['detail'] ?? ''))), 0, 120);
  $quote  = mb_substr(trim(strip_tags((string)($_POST['quote'] ?? ''))), 0, 600);
  $order  = (int)($_POST['display_order'] ?? 0);
  $id     = (int)($_POST['id'] ?? 0);

  try {
    if ($action === 'add' || $action === 'update') {
      if ($name === '' || mb_strlen($quote) < 10) {
        $error = "Please enter the customer's name and what they said (at least 10 characters).";
        if ($action === 'add') { $formName = $name; $formDetail = $detail; $formQuote = $quote; } // keep what was typed
      } elseif ($action === 'add') {
        $db->prepare('INSERT INTO testimonials (name, detail, quote, display_order) VALUES (?, ?, ?, ?)')->execute([$name, $detail, $quote, $order]);
        $success = 'Testimonial added. It now shows on the website.';
      } elseif ($id > 0) {
        $db->prepare('UPDATE testimonials SET name = ?, detail = ?, quote = ?, display_order = ? WHERE id = ?')->execute([$name, $detail, $quote, $order, $id]);
        $success = 'Testimonial saved.';
      }
    } elseif ($action === 'toggle' && $id > 0) {
      $db->prepare('UPDATE testimonials SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
      $success = 'Visibility changed.';
    } elseif ($action === 'delete' && $id > 0) {
      $db->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
      $success = 'Testimonial deleted.';
    }
  } catch (Throwable $ex) {
    error_log('Testimonials admin error: ' . $ex->getMessage());
    $error = 'Something went wrong saving that. Please try again.';
  }
}

$items = $db->query('SELECT * FROM testimonials ORDER BY display_order ASC, created_at DESC')->fetchAll();
$visibleCount = 0;
foreach ($items as $it) { if ((int)$it['is_active'] === 1) { $visibleCount++; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Testimonials - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
</head>
<body>
  <?php include 'header.php'; ?>

  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <h1 class="h3 mb-0">Testimonials</h1>
        <p class="text-muted mb-0">Customer reviews for the "What customers say" section.
          <?php if ($visibleCount === 0): ?>
            <strong>Nothing shows on the website yet:</strong> the whole section stays hidden until you add at least one.
          <?php else: ?>
            <?= $visibleCount ?> showing on the website.
          <?php endif; ?>
        </p>
      </div>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <?= e($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <?= e($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Add -->
    <div class="card mb-4">
      <div class="card-body">
        <h5 class="card-title mb-3">➕ Add a testimonial</h5>
        <form method="POST">
          <?= admin_csrf_input() ?>
          <input type="hidden" name="action" value="add">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label" for="t_name">Customer name</label>
              <input type="text" class="form-control" id="t_name" name="name" maxlength="80" required value="<?= e($formName) ?>" placeholder="e.g. Mark D.">
            </div>
            <div class="col-md-5">
              <label class="form-label" for="t_detail">Build or purchase <span class="text-muted">(optional)</span></label>
              <input type="text" class="form-control" id="t_detail" name="detail" maxlength="120" value="<?= e($formDetail) ?>" placeholder="e.g. Gaming PC build">
            </div>
            <div class="col-md-2">
              <label class="form-label" for="t_order">Order</label>
              <input type="number" class="form-control" id="t_order" name="display_order" value="0" title="Lower number shows first">
            </div>
            <div class="col-12">
              <label class="form-label" for="t_quote">What they said</label>
              <textarea class="form-control" id="t_quote" name="quote" rows="3" maxlength="600" required placeholder="Their words, as they said them."><?= e($formQuote) ?></textarea>
              <small class="form-text text-muted">Only add real reviews, and ask the customer's permission first. Up to 600 characters.</small>
            </div>
          </div>
          <button type="submit" class="btn btn-success mt-3">Add testimonial</button>
        </form>
      </div>
    </div>

    <!-- List -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">💬 All testimonials (<?= count($items) ?>)</h5>
        <span class="text-muted small">The first 6 visible ones show on the website. Lower order shows first.</span>
      </div>
      <div class="card-body">
        <?php if (empty($items)): ?>
          <div class="empty-state">
            <div class="empty-state-icon">💬</div>
            <div class="empty-state-title">No testimonials yet</div>
            <p>Add your first one above. Until then, the reviews section is hidden on the website.</p>
          </div>
        <?php else: ?>
          <?php foreach ($items as $t): ?>
            <div class="border rounded p-3 mb-3<?= (int)$t['is_active'] === 1 ? '' : ' opacity-50' ?>">
              <form method="POST">
                <?= admin_csrf_input() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <div class="row g-2">
                  <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="name" maxlength="80" required value="<?= e((string)$t['name']) ?>" aria-label="Customer name"></div>
                  <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="detail" maxlength="120" value="<?= e((string)($t['detail'] ?? '')) ?>" placeholder="Build or purchase (optional)" aria-label="Build or purchase"></div>
                  <div class="col-md-2"><input type="number" class="form-control form-control-sm" name="display_order" value="<?= (int)$t['display_order'] ?>" title="Lower number shows first" aria-label="Order"></div>
                  <div class="col-12"><textarea class="form-control form-control-sm" name="quote" rows="2" maxlength="600" required aria-label="What they said"><?= e((string)$t['quote']) ?></textarea></div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary mt-2">Save changes</button>
              </form>
              <div class="d-flex gap-2 mt-2 align-items-center">
                <form method="POST" class="m-0">
                  <?= admin_csrf_input() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-secondary"><?= (int)$t['is_active'] === 1 ? '👁️ Showing: click to hide' : '🚫 Hidden: click to show' ?></button>
                </form>
                <form method="POST" class="m-0" onsubmit="return confirm('Delete this testimonial?')">
                  <?= admin_csrf_input() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
