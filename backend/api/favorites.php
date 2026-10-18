<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB(); $u=requireAuth(); $uid=$u['id'];
if($method==='GET'){ $s=$db->prepare('SELECT p.*,c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id JOIN favorites f ON f.product_id=p.id WHERE f.user_id=? ORDER BY f.created_at DESC'); $s->execute([$uid]); respond($s->fetchAll()); }
if($method==='POST'){ $b=getBody(); $pid=intval($b['product_id']??0); if(!$pid) respondError('product_id required.'); try{ $db->prepare('INSERT INTO favorites (user_id,product_id) VALUES(?,?)')->execute([$uid,$pid]); respond(['message'=>'Added.'],201); }catch(Exception $e){ respondError('Already in favorites.',409); } }
if($method==='DELETE'){ $pid=intval($_GET['product_id']??0); if(!$pid) respondError('product_id required.'); $db->prepare('DELETE FROM favorites WHERE user_id=? AND product_id=?')->execute([$uid,$pid]); respond(['message'=>'Removed.']); }
respondError('Not allowed.',405);
