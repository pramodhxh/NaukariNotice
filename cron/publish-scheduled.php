<?php
require_once __DIR__.'/../includes/db.php'; require_once __DIR__.'/../includes/v31-functions.php';
$count=nnPublishScheduled($conn); echo date('c')." published={$count}\n";
