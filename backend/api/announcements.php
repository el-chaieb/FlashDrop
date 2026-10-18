<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB();
if($method==='GET'){ respond($db->query('SELECT * FROM announcements WHERE active=1 ORDER BY created_at DESC LIMIT 3')->fetchAll()); }
if($method==='POST'){ requireAdmin(); $b=getBody(); $msg=trim($b['message']??''); if(!$msg) respondError('Message required.'); $db->prepare('INSERT INTO announcements (message,color) VALUES(?,?)')->execute([$msg,trim($b['color']??'#E8620A')]); respond(['message'=>'Created.'],201); }
if($method==='DELETE'){ requireAdmin(); $id=intval($_GET['id']??0); $db->prepare('DELETE FROM announcements WHERE id=?')->execute([$id]); respond(['message'=>'Deleted.']); }
respondError('Not allowed.',405);
