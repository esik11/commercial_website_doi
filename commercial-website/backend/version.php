<?php
// Tiny "has anything changed?" check used by assets/js/live.js. Returns two short fingerprints.
declare(strict_types=1);
ini_set('display_errors', '0');
require __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

$fp = function (PDO $db, array $tables): string {
  $sum = '';
  foreach ($tables as $t) {
    try { $r = $db->query("CHECKSUM TABLE `$t`")->fetch(PDO::FETCH_NUM); $sum .= $t . ':' . ($r[1] ?? '0') . ';'; }
    catch (Throwable $e) { /* table not present: ignore */ }
  }
  return substr(md5($sum), 0, 12);
};

try {
  $db = getDB();
  echo json_encode([
    'v'    => $fp($db, ['bundles', 'bundle_components', 'hardware_items', 'gallery']), // bundles, stock, gallery
    'site' => $fp($db, ['site_settings']),                                             // phone, hours, etc.
  ]);
} catch (Throwable $e) {
  http_response_code(503);
  echo json_encode(['v' => null]);
}
