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
            <a href="<?php echo htmlspecialchars($nnHomeToolsBase . '/mock-tests', ENT_QUOTES, 'UTF-8'); ?>" title="Practice free online mock tests">
                <span aria-hidden="true">📝</span>
                <strong>Mock Tests</strong>
            </a>
            <a href="<?php echo htmlspecialchars($nnHomeToolsBase . '/tools/image-resizer', ENT_QUOTES, 'UTF-8'); ?>" title="Free online image resizer for photos and signatures">
                <span aria-hidden="true">🖼️</span>
                <strong>Image Resizer Online</strong>
            </a>
            <a href="<?php echo htmlspecialchars($nnHomeToolsBase . '/chess/', ENT_QUOTES, 'UTF-8'); ?>" title="Play chess online free with friends">
                <span aria-hidden="true">♟️</span>
                <strong>Play Chess Online</strong>
            </a>
        </nav>
    </div>
</section>
<style>
.nn-home-tools{padding:6px 0 12px}.nn-home-tools h2{margin:0 0 7px;font-size:1rem;font-weight:800;color:#172033}.nn-home-tools__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.nn-home-tools__grid a{display:flex;align-items:center;justify-content:center;gap:5px;min-width:0;padding:7px 6px;border:1px solid #e3e8ef;border-radius:9px;background:#fff;color:#172033;text-decoration:none;box-shadow:0 3px 10px rgba(15,23,42,.05);white-space:nowrap}.nn-home-tools__grid a>span{font-size:1rem;line-height:1}.nn-home-tools__grid strong{min-width:0;overflow:hidden;text-overflow:ellipsis;font-size:.72rem;line-height:1.1}.nn-home-tools__grid a:hover{border-color:#c8d3e1;box-shadow:0 5px 14px rgba(15,23,42,.08)}@media(max-width:575.98px){.nn-home-tools{padding:4px 0 10px}.nn-home-tools h2{font-size:.92rem;margin-bottom:6px}.nn-home-tools__grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:5px}.nn-home-tools__grid a{padding:6px 3px;gap:3px;border-radius:8px}.nn-home-tools__grid a>span{font-size:.9rem}.nn-home-tools__grid strong{font-size:.64rem}}
</style>