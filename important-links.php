<?php
include 'includes/db.php';

$seoTitle = 'Important Government & Education Links | NaukariNotice';
$seoDescription = 'Access useful official government, recruitment, education and public-service websites from one directory.';
$seoCanonical = rtrim(SITE_URL, '/') . '/important-links.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Important Government & Education Links', 'url' => $seoCanonical],
];

include 'includes/header.php';
include 'includes/topbar.php';
include 'includes/navbar.php';

$result = $conn->query("
    SELECT *
    FROM important_links
    WHERE status=1
    ORDER BY title ASC
");
?>

<div class="container my-5">

    <h1 class="mb-4 text-center">Important Government and Education Links</h1>

    <div class="row">

        <?php if($result && $result->num_rows > 0){ ?>

            <?php while($row = $result->fetch_assoc()){ ?>

            <div class="col-lg-4 col-md-6 mb-4">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body text-center">

                        <h5 class="mb-3">
                            <?php echo htmlspecialchars($row['title']); ?>
                        </h5>

                        <p class="text-muted">
                            <?php echo htmlspecialchars($row['description']); ?>
                        </p>

                        <a href="<?php echo htmlspecialchars($row['link_url']); ?>"
                           target="_blank"
                           class="btn btn-primary">
                            Visit Website
                        </a>

                    </div>

                </div>

            </div>

            <?php } ?>

        <?php } else { ?>

            <div class="col-12">
                <div class="alert alert-warning">
                    No important links available.
                </div>
            </div>

        <?php } ?>

    </div>

</div>

<?php include 'includes/footer.php'; ?>
