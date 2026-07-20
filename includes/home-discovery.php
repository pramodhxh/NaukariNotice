<?php
include_once __DIR__ . '/db.php';
require_once __DIR__ . '/url-helper.php';
require_once __DIR__ . '/job-type.php';

$closingJobs = [];
$governmentCondition = jobTypeSqlCondition($conn, 'jobs', 'government');

try {
    $closingResult = $conn->query(
        "SELECT id, title, slug, department, location, last_date
         FROM jobs
         WHERE publication_status = 'published'
           AND deleted_at IS NULL
           AND {$governmentCondition}
           AND last_date IS NOT NULL
           AND last_date <> '0000-00-00'
           AND last_date >= CURDATE()
         ORDER BY last_date ASC, updated_at DESC
         LIMIT 6"
    );

    if ($closingResult instanceof mysqli_result) {
        $closingJobs = $closingResult->fetch_all(MYSQLI_ASSOC);
    }
} catch (Throwable $exception) {
    error_log('Closing jobs query failed: ' . $exception->getMessage());
}

$filterItems = [
    ['label' => 'All Updates', 'term' => ''],
    ['label' => 'All India', 'term' => 'all india'],
    ['label' => 'Uttar Pradesh', 'term' => 'uttar pradesh'],
    ['label' => 'Bihar', 'term' => 'bihar'],
    ['label' => 'Railway', 'term' => 'railway'],
    ['label' => 'SSC', 'term' => 'ssc'],
    ['label' => 'Banking', 'term' => 'bank'],
    ['label' => 'Defence', 'term' => 'army navy air force defence'],
    ['label' => 'Private Jobs', 'term' => 'private jobs'],
];
?>
<section class="nn-discovery" aria-label="Find relevant updates">
    <div class="container">
        <div class="nn-discovery-head">
            <div>
                <span class="nn-eyebrow">Quick discovery</span>
                <h2>Find the right update faster</h2>
            </div>
            <button type="button" class="nn-saved-open" id="nnSavedOpen">
                <i class="bi bi-bookmark-heart-fill"></i>
                Saved Jobs <span id="nnSavedCount">0</span>
            </button>
        </div>

        <div class="nn-filter-row" id="nnHomeFilters" aria-label="Filter homepage updates">
            <?php foreach ($filterItems as $index => $filter): ?>
                <button
                    type="button"
                    class="nn-filter-chip<?php echo $index === 0 ? ' is-active' : ''; ?>"
                    data-filter="<?php echo htmlspecialchars($filter['term'], ENT_QUOTES, 'UTF-8'); ?>"
                ><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></button>
            <?php endforeach; ?>
        </div>

        <div class="nn-discovery-grid">
            <article class="nn-deadline-card">
                <div class="nn-deadline-head">
                    <div>
                        <span class="nn-eyebrow">Do not miss</span>
                        <h3><i class="bi bi-alarm-fill"></i> Applications Closing Soon</h3>
                    </div>
                    <a href="jobs.php">View all jobs <i class="bi bi-arrow-right"></i></a>
                </div>

                <?php if ($closingJobs): ?>
                    <div class="nn-deadline-list">
                        <?php foreach ($closingJobs as $closingJob): ?>
                            <?php
                            $deadline = strtotime((string) ($closingJob['last_date'] ?? ''));
                            $daysLeft = $deadline ? (int) floor(($deadline - strtotime(date('Y-m-d'))) / 86400) : null;
                            $deadlineLabel = $daysLeft === 0
                                ? 'Ends today'
                                : ($daysLeft === 1 ? '1 day left' : $daysLeft . ' days left');
                            $jobUrl = jobPublicUrl($closingJob, 'jobs');
                            ?>
                            <div class="nn-deadline-item" data-search-text="<?php echo htmlspecialchars(strtolower(implode(' ', $closingJob)), ENT_QUOTES, 'UTF-8'); ?>">
                                <div>
                                    <a href="<?php echo htmlspecialchars($jobUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars((string) $closingJob['title'], ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                    <small>
                                        <?php echo htmlspecialchars((string) ($closingJob['department'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                    </small>
                                </div>
                                <span class="<?php echo $daysLeft !== null && $daysLeft <= 1 ? 'is-urgent' : ''; ?>">
                                    <?php echo htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <button
                                    type="button"
                                    class="nn-save-job"
                                    data-save-url="<?php echo htmlspecialchars($jobUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-save-title="<?php echo htmlspecialchars((string) $closingJob['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                    aria-label="Save job"
                                ><i class="bi bi-bookmark"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="nn-deadline-empty">No applications are closing soon.</p>
                <?php endif; ?>
            </article>

            <aside class="nn-trust-card">
                <span class="nn-eyebrow">Why use NaukariNotice</span>
                <h3>Fast, verified job discovery</h3>
                <ul>
                    <li><i class="bi bi-patch-check-fill"></i><span><strong>Official links</strong>Notification and application sources</span></li>
                    <li><i class="bi bi-clock-history"></i><span><strong>Daily updates</strong>New notices and module updates</span></li>
                    <li><i class="bi bi-phone-fill"></i><span><strong>Mobile friendly</strong>Compact information-first layout</span></li>
                    <li><i class="bi bi-bookmark-check-fill"></i><span><strong>Save locally</strong>No account required</span></li>
                </ul>
                <small>Last refreshed <?php echo htmlspecialchars(date('d M Y, h:i A'), ENT_QUOTES, 'UTF-8'); ?></small>
            </aside>
        </div>
    </div>
</section>

<div class="nn-saved-panel" id="nnSavedPanel" aria-hidden="true">
    <button type="button" class="nn-saved-backdrop" data-saved-close aria-label="Close saved jobs"></button>
    <aside role="dialog" aria-modal="true" aria-labelledby="nnSavedTitle">
        <div class="nn-saved-header">
            <div>
                <span class="nn-eyebrow">Your shortlist</span>
                <h2 id="nnSavedTitle">Saved Jobs</h2>
            </div>
            <button type="button" data-saved-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="nnSavedList" class="nn-saved-list"></div>
        <p class="nn-saved-note">Saved only in this browser. No account is required.</p>
    </aside>
</div>
