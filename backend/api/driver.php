<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB();

// Live location of the driver for ONE order (client of that order, its driver, or an admin)
if($method==='GET'&&!empty($_GET['order_id'])){
    $u=requireAuth();
    $oid=intval($_GET['order_id']);
    $o=$db->prepare('SELECT user_id,driver_id FROM orders WHERE id=?'); $o->execute([$oid]); $order=$o->fetch();
    if(!$order) respondError('Not found.',404);
    if($u['role']==='client' && $order['user_id']!=$u['id']) respondError('Not allowed.',403);
    if($u['role']==='driver' && $order['driver_id']!=$u['id']) respondError('Not allowed.',403);
    $s=$db->prepare('SELECT dl.lat,dl.lng,dl.updated_at,u.name AS driver_name FROM orders o JOIN driver_locations dl ON dl.driver_id=o.driver_id JOIN users u ON u.id=o.driver_id WHERE o.id=?');
    $s->execute([$oid]); $loc=$s->fetch(); respond($loc?:['lat'=>null,'lng'=>null]);
}
if($method==='GET'){ requireAdmin(); $s=$db->query('SELECT u.id,u.name,u.phone,u.available,dl.lat,dl.lng,dl.updated_at FROM users u LEFT JOIN driver_locations dl ON dl.driver_id=u.id WHERE u.role="driver"'); respond($s->fetchAll()); }
if($method==='PUT'){ $u=requireDriver(); $b=getBody(); $lat=floatval($b['lat']??0); $lng=floatval($b['lng']??0); if(!$lat||!$lng) respondError('lat and lng required.'); $db->prepare('INSERT INTO driver_locations (driver_id,lat,lng) VALUES(?,?,?) ON DUPLICATE KEY UPDATE lat=?,lng=?,updated_at=NOW()')->execute([$u['id'],$lat,$lng,$lat,$lng]); respond(['message'=>'Location updated.']); }
if($method==='POST'){ $u=requireDriver(); $b=getBody(); $db->prepare('UPDATE users SET available=? WHERE id=?')->execute([intval($b['available']??1),$u['id']]); respond(['message'=>'Updated.']); }
respondError('Not allowed.',405);
