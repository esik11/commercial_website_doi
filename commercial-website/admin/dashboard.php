<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

require_admin();
$admin = get_current_admin();
$stats = get_stats();

$recentBundles = array_slice(get_all_bundles(false), 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
</head>
<body>
  <?php include 'header.php'; ?>
  
  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <h1 class="h3 mb-0">Dashboard</h1>
        <p class="text-muted">Welcome back, <?= e($admin['name']) ?>!</p>
      </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <div class="card stat-card stat-card-green">
          <div class="card-body">
            <div class="stat-number"><?= $stats['active_bundles'] ?></div>
            <div class="stat-label">Active Bundles</div>
            <div class="stat-icon">📦</div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card stat-card stat-card-blue">
          <div class="card-body">
            <div class="stat-number"><?= $stats['gallery_images'] ?></div>
            <div class="stat-label">Gallery Photos</div>
            <div class="stat-icon">📸</div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card stat-card stat-card-red">
          <div class="card-body">
            <div class="stat-number">
              <a href="https://www.facebook.com/doipc.ph" target="_blank" class="text-decoration-none text-white">
                Visit →
              </a>
            </div>
            <div class="stat-label">Facebook Page</div>
            <div class="stat-icon">👍</div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-4">
      <div class="col">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title mb-3">Quick Actions</h5>
            <div class="d-flex flex-wrap gap-2">
              <a href="bundle_form.php" class="btn btn-primary">
                ➕ Add New Bundle
              </a>
              <a href="bundles_simple.php" class="btn btn-success">
                📦 View All Bundles
              </a>
              <a href="gallery.php" class="btn btn-info text-white">
                🖼️ Manage Gallery
              </a>
              <a href="settings.php" class="btn btn-warning">
                ⚙️ Settings
              </a>
              <a href="../index.php" target="_blank" class="btn btn-outline-secondary">
                👁️ View Website
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Recent Bundles -->
    <div class="row">
      <div class="col">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Recent Bundles</h5>
            <a href="bundles_simple.php" class="btn btn-sm btn-outline-primary">View All</a>
          </div>
          <div class="card-body p-0">
            <?php if (empty($recentBundles)): ?>
              <div class="text-center py-5 text-muted">
                <p class="mb-3">No bundles yet</p>
                <a href="bundle_form.php" class="btn btn-primary">Add Your First Bundle</a>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead>
                    <tr>
                      <th>Name</th>
                      <th>Category</th>
                      <th>Price</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recentBundles as $bundle): ?>
                      <tr>
                        <td>
                          <strong><?= e($bundle['name']) ?></strong>
                          <?php if ($bundle['is_featured']): ?>
                            <span class="badge bg-warning text-dark">⭐ Featured</span>
                          <?php endif; ?>
                        </td>
                        <td><?= e($bundle['category']) ?></td>
                        <td>
                          <?= format_price($bundle['price_from']) ?>
                          <?php if ($bundle['price_to']): ?>
                            - <?= format_price($bundle['price_to']) ?>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if ($bundle['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                          <?php else: ?>
                            <span class="badge bg-secondary">Hidden</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <a href="bundle_form.php?id=<?= $bundle['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
