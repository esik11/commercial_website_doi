<?php
require_once __DIR__ . '/../includes/auth_simple.php';
require_once __DIR__ . '/../includes/db_simple.php';

require_admin();
require_once __DIR__ . '/../site.php';   // for the automatic default price shown in the help text
$autoPrice = (int)min(array_column($packages, 'price'));

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $settings = [
    'messenger_url' => trim($_POST['messenger_url'] ?? ''),
    'whatsapp_number' => trim($_POST['whatsapp_number'] ?? ''),
    'phone_number' => trim($_POST['phone_number'] ?? ''),
    'business_hours' => trim($_POST['business_hours'] ?? ''),
    'address' => trim($_POST['address'] ?? ''),
    'facebook_page' => trim($_POST['facebook_page'] ?? ''),
    'trust_badge' => trim($_POST['trust_badge'] ?? ''),
    'rating_text' => trim($_POST['rating_text'] ?? ''),
    // digits only, blank = automatic (lowest set price), capped at 9,999,999
    // season theme: auto (calendar), off, or a season key
    'season_mode' => in_array(($sm = strtolower(trim((string)($_POST['season_mode'] ?? '')))), ['', 'off', 'halloween', 'christmas', 'school'], true) ? $sm : '',
    'hero_price_from' => (($hp = preg_replace('/\D/', '', (string)($_POST['hero_price_from'] ?? ''))) === '') ? '' : (string)min((int)$hp, 9999999),
  ];
  
  try {
    foreach ($settings as $key => $value) {
      update_setting($key, $value);
    }
    $success = 'Settings saved successfully!';
  } catch (Exception $e) {
    $error = 'Failed to save settings: ' . $e->getMessage();
  }
}


/**
 * Removes a plain or checkerboard background that touches the image edges (flood fill from the border),
 * then crops to the product. Returns a new image, or null when there is nothing safe to remove
 * (already transparent, busy/photo background, or the "background" would eat the whole picture).
 */
function doi_remove_bg($img) {
  $w = imagesx($img); $h = imagesy($img);
  foreach ([[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as $c) {
    if (((imagecolorat($img, $c[0], $c[1]) >> 24) & 127) > 100) { return null; } // corners already transparent
  }
  // 1) learn the background colours from the border (1 colour = plain, 2 = checkerboard)
  $step = max(1, (int)(($w + $h) / 200)); $pts = [];
  for ($x = 0; $x < $w; $x += $step) { $pts[] = [$x, 0]; $pts[] = [$x, $h - 1]; }
  for ($y = 0; $y < $h; $y += $step) { $pts[] = [0, $y]; $pts[] = [$w - 1, $y]; }
  $buckets = []; $n = 0;
  foreach ($pts as $pt) {
    $c = imagecolorat($img, $pt[0], $pt[1]); $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
    $k = ($r >> 4) . '-' . ($g >> 4) . '-' . ($b >> 4);
    if (!isset($buckets[$k])) { $buckets[$k] = ['n' => 0, 'c' => [$r, $g, $b]]; }
    $buckets[$k]['n']++; $n++;
  }
  uasort($buckets, function ($a, $b) { return $b['n'] <=> $a['n']; });
  $bg = []; $cover = 0;
  foreach ($buckets as $bk) { if ($bk['n'] < $n * 0.08 || count($bg) >= 3) { break; } $bg[] = $bk['c']; $cover += $bk['n']; }
  if (!$bg || $cover < $n * 0.7) { return null; }
  $match = function ($c, $tol) use ($bg) {
    $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
    foreach ($bg as $k) { if (abs($r - $k[0]) <= $tol && abs($g - $k[1]) <= $tol && abs($b - $k[2]) <= $tol) { return true; } }
    return false;
  };
  // 2) flood fill inward from every border pixel (1 = background, 2 = product edge)
  $vis = str_repeat("\0", $w * $h); $stack = []; $edge = [];
  $seed = function ($x, $y) use (&$vis, &$stack, &$edge, $img, $w, $match) {
    $q = $y * $w + $x; if ($vis[$q] !== "\0") { return; }
    if ($match(imagecolorat($img, $x, $y), 30)) { $vis[$q] = "\1"; $stack[] = $q; } else { $vis[$q] = "\2"; $edge[] = $q; }
  };
  for ($x = 0; $x < $w; $x++) { $seed($x, 0); $seed($x, $h - 1); }
  for ($y = 0; $y < $h; $y++) { $seed(0, $y); $seed($w - 1, $y); }
  while ($stack) {
    $p = array_pop($stack); $x = $p % $w; $y = intdiv($p, $w);
    foreach ([[$x - 1, $y], [$x + 1, $y], [$x, $y - 1], [$x, $y + 1]] as $nb) {
      if ($nb[0] < 0 || $nb[1] < 0 || $nb[0] >= $w || $nb[1] >= $h) { continue; }
      $q = $nb[1] * $w + $nb[0]; if ($vis[$q] !== "\0") { continue; }
      if ($match(imagecolorat($img, $nb[0], $nb[1]), 30)) { $vis[$q] = "\1"; $stack[] = $q; } else { $vis[$q] = "\2"; $edge[] = $q; }
    }
  }
  // 3) clean the light halo on the product's outline
  foreach ($edge as $q) { if ($match(imagecolorat($img, $q % $w, intdiv($q, $w)), 64)) { $vis[$q] = "\1"; } }
  $removed = substr_count($vis, "\1");
  if ($removed < $w * $h * 0.02 || $removed > $w * $h * 0.97) { return null; }
  // 4) make the background transparent
  imagealphablending($img, false); imagesavealpha($img, true);
  $t = imagecolorallocatealpha($img, 0, 0, 0, 127);
  for ($i = 0, $len = $w * $h; $i < $len; $i++) { if ($vis[$i] === "\1") { imagesetpixel($img, $i % $w, intdiv($i, $w), $t); } }
  // 5) crop to the product with a small margin
  $x0 = $w; $x1 = -1; $y0 = $h; $y1 = -1;
  for ($y = 0; $y < $h; $y++) {
    $row = substr($vis, $y * $w, $w); $lead = strspn($row, "\1");
    if ($lead === $w) { continue; }
    $trail = strspn(strrev($row), "\1");
    $x0 = min($x0, $lead); $x1 = max($x1, $w - 1 - $trail); $y0 = min($y0, $y); $y1 = max($y1, $y);
  }
  if ($x1 < $x0 || $y1 < $y0) { return null; }
  $pad = (int)(max($x1 - $x0, $y1 - $y0) * 0.03);
  $x0 = max(0, $x0 - $pad); $y0 = max(0, $y0 - $pad); $x1 = min($w - 1, $x1 + $pad); $y1 = min($h - 1, $y1 + $pad);
  $out = imagecrop($img, ['x' => $x0, 'y' => $y0, 'width' => $x1 - $x0 + 1, 'height' => $y1 - $y0 + 1]);
  if (!$out) { return null; }
  imagealphablending($out, false); imagesavealpha($out, true);
  return $out;
}

// Hero spotlight (the case shown beside the headline): PNG/WebP/JPG upload + name + description
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
  try {
    $heroNote = '';
    $cur = get_all_settings();
    $heroDir = __DIR__ . '/../assets/uploads/hero/';
    if (!is_dir($heroDir)) { @mkdir($heroDir, 0755, true); }
    $clip = fn(string $k, int $n) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n);
    update_setting('hero_case_badge', in_array(($b = $clip('hero_case_badge', 40)), ['Best seller', 'New arrival', 'Popular right now'], true) ? $b : 'Popular right now');
    update_setting('hero_case_brand', $clip('hero_case_brand', 30));
    update_setting('hero_case_model', $clip('hero_case_model', 16));
    update_setting('hero_case_desc',  $clip('hero_case_desc', 90));
    $oldImg = basename((string)($cur['hero_case_image'] ?? ''));
    $drop = function () use ($oldImg, $heroDir) { if ($oldImg !== '' && is_file($heroDir . $oldImg)) { @unlink($heroDir . $oldImg); } };
    if (!empty($_POST['hero_case_reset'])) {
      $drop(); update_setting('hero_case_image', '');
    } elseif (!empty($_FILES['hero_case_file']['name'])) {
      $f = $_FILES['hero_case_file'];
      $info = ($f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name'])) ? @getimagesize($f['tmp_name']) : false;
      $types = [IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_JPEG => 'jpg'];
      if (!$info || !isset($types[$info[2]]) || $f['size'] > 6 * 1024 * 1024) {
        $error = 'Case image must be a PNG, WebP or JPG under 6 MB. Other settings were saved.';
      } else {
        $origExt = $types[$info[2]]; $ext = $origExt; $ok = false;
        $noBg = !empty($_POST['hero_case_nobg']);

        // If background removal was requested, never silently fall back to the original JPEG.
        // That previously made the checkbox appear successful even when GD/removal did not run.
        if ($noBg && !function_exists('imagecreatefromstring')) {
          $error = 'Background removal is unavailable because PHP GD is not enabled on this hosting account. The new image was not applied; enable GD or upload a pre-transparent PNG.';
        } else {
          $mustProcess = function_exists('imagecreatefromstring') && ($info[2] !== IMAGETYPE_JPEG || $noBg);
          if ($mustProcess) { // re-encode: keep transparency, cap size at 1400px
            $img = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
            if (!$img) {
              if ($noBg) { $error = 'PHP could not decode this image for background removal. The previous hero image was kept.'; }
            } else {
              if (!imageistruecolor($img)) { imagepalettetotruecolor($img); }
              $w = imagesx($img); $h = imagesy($img);
              if (max($w, $h) > 1400) {
                $k = 1400 / max($w, $h); $d = imagecreatetruecolor((int)round($w * $k), (int)round($h * $k));
                imagealphablending($d, false); imagesavealpha($d, true); imagefill($d, 0, 0, imagecolorallocatealpha($d, 0, 0, 0, 127));
                imagecopyresampled($d, $img, 0, 0, 0, 0, imagesx($d), imagesy($d), $w, $h); imagedestroy($img); $img = $d;
              }
              if ($noBg) {
                $res = doi_remove_bg($img);
                if ($res) { imagedestroy($img); $img = $res; $ext = 'png'; $heroNote = 'Background removed automatically; transparent PNG created.'; }
                else { imagedestroy($img); $img = null; $error = 'Background removal did not detect a safe plain background. The previous hero image was kept; try a cleaner product image or upload a transparent PNG.'; }
              }
              if ($img) {
                imagealphablending($img, false); imagesavealpha($img, true);
                $name = 'case-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                if ($ext === 'png') { $ok = imagepng($img, $heroDir . $name, 6); }
                elseif ($ext === 'webp') { $ok = imagewebp($img, $heroDir . $name, 88); }
                else { $ok = imagejpeg($img, $heroDir . $name, 88); }
                imagedestroy($img);
              }
            }
          } elseif (!$noBg) {
            $name = 'case-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $origExt;
            $ok = move_uploaded_file($f['tmp_name'], $heroDir . $name);
          }
          if ($ok) { $drop(); update_setting('hero_case_image', $name); }
          elseif (!$error) { $error = 'Could not process or save the case image. The previous hero image was kept.'; }
        }
      }
    }
  } catch (Throwable $e) { $error = 'Could not save hero spotlight: ' . $e->getMessage(); }
  if (!empty($heroNote) && $success !== '') { $success .= ' ' . $heroNote; }
}

// Load current settings
$settings = get_all_settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings - DOi PC Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin-style.css?v=20261116c">
</head>
<body>
  <?php include 'header.php'; ?>
  
  <div class="container py-4">
    <div class="row mb-4">
      <div class="col">
        <h1 class="h3 mb-0">Site Settings</h1>
        <p class="text-muted">Update contact information and site content</p>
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
      <div class="col-lg-8">
        <form method="POST" enctype="multipart/form-data">
<?= admin_csrf_input() ?>
          <!-- Contact Information -->
          <div class="card mb-4">
            <div class="card-header">
              <h5 class="mb-0">📞 Contact Information</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label for="phone_number" class="form-label">Phone Number</label>
                <input type="text" 
                       class="form-control" 
                       id="phone_number" 
                       name="phone_number" 
                       value="<?= e($settings['phone_number'] ?? '') ?>"
                       placeholder="+63 900 000 0000">
                <small class="form-text text-muted">Include country code (e.g., +63)</small>
              </div>
              
              <div class="mb-3">
                <label for="whatsapp_number" class="form-label">WhatsApp Number</label>
                <input type="text" 
                       class="form-control" 
                       id="whatsapp_number" 
                       name="whatsapp_number" 
                       value="<?= e($settings['whatsapp_number'] ?? '') ?>"
                       placeholder="639000000000">
                <small class="form-text text-muted">Without spaces or + (e.g., 639001234567)</small>
              </div>
              
              <div class="mb-3">
                <label for="messenger_url" class="form-label">Facebook Messenger URL</label>
                <input type="url" 
                       class="form-control" 
                       id="messenger_url" 
                       name="messenger_url" 
                       value="<?= e($settings['messenger_url'] ?? '') ?>"
                       placeholder="https://m.me/doipc.ph">
                <small class="form-text text-muted">Your Facebook page messenger link</small>
              </div>
              
              <div class="mb-3">
                <label for="facebook_page" class="form-label">Facebook Page URL</label>
                <input type="url" 
                       class="form-control" 
                       id="facebook_page" 
                       name="facebook_page" 
                       value="<?= e($settings['facebook_page'] ?? '') ?>"
                       placeholder="https://www.facebook.com/doipc.ph">
              </div>
            </div>
          </div>
          
          <!-- Business Information -->
          <div class="card mb-4">
            <div class="card-header">
              <h5 class="mb-0">🏢 Business Information</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label for="business_hours" class="form-label">Business Hours</label>
                <input type="text" 
                       class="form-control" 
                       id="business_hours" 
                       name="business_hours" 
                       value="<?= e($settings['business_hours'] ?? '') ?>"
                       placeholder="Mon–Sat 8:30 AM – 5:30 PM">
              </div>
              
              <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea class="form-control" 
                          id="address" 
                          name="address" 
                          rows="2"><?= e($settings['address'] ?? '') ?></textarea>
                <small class="form-text text-muted">Full business address</small>
              </div>
            </div>
          </div>
          
          <!-- Website Content -->
          <div class="card mb-4">
            <div class="card-header">
              <h5 class="mb-0">✨ Website Content</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label for="season_mode" class="form-label">Seasonal theme</label>
                <select class="form-select" id="season_mode" name="season_mode">
                  <?php $sm = $settings['season_mode'] ?? ''; foreach ([''=>'Automatic (follows the calendar)', 'off'=>'Off (no decorations)', 'halloween'=>'Halloween (always on)', 'christmas'=>'Christmas (always on)', 'school'=>'Back to School (always on)'] as $k=>$v): ?>
                    <option value="<?= e($k) ?>"<?= $sm === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="form-text text-muted">Automatic: Back to School Jun 1 – Jul 15, Halloween Oct 1 – Nov 2, Christmas Nov 15 – Jan 6. Dates are in includes/seasons.php.</small>
              </div>

              <div class="mb-3">
                <label for="hero_price_from" class="form-label">Hero starting price</label>
                <div class="input-group">
                  <span class="input-group-text">₱</span>
                  <input type="text"
                         inputmode="numeric"
                         class="form-control"
                         id="hero_price_from"
                         name="hero_price_from"
                         value="<?= e($settings['hero_price_from'] ?? '') ?>"
                         placeholder="<?= number_format($autoPrice) ?>"
                         maxlength="9"
                         pattern="[0-9,]*">
                </div>
                <small class="form-text text-muted">Shown in the hero as "Complete PC sets from ₱…". Numbers only. Leave blank to use the lowest set price automatically (currently ₱<?= number_format($autoPrice) ?>).</small>
              </div>

              <div class="mb-3">
                <label for="trust_badge" class="form-label">Trust Badge Text</label>
                <input type="text" 
                       class="form-control" 
                       id="trust_badge" 
                       name="trust_badge" 
                       value="<?= e($settings['trust_badge'] ?? '') ?>"
                       placeholder="⭐ Trusted by 500+ Customers"
                       maxlength="100">
                <small class="form-text text-muted">Shows in hero section (e.g., "Trusted by 500+ Customers")</small>
              </div>
              
              <div class="mb-3">
                <label for="rating_text" class="form-label">Rating Text</label>
                <input type="text" 
                       class="form-control" 
                       id="rating_text" 
                       name="rating_text" 
                       value="<?= e($settings['rating_text'] ?? '') ?>"
                       placeholder="4.9/5 from 150+ reviews"
                       maxlength="100">
                <small class="form-text text-muted">Displayed with star rating (e.g., "4.9/5 from 150+ reviews")</small>
              </div>
            </div>
          </div>
          
                    <!-- Hero Spotlight -->
          <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0">🔥 Hero Spotlight (popular case)</h5></div>
            <div class="card-body">
              <?php $hImg = basename((string)($settings['hero_case_image'] ?? '')); ?>
              <div class="mb-3">
                <label for="hero_case_file" class="form-label">Case image</label>
                <?php if ($hImg !== '' && is_file(__DIR__ . '/../assets/uploads/hero/' . $hImg)): ?>
                  <div class="mb-2 d-flex align-items-center gap-3">
                    <img src="../assets/uploads/hero/<?= e($hImg) ?>" alt="" style="height:90px;background:#111;border-radius:8px;padding:4px">
                    <label class="form-check small mb-0"><input type="checkbox" class="form-check-input" name="hero_case_reset" value="1"> Remove and go back to the default case</label>
                  </div>
                <?php endif; ?>
                <input type="file" class="form-control" id="hero_case_file" name="hero_case_file" accept="image/png,image/webp,image/jpeg">
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="hero_case_nobg" name="hero_case_nobg" value="1" checked>
                  <label class="form-check-label" for="hero_case_nobg">Auto-remove the background (also trims empty space around the product)</label>
                </div>
                <small class="form-text text-muted">Upload a PNG with a transparent background (WebP/JPG also work). Tall images about 800×1000 px look best. Max 6 MB. Leave empty to keep the current image.</small>
              </div>
              <div class="row">
                <div class="col-sm-5 mb-3">
                  <label for="hero_case_brand" class="form-label">Brand</label>
                  <input type="text" class="form-control" id="hero_case_brand" name="hero_case_brand" maxlength="30" value="<?= e($settings['hero_case_brand'] ?? '') ?>" placeholder="Cougar">
                </div>
                <div class="col-sm-7 mb-3">
                  <label for="hero_case_model" class="form-label">Model</label>
                  <input type="text" class="form-control" id="hero_case_model" name="hero_case_model" maxlength="16" value="<?= e($settings['hero_case_model'] ?? '') ?>" placeholder="FV270">
                </div>
              </div>
              <div class="mb-3">
                <label for="hero_case_desc" class="form-label">Short description (shows at the bottom of the card)</label>
                <input type="text" class="form-control" id="hero_case_desc" name="hero_case_desc" maxlength="90" value="<?= e($settings['hero_case_desc'] ?? '') ?>" placeholder="White panoramic glass case with RGB fans">
              </div>
              <div class="mb-0">
                <label for="hero_case_badge" class="form-label">Badge label</label>
                <select class="form-select" id="hero_case_badge" name="hero_case_badge">
                  <?php $hb = $settings['hero_case_badge'] ?? 'Popular right now'; foreach (['Popular right now', 'Best seller', 'New arrival'] as $opt): ?>
                    <option value="<?= e($opt) ?>"<?= $hb === $opt ? ' selected' : '' ?>><?= e($opt) ?></option>
                  <?php endforeach; ?>
                </select>" placeholder="Popular right now">
                <small class="form-text text-muted">Blank fields fall back to the default Cougar FV270 showcase.</small>
              </div>
            </div>
          </div>

          <!-- Save Button -->
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-lg">
              💾 Save Settings
            </button>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-lg">
              Cancel
            </a>
          </div>
        </form>
      </div>
      
      <!-- Sidebar Tips -->
      <div class="col-lg-4">
        <div class="card mb-3">
          <div class="card-body">
            <h6 class="card-title">💡 Tips</h6>
            <ul class="small mb-0">
              <li><strong>Messenger URL:</strong> Get from your Facebook page → About section</li>
              <li><strong>WhatsApp:</strong> Remove + and spaces (63 is Philippines country code)</li>
              <li><strong>Trust Badge:</strong> Update numbers as you grow!</li>
              <li><strong>Hours:</strong> Make sure customers know when you're open</li>
            </ul>
          </div>
        </div>
        
        <div class="card mb-3">
          <div class="card-body">
            <h6 class="card-title">🔗 How to Get Messenger Link</h6>
            <ol class="small mb-0">
              <li>Go to your Facebook page</li>
              <li>Click "About" tab</li>
              <li>Look for your @username</li>
              <li>Link is: m.me/YOUR_USERNAME</li>
            </ol>
          </div>
        </div>
        
        <div class="card">
          <div class="card-body">
            <h6 class="card-title">⚠️ Important</h6>
            <ul class="small mb-0">
              <li>Changes take effect immediately</li>
              <li>Test Messenger link after saving</li>
              <li>Keep contact info up-to-date</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>