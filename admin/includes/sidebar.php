<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';

function adminSidebarActive(string $needle, string $currentPath): string
{
    return str_contains($currentPath, $needle) ? ' active' : '';
}

function adminSidebarOpen(array $needles, string $currentPath): bool
{
    foreach ($needles as $needle) {
        if (str_contains($currentPath, $needle)) {
            return true;
        }
    }

    return false;
}

$jobsOpen = adminSidebarOpen(['/admin/jobs/'], $currentPath);
$modulesOpen = adminSidebarOpen([
    '/admin/results/',
    '/admin/admit-cards/',
    '/admin/answer-keys/',
    '/admin/syllabus/'
], $currentPath);
$contentOpen = adminSidebarOpen([
    '/admin/categories/',
    '/admin/breaking-news/',
    '/admin/admissions/',
    '/admin/scholarships/',
    '/admin/schemes/',
    '/admin/important-links/'
], $currentPath);
$homepageOpen = adminSidebarOpen([
    '/admin/homepage-order.php',
    '/admin/homepage-order-drag.php'
], $currentPath);
$managementOpen = adminSidebarOpen([
    '/admin/media/',
    '/admin/activity-logs.php',
    '/admin/revisions/'
], $currentPath);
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

        <a
            class="side-link<?= adminSidebarActive('/admin/dashboard.php', $currentPath) ?>"
            href="<?= SITE_URL ?>/admin/dashboard.php"
        >
            <i class="bi bi-grid-1x2"></i>
            Dashboard
        </a>

        <div class="side-section-label">Publishing</div>

        <button
            class="side-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#jobsMenu"
            aria-expanded="<?= $jobsOpen ? 'true' : 'false' ?>"
        >
            <i class="bi bi-briefcase"></i>
            Jobs
            <i class="bi bi-chevron-down ms-auto"></i>
        </button>

        <div class="collapse side-sub<?= $jobsOpen ? ' show' : '' ?>" id="jobsMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/add-job.php">Add New Job</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php">All Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=draft">Draft Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=published">Published Jobs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?trash=1">Trash</a>
        </div>

        <button
            class="side-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#modulesMenu"
            aria-expanded="<?= $modulesOpen ? 'true' : 'false' ?>"
        >
            <i class="bi bi-collection"></i>
            Job Modules
            <i class="bi bi-chevron-down ms-auto"></i>
        </button>

        <div class="collapse side-sub<?= $modulesOpen ? ' show' : '' ?>" id="modulesMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/results/manage-results.php">Results</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/admit-cards/manage-admit-cards.php">Admit Cards</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/answer-keys/manage-answer-keys.php">Answer Keys</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/syllabus/manage-syllabus.php">Syllabus</a>
        </div>

        <button
            class="side-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#contentMenu"
            aria-expanded="<?= $contentOpen ? 'true' : 'false' ?>"
        >
            <i class="bi bi-folder2-open"></i>
            Other Content
            <i class="bi bi-chevron-down ms-auto"></i>
        </button>

        <div class="collapse side-sub<?= $contentOpen ? ' show' : '' ?>" id="contentMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/categories/manage-categories.php">Categories</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/breaking-news/manage-news.php">Breaking News</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/admissions/manage-admissions.php">Admissions</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/scholarships/manage-scholarships.php">Scholarships</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/schemes/manage-schemes.php">Government Schemes</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/important-links/manage-links.php">Important Links</a>
        </div>

        <div class="side-section-label">Homepage</div>

        <button
            class="side-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#homepageMenu"
            aria-expanded="<?= $homepageOpen ? 'true' : 'false' ?>"
        >
            <i class="bi bi-house-gear"></i>
            Homepage Manager
            <i class="bi bi-chevron-down ms-auto"></i>
        </button>

        <div class="collapse side-sub<?= $homepageOpen ? ' show' : '' ?>" id="homepageMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/homepage-order-drag.php">Priority Manager</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/homepage-order.php">Numeric Order</a>
        </div>

        <div class="side-section-label">Management</div>

        <button
            class="side-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#managementMenu"
            aria-expanded="<?= $managementOpen ? 'true' : 'false' ?>"
        >
            <i class="bi bi-tools"></i>
            Administration
            <i class="bi bi-chevron-down ms-auto"></i>
        </button>

        <div class="collapse side-sub<?= $managementOpen ? ' show' : '' ?>" id="managementMenu">
            <a class="side-link" href="<?= SITE_URL ?>/admin/media/manage-media.php">Image / PDF Manager</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/activity-logs.php">Activity Logs</a>
            <a class="side-link" href="<?= SITE_URL ?>/admin/revisions/job-revisions.php">Job Revisions</a>
        </div>

        <div class="side-section-label">Account</div>

        <a class="side-link text-warning" href="<?= SITE_URL ?>/admin/logout.php">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>
    </nav>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<main class="admin-main">
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button
                class="btn btn-outline-secondary mobile-sidebar-btn"
                type="button"
                id="sidebarToggle"
                aria-label="Open sidebar"
            >
                <i class="bi bi-list"></i>
            </button>

            <div class="admin-page-title">
                <?= htmlspecialchars($pageTitle ?? 'Admin Panel', ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>

        <div class="admin-user">
            <i class="bi bi-person-circle"></i>
            <span><?= htmlspecialchars($adminDisplayName ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </header>

    <div class="admin-content">
