<?php
require_once __DIR__ . '/includes/db.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: public, max-age=300, stale-while-revalidate=600');
header('X-Robots-Tag: noindex, nofollow, noarchive');

function mockMenuH($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$publicTests = [];
$institutes = [];

try {
    $sql = "SELECT t.title,t.slug,c.name AS category_name
            FROM mock_tests t
            LEFT JOIN mock_test_categories c ON c.id=t.category_id
            WHERE t.publication_status='published'
              AND COALESCE(t.visibility,'public')='public'
              AND (t.start_at IS NULL OR t.start_at<=NOW())
              AND (t.expire_at IS NULL OR t.expire_at>=NOW())
            ORDER BY c.name,t.updated_at DESC,t.id DESC";
    $result = $conn->query($sql);
    while ($result && $row = $result->fetch_assoc()) {
        $category = trim((string) ($row['category_name'] ?? '')) ?: 'Other Tests';
        $publicTests[$category][] = $row;
    }
} catch (Throwable $ignored) {}

try {
    $sql = "SELECT i.id AS institute_id,i.name AS institute_name,t.title,t.slug
            FROM mock_test_institutes i
            INNER JOIN mock_tests t ON t.institute_id=i.id
            WHERE i.status=1 AND t.visibility='private' AND t.publication_status='published'
              AND (t.start_at IS NULL OR t.start_at<=NOW())
              AND (t.expire_at IS NULL OR t.expire_at>=NOW())
            ORDER BY i.name,t.updated_at DESC,t.id DESC";
    $result = $conn->query($sql);
    while ($result && $row = $result->fetch_assoc()) {
        $id = (int) $row['institute_id'];
        $institutes[$id]['name'] = $row['institute_name'];
        $institutes[$id]['tests'][] = $row;
    }
} catch (Throwable $ignored) {}
?>
<section class="mock-mega-column mock-public-column">
    <div class="mock-column-title"><i class="bi bi-globe2"></i><h3>Public Mock Tests</h3></div>
    <div class="mock-scroll-list">
        <?php if (!$publicTests): ?><div class="mock-menu-empty">No public tests available.</div><?php endif; ?>
        <?php foreach ($publicTests as $category => $tests): ?>
            <details class="mock-accordion">
                <summary><span><i class="bi bi-folder2-open"></i><?= mockMenuH($category) ?></span><span class="mock-count"><?= count($tests) ?></span><i class="bi bi-chevron-right"></i></summary>
                <div class="mock-test-links">
                    <?php foreach ($tests as $test): ?>
                        <a href="<?= mockMenuH(rtrim((string) SITE_URL, '/') . '/public-test/' . rawurlencode((string) $test['slug'])) ?>"><i class="bi bi-play-circle"></i><span><?= mockMenuH($test['title']) ?></span></a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
    <a class="mock-feature-link" href="mock-tests"><span><strong>All Public Tests</strong><small>View all available tests</small></span><i class="bi bi-chevron-right"></i></a>
</section>
<section class="mock-mega-column mock-private-column">
    <div class="mock-column-title"><i class="bi bi-lock-fill"></i><h3>Private Mock Tests</h3></div>
    <div class="mock-scroll-list">
        <?php if (!$institutes): ?><div class="mock-menu-empty">No private tests available.</div><?php endif; ?>
        <?php foreach ($institutes as $institute): ?>
            <details class="mock-accordion">
                <summary><span><i class="bi bi-building"></i><?= mockMenuH($institute['name']) ?></span><span class="mock-count"><?= count($institute['tests']) ?></span><i class="bi bi-chevron-right"></i></summary>
                <div class="mock-test-links">
                    <?php foreach ($institute['tests'] as $test): ?>
                        <a href="<?= mockMenuH(rtrim((string) SITE_URL, '/') . '/private-mock-tests.php?test=' . rawurlencode($test['slug'])) ?>"><i class="bi bi-file-earmark-lock2"></i><span><?= mockMenuH($test['title']) ?></span></a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
    <a class="mock-feature-link" href="private-mock-tests.php"><span><strong>Browse All Institutes</strong><small>View all coaching institutes</small></span><i class="bi bi-chevron-right"></i></a>
</section>
