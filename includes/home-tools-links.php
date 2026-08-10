<?php
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}
$nnHomeToolsBase = rtrim((string) SITE_URL, '/');
?>
<section class="nn-home-tools" aria-labelledby="nnHomeToolsTitle">
    <div class="container">
        <h2 id="nnHomeToolsTitle">Free Tools & Practice</h2>
        <nav class="nn-home-tools__grid" aria-label="Naukari Notice free tools and practice">
            <a href="<?php echo htmlspecialchars($nnHomeToolsBase . '/mock-tests', ENT_QUOTES, 'UTF-8'); ?>">
                <span aria-hidden="true">📝</span>
                <strong>Mock Tests</strong>
                <small>Practice online</small>
            </a>
            <a href="<?php echo htmlspecialchars($nnHomeToolsBase . '/tools/image-resizer', ENT_QUOTES, 'UTF-8'); ?>">
                <span aria-hidden="true">🖼️</span>
                <strong>Image Resizer</strong>
                <small>Photo & signature</small>
            </a>
            <a href="<?php echo htmlspecialchars($nnHomeToolsBase . '/chess/', ENT_QUOTES, 'UTF-8'); ?>">
                <span aria-hidden="true">♟️</span>
                <strong>Play Chess</strong>
                <small>Live multiplayer</small>
            </a>
        </nav>
    </div>
</section>
<style>
.nn-home-tools{padding:10px 0 20px}.nn-home-tools h2{margin:0 0 10px;font-size:1.15rem;font-weight:800;color:#172033}.nn-home-tools__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.nn-home-tools__grid a{display:grid;grid-template-columns:auto 1fr;grid-template-rows:auto auto;column-gap:9px;align-items:center;padding:11px 12px;border:1px solid #e3e8ef;border-radius:12px;background:#fff;color:#172033;text-decoration:none;box-shadow:0 5px 16px rgba(15,23,42,.06)}.nn-home-tools__grid a>span{grid-row:1/3;font-size:1.35rem}.nn-home-tools__grid strong{font-size:.9rem;line-height:1.15}.nn-home-tools__grid small{color:#64748b;font-size:.72rem}.nn-home-tools__grid a:hover{border-color:#c8d3e1;box-shadow:0 7px 20px rgba(15,23,42,.09)}@media(max-width:575.98px){.nn-home-tools__grid{grid-template-columns:1fr}.nn-home-tools{padding-top:4px}.nn-home-tools h2{font-size:1.05rem}}
</style>