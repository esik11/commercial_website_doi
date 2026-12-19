</main>
<footer class="site-footer py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-5">
        <strong class="d-block mb-1"><?= htmlspecialchars($site['name']) ?></strong>
        <p class="small mb-1"><?= htmlspecialchars($site['full_name']) ?></p>
        <p class="mb-0 small"><?= htmlspecialchars($site['address']) ?></p>
      </div>
      <div class="col-6 col-md-4 small">
        <div class="footer-h">Contact</div>
        <a href="tel:<?= preg_replace('/[^+\d]/', '', $site['phone']) ?>"><?= htmlspecialchars($site['phone']) ?></a><br>
        <a href="<?= htmlspecialchars($site['messenger']) ?>" target="_blank" rel="noopener">Message us on Messenger</a><br>
        <a href="<?= htmlspecialchars($site['facebook']) ?>" target="_blank" rel="noopener">Facebook page</a>
      </div>
      <div class="col-6 col-md-3 small">
        <div class="footer-h">Store hours</div>
        <?= htmlspecialchars($site['hours']) ?><br>
        <a href="privacy.php">Privacy Policy</a>
      </div>
    </div>
    <p class="small mb-0 footer-bottom">&copy; <?= date('Y') ?> <?= htmlspecialchars($site['name']) ?>. All rights reserved.</p>
  </div>
</footer>
<a class="fab-messenger" href="<?= htmlspecialchars($site['messenger']) ?>" target="_blank" rel="noopener" aria-label="Chat with us on Messenger">💬 Chat</a>
<nav class="action-bar" aria-label="Quick contact">
  <a href="tel:<?= $tel ?>">📞 Call</a>
  <a href="<?= htmlspecialchars($site['messenger']) ?>" target="_blank" rel="noopener">💬 Chat</a>
  <a class="primary" href="<?= $navBase ?>#quote">Get a quote</a>
</nav>
<a href="#top" class="fab-top" id="backToTop" aria-label="Back to top">↑</a>

<!-- Image Lightbox Modal -->
<div class="modal fade" id="lightbox" tabindex="-1" aria-labelledby="lightboxLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content bg-transparent border-0">
      <div class="modal-header border-0">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img src="" alt="" id="lightboxImg" class="img-fluid rounded">
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!$isSubpage): ?>
<script src="assets/js/main.js?v=20261101a"></script>
<script src="assets/js/upgrade.js?v=20261206a"></script>
<script src="assets/js/live.js?v=20261119a"></script>
<?php endif; ?>
</body>
</html>
