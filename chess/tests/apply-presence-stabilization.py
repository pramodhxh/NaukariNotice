from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]

def replace(path, old, new):
    file = ROOT / path
    text = file.read_text()
    if old not in text:
        raise SystemExit(f'missing replacement marker in {path}: {old[:80]!r}')
    file.write_text(text.replace(old, new, 1))

# Module 5/7: one waiting-room freshness window, lower write frequency, and serialized pruning.
replace('chess/includes/friend-tables.php',
"const CHESS_FRIEND_STALE_WAITING_SECONDS = 20;\nconst CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 5;\nconst CHESS_FRIEND_PRUNE_INTERVAL_SECONDS = 5;",
"const CHESS_FRIEND_STALE_WAITING_SECONDS = 30;\nconst CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 8;\nconst CHESS_FRIEND_PRUNE_INTERVAL_SECONDS = 30;\nconst CHESS_FRIEND_PRUNE_LOCK_NAME = 'nn_chess_waiting_room_prune';")

old_prune = '''function chessFriendPruneOfflineWaitingRooms(mysqli $database): void
{
    $staleSeconds = CHESS_FRIEND_STALE_WAITING_SECONDS;
    $condition = "r.status = 'waiting' AND (r.updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL "
        . $staleSeconds . " SECOND) OR u.last_seen_at IS NULL OR u.last_seen_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL "
        . $staleSeconds . ' SECOND))';

    $database->query(
        "UPDATE chess_room_join_requests j "
        . "INNER JOIN chess_rooms r ON r.id = j.room_id "
        . "INNER JOIN chess_users u ON u.id = r.created_by "
        . "SET j.status = 'failed', j.resolved_at = COALESCE(j.resolved_at, UTC_TIMESTAMP(3)) "
        . "WHERE j.status = 'countdown' AND " . $condition
    );
    $database->query(
        "UPDATE chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by "
        . "SET r.status = 'closed', r.table_code = NULL, r.access_code_hash = NULL, r.updated_at = UTC_TIMESTAMP() "
        . 'WHERE ' . $condition
    );
}'''
new_prune = '''function chessFriendWaitingRoomFreshCondition(string $roomAlias = 'r', string $userAlias = 'u'): string
{
    $staleSeconds = CHESS_FRIEND_STALE_WAITING_SECONDS;
    return $roomAlias . ".status = 'waiting' AND "
        . $roomAlias . '.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $staleSeconds . ' SECOND) AND '
        . $userAlias . '.last_seen_at IS NOT NULL AND '
        . $userAlias . '.last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $staleSeconds . ' SECOND)';
}

function chessFriendPruneOfflineWaitingRooms(mysqli $database): void
{
    $lockName = CHESS_FRIEND_PRUNE_LOCK_NAME;
    $lock = $database->prepare('SELECT GET_LOCK(?, 0) AS acquired');
    $lock->bind_param('s', $lockName);
    $lock->execute();
    $acquired = (int) ($lock->get_result()->fetch_assoc()['acquired'] ?? 0) === 1;
    $lock->close();
    if (!$acquired) {
        return;
    }

    try {
        $fresh = chessFriendWaitingRoomFreshCondition('r', 'u');
        $stale = "r.status = 'waiting' AND NOT (" . $fresh . ')';
        $database->query(
            "UPDATE chess_room_join_requests j "
            . "INNER JOIN chess_rooms r ON r.id = j.room_id "
            . "INNER JOIN chess_users u ON u.id = r.created_by "
            . "SET j.status = 'failed', j.resolved_at = COALESCE(j.resolved_at, UTC_TIMESTAMP(3)) "
            . "WHERE j.status = 'countdown' AND " . $stale
        );
        $database->query(
            "UPDATE chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by "
            . "SET r.status = 'closed', r.table_code = NULL, r.access_code_hash = NULL, r.updated_at = UTC_TIMESTAMP() "
            . 'WHERE ' . $stale
        );
    } finally {
        $release = $database->prepare('SELECT RELEASE_LOCK(?)');
        $release->bind_param('s', $lockName);
        $release->execute();
        $release->close();
    }
}'''
replace('chess/includes/friend-tables.php', old_prune, new_prune)

replace('chess/includes/friend-tables.php',
'''    if ($chessFriendPresenceUserId > 0) {
        chessFriendTouchPresence($chessDb, $chessFriendPresenceUserId);
    }''',
'''    if ($chessFriendPresenceUserId > 0
        && (!defined('CHESS_FRIEND_AUTO_PRESENCE') || CHESS_FRIEND_AUTO_PRESENCE === true)) {
        chessFriendTouchPresence($chessDb, $chessFriendPresenceUserId);
    }''')

# Quick Play owns its heartbeat explicitly, so suppress the include-time duplicate writer.
replace('chess/api/v1/quick-play.php',
"    require_once dirname(__DIR__, 2) . '/includes/rooms.php';\n    require_once dirname(__DIR__, 2) . '/includes/friend-tables.php';",
"    require_once dirname(__DIR__, 2) . '/includes/rooms.php';\n    define('CHESS_FRIEND_AUTO_PRESENCE', false);\n    require_once dirname(__DIR__, 2) . '/includes/friend-tables.php';")

replace('chess/api/v1/quick-play.php',
"                . 'AND r.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . CHESS_FRIEND_STALE_WAITING_SECONDS . ' SECOND) '\n",
"                . 'AND ' . chessFriendWaitingRoomFreshCondition('r', 'u') . ' '\n")

# Module 5/6: game heartbeat is match-specific. Global lobby presence must not decide disconnects.
replace('chess/includes/gameplay.php',
"        . 'OR ' . $column . ' < UTC_TIMESTAMP(3) - INTERVAL 2 SECOND)'\n",
"        . 'OR ' . $column . ' < UTC_TIMESTAMP(3) - INTERVAL 3 SECOND)'\n")

old_global_touch = '''    $statement = $database->prepare(
        'UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() '
        . 'WHERE id = ? AND (last_seen_at IS NULL OR last_seen_at < UTC_TIMESTAMP() - INTERVAL 10 SECOND)'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $statement->close();'''
replace('chess/includes/gameplay.php', old_global_touch,
'''    // Match synchronization writes only game-specific presence. Lobby/social
    // presence is maintained by lobby endpoints and must never keep a disconnected
    // match participant artificially online.''')

old_presence = '''    // Prefer the freshest of the match-specific heartbeat and the user's global
    // heartbeat. Some Android WebViews report the page as hidden while it is visibly
    // open; the global heartbeat keeps presence accurate during that transition.
    $presenceCandidates = [];
    $runtimePresence = $viewerIsWhite ? ($game['black_presence_age'] ?? null) : ($game['white_presence_age'] ?? null);
    $userPresence = $viewerIsWhite ? ($game['black_user_presence_age'] ?? null) : ($game['white_user_presence_age'] ?? null);
    foreach ([$runtimePresence, $userPresence] as $presenceAge) {
        if ($presenceAge !== null && is_numeric($presenceAge)) {
            $presenceCandidates[] = max(0, (int) $presenceAge);
        }
    }
    if ($presenceCandidates === []) {
        $started = strtotime((string) ($game['started_at'] ?? '') . ' UTC');
        $presenceCandidates[] = $started === false ? 0 : max(0, time() - $started);
    }
    $opponentPresence = min($presenceCandidates);'''
new_presence = '''    // Disconnect decisions are based only on the game runtime heartbeat. A player
    // browsing the lobby in another tab must not appear connected to this match.
    $runtimePresence = $viewerIsWhite ? ($game['black_presence_age'] ?? null) : ($game['white_presence_age'] ?? null);
    if ($runtimePresence !== null && is_numeric($runtimePresence)) {
        $opponentPresence = max(0, (int) $runtimePresence);
    } else {
        $started = strtotime((string) ($game['started_at'] ?? '') . ' UTC');
        $opponentPresence = $started === false ? 0 : max(0, time() - $started);
    }'''
replace('chess/includes/gameplay.php', old_presence, new_presence)

# Add a source-level contract that guards the architecture and SQL invariants.
contract = ROOT / 'chess/tests/presence-stabilization-contract.php'
contract.write_text('''<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$friend = file_get_contents($root . '/includes/friend-tables.php');
$quick = file_get_contents($root . '/api/v1/quick-play.php');
$gameplay = file_get_contents($root . '/includes/gameplay.php');
$checks = [
    [$friend, "CHESS_FRIEND_STALE_WAITING_SECONDS = 30", 'shared freshness window'],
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
        fwrite(STDERR, "Presence stabilization contract failed: {$label}\n");
        exit(1);
    }
}
if (str_contains($gameplay, "UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP()")) {
    fwrite(STDERR, "Presence stabilization contract failed: game sync still writes global lobby presence.\n");
    exit(1);
}
if (str_contains($gameplay, '$presenceCandidates') || str_contains($gameplay, '$userPresence')) {
    fwrite(STDERR, "Presence stabilization contract failed: global presence still affects match disconnects.\n");
    exit(1);
}
echo "Presence stabilization contract: PASS\n";
''')

# Self-clean. The existing workflow will commit the resulting production/test diff.
Path(__file__).unlink()
print('Presence stabilization patch applied.')
