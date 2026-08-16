<?php
include 'includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';
$q = trim((string) ($_GET['q'] ?? ''));
$seoTitle = $q !== ''
    ? 'Search results for ' . $q . ' | NaukariNotice'
    : 'Search Government Jobs | NaukariNotice';
$seoDescription = 'Search NaukariNotice for government jobs by title, department, qualification or location.';
$seoCanonical = rtrim(SITE_URL, '/') . '/search.php';
$seoRobots = 'noindex,follow';
include 'includes/header.php';
include 'includes/topbar.php';
include 'includes/navbar.php';

$searchTerm = "%" . $q . "%";

$stmt = $conn->prepare("
    SELECT id,title,slug,department,qualification,vacancies,last_date
    FROM jobs
    WHERE status='Active'
    AND publication_status='published'
    AND deleted_at IS NULL
    AND (
        title LIKE ?
        OR department LIKE ?
        OR qualification LIKE ?
        OR location LIKE ?
    )
    ORDER BY id DESC
");

$stmt->bind_param(
    "ssss",
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $searchTerm
);

$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container my-5">

    <h1 class="mb-4">Search Government Jobs</h1>

    <form method="GET" class="mb-4">

        <div class="input-group input-group-lg">

            <input
                type="text"
                name="q"
                class="form-control"
                placeholder="Search by job title, department, qualification..."
                value="<?php echo htmlspecialchars($q); ?>">

            <button class="btn btn-primary">
                Search
            </button>

        </div>

    </form>

    <?php if($q != "") { ?>

        <h5 class="mb-4">
            Search results for:
            <strong><?php echo htmlspecialchars($q); ?></strong>
        </h5>

    <?php } ?>

    <div class="row">

        <?php if($result && $result->num_rows > 0) { ?>

            <?php while($job = $result->fetch_assoc()) { ?>

                <div class="col-lg-4 mb-4">

                    <div class="card shadow-sm border-0 h-100">

                        <div class="card-body">

                            <h5>
                                <?php echo htmlspecialchars($job['title']); ?>
                            </h5>

                            <hr>

                            <?php if (!empty($job['department'])): ?>
                                <p><strong>Department:</strong> <?php echo htmlspecialchars($job['department']); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($job['qualification'])): ?>
                                <p><strong>Qualification:</strong> <?php echo htmlspecialchars($job['qualification']); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($job['vacancies'])): ?>
                                <p><strong>Vacancies:</strong> <?php echo htmlspecialchars($job['vacancies']); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($job['last_date']) && $job['last_date'] !== '0000-00-00'): ?>
                                <p><strong>Last Date:</strong> <?php echo date('d M Y', strtotime($job['last_date'])); ?></p>
                            <?php endif; ?>

                            <a href="<?php echo htmlspecialchars(jobPublicUrl($job, 'jobs'), ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-primary">
                                Read More
                            </a>

                        </div>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="col-12">

                <div class="alert alert-warning">
                    No jobs found.
                </div>

            </div>

        <?php } ?>

    </div>

</div>

<?php include 'includes/footer.php'; ?>
