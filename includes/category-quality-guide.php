<?php
/**
 * Reader-value guide for public listing pages.
 *
 * Expected variables:
 * $qualityGuideTitle, $qualityGuideIntro, $qualityGuideCards, $qualityGuideNote
 */
$qualityGuideTitle = trim((string) ($qualityGuideTitle ?? ''));
$qualityGuideIntro = trim((string) ($qualityGuideIntro ?? ''));
$qualityGuideCards = is_array($qualityGuideCards ?? null) ? $qualityGuideCards : [];
$qualityGuideNote = trim((string) ($qualityGuideNote ?? ''));
if ($qualityGuideTitle !== ''):
?>
<section class="nn-quality-guide" aria-labelledby="nnQualityGuideTitle">
    <h2 id="nnQualityGuideTitle"><?php echo htmlspecialchars($qualityGuideTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
    <?php if ($qualityGuideIntro !== ''): ?>
        <p class="nn-quality-guide__intro"><?php echo htmlspecialchars($qualityGuideIntro, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if ($qualityGuideCards): ?>
        <div class="nn-quality-guide__grid">
            <?php foreach ($qualityGuideCards as $card): ?>
                <article>
                    <h3><?php echo htmlspecialchars((string) ($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo htmlspecialchars((string) ($card['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($qualityGuideNote !== ''): ?>
        <p class="nn-quality-guide__note"><strong>Important:</strong> <?php echo htmlspecialchars($qualityGuideNote, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
</section>
<style>
.nn-quality-guide{margin:8px 24px 28px;padding:24px;border:1px solid #e5e7eb;border-radius:12px;background:#fff;color:#1f2937}.nn-quality-guide h2{margin:0 0 8px;color:#7f123b;font-size:22px;font-weight:800}.nn-quality-guide__intro{margin:0 0 18px;max-width:980px;color:#4b5563;line-height:1.7}.nn-quality-guide__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.nn-quality-guide__grid article{padding:16px;border:1px solid #eceff3;border-radius:10px;background:#fafafa}.nn-quality-guide__grid h3{margin:0 0 7px;font-size:15px;font-weight:800;color:#111827}.nn-quality-guide__grid p{margin:0;color:#4b5563;font-size:13px;line-height:1.65}.nn-quality-guide__note{margin:18px 0 0;padding:12px 14px;border-left:4px solid #f2a100;background:#fff8e7;color:#4b5563;font-size:13px;line-height:1.6}@media(max-width:767px){.nn-quality-guide{margin:6px 12px 20px;padding:17px}.nn-quality-guide h2{font-size:19px}.nn-quality-guide__grid{grid-template-columns:1fr}}
</style>
<?php endif; ?>
