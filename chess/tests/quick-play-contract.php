<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$api = file_get_contents($root . '/api/v1/quick-play.php');
$client = file_get_contents($root . '/assets/js/quick-play.js');
$friendTables = file_get_contents($root . '/includes/friend-tables.php');

if ($api === false || $client === false || $friendTables === false) {
    fwrite(STDERR, "Quick Play source files could not be loaded.\n");
    exit(1);
}

$apiRequirements = [
    "r.visibility = 'public'" => 'matches public tables only',
    'r.entry_coins <= ?' => 'requires an affordable table bet',
    'ORDER BY r.created_at ASC' => 'prioritizes the oldest compatible table',
    'INTERVAL 5 SECOND' => 'creates a five-second decision window',
    "status = 'waiting'" => 'creates or reuses a waiting table',
    'GET_LOCK' => 'serializes concurrent matchmaking',
    "action === 'reject'" => 'supports owner rejection',
];

$presenceRequirements = [
    'CHESS_FRIEND_PRESENCE_GRACE_SECONDS' => 'requires a recent player heartbeat',
    'TIMESTAMPDIFF(SECOND, last_seen_at, UTC_TIMESTAMP()) AS presence_age_seconds'
        => 'measures player presence immediately before game creation',
    'if (!$ownerIsLive || !$joinerIsLive)' => 'blocks the game when either player is offline',
    "SET status = 'closed', table_code = NULL, access_code_hash = NULL"
        => 'closes an offline table owner room',
    "SET j.status = 'failed'" => 'fails stale countdowns without creating a game',
];

$clientRequirements = [
    "request.role === 'owner'" => 'shows owner-specific reject behaviour',
    'No action means automatic acceptance.' => 'explains automatic acceptance',
    'Finding another compatible public table' => 'continues after rejection',
    "action: 'close_room'" => 'closes a Quick Play-created waiting table',
    'play-online.php?game=' => 'redirects both players to the created game',
];

foreach ($apiRequirements as $needle => $description) {
    if (!str_contains($api, $needle)) {
        fwrite(STDERR, "Missing API contract: {$description}.\n");
        exit(1);
    }
}

foreach ($presenceRequirements as $needle => $description) {
    if (!str_contains($friendTables, $needle)) {
        fwrite(STDERR, "Missing presence contract: {$description}.\n");
        exit(1);
    }
}

foreach ($clientRequirements as $needle => $description) {
    if (!str_contains($client, $needle)) {
        fwrite(STDERR, "Missing client contract: {$description}.\n");
        exit(1);
    }
}

$startAction = strpos($api, "if ($action === 'start')");
$cleanupCall = $startAction === false ? false : strpos(
    $api,
    'chessRoomUserHasOpenGame($chessDb, $userId)',
    $startAction
);
$startedLookup = $startAction === false ? false : strpos(
    $api,
    'chessQuickPlayStartedRequest($chessDb, $userId)',
    $startAction
);
if ($startAction === false || $cleanupCall === false || $startedLookup === false || $cleanupCall > $startedLookup) {
    fwrite(STDERR, "Stale Quick Play cleanup must run before returning a started match.\n");
    exit(1);
}

echo "Quick Play workflow contract passed.\n";
