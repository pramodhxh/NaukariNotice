<?php
require_once '../includes/auth.php';
header('Location: ' . rtrim(SITE_URL, '/') . '/admin/mock-tests/manage-tests.php?visibility=public');
exit;
