<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';
require_once dirname(__DIR__, 2) . '/includes/game-presence.php';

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
    $id = strtolower(trim((string) $value));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id)) {
        chessApiError('invalid_player_id', 'The player identifier is invalid.', 422);
    }
    return $id;
}

function nnFriendRelationship(mysqli $db, int $viewerId, int $targetId): string
{
    if ($viewerId === $targetId) return 'self';
    $stmt = $db->prepare("SELECT requester_id,addressee_id,status FROM chess_friendships WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?) ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('iiii', $viewerId, $targetId, $targetId, $viewerId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) return 'none';
    if ((string)$row['status'] === 'accepted') return 'friends';
    if ((string)$row['status'] === 'pending') {
        return (int)$row['requester_id'] === $viewerId ? 'request_sent' : 'request_received';
    }
    return 'none';
}

function nnFindFriendship(mysqli $db, int $a, int $b, bool $forUpdate = false): ?array
{
    $sql = "SELECT * FROM chess_friendships WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?) ORDER BY id DESC LIMIT 1";
    if ($forUpdate) $sql .= ' FOR UPDATE';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('iiii', $a, $b, $b, $a);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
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
        chessApiError('authentication_required', 'Please open NN Chess to view player profiles.', 401);
    }

    if ($method === 'GET') {
        $publicId = nnPlayerCardPublicId($_GET['player'] ?? '');
        $stmt = $chessDb->prepare(
            "SELECT u.id,u.public_id,u.display_name,u.avatar_url,u.player_title,u.profile_status,u.country_code,u.birth_date,u.rating,u.games_played,u.games_won,u.games_drawn,u.games_lost,u.account_type,u.status,u.last_seen_at,COALESCE(a.balance,0) AS coin_balance "
            . "FROM chess_users u LEFT JOIN chess_coin_accounts a ON a.user_id=u.id WHERE u.public_id=? AND u.status='active' LIMIT 1"
        );
        $stmt->bind_param('s', $publicId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) chessApiError('player_not_found', 'This player profile is unavailable.', 404);
        $targetId = (int)$row['id'];
        $activeMatch = chessGamePresenceActiveMatch($chessDb, $targetId);
        $relationship = nnFriendRelationship($chessDb, $viewerId, $targetId);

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
                'gamesPlayed'=>(int)$row['games_played'], 'wins'=>(int)$row['games_won'], 'draws'=>(int)$row['games_drawn'], 'losses'=>(int)$row['games_lost'],
                'isOnline'=>!empty($row['last_seen_at']) && strtotime((string)$row['last_seen_at'] . ' UTC') >= time() - 120,
            ],
            'activeMatch'=>$activeMatch,
            'relationship'=>$relationship,
            'history'=>$history,
            'csrfToken'=>chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    $body = chessApiJsonBody();
    $publicId = nnPlayerCardPublicId($body['playerId'] ?? '');
    $stmt = $chessDb->prepare("SELECT id FROM chess_users WHERE public_id=? AND status='active' LIMIT 1");
    $stmt->bind_param('s', $publicId); $stmt->execute(); $target = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$target) chessApiError('player_not_found', 'This player profile is unavailable.', 404);
    $targetId = (int)$target['id'];
    if ($targetId === $viewerId) chessApiError('invalid_target', 'This action is not available on your own profile.', 422);

    $action = strtolower(trim((string)($body['action'] ?? '')));
    if (in_array($action, ['add_friend','accept_friend','reject_friend','remove_friend'], true)) {
        $chessDb->begin_transaction();
        try {
            $row = nnFindFriendship($chessDb, $viewerId, $targetId, true);
            if ($action === 'add_friend') {
                if ($row && (string)$row['status'] === 'accepted') {
                    $chessDb->commit();
                    chessApiSuccess(['relationship'=>'friends','message'=>'You are already friends.']);
                }
                if ($row && (string)$row['status'] === 'pending' && (int)$row['requester_id'] === $targetId) {
                    $id = (int)$row['id'];
                    $u = $chessDb->prepare("UPDATE chess_friendships SET status='accepted',responded_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=?");
                    $u->bind_param('i',$id); $u->execute(); $u->close();
                    $chessDb->commit();
                    chessApiSuccess(['relationship'=>'friends','message'=>'Friend request accepted.']);
                }
                if ($row) {
                    $id = (int)$row['id'];
                    $u = $chessDb->prepare("UPDATE chess_friendships SET requester_id=?,addressee_id=?,status='pending',responded_at=NULL,updated_at=UTC_TIMESTAMP() WHERE id=?");
                    $u->bind_param('iii',$viewerId,$targetId,$id); $u->execute(); $u->close();
                } else {
                    $ins = $chessDb->prepare("INSERT INTO chess_friendships(requester_id,addressee_id,status,created_at,updated_at) VALUES(?,?,'pending',UTC_TIMESTAMP(),UTC_TIMESTAMP())");
                    $ins->bind_param('ii',$viewerId,$targetId); $ins->execute(); $ins->close();
                }
                $chessDb->commit();
                chessApiSuccess(['relationship'=>'request_sent','message'=>'Friend request sent.']);
            }

            if ($action === 'accept_friend') {
                if (!$row || (string)$row['status'] !== 'pending' || (int)$row['addressee_id'] !== $viewerId) {
                    chessApiError('friend_request_not_found','No incoming friend request is waiting.',404);
                }
                $id=(int)$row['id'];
                $u=$chessDb->prepare("UPDATE chess_friendships SET status='accepted',responded_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=?");
                $u->bind_param('i',$id); $u->execute(); $u->close();
                $chessDb->commit();
                chessApiSuccess(['relationship'=>'friends','message'=>'Friend request accepted.']);
            }

            if ($action === 'reject_friend') {
                if ($row) {
                    $id=(int)$row['id'];
                    $d=$chessDb->prepare('DELETE FROM chess_friendships WHERE id=?');
                    $d->bind_param('i',$id); $d->execute(); $d->close();
                }
                $chessDb->commit();
                chessApiSuccess(['relationship'=>'none','message'=>'Friend request rejected.']);
            }

            if ($action === 'remove_friend') {
                if ($row) {
                    $id=(int)$row['id'];
                    $d=$chessDb->prepare('DELETE FROM chess_friendships WHERE id=?');
                    $d->bind_param('i',$id); $d->execute(); $d->close();
                }
                $chessDb->commit();
                chessApiSuccess(['relationship'=>'none','message'=>'Friend removed.']);
            }
        } catch (Throwable $error) {
            try { $chessDb->rollback(); } catch (Throwable) {}
            throw $error;
        }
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
