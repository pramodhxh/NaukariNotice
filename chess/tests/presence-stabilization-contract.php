<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$friend = file_get_contents($root . '/includes/friend-tables.php');
$quick = file_get_contents($root . '/api/v1/quick-play.php');
$gameplay = file_get_contents($root . '/includes/gameplay.php');
$checks = [
    [$friend, "CHESS_FRIEND_STALE_WAITING_SECONDS = 120", 'shared freshness window'],
    [$friend, "CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 8", 'throttled lobby writes'],
    [$friend, "CHESS_FRIEND_PRUNE_INTERVAL_SECONDS = 30", 'reduced prune cadence'],
    [$friend, "GET_LOCK(?, 0)", 'non-blocking prune lock'],
    [$friend, "RELEASE_LOCK(?)", 'prune lock release'],
    [$friend, 'chessFriendWaitingRoomFreshCondition', 'authoritative waiting freshness predicate'],
    [$quick, "define('CHESS_FRIEND_AUTO_PRESENCE', false)", 'single Quick Play heartbeat owner'],
    [$quick, "chessFriendWaitingRoomFreshCondition('r', 'u')", 'matchmaking freshness alignment'],
    [$gameplay, "INTERVAL 3 SECOND", 'game heartbeat throttle'],
    [$gameplay, 'Disconnect decisions are based only on the game runtime heartbeat', 'game-specific disconnect source'],
];
foreach ($checks as [$source, $needle, $label]) {
    if (!str_contains((string) $source, $needle)) {
        fwrite(STDERR, "Presence stabilization contract failed: {$label}
");
        exit(1);
    }
}
if (str_contains($gameplay, "UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP()")) {
    fwrite(STDERR, "Presence stabilization contract failed: game sync still writes global lobby presence.
");
    exit(1);
}
if (str_contains($gameplay, '$presenceCandidates') || str_contains($gameplay, '$userPresence')) {
    fwrite(STDERR, "Presence stabilization contract failed: global presence still affects match disconnects.
");
    exit(1);
}
echo "Presence stabilization contract: PASS
";
