<?php
require __DIR__ . '/includes/header.php';

// Bundles come from the database and only appear while every part is in stock.
$bundlesByCat = ['Office' => [], 'Gaming' => [], 'Business' => [], 'Workstation' => []];
$liveCount = 0;
try {
  foreach (fetch_bundles(getDB(), true) as $b) { $bundlesByCat[$b['category']][] = $b; $liveCount++; }
} catch (Throwable $ex) {
  error_log('Could not load bundles: ' . $ex->getMessage());
}
// "View more bundles": every active bundle added in the admin panel (admin/bundles_simple.php).
// Separate from the stock-based cards above and fail-safe: on any error the box simply stays hidden.
$moreBundles = [];
try {
  $rows = getDB()->query('SELECT id, name, category, price_from, price_to, image, specs, description, is_featured, package_type
                          FROM bundles WHERE is_active = 1 ORDER BY is_featured DESC, display_order ASC, name ASC')->fetchAll();
  foreach ($rows as $r) {
    $r['specs'] = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$r['specs']))));
    $moreBundles[] = $r;
  }
} catch (Throwable $ex) {
  error_log('Could not load admin bundles: ' . $ex->getMessage());
}
foreach ($bundlesByCat as $cat => $list) {
  if ($list) { $minimums[$cat] = (int)min(array_map('floatval', array_column($list, 'price'))); }
}
function ph(int $i): string {
  $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600"><rect width="800" height="600" fill="#12213A"/><text x="400" y="310" font-family="Arial" font-size="40" fill="#8FE84E" text-anchor="middle">PC Build ' . $i . '</text></svg>';
  return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
}
?>

<?php $fromPrice = !empty($site['hero_price']) ? (int)$site['hero_price'] : (int)min(array_column($packages,'price')); ?>
<section class="hero text-white">
  <?php if ($season): ?><div class="season-fx" aria-hidden="true"><?= season_fx($season) ?></div><?php endif; ?>
  <div class="container hero-inner">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <?php if ($season): ?><p class="season-greet hero-in"><?= season_greeting($season) ?></p><?php endif; ?>
        <p id="openStatus" class="status-pill mb-4 hero-in" data-open="<?= (float)$site['open'] ?>" data-close="<?= (float)$site['close'] ?>" data-days="<?= e($site['days']) ?>"><span class="dot"></span><span class="status-text">Open <?= e($site['hours']) ?></span></p>
        <h1 class="hl"><span><span>Your next PC,</span></span><span><span>built right here</span></span><span><span>in <em>Gensan.</em></span></span></h1>
        <p class="lead mt-4 hero-in">Complete PC sets, parts and accessories in General Santos City. Assembled and stress-tested in-store, so you can walk in with questions and walk out ready to play.</p>
        <p class="price-anchor hero-in">Complete PC sets from<strong><?= e(peso($fromPrice)) ?></strong><sup>*</sup><span>*Price may vary. Monitor, keyboard-mouse and headset included.</span></p>
        <div class="d-flex flex-wrap align-items-center gap-3 mt-3 hero-in">
          <a href="<?= e($site['messenger']) ?>" target="_blank" rel="noopener" class="btn btn-accent btn-lg">Message us on Messenger</a>
          <a href="#sets" class="btn btn-outline-light btn-lg">See set prices</a>
        </div>
        <div class="budget hero-in" role="group" aria-label="Pick your budget">
          <span class="budget-label">Jump to a set by price</span>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach($packages as $i=>$pk): ?><button type="button" class="chip" data-set="<?= $i ?>"><?= e(peso($pk['price'])) ?></button><?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-visual hero-in">
<?php
          // Hero spotlight: owner-editable in Admin > Settings; blank = original Cougar FV270 showcase
          $adminSettings = $adminSettings ?? [];
          $hc = function (string $k, string $d) use ($adminSettings) { $v = trim((string)($adminSettings[$k] ?? '')); return $v !== '' ? $v : $d; };
          $hcFile = basename((string)($adminSettings['hero_case_image'] ?? ''));
          $hcCustom = $hcFile !== '' && is_file(__DIR__ . '/assets/uploads/hero/' . $hcFile);
          $hcTransparent = $hcCustom ? preg_replace('/\\.(jpe?g|webp)$/i', '.png', $hcFile) : '';
          $hcTransparentPath = $hcTransparent !== '' ? __DIR__ . '/assets/uploads/hero/' . $hcTransparent : '';
          $hcDisplayFile = ($hcTransparentPath !== '' && is_file($hcTransparentPath)) ? $hcTransparent : $hcFile;
          $hcDisplayPath = __DIR__ . '/assets/uploads/hero/' . $hcDisplayFile;
          $hcImg   = $hcCustom ? 'assets/uploads/hero/' . $hcDisplayFile . '?v=' . filemtime($hcDisplayPath) : 'assets/img/cougar-fv270.png';
          $hcHd    = $hcCustom ? $hcImg : 'assets/img/cougar-fv270-hd.png';
          $hcBrand = $hc('hero_case_brand', 'Cougar');
          $hcModel = $hc('hero_case_model', 'FV270');
          $hcDesc  = $hc('hero_case_desc', 'White panoramic glass case with RGB fans');
          $hcBadge = $hc('hero_case_badge', 'Popular right now');
          $hcName  = trim($hcBrand . ' ' . $hcModel);
          $hcAlt   = $hcCustom ? $hcName . ' PC case - ' . $hcDesc : 'Cougar FV270 white tempered-glass PC case with cyan RGB fans';
?>
          <div class="case-stage" id="caseStage" data-case="<?= e($hcName) ?>">
            <span class="case-badge"><i></i><?= e($hcBadge) ?></span>
            <span class="case-ghost" aria-hidden="true"<?= mb_strlen($hcModel) > 5 ? ' style="font-size:calc(clamp(7rem,15vw,12.5rem)*' . round(5 / mb_strlen($hcModel), 2) . ')"' : '' ?>><?= e($hcModel) ?></span>
            <div class="case-glow" aria-hidden="true"></div>
            <div class="case-ring" aria-hidden="true"></div>
            <div class="case-rig<?= $hcCustom ? ' is-custom-product' : '' ?>">
              <img class="case-img" src="<?= e($hcImg) ?>" <?= $hcCustom ? '' : 'width="391" height="517" ' ?>alt="<?= e($hcAlt) ?>" fetchpriority="high">
              <?php if ($season): ?><span class="case-prop" aria-hidden="true"><?= season_art($season, 'case') ?></span><?php endif; ?>
            </div>
          </div>
          <button type="button" class="case-plate" data-bs-toggle="modal" data-bs-target="#lightbox" data-alt="<?= e($hcAlt) ?>" aria-label="View full photo of the <?= e($hcName) ?> case">
            <img src="<?= e($hcHd) ?>" alt="" hidden>
            <span class="case-id"><span><?= e($hcBrand) ?></span><b><?= e($hcModel) ?></b></span>
            <span class="case-desc"><?= e($hcDesc) ?></span>
          </button>
          <p class="hero-cap">Case shown as a sample. Message us to confirm stock and price.</p>
        </div>
      </div>
    </div>
    <ul class="hero-proof hero-in">
      <li>Stress-tested before handover</li><li>Installment: Home Credit, Skyro, Salmo, BPI</li><li>Beside Beach Walk Center, Magsaysay Ave., Brgy. South, General Santos</li>
    </ul>
  </div>
</section>

<section class="brands" aria-label="Brands we carry">
  <div class="marquee">
    <?php for ($copy = 0; $copy < 2; $copy++): ?>
    <ul class="marquee-track" <?= $copy ? 'aria-hidden="true"' : '' ?>>
      <?php foreach ($brands as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
    </ul>
    <?php endfor; ?>
  </div>
</section>

<section id="packages" class="py-6 band band-alt">
  <div class="container">
    <div class="text-center mb-5">
      <?php if ($liveCount > 0): ?><span class="stock-counter mb-3"><span class="dot"></span> <?= $liveCount ?> bundle<?= $liveCount === 1 ? '' : 's' ?> ready to build now</span><?php endif; ?>
      <p class="section-kicker reveal">Ready builds</p>
      <h2 class="section-head reveal mb-2 mt-2">Starting points</h2>
      <p class="section-lead reveal mb-4 mx-auto">Every build is tuned to your budget and current stock. These are where most customers begin.</p>
    </div>

    <div class="row g-4 mb-5">
      <?php $n = 0; foreach ($categoryInfo as $cat => $items): $list = $bundlesByCat[$cat]; ?>
      <div class="col-md-4 reveal">
        <article class="card h-100 package package-selector tilt-card <?= $n === 1 ? 'package-featured' : '' ?>">
          <div class="card-body d-flex flex-column">
            <h3 class="h4"><?= e($cat) ?></h3>
            <p class="price"><?= $list ? 'From ' . e(peso(min(array_map('floatval', array_column($list, 'price'))))) : 'Built to order' ?></p>
            <ul class="list-unstyled flex-grow-1">
              <?php foreach ($items as $it): ?><li class="mb-2"><?= e($it) ?></li><?php endforeach; ?>
            </ul>
            <?php if ($list): ?>
            <button class="btn btn-accent view-bundles-btn" data-bs-toggle="modal" data-bs-target="#modal<?= e($cat) ?>">View <?= e($cat) ?> bundles (<?= count($list) ?>) →</button>
            <?php else: ?>
            <p class="small mb-2">No ready bundles in stock right now. We can still build one to order.</p>
            <a href="#quote" class="btn btn-accent quote-pick" data-category="<?= e($cat) ?>">Ask about <?= e($cat) ?> builds</a>
            <?php endif; ?>
          </div>
        </article>
      </div>
      <?php $n++; endforeach; ?>
      <?php if ($moreBundles): ?>
      <div class="col-md-4 reveal">
        <article class="card h-100 package package-selector package-more tilt-card">
          <div class="card-body d-flex flex-column align-items-center justify-content-center text-center">
            <span class="more-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></span>
            <h3 class="h4">View more bundles</h3>
            <p class="more-count"><?= count($moreBundles) ?> bundle<?= count($moreBundles) === 1 ? '' : 's' ?> listed</p>
            <p class="small mb-3">Browse every ready-made bundle we have, with full specs and prices.</p>
            <button type="button" class="btn btn-accent stretched-link view-bundles-btn" data-bs-toggle="modal" data-bs-target="#modalMoreBundles">Browse all bundles →</button>
          </div>
        </article>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section id="services" class="py-6 band">
  <div class="container">
    <p class="section-kicker reveal">Services</p>
    <h2 class="section-head reveal mb-2">What we do</h2>
    <p class="section-lead reveal mb-4">Parts on the shelf, builds on the bench, and support when something needs fixing.</p>
    <div class="row g-4">
      <?php $si = 0; foreach ($services as [$title, $text]): ?>
      <div class="col-md-6 col-lg-4 reveal reveal-delay-<?= min(3, ($si % 3) + 1) ?>"><article class="card h-100 border-0 service-card tilt-card"><div class="card-body">
        <span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= ['<path d="M4 6h16v10H4zM9 20h6M12 16v4"/>','<path d="M4 4h16v12H4zM8 20h8M12 16v4"/>','<path d="M12 3v3m0 12v3M3 12h3m12 0h3M6 6l2 2m8 8 2 2M18 6l-2 2M8 16l-2 2"/><circle cx="12" cy="12" r="3"/>','<path d="M12 19V5m0 0-5 5m5-5 5 5"/>','<path d="M14 6a4 4 0 0 0-5 5L3 17l4 4 6-6a4 4 0 0 0 5-5l-3 3-3-3z"/>','<rect x="5" y="5" width="14" height="14" rx="2"/><path d="M9 1v4m6-4v4M9 19v4m6-4v4M1 9h4m-4 6h4m14-6h4m-4 6h4"/>','<path d="M3 9l9-6 9 6v11H3zM9 20v-6h6v6"/>'][$si] ?></svg></span>
        <h3 class="h5"><?= e($title) ?></h3><p class="mb-0"><?= e($text) ?></p>
      </div></article></div>
      <?php $si++; endforeach; ?>
    </div>
  </div>
</section>

<section id="sets" class="py-6">
  <div class="container">
    <div class="text-center mb-5 reveal">
      <span class="section-kicker">Complete PC sets</span>
      <h2 class="section-head mt-3">Everything in the box. Plug in and play.</h2>
      <p class="mx-auto" style="max-width:38rem;color:var(--muted)">Every set comes with the PC, monitor, keyboard-mouse and headset. You only choose the processor.</p>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($packages as $i => $pk): ?>
      <div class="col-md-6 col-lg-4 reveal">
        <article class="set-card<?= $i === 4 ? ' top' : '' ?>" id="set-<?= $i ?>"><div class="set-in">
          <span class="set-tag"><?= e($pk['tag']) ?></span>
          <h3><?= e($pk['cpu']) ?></h3>
          <p class="set-price"><small>₱</small><?= number_format($pk['price']) ?></p>
          <p class="set-vary">Price may vary, confirm before ordering</p>
          <p class="set-meta">Complete set: monitor, keyboard-mouse &amp; headset included</p>
          <div class="set-actions">
            <a href="#quote" class="btn btn-accent" data-ask="<?= e($pk['cpu']) ?> set (₱<?= number_format($pk['price']) ?>)">Ask about this set</a>
            <a href="<?= e($site['messenger']) ?>" target="_blank" rel="noopener" class="btn btn-outline-light">Message on Messenger</a>
          </div>
        </div></article>
      </div>
      <?php endforeach; ?>
    </div>
    <ul class="includes reveal"><?php foreach ($setIncludes as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
    <div class="installment reveal"><strong>Installment available:</strong><?php foreach ($installments as $in): ?><span class="pill"><?= e($in) ?></span><?php endforeach; ?></div>
    <p class="set-note">Part prices keep rising, so the prices shown may vary. Message us to confirm today's price and stock. Installment is subject to each provider's approval.</p>
  </div>
</section>

<section id="planner" class="py-6 band">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <p class="section-kicker reveal">Interactive</p>
        <h2 class="section-head reveal">Plan your build</h2>
        <p class="section-lead reveal">Pick what the PC is for and slide to your budget. We will tell you what is realistic, then send it to us as a quote request.</p>
        <ul class="planner-points reveal">
          <li>Uses live stock minimums when bundles are available</li>
          <li>One click sends your plan into the quote form</li>
        </ul>
      </div>
      <div class="col-lg-7">
        <div class="planner" id="planner-widget" data-min='<?= e(json_encode($minimums)) ?>'>
          <p class="planner-label">Build planner</p>
          <label class="form-label fw-semibold" for="plUse">What is it for?</label>
          <select id="plUse" class="form-select mb-4"><?php foreach (array_keys($minimums) as $u): ?><option><?= e($u) ?></option><?php endforeach; ?></select>
          <label class="form-label fw-semibold" for="plBudget">Budget: <output id="plOut" class="text-accent">₱30,000</output></label>
          <input type="range" class="form-range mb-3" id="plBudget" min="10000" max="150000" step="5000" value="30000">
          <div id="plResult" class="planner-result" role="status" aria-live="polite"></div>
          <button type="button" id="plSend" class="btn btn-accent mt-3">Request this quote</button>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="process" class="py-6 band band-alt">
  <div class="container">
    <p class="section-kicker reveal">From message to handover</p>
    <h2 class="section-head reveal mb-4">How it works</h2>
    <ol class="row g-4 list-unstyled steps steps-rail">
      <?php foreach ($steps as $i => [$title, $text]): ?>
      <li class="col-md-6 col-lg-3 reveal reveal-delay-<?= min(3, $i + 1) ?>"><span class="step-n"><?= $i + 1 ?></span><h3 class="h5 mt-3"><?= e($title) ?></h3><p><?= e($text) ?></p></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section id="why-us" class="py-6 text-white bg-ink">
  <div class="container">
    <p class="section-kicker reveal">Why DOi PC</p>
    <h2 class="section-head reveal mb-4 mt-2">Why people come back</h2>
    <div class="row g-4">
      <div class="col-md-4"><div class="why why-red"><h3 class="h5">Warranty on every build</h3><p class="mb-0">If something fails, you deal with us, not a call center.</p></div></div>
      <div class="col-md-4"><div class="why why-green"><h3 class="h5">Local support</h3><p class="mb-0">Walk in with a problem. Our reputation here is built on follow-through.</p></div></div>
      <div class="col-md-4"><div class="why why-yellow"><h3 class="h5">Real stock, real prices</h3><p class="mb-0">We build from what is available now, so you know the cost and timeline upfront.</p></div></div>
    </div>
  </div>
</section>

<?php
$galleryLimit = 3; // number of "Recent builds" boxes
$galleryImages = [];
try {
  $galleryImages = getDB()->query('SELECT filename, caption FROM gallery ORDER BY display_order ASC, uploaded_at DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) { error_log('Could not load gallery: ' . $ex->getMessage()); }
$galleryRows = count($galleryImages);
// only show photos whose file really exists on disk
$galleryImages = array_values(array_filter($galleryImages, fn($g) => is_file(__DIR__ . '/assets/img/build/' . basename($g['filename']))));
$galleryFound = count($galleryImages);
$galleryImages = array_slice($galleryImages, 0, $galleryLimit);
?>
<!-- gallery check: <?= (int)$galleryRows ?> row(s) in the database, <?= (int)$galleryFound ?> file(s) found on disk, showing <?= count($galleryImages) ?> -->
<section id="gallery" class="py-6 band">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div><p class="section-kicker reveal">Our work</p><h2 class="section-head reveal mb-0 mt-2">Recent builds</h2></div>
      <a href="<?= e($site['facebook']) ?>" target="_blank" rel="noopener" class="btn btn-outline-light reveal">More on Facebook</a>
    </div>
    <div class="row g-4">
      <?php foreach ($galleryImages as $i => $g):
        $src = 'assets/img/build/' . rawurlencode(basename($g['filename']));
        $cap = trim((string)($g['caption'] ?? ''));
        $alt = $cap !== '' ? $cap : 'PC build assembled by DOi PC'; ?>
      <div class="col-12 col-md-4 reveal reveal-delay-<?= ($i % 3) + 1 ?>"><button type="button" class="gallery-item" data-bs-toggle="modal" data-bs-target="#lightbox" data-alt="<?= e($alt) ?>" aria-label="Open build photo: <?= e($alt) ?>">
        <img src="<?= e($src) ?>" alt="<?= e($alt) ?>" width="800" height="600" decoding="async" onerror="this.closest('.gallery-item').classList.add('is-broken')">
        <span class="gallery-fail">This photo could not be loaded</span>
        <?php if ($cap !== ''): ?><span class="gallery-cap"><?= e($cap) ?></span><?php endif; ?>
      </button></div>
      <?php endforeach; ?>
      <?php for ($i = count($galleryImages); $i < $galleryLimit; $i++): ?>
      <div class="col-12 col-md-4 reveal reveal-delay-<?= ($i % 3) + 1 ?>"><a href="#quote" class="gallery-empty"><span class="ge-plus">+</span><strong>Your build could be here</strong><span>Get a free quote</span></a></div>
      <?php endfor; ?>
    </div>
  </div>
</section>

<?php
// Testimonials are added by the owner in Admin > Testimonials. Until there is at least one, this whole section stays hidden.
$testimonials = [];
try {
  $testimonials = getDB()->query('SELECT name, detail, quote FROM testimonials WHERE is_active = 1 ORDER BY display_order ASC, created_at DESC LIMIT 6')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
  if ($ex->getCode() !== '42S02') { error_log('Could not load testimonials: ' . $ex->getMessage()); } // 42S02 = table not created yet = no testimonials yet
}
?>
<?php if ($testimonials): ?>
<section id="testimonials" class="py-6 band band-alt">
  <div class="container">
    <div class="text-center mb-5">
      <?php if (!empty($site['rating_text'])): ?><div class="rating-stars mb-2">★★★★★<span class="rating-text"><?= e($site['rating_text']) ?></span></div><?php endif; ?>
      <p class="section-kicker reveal">Reviews</p>
      <h2 class="section-head reveal mt-2">What customers say</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($testimonials as $t): ?>
      <div class="col-md-4"><figure class="card h-100 p-4 border-0 mb-0 testimonial"><blockquote class="mb-3">&ldquo;<?= nl2br(e($t['quote'])) ?>&rdquo;</blockquote><figcaption class="small"><strong><?= e($t['name']) ?></strong><?php if (!empty($t['detail'])): ?> &middot; <?= e($t['detail']) ?><?php endif; ?></figcaption></figure></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="faq" class="py-6 band">
  <div class="container" style="max-width: 760px;">
    <p class="section-kicker reveal">FAQ</p>
    <h2 class="section-head reveal mb-4 mt-2">Questions, answered</h2>
    <div class="accordion" id="faqList">
      <?php foreach ($faqs as $i => [$q, $a]): ?>
      <div class="accordion-item">
        <h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>"><?= e($q) ?></button></h3>
        <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqList"><div class="accordion-body"><?= e($a) ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="quote" class="py-6 band band-alt">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <p class="section-kicker reveal">Free, no obligation</p>
        <h2 class="section-head reveal">Get a free build quote</h2>
        <p class="section-lead reveal">Tell us what you need. We reply with options based on current stock.</p>
        <p class="reply-cue reveal"><span class="reply-dot"></span> Usually reply within a few hours during store hours</p>
        <div id="formAlert" role="status" aria-live="polite"></div>
        <form id="quoteForm" action="backend/send-quote.php" method="post" novalidate>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="bundle_id" id="bundle_id" value="">
          <div class="d-none" aria-hidden="true"><label>Leave empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" required maxlength="80"></div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" type="tel" required maxlength="30"></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="email">Email (optional)</label><input class="form-control" id="email" name="email" type="email" maxlength="120"></div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label" for="usecase">What do you need?</label>
              <select class="form-select" id="usecase" name="usecase" required>
                <option value="" selected disabled>Choose one</option>
                <option>Office</option><option>Gaming</option><option>Business</option><option>Workstation</option><option>Deep cleaning</option><option>Repair or upgrade</option><option>Bulk order</option>
              </select></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="budget">Budget (₱)</label><input class="form-control" id="budget" name="budget" maxlength="30" placeholder="e.g. 35,000"></div>
          </div>
          <div class="mb-3"><label class="form-label" for="message">Details</label><textarea class="form-control" id="message" name="message" rows="4" maxlength="1500"></textarea></div>
          <p class="small mb-3" id="privacyNote" style="opacity:.75">By sending this request you agree that DOi PC may use your name, phone number and email only to prepare and follow up on your quote. We never sell or share them. You can ask us anytime to correct or delete your details (Data Privacy Act of 2012). <a href="privacy.php">Read our Privacy Policy</a>.</p>
          <button class="btn btn-accent btn-lg" type="submit">Send quote request</button>
        </form>
      </div>
      <div class="col-lg-6">
        <aside class="visit-panel reveal">
          <h3 class="h5">Visit or message us</h3>
          <dl class="visit-list">
            <div><dt>Location</dt><dd><?= e($site['address']) ?></dd></div>
            <div><dt>Hours</dt><dd><?= e($site['hours']) ?></dd></div>
            <div><dt>Phone</dt><dd><a href="tel:<?= e($tel) ?>"><?= e($site['phone']) ?></a></dd></div>
            <div><dt>Chat</dt><dd>
              <a href="<?= e($site['messenger']) ?>" target="_blank" rel="noopener">Messenger</a>
              <span class="visit-sep">·</span>
              <a href="https://wa.me/<?= e(ltrim($site['whatsapp'], '+')) ?>" target="_blank" rel="noopener">WhatsApp</a>
            </dd></div>
          </dl>
          <div class="ratio ratio-4x3 rounded overflow-hidden visit-map"><iframe src="<?= e($site['map_embed']) ?>" title="Map to DOi PC" loading="lazy" style="border:0"></iframe></div>
        </aside>
      </div>
    </div>
  </div>
</section>

<!-- Bundle modals live at page level (outside any <section>) so no parent animation/transform can trap them under the backdrop -->
  <?php foreach ($bundlesByCat as $cat => $list): if (!$list) continue; ?>
  <div class="modal fade" id="modal<?= e($cat) ?>" tabindex="-1" aria-labelledby="modal<?= e($cat) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h3 class="modal-title" id="modal<?= e($cat) ?>Label"><?= e($cat) ?> Build Bundles</h3>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-4">
            <?php foreach ($list as $b): $low = $b['available'] <= 2; ?>
            <div class="col-md-6 col-lg-4">
              <article class="card h-100 bundle-card">
                <?php if (!empty($b['image_url'])): ?><img src="<?= e($b['image_url']) ?>" alt="<?= e($b['name']) ?>" class="bundle-img" loading="lazy"><?php endif; ?>
                <div class="card-body d-flex flex-column">
                  <span class="stock-badge <?= $low ? 'low' : '' ?>"><?= $low ? 'Only ' . (int)$b['available'] . ' left' : 'In stock' ?></span>
                  <h4 class="h5 mb-2"><?= e($b['name']) ?></h4>
                  <p class="price mb-2"><?= e(peso($b['price'])) ?></p>
                  <?php if (!empty($b['description'])): ?><p class="small mb-2"><?= e($b['description']) ?></p><?php endif; ?>
                  <ul class="list-unstyled flex-grow-1 mb-3">
                    <?php foreach ($b['specs'] as $spec): ?><li class="mb-2"><small><?= e($spec) ?></small></li><?php endforeach; ?>
                  </ul>
                  <button class="btn btn-accent quote-pick" data-bs-dismiss="modal" data-bundle-id="<?= (int)$b['id'] ?>" data-package="<?= e($b['name']) ?>" data-price="<?= (int)$b['price'] ?>" data-category="<?= e($cat) ?>">Select &amp; Quote</button>
                </div>
              </article>
            </div>
            <?php endforeach; ?>
            </div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

<?php if ($moreBundles):
  $bmCats = [];
  foreach ($moreBundles as $b) { $bmCats[$b['category']] = ($bmCats[$b['category']] ?? 0) + 1; }
?>
<!-- "View more bundles" modal: all active bundles from the admin panel -->
<div class="modal fade bundles-modal" id="modalMoreBundles" tabindex="-1" aria-labelledby="modalMoreBundlesLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <span class="section-kicker">Ready builds</span>
          <h3 class="modal-title" id="modalMoreBundlesLabel">All build bundles</h3>
          <p class="bm-sub"><span id="bmCount"><?= count($moreBundles) ?></span> bundle<?= count($moreBundles) === 1 ? '' : 's' ?> available &middot; tap a poster to enlarge it</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <?php if (count($bmCats) > 1): ?>
      <div class="bm-filters" role="group" aria-label="Filter bundles by category">
        <button type="button" class="bm-chip active" data-filter="all">All <b><?= count($moreBundles) ?></b></button>
        <?php foreach ($bmCats as $c => $n): ?><button type="button" class="bm-chip" data-filter="<?= e($c) ?>"><?= e($c) ?> <b><?= (int)$n ?></b></button><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="modal-body">
        <div class="row g-4" id="bmGrid">
          <?php foreach ($moreBundles as $i => $b):
            $from = (float)$b['price_from']; $to = (float)($b['price_to'] ?? 0);
            $priceText = $to > $from ? peso($from) . ' – ' . peso($to) : 'From ' . peso($from);
            $img = !empty($b['image']) ? 'assets/uploads/bundles/' . rawurlencode(basename($b['image'])) : '';
            $shown = array_slice($b['specs'], 0, 6); $extra = count($b['specs']) - count($shown);
          ?>
          <div class="col-md-6 col-lg-4 bm-col" data-cat="<?= e($b['category']) ?>">
            <article class="card h-100 bundle-card bm-card" style="--i:<?= (int)$i ?>">
              <?php if ($img): ?>
              <button type="button" class="bm-poster" data-full="<?= e($img) ?>" data-alt="<?= e($b['name']) ?>" aria-label="Enlarge poster: <?= e($b['name']) ?>">
                <img src="<?= e($img) ?>" alt="<?= e($b['name']) ?>" loading="lazy">
                <span class="bm-zoom-hint">Enlarge</span>
              </button>
              <?php else: ?>
              <div class="bm-poster bm-noimg" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/></svg><span><?= e($b['category']) ?> build</span></div>
              <?php endif; ?>
              <div class="card-body">
                <div class="bm-tags">
                  <span class="bm-tag"><?= e($b['category']) ?></span>
                  <?php if (!empty($b['package_type'])): ?><span class="bm-tag alt"><?= e($b['package_type']) ?></span><?php endif; ?>
                  <?php if (!empty($b['is_featured'])): ?><span class="bm-tag feat">★ Featured</span><?php endif; ?>
                </div>
                <h4><?= e($b['name']) ?></h4>
                <p class="bm-price"><?= e($priceText) ?></p>
                <?php if (!empty($b['description'])): ?><p class="bm-desc"><?= e($b['description']) ?></p><?php endif; ?>
                <?php if ($shown): ?><div class="bm-specs">
                  <?php foreach ($shown as $spec): ?><span class="bm-spec"><?= e($spec) ?></span><?php endforeach; ?>
                  <?php if ($extra > 0): ?><span class="bm-spec bm-spec-more">+<?= (int)$extra ?> more</span><?php endif; ?>
                </div><?php else: ?><div class="flex-grow-1"></div><?php endif; ?>
                <button class="btn btn-accent quote-pick" data-bs-dismiss="modal" data-bundle-id="<?= (int)$b['id'] ?>" data-package="<?= e($b['name']) ?>" data-price="<?= (int)$from ?>" data-category="<?= e($b['category']) ?>">Select &amp; Quote</button>
              </div>
            </article>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="bm-empty" id="bmEmpty" hidden>No bundles in this category yet. We can still build one to order.</p>
      </div>
      <div class="modal-footer bm-foot">
        <span class="bm-foot-text"><strong>Can't see what you need?</strong> We build to order too.</span>
        <div class="bm-foot-actions">
          <button type="button" class="btn btn-accent quote-pick" data-bs-dismiss="modal">Ask for a custom build</button>
          <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
      <div class="bm-zoom" id="bmZoom" role="dialog" aria-label="Enlarged poster" aria-hidden="true">
        <button type="button" class="bm-zoom-x" aria-label="Close enlarged poster">&times;</button>
        <img src="" alt="">
      </div>
    </div>
  </div>
</div>
<script>
// Filter chips + poster zoom for the "View more bundles" popup (no other page code depends on this)
(function () {
  var m = document.getElementById('modalMoreBundles'); if (!m) return;
  var cols = m.querySelectorAll('.bm-col'), count = document.getElementById('bmCount'), empty = document.getElementById('bmEmpty');
  m.querySelectorAll('.bm-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      m.querySelectorAll('.bm-chip').forEach(function (c) { c.classList.toggle('active', c === chip); });
      var f = chip.dataset.filter, n = 0;
      cols.forEach(function (c) { var show = f === 'all' || c.dataset.cat === f; c.hidden = !show; if (show) n++; });
      count.textContent = n; empty.hidden = n > 0;
      m.querySelector('.modal-body').scrollTop = 0;
    });
  });
  // A poster that fails to load shows a tidy placeholder instead of cut-off alt text
  m.querySelectorAll('.bm-poster img').forEach(function (img) {
    img.addEventListener('error', function () {
      var ph = document.createElement('div');
      ph.className = 'bm-poster bm-noimg'; ph.setAttribute('aria-hidden', 'true');
      ph.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/></svg><span>Photo unavailable</span>';
      var b = img.closest('.bm-poster'); if (b && b.parentNode) b.parentNode.replaceChild(ph, b);
    });
  });
  var zoom = document.getElementById('bmZoom'), zimg = zoom.querySelector('img');
  function closeZoom() { zoom.classList.remove('open'); zoom.setAttribute('aria-hidden', 'true'); }
  m.querySelectorAll('.bm-poster[data-full]').forEach(function (b) {
    b.addEventListener('click', function () { zimg.src = b.dataset.full; zimg.alt = b.dataset.alt || ''; zoom.classList.add('open'); zoom.setAttribute('aria-hidden', 'false'); zoom.querySelector('.bm-zoom-x').focus(); });
  });
  zoom.addEventListener('click', closeZoom);
  m.addEventListener('keydown', function (e) { if (e.key === 'Escape' && zoom.classList.contains('open')) { e.stopPropagation(); closeZoom(); } }, true);
  m.addEventListener('hidden.bs.modal', closeZoom);
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>