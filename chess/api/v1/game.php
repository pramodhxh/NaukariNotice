<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
header('Pragma: no-cache');
header('Expires: 0');
header('Vary: Cookie');

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';
    require_once dirname(__DIR__, 2) . '/includes/gameplay.php';
    require_once dirname(__DIR__, 2) . '/includes/game-terminal-guard.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($player === null || $userId < 1) {
        chessApiError('authentication_required', 'Please open NN Chess before playing an online match.', 401);
    }

    if ($method === 'GET') {
        $gameId = chessGameplayValidatePublicId($_GET['game'] ?? '');
        $game = chessGameplayLoadGame($chessDb, $gameId, $userId, false, true);
        if ($game === null) {
            chessApiError('game_not_found', 'This online match does not exist.', 404);
        }
        $isPlayer = chessGamePresenceIsPlayer($game, $userId);
        chessGameplayRepairTerminalState($chessDb, $gameId, $userId, !$isPlayer);
        chessApiSuccess(
            $isPlayer
                ? chessGameplayReadState($chessDb, $gameId, $userId)
                : chessGameplayReadSpectatorState($chessDb, $gameId, $userId)
        );
    }

    chessApiRequireCsrf();
    $payload = chessApiJsonBody();
    $gameId = chessGameplayValidatePublicId($payload['gameId'] ?? '');
    $action = strtolower(trim((string) ($payload['action'] ?? '')));
    $version = filter_var($payload['version'] ?? 0, FILTER_VALIDATE_INT);
    $version = $version === false || $version === null ? 0 : max(0, (int) $version);

    if ($action === 'sync') {
        $game = chessGameplayLoadGame($chessDb, $gameId, $userId, false, true);
        if ($game === null) {
            chessApiError('game_not_found', 'This online match does not exist.', 404);
        }
        $isPlayer = chessGamePresenceIsPlayer($game, $userId);
        chessGameplayRepairTerminalState($chessDb, $gameId, $userId, !$isPlayer);
        chessApiSuccess(
            $isPlayer
                ? chessGameplayReadState($chessDb, $gameId, $userId)
                : chessGameplayReadSpectatorState($chessDb, $gameId, $userId)
        );
    }

    if ($action === 'chat') {
        $game = chessGameplayLoadGame($chessDb, $gameId, $userId, false, true);
        if ($game === null) {
            chessApiError('game_not_found', 'This online match does not exist.', 404);
        }
        chessGameChatSend($chessDb, $game, $userId, $payload['message'] ?? '');
        chessApiSuccess(
            chessGamePresenceIsPlayer($game, $userId)
                ? chessGameplayReadState($chessDb, $gameId, $userId)
                : chessGameplayReadSpectatorState($chessDb, $gameId, $userId)
        );
    }

    if ($action === 'presence_leave') {
        $game = chessGameplayLoadGame($chessDb, $gameId, $userId, false, true);
        if ($game !== null && !chessGamePresenceIsPlayer($game, $userId)) {
            chessGamePresenceLeave($chessDb, (int) $game['id'], $userId);
        }
        chessApiSuccess(['left' => true]);
    }

    if ($action === 'move') {
        $from = strtolower(trim((string) ($payload['from'] ?? '')));
        $to = strtolower(trim((string) ($payload['to'] ?? '')));
        if (!preg_match('/\A[a-h][1-8]\z/', $from) || !preg_match('/\A[a-h][1-8]\z/', $to)) {
            chessApiError('invalid_move', 'Choose a valid starting and destination square.', 422);
        }
        $promotion = strtolower(trim((string) ($payload['promotion'] ?? '')));
        $promotion = $promotion === '' ? null : $promotion;
        if ($promotion !== null && !in_array($promotion, ['q','r','b','n'], true)) {
            chessApiError('invalid_promotion', 'Choose queen, rook, bishop or knight for promotion.', 422);
        }

        chessGameplayRejectKingCapture($chessDb, $gameId, $userId, $to);
        chessGameplaySubmitMove(
            $chessDb,
            $gameId,
            $userId,
            $from,
            $to,
            $promotion,
            $version
        );
        chessGameplayRepairTerminalState($chessDb, $gameId, $userId);
        chessApiSuccess(chessGameplayReadState($chessDb, $gameId, $userId));
    }

    if (in_array($action, [
        'resign',
        'offer_draw',
        'accept_draw',
        'decline_draw',
        'cancel_draw',
        'claim_disconnect',
        'forfeit',
    ], true)) {
        chessApiSuccess(chessGameplayAction($chessDb, $gameId, $userId, $action, $version));
    }

    chessApiError('invalid_game_action', 'Choose a valid online game action.', 422);
} catch (Throwable $error) {
    error_log('[NN Chess Game][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('game_service_unavailable', 'The online game service is temporarily unavailable.', 503);
}
