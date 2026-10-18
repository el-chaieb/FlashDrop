<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method = $_SERVER['REQUEST_METHOD']; $db = getDB();
if ($method === 'GET') { respond($db->query('SELECT * FROM categories ORDER BY id')->fetchAll()); }
if ($method === 'POST') { requireAdmin(); $b=getBody(); $n=trim($b['name']??''); if(!$n) respondError('Name required.'); $db->prepare('INSERT INTO categories (name,description) VALUES(?,?)')->execute([$n,trim($b['description']??'')]); respond(['message'=>'Created.'],201); }
if ($method === 'DELETE') { requireAdmin(); $id=intval($_GET['id']??0); if(!$id) respondError('ID required.'); $db->prepare('DELETE FROM categories WHERE id=?')->execute([$id]); respond(['message'=>'Deleted.']); }
respondError('Not allowed.', 405);
