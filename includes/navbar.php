<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="top-banner">
    <img src="assets/images/top-banner.png" alt="NaukariNotice Banner">
</div>

<nav class="main-navbar">
    <div class="container">
        <div class="nav-inner">

            <a href="index.php" class="brand">
                <img src="assets/images/logo.png" class="navbar-logo" alt="NaukriNotice Logo">
                <span>NaukriNotice</span>
            </a>

            <div class="nav-menu">

                <a href="index.php" class="nav-box">Home</a>
                <a href="jobs.php" class="nav-box">Latest Jobs</a>
                <a href="results.php" class="nav-box">Results</a>
                <a href="admit-card.php" class="nav-box">Admit Card</a>
                <a href="answer-keys.php" class="nav-box">Answer Key</a>
                <a href="syllabus.php" class="nav-box">Syllabus</a>
                <a href="admissions.php" class="nav-box">Admissions</a>
                <a href="scholarships.php" class="nav-box">Scholarships</a>
                <a href="schemes.php" class="nav-box">Schemes</a>

                <?php if(isset($_SESSION['admin_id'])) { ?>
                    <a href="admin/dashboard.php" class="admin-box">Dashboard</a>
                <?php } else { ?>
                    <a href="admin/login.php" class="admin-box">
                        <i class="bi bi-person-lock"></i> Admin
                    </a>
                <?php } ?>

            </div>

        </div>
    </div>
</nav>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const currentPath = window.location.pathname.split("/").pop();

    document.querySelectorAll(".nav-box").forEach(function (link) {
        const linkPath = link.getAttribute("href").split("/").pop();

        if (linkPath === currentPath || (currentPath === "" && linkPath === "index.php")) {
            link.classList.add("active-nav");
        }
    });
});
</script>