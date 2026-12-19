<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$admin = get_current_admin();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark admin-navbar">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">
      <span class="brand-doi">DOi PC</span>
      <span class="brand-sub">Admin</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
            📊 Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= in_array($currentPage, ['bundles_simple.php', 'bundle_form.php']) ? 'active' : '' ?>" href="bundles_simple.php">
            📦 Bundles
          </a>
        </li>
        <?php $newQuotes = 0; try { $newQuotes = (int)getDB()->query("SELECT COUNT(*) FROM quote_requests WHERE status = 'New'")->fetchColumn(); } catch (Throwable $e) {} ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'quotes.php' ? 'active' : '' ?>" href="quotes.php">
            📩 Quotes<?php if ($newQuotes > 0): ?> <span class="badge bg-danger"><?= $newQuotes ?></span><?php endif; ?>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'gallery.php' ? 'active' : '' ?>" href="gallery.php">
            🖼️ Gallery
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'testimonials.php' ? 'active' : '' ?>" href="testimonials.php">
            💬 Testimonials
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>" href="settings.php">
            ⚙️ Settings
          </a>
        </li>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" href="../index.php" target="_blank">
            👁️ View Website
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="userDropdown" data-bs-toggle="dropdown">
            👤 <?= e($admin['username']) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="profile.php">Profile & Security</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<script src="admin-ui.js?v=20261116c" defer></script>
