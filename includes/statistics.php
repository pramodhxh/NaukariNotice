<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/job-type.php';

$governmentJobCondition = jobTypeSqlCondition($conn, 'jobs', 'government');

$statValue = static function (mysqli $conn, string $sql): int {
    try {
        $result = $conn->query($sql);
        if (!$result instanceof mysqli_result) return 0;
        $row = $result->fetch_assoc();
        return max(0, (int) ($row['total'] ?? 0));
    } catch (Throwable $exception) {
        return 0;
    }
};

$governmentJobs = $statValue($conn, "
    SELECT COUNT(*) AS total
    FROM jobs
    WHERE publication_status = 'published'
      AND deleted_at IS NULL
      AND {$governmentJobCondition}
");

$publishedResults = $statValue($conn, "
    SELECT
        (SELECT COUNT(*) FROM manual_contents WHERE content_type='result' AND publication_status='published')
        +
        (SELECT COUNT(*) FROM results r WHERE NOT EXISTS (
            SELECT 1 FROM manual_contents mc
            WHERE mc.content_type='result' AND mc.legacy_id=r.id
        ))
        +
        (SELECT COUNT(*) FROM jobs j
            WHERE j.publication_status='published'
              AND j.deleted_at IS NULL
              AND (
                  COALESCE(j.result_link_1,'')<>''
                  OR COALESCE(j.result_link_2,'')<>''
                  OR COALESCE(j.result_link_3,'')<>''
                  OR COALESCE(j.result_pdf,'')<>''
              )
        ) AS total
");

$publishedAdmitCards = $statValue($conn, "
    SELECT
        (SELECT COUNT(*) FROM manual_contents WHERE content_type='admit_card' AND publication_status='published')
        +
        (SELECT COUNT(*) FROM admit_cards ac WHERE NOT EXISTS (
            SELECT 1 FROM manual_contents mc
            WHERE mc.content_type='admit_card' AND mc.legacy_id=ac.id
        ))
        +
        (SELECT COUNT(*) FROM jobs j
            WHERE j.publication_status='published'
              AND j.deleted_at IS NULL
              AND COALESCE(j.admit_card_link,'')<>''
        ) AS total
");

$departments = $statValue($conn, "
    SELECT COUNT(DISTINCT TRIM(department)) AS total
    FROM jobs
    WHERE publication_status='published'
      AND deleted_at IS NULL
      AND TRIM(COALESCE(department,''))<>''
      AND {$governmentJobCondition}
");

$statistics = [
    ['icon' => '💼', 'value' => $governmentJobs, 'label' => 'Government Jobs'],
    ['icon' => '📄', 'value' => $publishedResults, 'label' => 'Results'],
    ['icon' => '🎫', 'value' => $publishedAdmitCards, 'label' => 'Admit Cards'],
    ['icon' => '🏛️', 'value' => $departments, 'label' => 'Departments'],
];
?>
<section class="section-space bg-white">
    <div class="container">
        <div class="row text-center">
            <?php foreach ($statistics as $stat): ?>
                <div class="col-md-3 mb-4">
                    <div class="card top-card p-4 border-0 shadow-sm">
                        <div class="icon-box"><?php echo htmlspecialchars($stat['icon'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="counter"><?php echo number_format((int) $stat['value']); ?></div>
                        <h5><?php echo htmlspecialchars($stat['label'], ENT_QUOTES, 'UTF-8'); ?></h5>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
