<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$python = $root . '/chess/tests/apply-presence-stabilization.py';
if (!is_file($python)) {
    echo "Presence stabilization already applied.\n";
    exit(0);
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

$paths = [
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
