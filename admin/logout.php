<?php
require_once __DIR__ . '/../includes/admin-security.php';

adminDestroySession();

header('Location: ' . adminLoginUrl(['logout' => '1']));
exit;
