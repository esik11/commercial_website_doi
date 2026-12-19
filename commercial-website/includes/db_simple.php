<?php
/**
 * Simplified Database Helper
 * Single connection, clean queries, easy to understand
 */

function getDB(): PDO {
  static $pdo = null;
  if ($pdo === null) {
    $config = require __DIR__ . '/../config/config.php';
    $dsn = "mysql:host={$config['db']['host']};dbname={$config['db']['name']};charset=utf8mb4";
    $options = [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ];
    try {
      $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], $options);
    } catch (PDOException $e) {
      error_log('Database connection failed: ' . $e->getMessage());
      die('Database connection failed. Please check your configuration.');
    }
  }
  return $pdo;
}

// ============================================
// BUNDLE FUNCTIONS
// ============================================

function get_all_bundles(bool $activeOnly = true): array {
  $db = getDB();
  $sql = 'SELECT * FROM bundles';
  if ($activeOnly) {
    $sql .= ' WHERE is_active = 1';
  }
  $sql .= ' ORDER BY display_order ASC, name ASC';
  
  $stmt = $db->query($sql);
  $bundles = $stmt->fetchAll();
  
  // Process specs (convert from text to array)
  foreach ($bundles as &$bundle) {
    $bundle['specs'] = array_filter(array_map('trim', explode("\n", $bundle['specs'])));
  }
  
  return $bundles;
}

function get_bundles_by_category(bool $activeOnly = true): array {
  $bundles = get_all_bundles($activeOnly);
  $byCategory = [
    'Office' => [],
    'Gaming' => [],
    'Business' => [],
    'Workstation' => []
  ];
  
  foreach ($bundles as $bundle) {
    $byCategory[$bundle['category']][] = $bundle;
  }
  
  return $byCategory;
}

function get_bundle_by_id(int $id): ?array {
  $db = getDB();
  $stmt = $db->prepare('SELECT * FROM bundles WHERE id = ?');
  $stmt->execute([$id]);
  $bundle = $stmt->fetch();
  
  if ($bundle) {
    $bundle['specs'] = array_filter(array_map('trim', explode("\n", $bundle['specs'])));
  }
  
  return $bundle ?: null;
}

function save_bundle(array $data): int {
  $db = getDB();
  
  // Clean specs (array to text)
  if (isset($data['specs']) && is_array($data['specs'])) {
    $data['specs'] = implode("\n", array_filter($data['specs']));
  }
  
  if (!empty($data['id'])) {
    // Update
    $stmt = $db->prepare('
      UPDATE bundles SET
        name = ?,
        category = ?,
        price_from = ?,
        price_to = ?,
        image = ?,
        specs = ?,
        description = ?,
        is_active = ?,
        is_featured = ?,
        package_type = ?,
        display_order = ?
      WHERE id = ?
    ');
    $stmt->execute([
      $data['name'],
      $data['category'],
      $data['price_from'],
      $data['price_to'] ?: null,
      $data['image'] ?: null,
      $data['specs'],
      $data['description'] ?: null,
      !empty($data['is_active']) ? 1 : 0,
      !empty($data['is_featured']) ? 1 : 0,
      $data['package_type'] ?: null,
      $data['display_order'] ?? 0,
      $data['id']
    ]);
    return $data['id'];
  } else {
    // Insert
    $stmt = $db->prepare('
      INSERT INTO bundles (name, category, price_from, price_to, image, specs, description, is_active, is_featured, package_type, display_order)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
      $data['name'],
      $data['category'],
      $data['price_from'],
      $data['price_to'] ?: null,
      $data['image'] ?: null,
      $data['specs'],
      $data['description'] ?: null,
      !empty($data['is_active']) ? 1 : 0,
      !empty($data['is_featured']) ? 1 : 0,
      $data['package_type'] ?: null,
      $data['display_order'] ?? 0
    ]);
    return $db->lastInsertId();
  }
}

function delete_bundle(int $id): bool {
  $db = getDB();
  
  // Get image to delete file
  $bundle = get_bundle_by_id($id);
  if ($bundle && $bundle['image']) {
    $imagePath = __DIR__ . '/../assets/uploads/bundles/' . $bundle['image'];
    if (file_exists($imagePath)) {
      @unlink($imagePath);
    }
  }
  
  $stmt = $db->prepare('DELETE FROM bundles WHERE id = ?');
  return $stmt->execute([$id]);
}

function toggle_bundle_active(int $id): bool {
  $db = getDB();
  $stmt = $db->prepare('UPDATE bundles SET is_active = NOT is_active WHERE id = ?');
  return $stmt->execute([$id]);
}

// ============================================
// GALLERY FUNCTIONS
// ============================================

function get_all_gallery_images(): array {
  $db = getDB();
  $stmt = $db->query('SELECT * FROM gallery ORDER BY display_order ASC, uploaded_at DESC');
  return $stmt->fetchAll();
}

function add_gallery_image(string $filename, string $caption = '', int $order = 0): int {
  $db = getDB();
  $stmt = $db->prepare('INSERT INTO gallery (filename, caption, display_order) VALUES (?, ?, ?)');
  $stmt->execute([$filename, $caption, $order]);
  return $db->lastInsertId();
}

function delete_gallery_image(int $id): bool {
  $db = getDB();
  
  // Get filename to delete file
  $stmt = $db->prepare('SELECT filename FROM gallery WHERE id = ?');
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  
  if ($row) {
    $imagePath = __DIR__ . '/../assets/img/build/' . $row['filename'];
    if (file_exists($imagePath)) {
      @unlink($imagePath);
    }
  }
  
  $stmt = $db->prepare('DELETE FROM gallery WHERE id = ?');
  return $stmt->execute([$id]);
}

// ============================================
// SITE SETTINGS FUNCTIONS
// ============================================

function get_setting(string $key, string $default = ''): string {
  $db = getDB();
  $stmt = $db->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ?');
  $stmt->execute([$key]);
  $row = $stmt->fetch();
  return $row ? $row['setting_value'] : $default;
}

function get_all_settings(): array {
  $db = getDB();
  $stmt = $db->query('SELECT setting_key, setting_value FROM site_settings');
  $settings = [];
  foreach ($stmt->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
  }
  return $settings;
}

function update_setting(string $key, string $value): bool {
  $db = getDB();
  $stmt = $db->prepare('
    INSERT INTO site_settings (setting_key, setting_value) 
    VALUES (?, ?)
    ON DUPLICATE KEY UPDATE setting_value = ?
  ');
  return $stmt->execute([$key, $value, $value]);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function update_gallery_image(int $id, string $caption, int $order): bool {
  $db = getDB();
  $stmt = $db->prepare('UPDATE gallery SET caption = ?, display_order = ? WHERE id = ?');
  return $stmt->execute([mb_substr(trim($caption), 0, 200), $order, $id]);
}

/** Validates, auto-rotates, resizes (max 1600px) and re-encodes an upload as JPEG. Strips EXIF/GPS. Returns the new filename. */
function save_gallery_photo(string $tmp, int $type, string $dir): ?string {
  $base = 'build-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
  if (!function_exists('imagecreatefromstring')) { // no GD installed: keep the original file
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$type] ?? null;
    return ($ext && move_uploaded_file($tmp, $dir . $base . '.' . $ext)) ? $base . '.' . $ext : null;
  }
  $img = @imagecreatefromstring((string)file_get_contents($tmp));
  if (!$img) return null;
  if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
    $exif = @exif_read_data($tmp);
    $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
    if ($rot) { $r = imagerotate($img, $rot, 0); if ($r) { $img = $r; } }
  }
  $w = imagesx($img); $h = imagesy($img); $max = 1600;
  if (max($w, $h) > $max) {
    $k = $max / max($w, $h); $nw = (int)round($w * $k); $nh = (int)round($h * $k);
    $dst = imagecreatetruecolor($nw, $nh); imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h); imagedestroy($img); $img = $dst;
  }
  $flat = imagecreatetruecolor(imagesx($img), imagesy($img));
  imagefill($flat, 0, 0, imagecolorallocate($flat, 8, 10, 9));
  imagecopy($flat, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
  imageinterlace($flat, true);
  // safety net: if the re-encoded picture is only the blank background, keep the original file instead
  $fw = imagesx($flat); $fh = imagesy($flat); $blank = true;
  foreach ([[.2,.2],[.5,.5],[.8,.8],[.3,.7],[.7,.3]] as $p) {
    if ((imagecolorat($flat, (int)($fw * $p[0]), (int)($fh * $p[1])) & 0xFFFFFF) !== 0x080A09) { $blank = false; break; }
  }
  if ($blank) {
    imagedestroy($img); imagedestroy($flat);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$type] ?? null;
    return ($ext && move_uploaded_file($tmp, $dir . $base . '.' . $ext)) ? $base . '.' . $ext : null;
  }
  $name = $base . '.jpg'; $ok = imagejpeg($flat, $dir . $name, 84);
  imagedestroy($img); imagedestroy($flat);
  return $ok ? $name : null;
}

function format_price(float $price): string {
  return '₱' . number_format($price, 0);
}

function e(string $str): string {
  return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function get_messenger_link(string $bundleName, float $priceFrom): string {
  $messengerUrl = get_setting('messenger_url', 'https://m.me/doipc.ph');
  $message = "Hi! I'm interested in the {$bundleName} (" . format_price($priceFrom) . "). Is it still available?";
  return $messengerUrl . '?text=' . urlencode($message);
}

function get_stats(): array {
  $db = getDB();
  $totalBundles = $db->query('SELECT COUNT(*) FROM bundles WHERE is_active = 1')->fetchColumn();
  $totalGallery = $db->query('SELECT COUNT(*) FROM gallery')->fetchColumn();
  
  return [
    'active_bundles' => $totalBundles,
    'gallery_images' => $totalGallery,
  ];
}
