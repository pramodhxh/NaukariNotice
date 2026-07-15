<?php
require_once __DIR__ . '/v31-functions.php';
if (isset($conn) && $conn instanceof mysqli) {
    nnTrackPageView($conn, $nnPageType ?? 'page', isset($nnRecordId) ? (int)$nnRecordId : null);
}
