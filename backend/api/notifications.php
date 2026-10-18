<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB(); $u=requireAuth(); $uid=$u['id'];
if($method==='GET'){
    $s=$db->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20'); $s->execute([$uid]);
    $notifs=$s->fetchAll();
    $uc=$db->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id=? AND is_read=0'); $uc->execute([$uid]);
    respond(['notifications'=>$notifs,'unread'=>intval($uc->fetch()['c'])]);
}
if($method==='PUT'){ $db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]); respond(['message'=>'Done.']); }
respondError('Not allowed.',405);
