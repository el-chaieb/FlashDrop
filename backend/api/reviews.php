<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB();
if($method==='GET'){
    if(!empty($_GET['order_id'])){
        $u=requireAuth(); $oid=intval($_GET['order_id']);
        $o=$db->prepare('SELECT user_id,driver_id FROM orders WHERE id=?'); $o->execute([$oid]); $order=$o->fetch();
        if(!$order) respondError('Not found.',404);
        if($u['role']==='client' && $order['user_id']!=$u['id']) respondError('Not allowed.',403);
        if($u['role']==='driver' && $order['driver_id']!=$u['id']) respondError('Not allowed.',403);
        $s=$db->prepare('SELECT r.*,u.name AS user_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.order_id=?'); $s->execute([$oid]); respond($s->fetch()?:null);
    }
    requireAdmin(); respond($db->query('SELECT r.*,u.name AS user_name FROM reviews r JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC')->fetchAll());
}
if($method==='POST'){
    $u=requireAuth(); $b=getBody();
    $oid=intval($b['order_id']??0); $rating=intval($b['rating']??0); $comment=trim($b['comment']??'');
    if(!$oid||$rating<1||$rating>5) respondError('order_id and rating 1-5 required.');
    $s=$db->prepare('SELECT status FROM orders WHERE id=? AND user_id=?'); $s->execute([$oid,$u['id']]); $o=$s->fetch();
    if(!$o) respondError('Order not found.',404);
    if($o['status']!=='delivered') respondError('Can only review delivered orders.');
    try{ $db->prepare('INSERT INTO reviews (user_id,order_id,rating,comment) VALUES(?,?,?,?)')->execute([$u['id'],$oid,$rating,$comment]); respond(['message'=>'Review submitted!'],201); }
    catch(Exception $e){ respondError('Already reviewed.',409); }
}
respondError('Not allowed.',405);
