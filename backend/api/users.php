<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB(); $me=requireAdmin();
if($method==='GET'){ respond($db->query('SELECT id,name,email,phone,address,role,points,available,created_at FROM users ORDER BY created_at DESC')->fetchAll()); }
if($method==='DELETE'){ $id=intval($_GET['id']??0); if(!$id) respondError('ID required.'); if($id===$me['id']) respondError('Cannot delete yourself.'); $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]); respond(['message'=>'Deleted.']); }
if($method==='PUT'){ $id=intval($_GET['id']??0); $b=getBody(); $role=trim($b['role']??''); if(!in_array($role,['client','admin','driver'])) respondError('Invalid role.'); $db->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$id]); respond(['message'=>'Updated.']); }
respondError('Not allowed.',405);
