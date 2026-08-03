#!/usr/bin/env python3
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]


def replace_once(path: Path, old: str, new: str, label: str) -> None:
    source = path.read_text(encoding='utf-8')
    if new in source:
        return
    count = source.count(old)
    if count != 1:
        raise SystemExit(f'{label}: expected one match, found {count}')
    path.write_text(source.replace(old, new, 1), encoding='utf-8')


db = ROOT / 'chess/includes/db.php'
replace_once(
    db,
    "$chessDb->set_charset('utf8mb4');",
    "$chessDb->set_charset('utf8mb4');\n// Keep all gameplay DATETIME comparisons deterministic across Hostinger and local environments.\n$chessDb->query(\"SET time_zone = '+00:00'\");",
    'database UTC session timezone',
)

gameplay = ROOT / 'chess/includes/gameplay.php'
replace_once(
    gameplay,
    'const CHESS_GAME_OPPONENT_ONLINE_SECONDS = 20;',
    'const CHESS_GAME_OPPONENT_ONLINE_SECONDS = 30;',
    'presence threshold',
)
replace_once(
    gameplay,
    ". 'TIMESTAMPDIFF(SECOND, rt.white_last_seen_at, UTC_TIMESTAMP(3)) AS white_presence_age, '\n        . 'TIMESTAMPDIFF(SECOND, rt.black_last_seen_at, UTC_TIMESTAMP(3)) AS black_presence_age, '\n        . 'UTC_TIMESTAMP(3) AS server_now, '",
    ". 'TIMESTAMPDIFF(SECOND, rt.white_last_seen_at, UTC_TIMESTAMP(3)) AS white_presence_age, '\n        . 'TIMESTAMPDIFF(SECOND, rt.black_last_seen_at, UTC_TIMESTAMP(3)) AS black_presence_age, '\n        . 'TIMESTAMPDIFF(SECOND, w.last_seen_at, UTC_TIMESTAMP(3)) AS white_user_presence_age, '\n        . 'TIMESTAMPDIFF(SECOND, b.last_seen_at, UTC_TIMESTAMP(3)) AS black_user_presence_age, '\n        . 'UTC_TIMESTAMP(3) AS server_now, '",
    'user presence fallback columns',
)
replace_once(
    gameplay,
    "    $opponentPresence = $viewerIsWhite ? $game['black_presence_age'] : $game['white_presence_age'];\n    if ($opponentPresence === null) {\n        $started = strtotime((string) ($game['started_at'] ?? '') . ' UTC');\n        $opponentPresence = $started === false ? 0 : max(0, time() - $started);\n    }\n    $opponentPresence = max(0, (int) $opponentPresence);",
    "    // Prefer the freshest of the match-specific heartbeat and the user's global\n    // heartbeat. Some Android WebViews report the page as hidden while it is visibly\n    // open; the global heartbeat keeps presence accurate during that transition.\n    $presenceCandidates = [];\n    $runtimePresence = $viewerIsWhite ? ($game['black_presence_age'] ?? null) : ($game['white_presence_age'] ?? null);\n    $userPresence = $viewerIsWhite ? ($game['black_user_presence_age'] ?? null) : ($game['white_user_presence_age'] ?? null);\n    foreach ([$runtimePresence, $userPresence] as $presenceAge) {\n        if ($presenceAge !== null && is_numeric($presenceAge)) {\n            $presenceCandidates[] = max(0, (int) $presenceAge);\n        }\n    }\n    if ($presenceCandidates === []) {\n        $started = strtotime((string) ($game['started_at'] ?? '') . ' UTC');\n        $presenceCandidates[] = $started === false ? 0 : max(0, time() - $started);\n    }\n    $opponentPresence = min($presenceCandidates);",
    'presence fallback calculation',
)

online_js = ROOT / 'chess/assets/js/online-game.js'
replace_once(
    online_js,
    "    function nextPollDelay(data = runtime.data) {\n        if (!data || data.status !== 'active') return 1200;\n        return data.turn === data.viewerColor ? 1600 : 650;\n    }",
    "    function nextPollDelay(data = runtime.data) {\n        // Android WebViews can incorrectly expose visibilityState='hidden' while the\n        // match is on screen. Keep a low-frequency heartbeat alive in that mode.\n        if (document.visibilityState === 'hidden') return 5000;\n        if (!data || data.status !== 'active') return 1200;\n        return data.turn === data.viewerColor ? 1600 : 650;\n    }",
    'hidden WebView polling delay',
)
replace_once(
    online_js,
    "    function schedulePoll(delay = nextPollDelay()) {\n        clearTimeout(runtime.pollTimer);\n        if (document.visibilityState !== 'visible') return;\n        runtime.pollTimer = setTimeout(fetchState, delay);\n    }",
    "    function schedulePoll(delay = nextPollDelay()) {\n        clearTimeout(runtime.pollTimer);\n        const safeDelay = document.visibilityState === 'hidden'\n            ? Math.max(5000, Number(delay || 0))\n            : Math.max(100, Number(delay || 0));\n        runtime.pollTimer = setTimeout(fetchState, safeDelay);\n    }",
    'hidden WebView scheduled heartbeat',
)
replace_once(
    online_js,
    "    async function fetchState(force = false) {\n        if ((!force && runtime.busy) || runtime.syncInFlight || document.visibilityState !== 'visible') return false;",
    "    async function fetchState(force = false) {\n        if ((!force && runtime.busy) || runtime.syncInFlight) return false;",
    'hidden WebView sync gate',
)
replace_once(
    online_js,
    "    document.addEventListener('visibilitychange', () => {\n        clearTimeout(runtime.pollTimer);\n        if (document.visibilityState === 'visible') {\n            fitBoard();\n            fetchState();\n        } else {\n            abortSyncRequest();\n        }\n    });",
    "    document.addEventListener('visibilitychange', () => {\n        clearTimeout(runtime.pollTimer);\n        if (document.visibilityState === 'visible') {\n            fitBoard();\n            fetchState(true);\n        } else {\n            // Do not abort presence completely: WebView shells may remain interactive\n            // while reporting hidden. Background timer throttling still limits traffic.\n            schedulePoll(5000);\n        }\n    });",
    'hidden WebView visibility handler',
)

page = ROOT / 'chess/play-online.php'
replace_once(
    page,
    '<script src="assets/js/online-game.js?v=20260804-3"></script>',
    '<script src="assets/js/online-game.js?v=20260804-4"></script>',
    'online game JavaScript cache version',
)

ui_test = ROOT / 'chess/tests/live-game-interaction-ui-test.js'
replace_once(
    ui_test,
    "Object.defineProperty(window.document, 'visibilityState', { value: 'visible', configurable: true });",
    "// Reproduce Android/WebView shells that report hidden even while the match is open.\nObject.defineProperty(window.document, 'visibilityState', { value: 'hidden', configurable: true });",
    'hidden WebView browser test setup',
)

contract = ROOT / 'chess/tests/live-game-regression-contract.php'
replace_once(
    contract,
    "    'page' => file_get_contents($root . '/play-online.php'),\n];",
    "    'page' => file_get_contents($root . '/play-online.php'),\n    'db' => file_get_contents($root . '/includes/db.php'),\n];",
    'contract database source',
)
replace_once(
    contract,
    "    ['gameplay', 'CHESS_GAME_OPPONENT_ONLINE_SECONDS = 20', 'stable online threshold'],",
    "    ['gameplay', 'CHESS_GAME_OPPONENT_ONLINE_SECONDS = 30', 'stable online threshold'],\n    ['gameplay', 'white_user_presence_age', 'user heartbeat presence fallback'],\n    ['js', \"document.visibilityState === 'hidden'\", 'hidden WebView heartbeat polling'],\n    ['js', 'schedulePoll(5000)', 'hidden WebView visibility recovery'],\n    ['db', \"SET time_zone = '+00:00'\", 'UTC database session'],",
    'presence regression contract checks',
)
replace_once(
    contract,
    "    ['page', 'online-game.js?v=20260804-3', 'JavaScript cache bump'],",
    "    ['page', 'online-game.js?v=20260804-4', 'JavaScript cache bump'],",
    'cache contract version',
)

print('Opponent heartbeat/WebView fix applied.')
