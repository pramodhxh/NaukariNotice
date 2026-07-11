<?php
include 'includes/db.php';
include 'includes/header.php';
?>

<div class="site-shell">

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $limit;

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM results");
$totalRow = $totalQuery->fetch_assoc();
$totalRecords = $totalRow['total'];
$totalPages = ceil($totalRecords / $limit);

$stmt = $conn->prepare("
    SELECT *
    FROM results
    ORDER BY id DESC
    LIMIT ? OFFSET ?
");

$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<section style="padding:30px 0;background:#f5f5f5;">
<div class="container">

<div style="
    background:#fff;
    border:2px solid #f2a100;
    border-radius:3px;
    overflow:hidden;
">

    <!-- Heading -->
    <div style="
        background:#a0003d;
        color:white;
        text-align:center;
        font-size:26px;
        font-weight:700;
        padding:10px;
    ">
        Latest Results
    </div>

    <!-- Result List -->
    <ul style="padding:20px 30px;margin:0;">

        <?php if($result && $result->num_rows > 0){ ?>

            <?php while($row = $result->fetch_assoc()){ ?>

                <li style="margin-bottom:18px;line-height:1.6;">

                    <a href="result-details.php?id=<?php echo $row['id']; ?>"
                       class="box-link"
                       data-link-id="<?php echo md5('result-details.php?id=' . $row['id'] . $row['title']); ?>">

                        <?php echo htmlspecialchars($row['title']); ?>

                    </a>

                    <br>

                    <small style="color:#555;">

                        <?php
                        if(isset($row['department']) && !empty($row['department'])){
                            echo htmlspecialchars($row['department']) . " | ";
                        }
                        ?>

                        Published:
                        <?php
                        echo (!empty($row['created_at']))
                            ? date("d M Y", strtotime($row['created_at']))
                            : "Not Available";
                        ?>

                    </small>

                </li>

            <?php } ?>

        <?php } else { ?>

            <li>No Results Available.</li>

        <?php } ?>

    </ul>

    <!-- Pagination -->
    <?php if($totalPages > 1){ ?>

    <div style="
        text-align:center;
        padding:15px;
        border-top:1px solid #ddd;
        background:#fafafa;
    ">

        <?php if($page > 1){ ?>
            <a href="?page=<?php echo $page - 1; ?>"
               style="
                    padding:8px 12px;
                    margin:3px;
                    background:#a0003d;
                    color:white;
                    text-decoration:none;
                    border-radius:3px;
               ">
                Prev
            </a>
        <?php } ?>

        <?php for($i = 1; $i <= $totalPages; $i++){ ?>

            <a href="?page=<?php echo $i; ?>"
               style="
                    padding:8px 12px;
                    margin:3px;
                    text-decoration:none;
                    border-radius:3px;
                    <?php echo ($i == $page)
                        ? 'background:#f2a100;color:#000;font-weight:bold;'
                        : 'background:#eee;color:#000;'; ?>
               ">
                <?php echo $i; ?>
            </a>

        <?php } ?>

        <?php if($page < $totalPages){ ?>
            <a href="?page=<?php echo $page + 1; ?>"
               style="
                    padding:8px 12px;
                    margin:3px;
                    background:#a0003d;
                    color:white;
                    text-decoration:none;
                    border-radius:3px;
               ">
                Next
            </a>
        <?php } ?>

    </div>

    <?php } ?>
	
<?php include 'includes/footer.php'; ?>

</div>

</div>
</section>

</div>
