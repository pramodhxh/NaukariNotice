<?php
include 'includes/db.php';

$seoTitle = 'Government Schemes 2026: Eligibility & Benefits | NaukariNotice';
$seoDescription = 'Discover current government schemes, eligibility criteria, benefits, deadlines and official application links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/schemes.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Government Schemes', 'url' => $seoCanonical],
];

include 'includes/header.php';
?>

<div class="site-shell">

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';

$result = $conn->query("
    SELECT *
    FROM schemes
    ORDER BY id DESC
");
?>

<section style="padding:30px 0;background:#f5f5f5;">
<div class="container" style="max-width:1300px;">

<div style="
    background:#fff;
    border:2px solid #f2a100;
    border-radius:3px;
    overflow:hidden;
">

    <!-- Heading -->
    <h1 style="
        background:#a0003d;
        color:white;
        text-align:center;
        font-size:26px;
        font-weight:700;
        padding:10px;
        margin:0;
    ">
        Latest Government Schemes
    </h1>

    <!-- Scheme List -->
    <ul style="
        padding:20px 30px;
        margin:0;
    ">

        <?php if($result && $result->num_rows > 0){ ?>

            <?php while($row = $result->fetch_assoc()){ ?>

                <li style="
                    margin-bottom:18px;
                    line-height:1.6;
                ">

                    <?php if(!empty($row['scheme_link'])) { ?>

                        <a href="<?php echo htmlspecialchars($row['scheme_link']); ?>"
                           target="_blank"
                           style="
                                color:#0000EE;
                                font-size:16px;
                                text-decoration:underline;
                           "
                           onmouseover="this.style.color='#cc0000';"
                           onmouseout="this.style.color='#0000EE';">

                            <?php echo htmlspecialchars($row['title']); ?>

                        </a>

                    <?php } else { ?>

                        <span style="font-size:16px;">
                            <?php echo htmlspecialchars($row['title']); ?>
                        </span>

                    <?php } ?>

                    <?php if(isset($row['department']) && !empty($row['department'])) { ?>
                        <br>
                        <small style="color:#555;">
                            <?php echo htmlspecialchars($row['department']); ?>
                        </small>
                    <?php } ?>

                </li>

            <?php } ?>

        <?php } else { ?>

            <li>No government schemes available.</li>

        <?php } ?>

    </ul>
<?php include 'includes/footer.php'; ?>
</div>

</div>
</section>


