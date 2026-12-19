<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$bundle = $isEdit ? get_bundle_by_id($id) : null;

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $data = [
    'id' => $id,
    'name' => trim($_POST['name'] ?? ''),
    'category' => $_POST['category'] ?? 'Office',
    'price_from' => (float)($_POST['price_from'] ?? 0),
    'price_to' => !empty($_POST['price_to']) ? (float)$_POST['price_to'] : null,
    'description' => trim($_POST['description'] ?? ''),
    'specs' => trim($_POST['specs'] ?? ''),
    'is_active' => !empty($_POST['is_active']),
    'is_featured' => !empty($_POST['is_featured']),
    'package_type' => trim($_POST['package_type'] ?? '') ?: null,
    'display_order' => (int)($_POST['display_order'] ?? 0),
    'image' => $bundle['image'] ?? null,
  ];
  
  // Handle image upload
  if (!empty($_FILES['image']['name'])) {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $filename = $_FILES['image']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $imgInfo = @getimagesize($_FILES['image']['tmp_name']); // must be a real JPG/PNG/WebP, not a renamed file
    $realImage = $imgInfo && in_array($imgInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
    if (in_array($ext, $allowed) && $realImage && $_FILES['image']['size'] <= 2 * 1024 * 1024) {
      $newFilename = 'bundle_' . bin2hex(random_bytes(8)) . '.' . $ext;
      $uploadPath = __DIR__ . '/../assets/uploads/bundles/' . $newFilename;
      
      if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
        // shrink big photos (max 1200px) so the public page loads faster
        if (function_exists('imagecreatefromstring') && max($imgInfo[0], $imgInfo[1]) > 1200) {
          $srcImg = @imagecreatefromstring((string)file_get_contents($uploadPath));
          if ($srcImg) {
            $k = 1200 / max($imgInfo[0], $imgInfo[1]); $nw = (int)round($imgInfo[0] * $k); $nh = (int)round($imgInfo[1] * $k);
            $dstImg = imagecreatetruecolor($nw, $nh);
            if ($imgInfo[2] !== IMAGETYPE_JPEG) { imagealphablending($dstImg, false); imagesavealpha($dstImg, true); }
            imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $nw, $nh, $imgInfo[0], $imgInfo[1]);
            if ($imgInfo[2] === IMAGETYPE_JPEG) { imagejpeg($dstImg, $uploadPath, 82); }
            elseif ($imgInfo[2] === IMAGETYPE_PNG) { imagepng($dstImg, $uploadPath, 7); }
            elseif (function_exists('imagewebp')) { imagewebp($dstImg, $uploadPath, 82); }
            imagedestroy($srcImg); imagedestroy($dstImg);
          }
        }
        // Delete old image if exists
        if ($bundle && $bundle['image']) {
          $oldPath = __DIR__ . '/../assets/uploads/bundles/' . $bundle['image'];
          if (file_exists($oldPath)) {
            @unlink($oldPath);
          }
        }
        $data['image'] = $newFilename;
      } else {
        $error = 'Failed to upload image.';
      }
    } else {
      $error = 'Invalid image file. Use JPG, PNG, or WebP under 2MB.';
    }
  }
  
  if (!$error) {
    try {
      $savedId = save_bundle($data);
      $success = $isEdit ? 'Bundle updated successfully!' : 'Bundle created successfully!';
      
      if (!$isEdit) {
        header('Location: bundle_form.php?id=' . $savedId . '&success=1');
        exit;
      }
    } catch (Exception $e) {
      $error = 'Failed to save bundle: ' . $e->getMessage();
    }
  }
  
  // Reload bundle data if editing
  if ($isEdit && !$error) {
    $bundle = get_bundle_by_id($id);
  }
}

// Convert specs array to text for textarea
$specsText = '';
if ($bundle && !empty($bundle['specs'])) {
  $specsText = is_array($bundle['specs']) ? implode("\n", $bundle['specs']) : $bundle['specs'];
}

$showSuccess = !empty($_GET['success']) || $success;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $isEdit ? 'Edit' : 'Add' ?> Bundle - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
  <style>
    .image-preview-container {
      max-width: 400px;
      margin-top: 1rem;
    }
    .image-preview {
      width: 100%;
      height: auto;
      border-radius: 0.5rem;
      border: 1px solid rgba(126, 209, 59, .32);
    }
  </style>
</head>
<body>
  <?php include 'header.php'; ?>
  
  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="bundles_simple.php">Bundles</a></li>
            <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Add' ?> Bundle</li>
          </ol>
        </nav>
        <h1 class="h3"><?= $isEdit ? 'Edit' : 'Add New' ?> Bundle</h1>
      </div>
    </div>
    
    <?php if ($showSuccess): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <?= $success ?: 'Bundle saved successfully!' ?>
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
      <div class="col-lg-8">
        <div class="card">
          <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
<?= admin_csrf_input() ?>
              <div class="mb-3">
                <label for="name" class="form-label">Bundle Name *</label>
                <input type="text" 
                       class="form-control" 
                       id="name" 
                       name="name" 
                       value="<?= e($bundle['name'] ?? '') ?>" 
                       required 
                       maxlength="150"
                       placeholder="e.g., Cyborg Gaming Package">
                <small class="form-text text-muted">Give it a catchy, memorable name</small>
              </div>
              
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="category" class="form-label">Category *</label>
                  <select class="form-select" id="category" name="category" required>
                    <option value="Office" <?= ($bundle['category'] ?? '') === 'Office' ? 'selected' : '' ?>>Office</option>
                    <option value="Gaming" <?= ($bundle['category'] ?? '') === 'Gaming' ? 'selected' : '' ?>>Gaming</option>
                    <option value="Business" <?= ($bundle['category'] ?? '') === 'Business' ? 'selected' : '' ?>>Business</option>
                    <option value="Workstation" <?= ($bundle['category'] ?? '') === 'Workstation' ? 'selected' : '' ?>>Workstation</option>
                  </select>
                </div>
                
                <div class="col-md-6 mb-3">
                  <label for="package_type" class="form-label">Package Type</label>
                  <input type="text" 
                         class="form-control" 
                         id="package_type" 
                         name="package_type" 
                         value="<?= e($bundle['package_type'] ?? '') ?>"
                         maxlength="50"
                         placeholder="e.g., Cyborg, Pisonet">
                  <small class="form-text text-muted">Optional special badge</small>
                </div>
              </div>
              
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="price_from" class="form-label">Price From *</label>
                  <div class="input-group">
                    <span class="input-group-text">₱</span>
                    <input type="number" 
                           class="form-control" 
                           id="price_from" 
                           name="price_from" 
                           value="<?= $bundle['price_from'] ?? '' ?>" 
                           required 
                           min="0" 
                           step="0.01">
                  </div>
                  <small class="form-text text-muted">Starting price</small>
                </div>
                
                <div class="col-md-6 mb-3">
                  <label for="price_to" class="form-label">Price To</label>
                  <div class="input-group">
                    <span class="input-group-text">₱</span>
                    <input type="number" 
                           class="form-control" 
                           id="price_to" 
                           name="price_to" 
                           value="<?= $bundle['price_to'] ?? '' ?>" 
                           min="0" 
                           step="0.01"
                           placeholder="Optional">
                  </div>
                  <small class="form-text text-muted">Optional price range</small>
                </div>
              </div>
              
              <div class="mb-3">
                <label for="description" class="form-label">Short Description</label>
                <input type="text" 
                       class="form-control" 
                       id="description" 
                       name="description" 
                       value="<?= e($bundle['description'] ?? '') ?>"
                       maxlength="300"
                       placeholder="One-line description of this bundle">
              </div>
              
              <div class="mb-3 specs-editor">
                <label for="specs" class="form-label">Specifications *</label>
                <textarea class="form-control" 
                          id="specs" 
                          name="specs" 
                          rows="10" 
                          required><?= e($specsText) ?></textarea>
                <div class="specs-help">
                  <strong>One spec per line.</strong> Example:<br>
                  Ryzen 5 2600 / Ryzen 5 3600<br>
                  16GB DDR4 RAM<br>
                  GTX 1650 4GB Graphics
                </div>
              </div>
              
              <div class="mb-3">
                <label for="image" class="form-label">Bundle Image</label>
                <input type="file" 
                       class="form-control" 
                       id="image" 
                       name="image" 
                       accept="image/jpeg,image/png,image/webp"
                       onchange="previewImage(this)">
                <small class="form-text text-muted">JPG, PNG, or WebP. Max 2MB. Recommended: 800x600px</small>
                
                <?php if ($bundle && $bundle['image']): ?>
                  <div class="image-preview-container">
                    <p class="mt-2 mb-1 fw-semibold">Current Image:</p>
                    <img src="../assets/uploads/bundles/<?= e($bundle['image']) ?>" 
                         alt="Current bundle image" 
                         class="image-preview"
                         id="currentImage">
                  </div>
                <?php endif; ?>
                
                <div class="image-preview-container" id="newImagePreview" style="display: none;">
                  <p class="mt-2 mb-1 fw-semibold">New Image Preview:</p>
                  <img src="" alt="Preview" class="image-preview" id="previewImg">
                </div>
              </div>
              
              <div class="mb-3">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" 
                       class="form-control" 
                       id="display_order" 
                       name="display_order" 
                       value="<?= $bundle['display_order'] ?? 0 ?>"
                       min="0"
                       style="max-width: 150px;">
                <small class="form-text text-muted">Lower numbers appear first</small>
              </div>
              
              <hr class="my-4">
              
              <div class="mb-3">
                <div class="form-check form-switch">
                  <input class="form-check-input" 
                         type="checkbox" 
                         id="is_active" 
                         name="is_active" 
                         <?= ($bundle['is_active'] ?? true) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="is_active">
                    <strong>Show on website</strong> - Customers can see this bundle
                  </label>
                </div>
              </div>
              
              <div class="mb-4">
                <div class="form-check form-switch">
                  <input class="form-check-input" 
                         type="checkbox" 
                         id="is_featured" 
                         name="is_featured" 
                         <?= ($bundle['is_featured'] ?? false) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="is_featured">
                    <strong>Mark as Featured</strong> - Highlights this bundle with a star
                  </label>
                </div>
              </div>
              
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                  <?= $isEdit ? '💾 Update Bundle' : '➕ Create Bundle' ?>
                </button>
                <a href="bundles_simple.php" class="btn btn-outline-secondary">Cancel</a>
                <?php if ($isEdit): ?>
                  <a href="../index.php#packages" target="_blank" class="btn btn-outline-secondary ms-auto">
                    👁️ View on Website
                  </a>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>
      </div>
      
      <div class="col-lg-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">💡 Tips</h5>
            <ul class="small">
              <li><strong>Name:</strong> Make it memorable and descriptive</li>
              <li><strong>Price Range:</strong> Use "Price To" if you offer variants (e.g., different CPUs)</li>
              <li><strong>Specs:</strong> Be specific but concise. List key components.</li>
              <li><strong>Image:</strong> High quality photos sell better. Use good lighting.</li>
              <li><strong>Featured:</strong> Only mark your best/most popular bundles</li>
            </ul>
            
            <hr>
            
            <h6>📸 Image Tips</h6>
            <ul class="small mb-0">
              <li>Take photo from Facebook posts</li>
              <li>Resize to 800x600px</li>
              <li>Good lighting, clean background</li>
              <li>Show the actual build</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function previewImage(input) {
      const preview = document.getElementById('newImagePreview');
      const previewImg = document.getElementById('previewImg');
      const currentImage = document.getElementById('currentImage');
      
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          previewImg.src = e.target.result;
          preview.style.display = 'block';
          if (currentImage) {
            currentImage.parentElement.style.opacity = '0.5';
          }
        };
        reader.readAsDataURL(input.files[0]);
      }
    }
  </script>
</body>
</html>
