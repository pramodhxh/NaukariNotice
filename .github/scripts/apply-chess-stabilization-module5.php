<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$friendPath = $root . '/chess/includes/friend-tables.php';
$quickPath = $root . '/chess/api/v1/quick-play.php';

$friend = file_get_contents($friendPath);
$quick = file_get_contents($quickPath);
if ($friend === false || $quick === false) {
    fwrite(STDERR, "Unable to read chess presence files.\n");
    exit(1);
}

$replace = static function (string $source, string $from, string $to, string $label): string {
    if (str_contains($source, $to)) return $source;
    if (!str_contains($source, $from)) {
        fwrite(STDERR, "Patch marker missing: {$label}\n");
        exit(1);
    }
    return str_replace($from, $to, $source);
};

$friend = $replace(
    $friend,
    "const CHESS_FRIEND_PRESENCE_GRACE_SECONDS = 2;\nconst CHESS_FRIEND_STALE_WAITING_SECONDS = 8;",
    "const CHESS_FRIEND_PRESENCE_GRACE_SECONDS = 12;\nconst CHESS_FRIEND_STALE_WAITING_SECONDS = 20;\nconst CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 5;\nconst CHESS_FRIEND_PRUNE_INTERVAL_SECONDS = 5;",
    'presence constants'
);

$oldUserTouch = <<<'PHP'
$user = $database->prepare('UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() WHERE id = ?');
PHP;
$newUserTouch = <<<'PHP'
$user = $database->prepare(
        'UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() '
        . 'WHERE id = ? AND (last_seen_at IS NULL OR last_seen_at < UTC_TIMESTAMP() - INTERVAL '
        . CHESS_FRIEND_PRESENCE_WRITE_SECONDS . ' SECOND)'
    );
PHP;
$friend = $replace($friend, $oldUserTouch, $newUserTouch, 'throttled user presence');

$oldRoomTouch = <<<'PHP'
"UPDATE chess_rooms SET updated_at = UTC_TIMESTAMP() WHERE created_by = ? AND status = 'waiting'"
PHP;
$newRoomTouch = <<<'PHP'
"UPDATE chess_rooms SET updated_at = UTC_TIMESTAMP() WHERE created_by = ? AND status = 'waiting' "
        . "AND updated_at < UTC_TIMESTAMP() - INTERVAL " . CHESS_FRIEND_PRESENCE_WRITE_SECONDS . " SECOND"
PHP;
$friend = $replace($friend, $oldRoomTouch, $newRoomTouch, 'throttled room presence');

$oldPrune = <<<'PHP'
    chessFriendPruneOfflineWaitingRooms($chessDb);
PHP;
$newPrune = <<<'PHP'
    $lastPrune = (int) ($_SESSION['chess_friend_last_prune_at'] ?? 0);
    if ($lastPrune < time() - CHESS_FRIEND_PRUNE_INTERVAL_SECONDS) {
        chessFriendPruneOfflineWaitingRooms($chessDb);
        $_SESSION['chess_friend_last_prune_at'] = time();
    }
PHP;
$friend = $replace($friend, $oldPrune, $newPrune, 'prune throttle');

$oldHeartbeat = <<<'PHP'
function chessQuickPlayHeartbeat(mysqli $database, int $userId): void
{
    $room = $database->prepare(
        "UPDATE chess_rooms SET updated_at = UTC_TIMESTAMP() "
        . "WHERE created_by = ? AND status = 'waiting'"
    );
    $room->bind_param('i', $userId);
    $room->execute();
    $room->close();

    $user = $database->prepare('UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() WHERE id = ?');
    $user->bind_param('i', $userId);
    $user->execute();
    $user->close();
}
PHP;
$newHeartbeat = <<<'PHP'
function chessQuickPlayHeartbeat(mysqli $database, int $userId): void
{
    // Lobby presence has one throttled writer. Quick Play must not duplicate
    // the same user and waiting-room updates on every sub-second poll.
    chessFriendTouchPresence($database, $userId);
}
PHP;
$quick = $replace($quick, $oldHeartbeat, $newHeartbeat, 'shared Quick Play heartbeat');
$quick = $replace(
    $quick,
    ". 'AND r.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 SECOND) '",
    ". 'AND r.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . CHESS_FRIEND_STALE_WAITING_SECONDS . ' SECOND) '",
    'authoritative waiting-room freshness'
);

file_put_contents($friendPath, $friend);
file_put_contents($quickPath, $quick);
echo "Chess stabilization module 5 patch applied.\n";
