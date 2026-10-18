<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method = $_SERVER['REQUEST_METHOD']; $db = getDB();

if ($method === 'GET') {
    if (!empty($_GET['search'])) {
        $q='%'.trim($_GET['search']).'%';
        $s=$db->prepare('SELECT p.*,c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.available=1 AND (p.name LIKE ? OR p.description LIKE ?) ORDER BY p.name');
        $s->execute([$q,$q]); respond($s->fetchAll());
    }
    if (!empty($_GET['id'])) {
        $s=$db->prepare('SELECT p.*,c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?');
        $s->execute([intval($_GET['id'])]); $p=$s->fetch(); if(!$p) respondError('Not found.',404); respond($p);
    }
    if (!empty($_GET['category_id'])) {
        $s=$db->prepare('SELECT p.*,c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.category_id=? AND p.available=1 ORDER BY p.name');
        $s->execute([intval($_GET['category_id'])]); respond($s->fetchAll());
    }
    $s=$db->query('SELECT p.*,c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id ORDER BY c.id,p.name');
    respond($s->fetchAll());
}
if ($method === 'POST') {
    requireAdmin(); $b=getBody();
    $cid=intval($b['category_id']??0); $name=trim($b['name']??''); $price=floatval($b['price']??0); $stock=intval($b['stock']??100);
    if(!$cid||!$name||$price<=0) respondError('category_id, name and price required.');
    $db->prepare('INSERT INTO products (category_id,name,description,price,stock) VALUES(?,?,?,?,?)')->execute([$cid,$name,trim($b['description']??''),$price,$stock]);
    respond(['message'=>'Product created.','id'=>$db->lastInsertId()],201);
}
if ($method === 'PUT') {
    requireAdmin(); $id=intval($_GET['id']??0); $b=getBody(); if(!$id) respondError('ID required.');
    $fields=[]; $params=[];
    foreach(['name','description','price','available','category_id','stock'] as $f){
        if(array_key_exists($f,$b)){ $fields[]="$f=?"; $params[]=$b[$f]; }
    }
    if(!$fields) respondError('Nothing to update.');
    $params[]=$id; $db->prepare('UPDATE products SET '.implode(',',$fields).' WHERE id=?')->execute($params);
    respond(['message'=>'Updated.']);
}
if ($method === 'DELETE') {
    requireAdmin(); $id=intval($_GET['id']??0); if(!$id) respondError('ID required.');
    try {
        $db->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
    } catch(Exception $e){
        // Foreign key: the product already appears in past orders
        respondError('This product is part of existing orders. Hide it instead of deleting it.',409);
    }
    respond(['message'=>'Deleted.']);
}
respondError('Not allowed.', 405);
