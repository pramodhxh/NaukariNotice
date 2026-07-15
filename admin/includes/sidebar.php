<aside class="admin-sidebar" id="adminSidebar">
<div class="admin-brand"><i class="bi bi-shield-check me-2"></i>NaukriNotice CMS</div>
<nav class="py-2">
<a class="side-link" href="<?= SITE_URL ?>/admin/dashboard.php"><i class="bi bi-grid-1x2"></i>Dashboard</a>
<button class="side-toggle" data-bs-toggle="collapse" data-bs-target="#jobsMenu"><i class="bi bi-briefcase"></i>Jobs <i class="bi bi-chevron-down ms-auto"></i></button>
<div class="collapse show side-sub" id="jobsMenu">
<a class="side-link" href="<?= SITE_URL ?>/admin/jobs/add-job.php">Add New Job</a><a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php">All Jobs</a><a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=draft">Draft Jobs</a><a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=published">Published Jobs</a><a class="side-link" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?trash=1">Trash</a>
</div>
<button class="side-toggle" data-bs-toggle="collapse" data-bs-target="#modulesMenu"><i class="bi bi-collection"></i>Modules <i class="bi bi-chevron-down ms-auto"></i></button>
<div class="collapse side-sub" id="modulesMenu">
<a class="side-link" href="<?= SITE_URL ?>/admin/admit-cards/manage-admit-cards.php">Admit Cards</a><a class="side-link" href="<?= SITE_URL ?>/admin/results/manage-results.php">Results</a><a class="side-link" href="<?= SITE_URL ?>/admin/answer-keys/manage-answer-keys.php">Answer Keys</a><a class="side-link" href="<?= SITE_URL ?>/admin/syllabus/manage-syllabus.php">Syllabus</a><a class="side-link" href="<?= SITE_URL ?>/admin/admissions/manage-admissions.php">Admissions</a><a class="side-link" href="<?= SITE_URL ?>/admin/scholarships/manage-scholarships.php">Scholarships</a><a class="side-link" href="<?= SITE_URL ?>/admin/schemes/manage-schemes.php">Schemes</a>
</div>
<button class="side-toggle" data-bs-toggle="collapse" data-bs-target="#homepageOrderMenu">
    <i class="bi bi-sort-numeric-down"></i>
    Homepage Ordering
    <i class="bi bi-chevron-down ms-auto"></i>
</button>

<div class="collapse side-sub" id="homepageOrderMenu">

    <a class="side-link"
       href="<?= SITE_URL ?>/admin/homepage-order.php">
        Numeric Order
    </a>

    <a class="side-link"
       href="<?= SITE_URL ?>/admin/homepage-order-drag.php">
        Drag & Drop Order
    </a>

</div>
<a class="side-link" href="<?= SITE_URL ?>/admin/media/manage-media.php"><i class="bi bi-images"></i>Image / PDF Manager</a>
<a class="side-link" href="<?= SITE_URL ?>/admin/activity-logs.php"><i class="bi bi-clock-history"></i>Activity Logs</a>
<a class="side-link" href="<?= SITE_URL ?>/admin/categories/manage-categories.php"><i class="bi bi-tags"></i>Categories</a>
<a class="side-link" href="<?= SITE_URL ?>/admin/breaking-news/manage-news.php"><i class="bi bi-megaphone"></i>Breaking News</a>
<a class="side-link" href="<?= SITE_URL ?>/admin/important-links/manage-links.php"><i class="bi bi-link-45deg"></i>Important Links</a>
<a class="side-link text-warning" href="<?= SITE_URL ?>/admin/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
</nav></aside><main class="admin-main"><header class="admin-topbar"><button class="btn btn-outline-secondary mobile-sidebar-btn" id="sidebarToggle"><i class="bi bi-list"></i></button><div><strong><?= htmlspecialchars($pageTitle) ?></strong></div><div><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars(adminName()) ?></div></header><div class="admin-content">