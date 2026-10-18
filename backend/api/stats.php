<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
if($_SERVER['REQUEST_METHOD']==='GET'){
    requireAdmin(); $db=getDB();
    $rev=$db->query("SELECT COALESCE(SUM(total),0) AS t FROM orders WHERE status='delivered'")->fetch()['t'];
    $byStatus=$db->query("SELECT status,COUNT(*) AS count FROM orders GROUP BY status")->fetchAll();
    $perCat=$db->query("SELECT c.name AS category,COUNT(DISTINCT o.id) AS orders FROM order_items oi JOIN products p ON p.id=oi.product_id JOIN categories c ON c.id=p.category_id JOIN orders o ON o.id=oi.order_id GROUP BY c.id,c.name")->fetchAll();
    $totOrders=$db->query("SELECT COUNT(*) AS c FROM orders")->fetch()['c'];
    $totUsers=$db->query("SELECT COUNT(*) AS c FROM users WHERE role='client'")->fetch()['c'];
    $totDrivers=$db->query("SELECT COUNT(*) AS c FROM users WHERE role='driver'")->fetch()['c'];
    $avgRating=$db->query("SELECT ROUND(AVG(rating),1) AS avg FROM reviews")->fetch()['avg'];
    $topProducts=$db->query("SELECT p.name,SUM(oi.quantity) AS sold FROM order_items oi JOIN products p ON p.id=oi.product_id GROUP BY p.id,p.name ORDER BY sold DESC LIMIT 5")->fetchAll();
    $promoUsage=$db->query("SELECT code,used_count,max_uses FROM promo_codes ORDER BY used_count DESC")->fetchAll();
    respond(['revenue'=>floatval($rev),'total_orders'=>intval($totOrders),'total_users'=>intval($totUsers),'total_drivers'=>intval($totDrivers),'avg_rating'=>floatval($avgRating),'by_status'=>$byStatus,'per_category'=>$perCat,'top_products'=>$topProducts,'promo_usage'=>$promoUsage]);
}
respondError('Not allowed.',405);
