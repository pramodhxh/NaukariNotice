<?php
session_start();

if (empty($_SESSION['admin_id']) && empty($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    exit('Administrator login required.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid job ID.');
}

/*
 * Do not duplicate the job layout here.
 * The public job-details.php template is the single rendering engine for
 * both published pages and authenticated draft previews.
 */
header('Location: ../../job-details.php?id=' . (int) $id . '&preview=1');
exit;
