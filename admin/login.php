<?php
/*
 * Publicly known legacy login route is intentionally disabled.
 * Use the private administration login address instead.
 */
http_response_code(404);
header('X-Robots-Tag: noindex, nofollow, noarchive', true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Not Found</title>
</head>
<body>
    <h1>404 - Page Not Found</h1>
</body>
</html>
