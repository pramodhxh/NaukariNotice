<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

function nnFriendsPublicId(mixed $value): string
{
    $id = strtolower(trim((string)$value));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id)) {
        chessApiError('invalid_player_id', 'The player identifier is invalid.', 422);
    }
    return $id;
}

function nnFriendsTargetId(mysqli $db, string $publicId): int
{
    $stmt = $db->prepare("SELECT id FROM chess_users WHERE public_id=? AND status='active' LIMIT 1");
    $stmt->bind_param('s', $publicId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) chessApiError('player_not_found','This player is unavailable.',404);
    return (int)$row['id'];
}

function nnFriendsRow(mysqli $db, int $a, int $b, bool $forUpdate=false): ?array
{
    $sql = "SELECT * FROM chess_friendships WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?) ORDER BY id DESC LIMIT 1";
    if ($forUpdate) $sql .= ' FOR UPDATE';
    $stmt=$db->prepare($sql);
    $stmt->bind_param('iiii',$a,$b,$b,$a);
    $stmt->execute();
    $row=$stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

try {
    $config=chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__,2).'/includes/db.php';
    require_once dirname(__DIR__,2).'/includes/auth.php';

    $method=chessApiRequireMethod('GET','POST');
    $player=chessResolvePlayer($chessDb,$config);
    $userId=(int)($_SESSION['chess_user_id'] ?? 0);
    if ($player===null || $userId<1) chessApiError('authentication_required','Please open NN Chess to use friends.',401);

    if ($method==='GET') {
        $friends=[];
        $stmt=$chessDb->prepare(
            "SELECT u.public_id,u.display_name,u.avatar_url,u.rating,u.player_title,u.last_seen_at,"
            . "CASE WHEN u.last_seen_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 2 MINUTE) THEN 1 ELSE 0 END AS is_online "
            . "FROM chess_friendships f INNER JOIN chess_users u ON u.id=CASE WHEN f.requester_id=? THEN f.addressee_id ELSE f.requester_id END "
            . "WHERE f.status='accepted' AND (f.requester_id=? OR f.addressee_id=?) AND u.status='active' "
            . "ORDER BY is_online DESC,u.display_name ASC LIMIT 300"
        );
        $stmt->bind_param('iii',$userId,$userId,$userId);
        $stmt->execute();
        foreach($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row){
            $friends[]=[
                'id'=>(string)$row['public_id'],'displayName'=>(string)$row['display_name'],
                'avatarUrl'=>(string)($row['avatar_url']??''),'rating'=>(int)$row['rating'],
                'title'=>(string)($row['player_title']??'Rookie'),'isOnline'=>(bool)$row['is_online'],
                'lastSeenAt'=>(string)($row['last_seen_at']??'')
            ];
        }
        $stmt->close();

        $incoming=[];
        $stmt=$chessDb->prepare(
            "SELECT u.public_id,u.display_name,u.avatar_url,u.rating,u.player_title,f.created_at "
            . "FROM chess_friendships f INNER JOIN chess_users u ON u.id=f.requester_id "
            . "WHERE f.addressee_id=? AND f.status='pending' AND u.status='active' ORDER BY f.created_at DESC LIMIT 100"
        );
        $stmt->bind_param('i',$userId);$stmt->execute();
        foreach($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row){
            $incoming[]=['id'=>(string)$row['public_id'],'displayName'=>(string)$row['display_name'],'avatarUrl'=>(string)($row['avatar_url']??''),'rating'=>(int)$row['rating'],'title'=>(string)($row['player_title']??'Rookie'),'createdAt'=>(string)$row['created_at']];
        }
        $stmt->close();

        $outgoing=[];
        $stmt=$chessDb->prepare(
            "SELECT u.public_id,u.display_name,u.avatar_url,u.rating,u.player_title,f.created_at "
            . "FROM chess_friendships f INNER JOIN chess_users u ON u.id=f.addressee_id "
            . "WHERE f.requester_id=? AND f.status='pending' AND u.status='active' ORDER BY f.created_at DESC LIMIT 100"
        );
        $stmt->bind_param('i',$userId);$stmt->execute();
        foreach($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row){
            $outgoing[]=['id'=>(string)$row['public_id'],'displayName'=>(string)$row['display_name'],'avatarUrl'=>(string)($row['avatar_url']??''),'rating'=>(int)$row['rating'],'title'=>(string)($row['player_title']??'Rookie'),'createdAt'=>(string)$row['created_at']];
        }
        $stmt->close();

        chessApiSuccess(['friends'=>$friends,'incoming'=>$incoming,'outgoing'=>$outgoing,'pendingCount'=>count($incoming),'csrfToken'=>chessApiCsrfToken()]);
    }

    chessApiRequireCsrf();
    $body=chessApiJsonBody();
    $action=strtolower(trim((string)($body['action']??'')));
    $targetPublicId=nnFriendsPublicId($body['playerId']??'');
    $targetId=nnFriendsTargetId($chessDb,$targetPublicId);
    if($targetId===$userId) chessApiError('invalid_target','You cannot use this action on yourself.',422);

    $chessDb->begin_transaction();
    try {
        $row=nnFriendsRow($chessDb,$userId,$targetId,true);
        if($action==='accept'){
            if(!$row || (string)$row['status']!=='pending' || (int)$row['addressee_id']!==$userId) chessApiError('request_not_found','No incoming friend request is waiting.',404);
            $id=(int)$row['id'];$stmt=$chessDb->prepare("UPDATE chess_friendships SET status='accepted',responded_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=?");$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();
            $chessDb->commit();chessApiSuccess(['relationship'=>'friends','message'=>'Friend request accepted.']);
        }
        if($action==='reject' || $action==='cancel' || $action==='remove'){
            if($row){$id=(int)$row['id'];$stmt=$chessDb->prepare('DELETE FROM chess_friendships WHERE id=?');$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();}
            $chessDb->commit();
            $message=$action==='remove'?'Friend removed.':($action==='cancel'?'Friend request cancelled.':'Friend request rejected.');
            chessApiSuccess(['relationship'=>'none','message'=>$message]);
        }
        if($action==='add'){
            if($row && (string)$row['status']==='accepted'){$chessDb->commit();chessApiSuccess(['relationship'=>'friends','message'=>'You are already friends.']);}
            if($row && (string)$row['status']==='pending' && (int)$row['requester_id']===$targetId){
                $id=(int)$row['id'];$stmt=$chessDb->prepare("UPDATE chess_friendships SET status='accepted',responded_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=?");$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();
                $chessDb->commit();chessApiSuccess(['relationship'=>'friends','message'=>'Friend request accepted.']);
            }
            if($row){$id=(int)$row['id'];$stmt=$chessDb->prepare("UPDATE chess_friendships SET requester_id=?,addressee_id=?,status='pending',responded_at=NULL,updated_at=UTC_TIMESTAMP() WHERE id=?");$stmt->bind_param('iii',$userId,$targetId,$id);$stmt->execute();$stmt->close();}
            else{$stmt=$chessDb->prepare("INSERT INTO chess_friendships(requester_id,addressee_id,status,created_at,updated_at) VALUES(?,?,'pending',UTC_TIMESTAMP(),UTC_TIMESTAMP())");$stmt->bind_param('ii',$userId,$targetId);$stmt->execute();$stmt->close();}
            $chessDb->commit();chessApiSuccess(['relationship'=>'request_sent','message'=>'Friend request sent.']);
        }
        chessApiError('invalid_action','Choose a valid friend action.',422);
    } catch(Throwable $error){try{$chessDb->rollback();}catch(Throwable){}throw $error;}
} catch(Throwable $error){
    error_log('[NN Chess Friends]['.chessApiRequestId().'] '.$error->getMessage());
    chessApiError('friends_unavailable','Friends service is temporarily unavailable.',503);
}
