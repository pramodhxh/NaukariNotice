<?php include 'includes/header.php'; ?>

<style>
    body{
        background:#eef2f7;
    }

    .site-wrapper{
        max-width:1180px;
        margin:0 auto;
        background:#ffffff;
        box-shadow:0 0 25px rgba(0,0,0,0.08);
        overflow:hidden;
    }

    .site-wrapper .container{
        max-width:100% !important;
    }

    @media(max-width:768px){
        .site-wrapper{
            max-width:100%;
            margin:0;
        }
    }
</style>

<div class="site-wrapper">

<?php include 'includes/visitor-counter.php'; ?>
<?php // include 'includes/topbar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'includes/breaking-news.php'; ?>
<?php include 'includes/hero.php'; ?>
<?php include 'includes/home-boxes.php'; ?>
<?php include 'includes/statistics.php'; ?>
<?php include 'includes/featured.php'; ?>
<?php include 'includes/latest-jobs.php'; ?>
<?php include 'includes/ads-banner.php'; ?>
<?php include 'includes/latest-results.php'; ?>
<?php include 'includes/latest-admit.php'; ?>
<?php include 'includes/qualification.php'; ?>
<?php include 'includes/states.php'; ?>
<?php include 'includes/newsletter.php'; ?>

<?php include 'includes/footer.php'; ?>