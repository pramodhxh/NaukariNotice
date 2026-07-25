<?php
require_once '../../includes/auth.php';
require_once '../../includes/config.php';

$visibility = ($_GET['visibility'] ?? 'public') === 'private' ? 'private' : 'public';

if ($visibility === 'private') {
    header('Location: ' . rtrim(SITE_URL, '/') . '/admin/institution-mock-tests.php');
    exit;
}

header('Location: ' . rtrim(SITE_URL, '/') . '/admin/public-mock-tests-v2.php');
exit;
