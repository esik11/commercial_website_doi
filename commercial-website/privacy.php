<?php
// Privacy Policy (sub-page). It reuses the site header/footer; $isSubpage keeps the home-page-only scripts off this page.
$isSubpage = true;
$pageTitle = 'Privacy Policy | DOi PC';
$pageDesc  = 'How DOi PC collects, uses and protects the personal information you send us through the quote form.';
$pagePath  = 'privacy.php';
require __DIR__ . '/includes/header.php';
$tel = preg_replace('/[^+\d]/', '', $site['phone']);
?>
<section class="py-6 band legal">
  <div class="container" style="max-width:780px">
    <p class="section-kicker">Legal</p>
    <h1 class="section-head mb-2">Privacy Policy</h1>
    <p class="small" style="opacity:.7">Last updated: November 25, 2026</p>

    <p>This page explains what personal information <?= htmlspecialchars($site['full_name']) ?> ("<?= htmlspecialchars($site['name']) ?>", "we", "us") collects through this website, why, and the choices you have. We follow the Data Privacy Act of 2012 (Republic Act No. 10173) of the Philippines.</p>

    <h2>1. Who we are</h2>
    <p><?= htmlspecialchars($site['full_name']) ?><br><?= htmlspecialchars($site['address']) ?><br>
      Phone: <a href="tel:<?= htmlspecialchars($tel) ?>"><?= htmlspecialchars($site['phone']) ?></a><br>
      Messenger: <a href="<?= htmlspecialchars($site['messenger']) ?>" target="_blank" rel="noopener">message us</a></p>

    <h2>2. What we collect</h2>
    <p>When you send a quote request, we collect what you type into the form: your name, phone number, email address (optional), what you need, your budget and any message. If you pick a PC set, we also note which set it was.</p>
    <p>To protect the form from spam and abuse, our server briefly records your IP address and uses a security cookie that keeps your session safe. We do not use advertising or tracking cookies, and this website does not use analytics.</p>

    <h2>3. Why we use it</h2>
    <ul>
      <li>To reply to your request and prepare your quote or build recommendation.</li>
      <li>To follow up about your request, stock and availability.</li>
      <li>To keep the website secure and free of spam.</li>
    </ul>

    <h2>4. Who can see it</h2>
    <p>Only our owner and staff who handle quotes. Our website hosting and email delivery providers process the information on our behalf so the form can work. We do not sell your information or share it for advertising. We will disclose it only if the law requires us to.</p>

    <h2>5. Other services on this site</h2>
    <p>This page loads fonts and code libraries from third-party servers (such as Google Fonts and CDN providers), and the map in the contact section is provided by Google Maps. These services may receive your IP address when they load. Chatting with us on Facebook Messenger is covered by Meta's own privacy policy.</p>

    <h2>6. How long we keep it</h2>
    <p>We keep quote requests only as long as needed to handle your request and keep reasonable business records, then delete them.</p>

    <h2>7. Your rights</h2>
    <p>Under the Data Privacy Act you have the right to be informed, to access the personal information we hold about you, to correct it, to object to its use, to ask us to delete or block it, and to receive a copy of it. To use any of these rights, message us on Messenger or call us using the details above and we will respond as soon as we can. If you believe your rights have been violated, you may also file a complaint with the National Privacy Commission (privacy.gov.ph).</p>

    <h2>8. Security</h2>
    <p>We use reasonable measures to protect your information, including a password-protected admin area and protections on the quote form. No website can be guaranteed 100% secure, so please do not send sensitive information such as card numbers or passwords through the form.</p>

    <h2>9. Changes</h2>
    <p>We may update this policy from time to time. The date at the top shows when it was last changed.</p>

    <p class="mt-4"><a class="btn btn-accent" href="index.php#quote">Back to the quote form</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
