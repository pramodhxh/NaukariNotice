<?php

// Website Information
define('SITE_NAME', 'NaukriNotice');
define('SITE_URL', 'https://www.naukarinotice.in');

define('ADMIN_EMAIL', 'support@naukarinotice.in');

// Upload Folder
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('PDF_PATH', UPLOAD_PATH . 'pdf/');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Production error settings
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'database_username');
define('DB_PASS', 'database_password');
define('DB_NAME', 'database_name');
