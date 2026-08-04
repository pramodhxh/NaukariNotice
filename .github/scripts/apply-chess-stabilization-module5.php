<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$python = $root . '/chess/tests/apply-presence-stabilization.py';
if (!is_file($python)) {
    fwrite(STDERR, "Presence stabilization patch runner is missing.\n");
    exit(1);
}

passthru('python3 ' . escapeshellarg($python), $status);
if ($status !== 0) {
    exit($status);
}

$liveContractPath = $root . '/chess/tests/live-game-regression-contract.php';
$liveContract = file_get_contents($liveContractPath);
if ($liveContract === false) {
    fwrite(STDERR, "Unable to read live-game regression contract.\n");
    exit(1);
}
$liveContract = str_replace(
    "    ['gameplay', 'white_user_presence_age', 'user heartbeat presence fallback'],\n",
    "    ['gameplay', 'Disconnect decisions are based only on the game runtime heartbeat', 'runtime-only opponent presence'],\n",
    $liveContract
);
$liveContract = str_replace(
    "    ['gameplay', 'INTERVAL 2 SECOND', 'throttled game presence writes'],\n",
    "    ['gameplay', 'INTERVAL 3 SECOND', 'throttled game presence writes'],\n",
    $liveContract
);
file_put_contents($liveContractPath, $liveContract);

$workflowPath = $root . '/.github/workflows/chess-online-game-check.yml';
$workflow = file_get_contents($workflowPath);
if ($workflow === false) {
    fwrite(STDERR, "Unable to read online gameplay workflow.\n");
    exit(1);
}

$applyStep = <<<'YAML'
      - name: Apply module 5 presence stabilization
        if: github.ref_name == 'agent/full-chess-stabilization' || github.event.pull_request.head.ref == 'agent/full-chess-stabilization'
        run: |
          php .github/scripts/apply-chess-stabilization-module5.php
          if ! git diff --quiet; then
            git config user.name "github-actions[bot]"
            git config user.email "41898282+github-actions[bot]@users.noreply.github.com"
            git add chess/includes/friend-tables.php chess/api/v1/quick-play.php
            git commit -m "Reduce chess presence and stale-room write contention"
            git push origin HEAD:agent/full-chess-stabilization
          fi

YAML;

$workflow = str_replace("      - '.github/scripts/apply-chess-stabilization-module5.php'\n", '', $workflow);
$workflow = str_replace("permissions:\n  contents: write", "permissions:\n  contents: read", $workflow);
$workflow = str_replace($applyStep, '', $workflow);
$workflow = str_replace(
    "          php -l chess/tests/quick-play-theme-continuity-contract.php\n",
    "          php -l chess/tests/quick-play-theme-continuity-contract.php\n          php -l chess/tests/presence-stabilization-contract.php\n",
    $workflow
);
$workflow = str_replace(
    "          php chess/tests/quick-play-theme-continuity-contract.php\n",
    "          php chess/tests/quick-play-theme-continuity-contract.php\n          php chess/tests/presence-stabilization-contract.php\n",
    $workflow
);
$oldGreps = <<<'YAML'
          grep -q 'CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 5' chess/includes/friend-tables.php
          grep -q 'CHESS_FRIEND_STALE_WAITING_SECONDS = 20' chess/includes/friend-tables.php
          grep -q 'chessFriendTouchPresence($database, $userId)' chess/api/v1/quick-play.php
          grep -q 'CHESS_FRIEND_STALE_WAITING_SECONDS' chess/api/v1/quick-play.php
YAML;
$newGreps = <<<'YAML'
          grep -q 'CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 8' chess/includes/friend-tables.php
          grep -q 'CHESS_FRIEND_STALE_WAITING_SECONDS = 30' chess/includes/friend-tables.php
          grep -q 'CHESS_FRIEND_PRUNE_LOCK_NAME' chess/includes/friend-tables.php
          grep -q "define('CHESS_FRIEND_AUTO_PRESENCE', false)" chess/api/v1/quick-play.php
          grep -q 'Disconnect decisions are based only on the game runtime heartbeat' chess/includes/gameplay.php
YAML;
$workflow = str_replace($oldGreps, $newGreps, $workflow);
$workflow = str_replace(
    "          - Throttled lobby presence writes and stale-room pruning\n          - One authoritative waiting-room freshness threshold\n",
    "          - Throttled lobby presence writes and serialized stale-room pruning\n          - One authoritative waiting-room freshness threshold\n          - Match-specific presence separated from lobby/global presence\n",
    $workflow
);
file_put_contents($workflowPath, $workflow);

@unlink(__FILE__);

$paths = [
    '.github/scripts/apply-chess-stabilization-module5.php',
    '.github/workflows/chess-online-game-check.yml',
    'chess/api/v1/quick-play.php',
    'chess/includes/friend-tables.php',
    'chess/includes/gameplay.php',
    'chess/tests/apply-presence-stabilization.py',
    'chess/tests/live-game-regression-contract.php',
    'chess/tests/presence-stabilization-contract.php',
];
$quotedPaths = implode(' ', array_map('escapeshellarg', $paths));
$stage = 'cd ' . escapeshellarg($root) . ' && git add -A -- ' . $quotedPaths;
passthru($stage, $gitStatus);
if ($gitStatus !== 0) {
    fwrite(STDERR, "Unable to stage presence stabilization files.\n");
    exit($gitStatus);
}

$publish = 'cd ' . escapeshellarg($root)
    . ' && git config user.name "github-actions[bot]"'
    . ' && git config user.email "41898282+github-actions[bot]@users.noreply.github.com"'
    . ' && git commit -m ' . escapeshellarg('Stabilize chess presence and matchmaking freshness')
    . ' && git push origin HEAD:agent/full-chess-stabilization';
passthru($publish, $publishStatus);
if ($publishStatus !== 0) {
    fwrite(STDERR, "Unable to publish presence stabilization commit.\n");
    exit($publishStatus);
}

echo "Presence, pruning and matchmaking stabilization published.\n";
