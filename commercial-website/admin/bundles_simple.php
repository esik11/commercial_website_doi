<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

require_admin();

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $id = (int)($_POST['id'] ?? 0);
  
  if ($action === 'toggle' && $id) {
    if (toggle_bundle_active($id)) {
      $success = 'Bundle visibility updated.';
    }
  } elseif ($action === 'delete' && $id) {
    if (delete_bundle($id)) {
      $success = 'Bundle deleted successfully.';
    } else {
      $error = 'Failed to delete bundle.';
    }
  }
}

// Get all bundles
$bundles = get_all_bundles(false); // Show all including inactive
$bundlesByCategory = [];
foreach ($bundles as $bundle) {
  $bundlesByCategory[$bundle['category']][] = $bundle;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Bundles - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
</head>
<body>
  <?php include 'header.php'; ?>
  
  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="h3 mb-0">Manage Bundles</h1>
            <p class="text-muted mb-0">Add, edit, or hide bundles shown on the website</p>
          </div>
          <a href="bundle_form.php" class="btn btn-primary">
            ➕ Add New Bundle
          </a>
        </div>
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
    
    <?php if (empty($bundles)): ?>
      <div class="empty-state">
        <div class="empty-state-icon">📦</div>
        <div class="empty-state-title">No Bundles Yet</div>
        <p>Create your first bundle to get started</p>
        <a href="bundle_form.php" class="btn btn-primary btn-lg">
          ➕ Add Your First Bundle
        </a>
      </div>
    <?php else: ?>
      <?php foreach (['Office', 'Gaming', 'Business', 'Workstation'] as $category): ?>
        <?php if (!empty($bundlesByCategory[$category])): ?>
          <div class="mb-4">
            <h4 class="mb-3"><?= $category ?> Bundles</h4>
            <div class="bundle-grid">
              <?php foreach ($bundlesByCategory[$category] as $bundle): ?>
                <div class="bundle-card">
                  <?php if ($bundle['image']): ?>
                    <img src="../assets/uploads/bundles/<?= e($bundle['image']) ?>" 
                         alt="<?= e($bundle['name']) ?>" 
                         class="bundle-image"
                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgZmlsbD0iI2YwZjBmMCIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0ic2Fucy1zZXJpZiIgZm9udC1zaXplPSIxOCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg=='">
                  <?php else: ?>
                    <div class="bundle-image d-flex align-items-center justify-content-center bg-light text-muted">
                      No Image
                    </div>
                  <?php endif; ?>
                  
                  <?php if ($bundle['is_featured']): ?>
                    <div class="bundle-badge featured">⭐ Featured</div>
                  <?php endif; ?>
                  
                  <div class="p-3">
                    <h5 class="mb-2">
                      <?= e($bundle['name']) ?>
                      <?php if ($bundle['package_type']): ?>
                        <span class="badge bg-info"><?= e($bundle['package_type']) ?></span>
                      <?php endif; ?>
                    </h5>
                    
                    <p class="text-primary fw-bold mb-2">
                      <?= format_price($bundle['price_from']) ?>
                      <?php if ($bundle['price_to']): ?>
                        - <?= format_price($bundle['price_to']) ?>
                      <?php endif; ?>
                    </p>
                    
                    <?php if ($bundle['description']): ?>
                      <p class="small text-muted mb-2"><?= e($bundle['description']) ?></p>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                      <?php if ($bundle['is_active']): ?>
                        <span class="badge bg-success">✓ Showing on Website</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">Hidden</span>
                      <?php endif; ?>
                    </div>
                    
                    <div class="d-flex gap-2">
                      <a href="bundle_form.php?id=<?= $bundle['id'] ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                        Edit
                      </a>
                      <form method="POST" class="d-inline">
<?= admin_csrf_input() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $bundle['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-warning">
                          <?= $bundle['is_active'] ? 'Hide' : 'Show' ?>
                        </button>
                      </form>
                      <form method="POST" class="d-inline" onsubmit="return confirm('Delete this bundle? This cannot be undone.')">
<?= admin_csrf_input() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $bundle['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                          🗑️
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
