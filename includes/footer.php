<?php
if (!defined('SITE_URL')) require_once __DIR__ . '/config.php';
$baseUrl=rtrim(SITE_URL,'/');
?>
<footer class="nn-footer"><div class="container"><div class="nn-footer-grid">
<section><h3>NaukariNotice</h3><p>Government job updates, results, admit cards, answer keys, syllabi, admissions, scholarships, and schemes.</p><div class="nn-trust-list"><span>✓ Official links</span><span>✓ Regular updates</span><span>✓ Secure HTTPS</span><span>✓ Mobile friendly</span></div></section>
<section><h4>Job Updates</h4><a href="<?php echo $baseUrl; ?>/jobs.php">Latest Jobs</a><a href="<?php echo $baseUrl; ?>/results.php">Results</a><a href="<?php echo $baseUrl; ?>/admit-card.php">Admit Card</a><a href="<?php echo $baseUrl; ?>/answer-keys.php">Answer Key</a><a href="<?php echo $baseUrl; ?>/syllabus.php">Syllabus</a></section>
<section><h4>Trust & Policies</h4><a href="<?php echo $baseUrl; ?>/about-us.php">About Us</a><a href="<?php echo $baseUrl; ?>/privacy-policy.php">Privacy Policy</a><a href="<?php echo $baseUrl; ?>/disclaimer.php">Disclaimer</a><a href="<?php echo $baseUrl; ?>/editorial-policy.php">Editorial Policy</a><a href="<?php echo $baseUrl; ?>/why-trust-us.php">Why Trust Us</a></section>
<section><h4>Legal & Contact</h4><a href="<?php echo $baseUrl; ?>/terms-and-conditions.php">Terms & Conditions</a><a href="<?php echo $baseUrl; ?>/dmca-policy.php">DMCA Policy</a><a href="<?php echo $baseUrl; ?>/contact-us.php">Contact Us</a><p class="nn-independent">NaukariNotice is not a government website.</p></section>
</div><div class="nn-visitor-counter">
<div class="text-center my-3">
    <strong>Total Visitors:</strong> <?php echo $totalVisitors ?? 0; ?> |
    <strong>Today:</strong> <?php echo $todayVisitors ?? 0; ?>
</div>
</div>

<div class="nn-footer-bottom"><span>© <?php echo date('Y'); ?> NaukariNotice.in</span><span>Verify every application from the official notification.</span></div></div></footer>
<style>.nn-footer{margin-top:40px;padding:48px 0 20px;background:#131821;color:#d9dee7}.nn-footer-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:34px}.nn-footer h3,.nn-footer h4{color:#fff;font-weight:800}.nn-footer a{display:block;color:#d9dee7;text-decoration:none;margin:8px 0}.nn-footer a:hover{color:#ffd166}.nn-trust-list{display:flex;flex-wrap:wrap;gap:8px}.nn-trust-list span{font-size:12px;padding:6px 9px;border-radius:999px;background:#242b37}.nn-independent{margin-top:16px;padding:10px;border-left:3px solid #ffd166;background:#1d2430}.nn-footer-bottom{display:flex;justify-content:space-between;border-top:1px solid #303744;margin-top:32px;padding-top:18px;font-size:13px;color:#9fa8b6}@media(max-width:900px){.nn-footer-grid{grid-template-columns:1fr 1fr}}@media(max-width:560px){.nn-footer-grid{grid-template-columns:1fr}.nn-footer-bottom{flex-direction:column;gap:10px}}
.nn-visitor-counter{
    margin-top:28px;
    padding:14px 12px;
    text-align:center;
    background:#1d2430;
    border:1px solid #303744;
    border-radius:10px;
    color:#d9dee7;
}

.nn-visitor-counter strong{
    color:#ffd166;
}

</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
