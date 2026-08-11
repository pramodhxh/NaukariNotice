<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/api.php';
try{
 $config=chessApiLoadConfig(); chessApiStartSession($config); require dirname(__DIR__,2).'/includes/db.php'; require_once dirname(__DIR__,2).'/includes/auth.php'; require_once dirname(__DIR__,2).'/includes/friend-tables.php';
 chessApiRequireMethod('GET'); chessResolvePlayer($chessDb,$config); $lobby=chessFriendLobbyKey($_GET['lobby']??'');
 $s=$chessDb->prepare("SELECT g.public_id,g.base_minutes,g.coin_stake,g.started_at,w.display_name white_name,b.display_name black_name FROM chess_games g INNER JOIN chess_rooms r ON r.id=g.room_id INNER JOIN chess_users w ON w.id=g.white_user_id INNER JOIN chess_users b ON b.id=g.black_user_id WHERE r.lobby_key=? AND r.status='playing' AND r.allow_spectators=1 AND g.status='active' ORDER BY g.started_at DESC LIMIT 50");
 $s->bind_param('s',$lobby);$s->execute();$res=$s->get_result();$games=[];while($r=$res->fetch_assoc())$games[]=['id'=>(string)$r['public_id'],'white'=>(string)$r['white_name'],'black'=>(string)$r['black_name'],'baseMinutes'=>(int)$r['base_minutes'],'coinStake'=>(int)$r['coin_stake'],'startedAt'=>(string)$r['started_at']];$s->close();
 chessApiSuccess(['games'=>$games,'csrfToken'=>chessApiCsrfToken()]);
}catch(Throwable $e){error_log('[NN Chess Friend Live]['.chessApiRequestId().'] '.$e->getMessage());chessApiError('live_games_unavailable','Live matches are temporarily unavailable.',503);}