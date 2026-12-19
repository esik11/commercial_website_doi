<?php
// Production error handling
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');

require __DIR__ . '/../site.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/stock.php';
require_once __DIR__ . '/seasons.php';
app_session();
// Admin > Settings (phone, Messenger, hours, address...) override the defaults in site.php.
// Fail-safe: any database problem, empty value or untouched sample value keeps the site.php default.
try {
  $adminSettings = getDB()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
  $sampleValues = ['+63 900 000 0000', '639000000000', '⭐ Trusted by 500+ Customers', '4.9/5 from 150+ reviews', 'Magsaysay Ave., Brgy. Dad. South, G.S.C. 9500'];
  foreach (['phone_number' => 'phone', 'whatsapp_number' => 'whatsapp', 'messenger_url' => 'messenger', 'facebook_page' => 'facebook',
            'address' => 'address', 'business_hours' => 'hours', 'trust_badge' => 'trust_badge', 'rating_text' => 'rating_text'] as $key => $field) {
    $val = trim((string)($adminSettings[$key] ?? ''));
    if ($val !== '' && !in_array($val, $sampleValues, true)) { $site[$field] = $val; }
  }
  // Hero "Complete PC sets from" price (Admin > Settings). Blank = use the lowest set price.
  $heroPrice = (int)preg_replace('/\D/', '', (string)($adminSettings['hero_price_from'] ?? ''));
  if ($heroPrice > 0) { $site['hero_price'] = $heroPrice; }
} catch (Throwable $ex) { error_log('Could not load site settings: ' . $ex->getMessage()); }
$tel = preg_replace('/[^+\d]/', '', $site['phone']);
// Seasonal theme (Halloween / Christmas / Back to School). Follows the calendar unless Admin > Settings says otherwise.
$season = current_season((string)(isset($adminSettings) ? ($adminSettings['season_mode'] ?? '') : ''));
?>
<?php
// ---- Page meta: canonical link, social-share image, per-page title (sub-pages set $isSubpage, $pageTitle, $pageDesc, $pagePath before including this file) ----
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$baseUrl = rtrim((string)($site['base_url'] ?? ''), '/');
if ($baseUrl === '') {
  $hostName = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
  $dirName  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
  $baseUrl  = ($isHttps ? 'https' : 'http') . '://' . $hostName . $dirName;
}
$isSubpage    = !empty($isSubpage);
$navBase      = $isSubpage ? 'index.php' : '';
$pageTitle    = $pageTitle ?? ($site['name'] . ' | Computer Parts, Accessories and Custom PC Builds');
$pageDesc     = $pageDesc ?? str_replace('*', '', $site['tagline']);
$canonicalUrl = $baseUrl . '/' . ($pagePath ?? '');
$ogImage      = $baseUrl . '/assets/img/og-image.jpg';
?>
<!DOCTYPE html>
<html lang="en" class="site-theme"<?= $season ? ' data-season="' . htmlspecialchars($season, ENT_QUOTES) . '"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png">
  <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  <noscript><style>.stage.is-loading .scaler,.stage.is-loading .floor{display:block!important}.stage.is-loading::after{display:none}</style></noscript>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@500;600&family=Public+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css?v=20261124a" rel="stylesheet">
  <link href="assets/css/upgrade.css?v=20261207a" rel="stylesheet">
  <?php if ($season): ?><link href="assets/css/seasons.css?v=20261206a" rel="stylesheet"><?php endif; ?>
  <meta name="theme-color" content="#060C1A">
  <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDesc) ?>">
  <?php if (!$isSubpage): ?><script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'ComputerStore','name'=>$site['full_name'],'telephone'=>$site['phone'],'url'=>$baseUrl . '/','image'=>$ogImage,'sameAs'=>[$site['facebook']],'openingHours'=>'Mo-Sa 08:30-17:30','geo'=>['@type'=>'GeoCoordinates','latitude'=>6.1093064841244,'longitude'=>125.17592537181],'address'=>['@type'=>'PostalAddress','streetAddress'=>'Magsaysay Ave., Brgy. South','addressLocality'=>'General Santos','postalCode'=>'9500','addressCountry'=>'PH']], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?></script><?php endif; ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= htmlspecialchars($site['name']) ?>">
  <meta property="og:locale" content="en_PH">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
  <meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
</head>
<body data-bs-spy="scroll" data-bs-target="#mainNav" data-bs-offset="90">
<div id="progress" aria-hidden="true"></div>
<header>
  <nav id="mainNav" class="navbar navbar-expand-lg sticky-top navbar-dark site-nav">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="<?= $navBase ?>#top" aria-label="<?= htmlspecialchars($site['full_name']) ?>">
        <span class="wordmark"><?= $season ? season_logo_prop($season) : '' ?><b class="wm-d">D</b><b class="wm-o">O</b><b class="wm-i">i</b> <b class="wm-pc">PC</b></span>
        <span class="brand-sub d-none d-xl-inline">Computer Parts &amp; Accessories</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
          <li class="nav-item"><a class="nav-link" href="<?= $navBase ?>#services">Services</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $navBase ?>#sets">PC sets</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $navBase ?>#process">How it works</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $navBase ?>#why-us">Why us</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $navBase ?>#gallery">Gallery</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $navBase ?>#faq">FAQ</a></li>
          <li class="nav-item ms-lg-2"><a class="btn btn-accent" href="<?= $navBase ?>#quote">Get a free quote</a></li>
        </ul>
      </div>
    </div>
  </nav>
</header>
<main id="top">