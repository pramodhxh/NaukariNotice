<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';

function adminSidebarActive(string $needle, string $currentPath): string
{
    return str_contains($currentPath, $needle) ? ' active' : '';
}

function adminSidebarOpen(array $needles, string $currentPath): bool
{
    foreach ($needles as $needle) {
        if (str_contains($currentPath, $needle)) return true;
    }
    return false;
}

$jobsOpen = adminSidebarOpen(['/admin/jobs/'], $currentPath);
$mockTestsOpen = adminSidebarOpen(['/admin/mock-tests/', '/admin/public-mock-tests-v2.php', '/admin/public-test-results.php', '/admin/public-attempt.php', '/admin/institution-mock-tests.php', '/admin/institute-registration-requests.php', '/admin/institute-test-builder.php', '/admin/institute-results.php', '/admin/institute-attempt.php', '/admin/institute-analytics.php'], $currentPath);
$nnNewsOpen = adminSidebarOpen(['/admin/nn-news/'], $currentPath);
$cmsOpen = adminSidebarOpen(['/admin/content/'], $currentPath);
$contentOpen = adminSidebarOpen(['/admin/categories/', '/admin/breaking-news/'], $currentPath);
$homepageOpen = adminSidebarOpen(['/admin/homepage-order.php', '/admin/homepage-order-drag.php'], $currentPath);
$managementOpen = adminSidebarOpen(['/admin/media/', '/admin/activity-logs.php', '/admin/revisions/', '/admin/admin-users.php', '/admin/backup-restore.php'], $currentPath);
?>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-brand">
        <i class="bi bi-shield-check me-2"></i>
        <div>
            NaukriNotice CMS
            <span class="admin-brand-subtitle">Administration</span>
        </div>
    </div>

    <nav>
        <div class="side-section-label">Overview</div>
        <a class="side-link<?= adminSidebarActive('/admin/dashboard.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/dashboard.php"><i class="bi bi-grid-1x2"></i> Dashboard</a>
        <a class="side-link<?= adminSidebarActive('/admin/seo-dashboard.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/seo-dashboard.php"><i class="bi bi-search-heart"></i> SEO &amp; Sitemap Audit</a>
        <a class="side-link<?= adminSidebarActive('/admin/adsense-readiness.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/adsense-readiness.php"><i class="bi bi-shield-check"></i> AdSense Readiness</a>

        <div class="side-section-label">Publishing</div>
        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#jobsMenu" aria-expanded="<?= $jobsOpen ? 'true' : 'false' ?>"><i class="bi bi-briefcase"></i> Jobs <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $jobsOpen ? ' show' : '' ?>" id="jobsMenu">
            <a class="side-link<?= adminSidebarActive('/admin/jobs/import-notification.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/jobs/import-notification.php"><i class="bi bi-file-earmark-search me-1"></i> Free Notification Import</a>
            <a class="side-link<?= adminSidebarActive('/admin/jobs/add-job-easy.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/jobs/add-job-easy.php?job_type=government"><i class="bi bi-lightning-charge-fill me-1"></i> Add Government Job — Easy</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/add-job-easy.php?job_type=private"><i class="bi bi-lightning-charge-fill me-1"></i> Add Private Job — Easy</a>
            <a class="side-link<?= adminSidebarActive('/admin/jobs/add-job.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/jobs/add-job.php?job_type=government"><i class="bi bi-sliders me-1"></i> Advanced Job Editor</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?job_type=government">Government Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?job_type=private">Private Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php">All Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=draft">Draft Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=published">Published Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?trash=1">Trash</a>
        </div>

        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#mockTestsMenu" aria-expanded="<?= $mockTestsOpen ? 'true' : 'false' ?>"><i class="bi bi-ui-checks-grid"></i> Mock Tests <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $mockTestsOpen ? ' show' : '' ?>" id="mockTestsMenu">
            <div class="side-section-label px-3 pt-2">Public Mock Tests</div>
            <a class="side-link<?= adminSidebarActive('/admin/mock-tests/edit-test.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/mock-tests/edit-test.php"><i class="bi bi-plus-circle me-1"></i> Add Public Test</a>
            <a class="side-link<?= adminSidebarActive('/admin/public-mock-tests-v2.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/public-mock-tests-v2.php"><i class="bi bi-globe2 me-1"></i> Manage Public Tests</a>
            <a class="side-link<?= adminSidebarActive('/admin/public-test-results.php', $currentPath) . adminSidebarActive('/admin/public-attempt.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/public-test-results.php"><i class="bi bi-people-fill me-1"></i> Completed Candidates</a>
            <a class="side-link<?= adminSidebarActive('/admin/mock-tests/question-bank.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/mock-tests/question-bank.php"><i class="bi bi-database me-1"></i> Question Bank</a>
            <a class="side-link<?= adminSidebarActive('/admin/mock-tests/import-questions.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/mock-tests/import-questions.php"><i class="bi bi-file-earmark-arrow-up me-1"></i> Import Questions</a>
            <a class="side-link<?= adminSidebarActive('/admin/mock-tests/generate-test.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/mock-tests/generate-test.php"><i class="bi bi-shuffle me-1"></i> Generate Public Test</a>

            <div class="side-section-label px-3 pt-3">Private Institute Tests</div>
            <a class="side-link<?= adminSidebarActive('/admin/institute-registration-requests.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/institute-registration-requests.php"><i class="bi bi-building-add me-1"></i> Registration Requests</a>
            <a class="side-link<?= adminSidebarActive('/admin/institution-mock-tests.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/institution-mock-tests.php"><i class="bi bi-buildings me-1"></i> Institutes &amp; Private Tests</a>
            <a class="side-link<?= adminSidebarActive('/admin/institute-results.php', $currentPath) . adminSidebarActive('/admin/institute-attempt.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/institute-results.php"><i class="bi bi-people-fill me-1"></i> Completed Students</a>
            <a class="side-link<?= adminSidebarActive('/admin/institute-analytics.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/institute-analytics.php"><i class="bi bi-graph-up-arrow me-1"></i> Institute Analytics</a>
        </div>

        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#nnNewsMenu" aria-expanded="<?= $nnNewsOpen ? 'true' : 'false' ?>"><i class="bi bi-newspaper"></i> NN News <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $nnNewsOpen ? ' show' : '' ?>" id="nnNewsMenu">
            <a class="side-link<?= adminSidebarActive('/admin/nn-news/edit-post.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/nn-news/edit-post.php"><i class="bi bi-plus-circle me-1"></i> Add News</a>
            <a class="side-link<?= adminSidebarActive('/admin/nn-news/manage-posts.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/nn-news/manage-posts.php"><i class="bi bi-card-list me-1"></i> Manage News</a>
            <a class="side-link<?= adminSidebarActive('/admin/nn-news/comments.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/nn-news/comments.php"><i class="bi bi-chat-left-text me-1"></i> Moderate Comments</a>
        </div>

        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#cmsMenu" aria-expanded="<?= $cmsOpen ? 'true' : 'false' ?>"><i class="bi bi-file-earmark-richtext"></i> Content <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $cmsOpen ? ' show' : '' ?>" id="cmsMenu">
            <a class="side-link<?= adminSidebarActive('/admin/content/add-content.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/content/add-content.php">Add Content</a>
            <a class="side-link<?= adminSidebarActive('/admin/content/manage-content.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/content/manage-content.php">Manage Content</a>
            <a class="side-link<?= adminSidebarActive('/admin/content/link-audit.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/content/link-audit.php"><i class="bi bi-link-45deg me-1"></i> Link &amp; Notification Audit</a>
        </div>

        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#contentMenu" aria-expanded="<?= $contentOpen ? 'true' : 'false' ?>"><i class="bi bi-folder2-open"></i> Other Content <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $contentOpen ? ' show' : '' ?>" id="contentMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/categories/manage-categories.php">Categories</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/breaking-news/manage-news.php">Breaking News</a>
        </div>

        <div class="side-section-label">Homepage</div>
        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#homepageMenu" aria-expanded="<?= $homepageOpen ? 'true' : 'false' ?>"><i class="bi bi-house-gear"></i> Homepage Manager <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $homepageOpen ? ' show' : '' ?>" id="homepageMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/homepage-order-drag.php">Priority Manager</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/homepage-order.php">Numeric Order</a>
        </div>

        <div class="side-section-label">Management</div>
        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#managementMenu" aria-expanded="<?= $managementOpen ? 'true' : 'false' ?>"><i class="bi bi-tools"></i> Administration <i class="bi bi-chevron-down ms-auto"></i></button>
        <div class="collapse side-sub<?= $managementOpen ? ' show' : '' ?>" id="managementMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/media/manage-media.php">Image / PDF Manager</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/activity-logs.php">Activity Logs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/revisions/job-revisions.php">Content Revisions</a>
            <?php if (($_SESSION['admin_role'] ?? '') === 'super_admin'): ?>
                <a class="side-link<?= adminSidebarActive('/admin/admin-users.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/admin-users.php"><i class="bi bi-people me-1"></i> Admin Users</a>
                <a class="side-link<?= adminSidebarActive('/admin/backup-restore.php', $currentPath) ?>" href="<?= SITE_URL ?>/admin/backup-restore.php"><i class="bi bi-database-lock me-1"></i> Backup &amp; Restore</a>
            <?php endif; ?>
        </div>

        <div class="side-section-label">Account</div>
        <a class="side-link text-warning" href="<?= SITE_URL ?>/admin/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<main class="admin-main">
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button class="btn btn-outline-secondary mobile-sidebar-btn" type="button" id="sidebarToggle" aria-label="Open sidebar"><i class="bi bi-list"></i></button>
            <div class="admin-page-title"><?= htmlspecialchars($pageTitle ?? 'Admin Panel', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="admin-user"><i class="bi bi-person-circle"></i><span><?= htmlspecialchars($adminDisplayName ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></span></div>
    </header>

    <div class="admin-content">
<?php if (str_contains($currentPath, '/admin/institution-mock-tests.php')): ?>
<script defer src="<?= SITE_URL ?>/assets/js/institution-workflow.js"></script>
<?php endif; ?>
<?php if (str_contains($currentPath, '/admin/content/') || str_contains($currentPath, '/admin/admit-cards/') || str_contains($currentPath, '/admin/results/')): ?>
<script defer src="<?= SITE_URL ?>/assets/js/manual-content-link-fields.js?v=2"></script>
<?php endif; ?>