<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

require_admin();

$success = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = $_POST['action'];
  
  if ($action === 'upload' && !empty($_FILES['images']['name'][0])) {
    $uploadDir = __DIR__ . '/../assets/img/build/';
    if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }
    $caption = mb_substr(trim($_POST['caption'] ?? ''), 0, 200);
    $uploadedCount = 0; $errorCount = 0; $tooBig = 0;
    foreach ($_FILES['images']['name'] as $key => $filename) {
      $err = $_FILES['images']['error'][$key];
      if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { $tooBig++; continue; }
      if ($err !== UPLOAD_ERR_OK) { $errorCount++; continue; }
      $tmp = $_FILES['images']['tmp_name'][$key];
      $info = @getimagesize($tmp); // checks it is a real image, not just a renamed file
      $okType = $info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
      if (!$okType || $_FILES['images']['size'][$key] > 12 * 1024 * 1024) { $errorCount++; continue; }
      $saved = save_gallery_photo($tmp, $info[2], $uploadDir);
      if ($saved) { add_gallery_image($saved, $caption, 0); $uploadedCount++; } else { $errorCount++; }
    }
    if ($uploadedCount > 0) { $success = "$uploadedCount photo(s) uploaded. They are resized automatically and now show on the website."; }
    if ($errorCount > 0) { $error = "$errorCount photo(s) could not be used. Use real JPG, PNG or WebP photos under 12MB."; }
    if ($tooBig > 0) { $error = trim($error . " $tooBig photo(s) are larger than the server limit (" . ini_get('upload_max_filesize') . "). Raise upload_max_filesize and post_max_size in php.ini, then restart Apache."); }
  } elseif ($action === 'update' && !empty($_POST['id'])) {
    $success = update_gallery_image((int)$_POST['id'], (string)($_POST['caption'] ?? ''), (int)($_POST['display_order'] ?? 0)) ? 'Photo details saved.' : '';
    if ($success === '') { $error = 'Could not save the photo details.'; }
  } elseif ($action === 'delete' && !empty($_POST['id'])) {
    $id = (int)$_POST['id'];
    if (delete_gallery_image($id)) {
      $success = 'Photo deleted successfully.';
    } else {
      $error = 'Failed to delete photo.';
    }
  }
}

// Get all gallery images
$images = get_all_gallery_images();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gallery Management - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
  <style>
    .upload-zone {
      border: 2px dashed rgba(126, 209, 59, .4);
      border-radius: 0;
      padding: 3rem 2rem;
      text-align: center;
      background: #0a0f0b;
      transition: all 0.3s;
      cursor: pointer;
    }
    .upload-zone:hover {
      border-color: #7ED13B;
      background: rgba(126, 209, 59, .08);
    }
    .upload-zone.dragover {
      border-color: #7ED13B;
      background: rgba(126, 209, 59, .16);
    }
  </style>
</head>
<body>
  <?php include 'header.php'; ?>
  
  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <h1 class="h3 mb-0">Gallery Management</h1>
        <p class="text-muted">Upload and manage photos for the "Recent Builds" section</p>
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
    
    <!-- Upload Section -->
    <div class="row mb-5">
      <div class="col">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title mb-3">📤 Upload New Photos</h5>
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
<?= admin_csrf_input() ?>
              <input type="hidden" name="action" value="upload">
              
              <div class="upload-zone" id="uploadZone">
                <div class="upload-icon mb-3" style="font-size: 3rem;">📸</div>
                <h5>Click to upload or drag and drop</h5>
                <p class="text-muted mb-3">Upload multiple photos at once</p>
                <input type="file" 
                       name="images[]" 
                       id="imageInput" 
                       multiple 
                       accept="image/jpeg,image/png,image/webp"
                       style="display: none;">
                <button type="button" class="btn btn-primary" onclick="document.getElementById('imageInput').click()">
                  Choose Photos
                </button>
                <p class="small text-muted mt-3 mb-0">JPG, PNG, or WebP • Max 5MB per file</p>
              </div>
              
              <div id="previewContainer" class="mt-3" style="display: none;">
                <h6>Selected Photos:</h6>
                <div id="previewGrid" class="row g-2"></div>
                <div class="mt-3"><label class="form-label small" for="capIn">Caption (optional, applies to every photo in this batch)</label><input type="text" id="capIn" name="caption" class="form-control" maxlength="200" placeholder="e.g. Ryzen 5 5600GT set, delivered to a customer in Gensan"></div>
                <button type="submit" class="btn btn-success mt-3">
                  ⬆️ Upload Selected Photos
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Gallery Grid -->
    <div class="row">
      <div class="col">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">🖼️ Current Gallery (<?= count($images) ?> photos)</h5>
            <span class="text-muted small">The first 3 show on the website. Lower order number shows first; newest first when equal.</span>
          </div>
          <div class="card-body">
            <?php if (empty($images)): ?>
              <div class="empty-state">
                <div class="empty-state-icon">🖼️</div>
                <div class="empty-state-title">No Photos Yet</div>
                <p>Upload some photos of your recent builds to showcase your work</p>
              </div>
            <?php else: ?>
              <div class="gallery-grid">
                <?php foreach ($images as $image): ?>
                  <div class="gallery-item">
                    <img src="../assets/img/build/<?= e($image['filename']) ?>" 
                         alt="Build photo"
                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgZmlsbD0iI2YwZjBmMCIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0ic2Fucy1zZXJpZiIgZm9udC1zaXplPSIxOCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkltYWdlIE5vdCBGb3VuZDwvdGV4dD48L3N2Zz4='">
                    <form method="POST" class="gallery-delete-form" onsubmit="return confirm('Delete this photo?')">
<?= admin_csrf_input() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= $image['id'] ?>">
                      <button type="submit" class="gallery-delete">✕</button>
                    </form>
                    <form method="POST" class="gallery-edit d-flex gap-1 mt-2">
<?= admin_csrf_input() ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="id" value="<?= (int)$image['id'] ?>">
                      <input type="text" name="caption" value="<?= e((string)($image['caption'] ?? '')) ?>" maxlength="200" placeholder="Caption" class="form-control form-control-sm">
                      <input type="number" name="display_order" value="<?= (int)($image['display_order'] ?? 0) ?>" title="Order: lower shows first" class="form-control form-control-sm" style="width:68px">
                      <button type="submit" class="btn btn-sm btn-primary">Save</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Tips -->
    <div class="row mt-4">
      <div class="col-md-6">
        <div class="card">
          <div class="card-body">
            <h6 class="card-title">💡 Photo Tips</h6>
            <ul class="small mb-0">
              <li>Any phone photo works: photos are auto-rotated, resized and stripped of location data</li>
              <li>Good lighting makes a huge difference</li>
              <li>Clean background, show the complete build</li>
              <li>Take photos from your Facebook posts</li>
              <li>Upload 6-12 photos for best display</li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card">
          <div class="card-body">
            <h6 class="card-title">📝 How It Works</h6>
            <ul class="small mb-0">
              <li>Photos appear in "Recent Builds" section on website</li>
              <li>Customers can click to view larger</li>
              <li>Shows your quality and variety</li>
              <li>Updates instantly on upload/delete</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const uploadZone = document.getElementById('uploadZone');
    const imageInput = document.getElementById('imageInput');
    const previewContainer = document.getElementById('previewContainer');
    const previewGrid = document.getElementById('previewGrid');
    
    // Click to upload
    uploadZone.addEventListener('click', (e) => {
      if (e.target.tagName !== 'BUTTON') {
        imageInput.click();
      }
    });
    
    // Drag and drop
    uploadZone.addEventListener('dragover', (e) => {
      e.preventDefault();
      uploadZone.classList.add('dragover');
    });
    
    uploadZone.addEventListener('dragleave', () => {
      uploadZone.classList.remove('dragover');
    });
    
    uploadZone.addEventListener('drop', (e) => {
      e.preventDefault();
      uploadZone.classList.remove('dragover');
      imageInput.files = e.dataTransfer.files;
      previewImages();
    });
    
    // Preview selected images
    imageInput.addEventListener('change', previewImages);
    
    function previewImages() {
      const files = imageInput.files;
      if (files.length === 0) return;
      
      previewGrid.innerHTML = '';
      previewContainer.style.display = 'block';
      
      Array.from(files).forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = (e) => {
          const col = document.createElement('div');
          col.className = 'col-6 col-md-4 col-lg-3';
          col.innerHTML = `
            <div class="card">
              <img src="${e.target.result}" class="card-img-top" style="height: 150px; object-fit: cover;">
              <div class="card-body p-2">
                <small class="text-muted">${file.name}</small>
              </div>
            </div>
          `;
          previewGrid.appendChild(col);
        };
        reader.readAsDataURL(file);
      });
    }
  </script>
</body>
</html>
