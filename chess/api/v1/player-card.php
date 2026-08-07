<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

function nnPlayerCardEnsureSocialSchema(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS chess_friend_requests (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,sender_id BIGINT UNSIGNED NOT NULL,recipient_id BIGINT UNSIGNED NOT NULL,status ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),responded_at DATETIME(3) NULL,PRIMARY KEY(id),UNIQUE KEY uq_chess_friend_request_pair(sender_id,recipient_id),KEY idx_chess_friend_recipient_status(recipient_id,status,created_at),CONSTRAINT fk_chess_friend_sender FOREIGN KEY(sender_id) REFERENCES chess_users(id) ON DELETE CASCADE,CONSTRAINT fk_chess_friend_recipient FOREIGN KEY(recipient_id) REFERENCES chess_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->query("CREATE TABLE IF NOT EXISTS chess_private_messages (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,sender_id BIGINT UNSIGNED NOT NULL,recipient_id BIGINT UNSIGNED NOT NULL,message VARCHAR(500) NOT NULL,created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),read_at DATETIME(3) NULL,deleted_by_sender_at DATETIME(3) NULL,deleted_by_recipient_at DATETIME(3) NULL,PRIMARY KEY(id),KEY idx_chess_pm_recipient_created(recipient_id,created_at,id),KEY idx_chess_pm_conversation_a(sender_id,recipient_id,created_at,id),KEY idx_chess_pm_conversation_b(recipient_id,sender_id,created_at,id),CONSTRAINT fk_chess_pm_sender FOREIGN KEY(sender_id) REFERENCES chess_users(id) ON DELETE CASCADE,CONSTRAINT fk_chess_pm_recipient FOREIGN KEY(recipient_id) REFERENCES chess_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function nnPlayerCardTier(int $rating): string
{
    return match (true) {
        $rating >= 2200 => 'Master',
        $rating >= 1900 => 'Expert',
        $rating >= 1600 => 'Advanced',
        $rating >= 1300 => 'Skilled',
        default => 'Rookie',
    };
}

function nnPlayerCardPublicId(mixed $value): string
{
    $id = strtolower(trim((string)$value));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id)) {
        chessApiError('invalid_player_id', 'The player identifier is invalid.', 422);
    }
    return $id;
}

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $viewer = chessResolvePlayer($chessDb, $config);
    $viewerId = (int)($_SESSION['chess_user_id'] ?? 0);
    if ($viewer === null || $viewerId < 1) {
        chessApiError('authentication_required', 'Please sign in to view player profiles.', 401);
    }

    nnPlayerCardEnsureSocialSchema($chessDb);

    if ($method === 'GET') {
        $publicId = nnPlayerCardPublicId($_GET['player'] ?? '');
        $stmt = $chessDb->prepare(
            'SELECT u.id,u.public_id,u.display_name,u.avatar_url,u.player_title,u.profile_status,u.country_code,u.birth_date,u.rating,u.games_played,u.games_won,u.games_drawn,u.games_lost,u.account_type,u.status,COALESCE(a.balance,0) AS coin_balance '
            . 'FROM chess_users u LEFT JOIN chess_coin_accounts a ON a.user_id=u.id WHERE u.public_id=? AND u.status=\'active\' LIMIT 1'
        );
        $stmt->bind_param('s', $publicId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) chessApiError('player_not_found', 'This player profile is unavailable.', 404);
        $targetId = (int)$row['id'];

        $relationship = 'none';
        if ($targetId === $viewerId) {
            $relationship = 'self';
        } else {
            $rel = $chessDb->prepare('SELECT sender_id,recipient_id,status FROM chess_friend_requests WHERE (sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?) ORDER BY id DESC LIMIT 1');
            $rel->bind_param('iiii', $viewerId,$targetId,$targetId,$viewerId);
            $rel->execute();
            $rr = $rel->get_result()->fetch_assoc();
            $rel->close();
            if ($rr) {
                if ($rr['status'] === 'accepted') $relationship = 'friends';
                elseif ($rr['status'] === 'pending' && (int)$rr['sender_id'] === $viewerId) $relationship = 'request_sent';
                elseif ($rr['status'] === 'pending') $relationship = 'request_received';
            }
        }

        $history = [];
        if (($_GET['history'] ?? '') === '1') {
            $hs = $chessDb->prepare(
                "SELECT g.public_id,g.result,g.termination,g.coin_stake,g.base_minutes,g.increment_seconds,COALESCE(g.ended_at,g.updated_at) AS played_at,"
                . "o.public_id AS opponent_id,o.display_name AS opponent_name,o.avatar_url AS opponent_avatar,"
                . "CASE WHEN g.result='draw' THEN 'draw' WHEN (g.white_user_id=? AND g.result='white_win') OR (g.black_user_id=? AND g.result='black_win') THEN 'win' ELSE 'loss' END AS outcome "
                . "FROM chess_games g INNER JOIN chess_users o ON o.id=IF(g.white_user_id=?,g.black_user_id,g.white_user_id) "
                . "WHERE (g.white_user_id=? OR g.black_user_id=?) AND g.status IN ('completed','abandoned') AND g.result<>'none' "
                . "ORDER BY COALESCE(g.ended_at,g.updated_at) DESC LIMIT 12"
            );
            $hs->bind_param('iiiii', $targetId,$targetId,$targetId,$targetId,$targetId);
            $hs->execute();
            foreach ($hs->get_result()->fetch_all(MYSQLI_ASSOC) as $h) {
                $history[] = [
                    'id'=>(string)$h['public_id'], 'outcome'=>(string)$h['outcome'], 'result'=>(string)$h['result'],
                    'termination'=>(string)($h['termination'] ?? ''), 'coinStake'=>(int)$h['coin_stake'],
                    'baseMinutes'=>(int)$h['base_minutes'], 'incrementSeconds'=>(int)$h['increment_seconds'],
                    'playedAt'=>(string)$h['played_at'], 'opponent'=>[
                        'id'=>(string)$h['opponent_id'], 'displayName'=>(string)$h['opponent_name'], 'avatarUrl'=>(string)($h['opponent_avatar'] ?? '')
                    ]
                ];
            }
            $hs->close();
        }

        chessApiSuccess([
            'player'=>[
                'id'=>(string)$row['public_id'], 'displayName'=>(string)$row['display_name'], 'avatarUrl'=>(string)($row['avatar_url'] ?? ''),
                'title'=>(string)($row['player_title'] ?? 'Rookie'), 'status'=>(string)($row['profile_status'] ?? ''),
                'countryCode'=>(string)($row['country_code'] ?? ''), 'birthDate'=>(string)($row['birth_date'] ?? ''),
                'rating'=>(int)$row['rating'], 'tier'=>nnPlayerCardTier((int)$row['rating']), 'coinBalance'=>(int)$row['coin_balance'],
                'gamesPlayed'=>(int)$row['games_played'], 'wins'=>(int)$row['games_won'], 'draws'=>(int)$row['games_drawn'], 'losses'=>(int)$row['games_lost']
            ],
            'relationship'=>$relationship,
            'history'=>$history,
            'csrfToken'=>chessApiCsrfToken(),
        ]);
    }

    if (($viewer['accountType'] ?? 'guest') === 'guest') {
        chessApiError('permanent_account_required', 'Connect Google or Facebook to use social actions.', 403);
    }
    chessApiRequireCsrf();
    $body = chessApiJsonBody();
    $publicId = nnPlayerCardPublicId($body['playerId'] ?? '');
    $stmt = $chessDb->prepare('SELECT id FROM chess_users WHERE public_id=? AND status=\'active\' LIMIT 1');
    $stmt->bind_param('s', $publicId); $stmt->execute(); $target = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$target) chessApiError('player_not_found', 'This player profile is unavailable.', 404);
    $targetId = (int)$target['id'];
    if ($targetId === $viewerId) chessApiError('invalid_target', 'This action is not available on your own profile.', 422);

    $action = strtolower(trim((string)($body['action'] ?? '')));
    if ($action === 'add_friend') {
        $reverse = $chessDb->prepare("SELECT id,status FROM chess_friend_requests WHERE sender_id=? AND recipient_id=? LIMIT 1");
        $reverse->bind_param('ii', $targetId,$viewerId); $reverse->execute(); $rev=$reverse->get_result()->fetch_assoc(); $reverse->close();
        if ($rev && $rev['status']==='pending') {
            $id=(int)$rev['id']; $u=$chessDb->prepare("UPDATE chess_friend_requests SET status='accepted',responded_at=UTC_TIMESTAMP(3) WHERE id=?"); $u->bind_param('i',$id); $u->execute(); $u->close();
            chessApiSuccess(['relationship'=>'friends','message'=>'Friend request accepted.']);
        }
        $ins=$chessDb->prepare("INSERT INTO chess_friend_requests(sender_id,recipient_id,status,created_at) VALUES(?,?,'pending',UTC_TIMESTAMP(3)) ON DUPLICATE KEY UPDATE status=IF(status='accepted','accepted','pending'),created_at=UTC_TIMESTAMP(3),responded_at=NULL");
        $ins->bind_param('ii',$viewerId,$targetId); $ins->execute(); $ins->close();
        chessApiSuccess(['relationship'=>'request_sent','message'=>'Friend request sent.']);
    }

    if ($action === 'send_pm') {
        $message = trim(preg_replace('/\s+/u',' ',(string)($body['message'] ?? '')) ?? '');
        $len = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
        if ($len < 1 || $len > 500) chessApiError('invalid_message','Private message must contain 1–500 characters.',422);
        $rate=$chessDb->prepare('SELECT COUNT(*) AS c FROM chess_private_messages WHERE sender_id=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 10 SECOND)');
        $rate->bind_param('i',$viewerId); $rate->execute(); $count=(int)($rate->get_result()->fetch_assoc()['c'] ?? 0); $rate->close();
        if ($count >= 5) chessApiError('message_rate_limited','You are sending messages too quickly.',429);
        $pm=$chessDb->prepare('INSERT INTO chess_private_messages(sender_id,recipient_id,message,created_at) VALUES(?,?,?,UTC_TIMESTAMP(3))');
        $pm->bind_param('iis',$viewerId,$targetId,$message); $pm->execute(); $pm->close();
        chessApiSuccess(['message'=>'Private message sent.']);
    }

    chessApiError('invalid_action','Choose a valid player action.',422);
} catch (Throwable $error) {
    error_log('[NN Chess Player Card][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('player_card_unavailable','Player profile service is temporarily unavailable.',503);
}
