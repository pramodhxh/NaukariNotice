<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';
    require_once dirname(__DIR__, 2) . '/includes/public-chat.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $player = chessResolvePlayer($chessDb, $config);

    if ($method === 'GET') {
        $afterId = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
        $afterId = $afterId === false || $afterId === null ? 0 : max(0, (int) $afterId);
        $beforeId = filter_input(INPUT_GET, 'before', FILTER_VALIDATE_INT);
        $beforeId = $beforeId === false || $beforeId === null ? 0 : max(0, (int) $beforeId);
        $messages = chessPublicChatList($chessDb, $afterId, $beforeId);

        chessApiSuccess([
            'messages' => $messages,
            'authenticated' => $player !== null,
            'canSend' => $player !== null,
            'csrfToken' => chessApiCsrfToken(),
            'serverTime' => gmdate(DATE_ATOM),
        ]);
    }

    if ($player === null) {
        chessApiError('authentication_required', 'Open a chess player session before sending a public chat message.', 401);
    }

    chessApiRequireCsrf();
    $payload = chessApiJsonBody();
    $message = chessPublicChatNormalizeMessage($payload['message'] ?? null);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($userId < 1) {
        chessApiError('authentication_required', 'Open a chess player session before sending a public chat message.', 401);
    }

    $created = chessPublicChatSend($chessDb, $userId, $message);
    chessApiSuccess([
        'message' => $created,
        'csrfToken' => chessApiCsrfToken(),
        'serverTime' => gmdate(DATE_ATOM),
    ], 201);
} catch (Throwable $error) {
    error_log('[NN Chess Public Chat][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('public_chat_unavailable', 'Public chat is temporarily unavailable.', 503);
}
