<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method = $_SERVER['REQUEST_METHOD']; $db = getDB();

if ($method === 'GET') {
    $u = requireAuth(); $uid = $u['id']; $role = $u['role'];
    if (!empty($_GET['id'])) {
        $id = intval($_GET['id']);
        $s=$db->prepare('SELECT o.*,u.name AS client_name,u.phone AS client_phone,d.name AS driver_name,d.phone AS driver_phone FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users d ON d.id=o.driver_id WHERE o.id=?');
        $s->execute([$id]); $order=$s->fetch();
        if (!$order) respondError('Not found.',404);
        if ($role==='client' && $order['user_id']!=$uid) respondError('Not allowed.',403);
        if ($role==='driver' && $order['driver_id']!=$uid) respondError('Not allowed.',403);
        $s2=$db->prepare('SELECT oi.*,p.name AS product_name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
        $s2->execute([$id]); $order['items']=$s2->fetchAll();
        $s3=$db->prepare('SELECT * FROM reviews WHERE order_id=?'); $s3->execute([$id]); $order['review']=$s3->fetch()?:null;
        respond($order);
    }
    if ($role==='admin') {
        $s=$db->query('SELECT o.*,u.name AS client_name,d.name AS driver_name FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users d ON d.id=o.driver_id ORDER BY o.created_at DESC');
    } elseif ($role==='driver') {
        $s=$db->prepare('SELECT o.*,u.name AS client_name FROM orders o JOIN users u ON u.id=o.user_id WHERE o.driver_id=? ORDER BY o.created_at DESC');
        $s->execute([$uid]);
    } else {
        $s=$db->prepare('SELECT o.*,d.name AS driver_name FROM orders o LEFT JOIN users d ON d.id=o.driver_id WHERE o.user_id=? ORDER BY o.created_at DESC');
        $s->execute([$uid]);
    }
    respond($s->fetchAll());
}

if ($method === 'POST') {
    $u = requireAuth(); $uid = $u['id']; $b = getBody();
    $items = $b['items'] ?? []; $addr = trim($b['delivery_address'] ?? ''); $note = trim($b['note'] ?? ''); $promoCode = strtoupper(trim($b['promo_code'] ?? ''));
    if (!$addr) respondError('Delivery address required.');
    if (empty($items) || !is_array($items)) respondError('Cart is empty.');
    $total = 0; $validated = [];
    foreach ($items as $item) {
        $pid=intval($item['product_id']??0); $qty=intval($item['quantity']??0);
        if(!$pid||$qty<1) respondError('Invalid item.');
        $s=$db->prepare('SELECT id,name,price,available,stock FROM products WHERE id=?'); $s->execute([$pid]); $prod=$s->fetch();
        if(!$prod) respondError("Product #$pid not found.");
        if(!$prod['available']) respondError($prod['name'].' is unavailable.');
        if($prod['stock']<$qty) respondError('Not enough stock for '.$prod['name'].'.');
        $total += $prod['price']*$qty;
        $validated[] = ['product_id'=>$pid,'quantity'=>$qty,'unit_price'=>$prod['price'],'name'=>$prod['name']];
    }
    $discount=0; $promoId=null;
    if ($promoCode) {
        $ps=$db->prepare('SELECT * FROM promo_codes WHERE code=? AND active=1 AND used_count<max_uses'); $ps->execute([$promoCode]); $promo=$ps->fetch();
        if(!$promo) respondError('Invalid promo code.');
        if($total<$promo['min_order']) respondError('Minimum order $'.number_format($promo['min_order'],2).' required.');
        $discount=$promo['discount_type']==='percent'?round($total*$promo['discount_value']/100,2):min($promo['discount_value'],$total);
        $promoId=$promo['id'];
    }
    $finalTotal=$total-$discount; $eta=rand(20,45);
    $db->beginTransaction();
    try {
        $db->prepare('INSERT INTO orders (user_id,total,discount,delivery_address,note,eta_minutes) VALUES(?,?,?,?,?,?)')->execute([$uid,$finalTotal,$discount,$addr,$note,$eta]);
        $orderId=$db->lastInsertId();
        $si=$db->prepare('INSERT INTO order_items (order_id,product_id,quantity,unit_price) VALUES(?,?,?,?)');
        // Only decrease stock if enough is left (prevents two simultaneous orders making stock negative)
        $ss=$db->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
        foreach($validated as $v){
            $si->execute([$orderId,$v['product_id'],$v['quantity'],$v['unit_price']]);
            $ss->execute([$v['quantity'],$v['product_id'],$v['quantity']]);
            if($ss->rowCount()===0) throw new Exception('Not enough stock for '.$v['name'].'.');
        }
        if($promoId) $db->prepare('UPDATE promo_codes SET used_count=used_count+1 WHERE id=?')->execute([$promoId]);
        $pts=floor($finalTotal); $db->prepare('UPDATE users SET points=points+? WHERE id=?')->execute([$pts,$uid]);
        $admins=$db->query("SELECT id FROM users WHERE role='admin'")->fetchAll();
        $ns=$db->prepare('INSERT INTO notifications (user_id,message,type) VALUES(?,?,?)');
        foreach($admins as $a) $ns->execute([$a['id'],"New order #$orderId placed!",'order']);
        $db->commit();
        respond(['message'=>'Order placed!','order_id'=>$orderId,'total'=>$finalTotal,'discount'=>$discount,'points_earned'=>$pts,'eta_minutes'=>$eta],201);
    } catch(Exception $e){
        $db->rollBack();
        $msg = strpos($e->getMessage(),'Not enough stock')===0 ? $e->getMessage() : 'Failed to place order. Try again.';
        respondError($msg, 500);
    }
}

if ($method === 'PUT') {
    $u=requireAuth(); $uid=$u['id']; $role=$u['role']; $id=intval($_GET['id']??0); $b=getBody();
    if(!$id) respondError('Order ID required.');
    $os=$db->prepare('SELECT * FROM orders WHERE id=?'); $os->execute([$id]); $order=$os->fetch();
    if(!$order) respondError('Not found.',404);

    // Admin: assign a driver
    if (!empty($b['driver_id'])) {
        if($role!=='admin') respondError('Forbidden.',403);
        if(in_array($order['status'],['delivered','cancelled'])) respondError('This order is already closed.');
        $did=intval($b['driver_id']);
        $ds=$db->prepare("SELECT id FROM users WHERE id=? AND role='driver'"); $ds->execute([$did]);
        if(!$ds->fetch()) respondError('Driver not found.',404);
        $db->prepare('UPDATE orders SET driver_id=?,status="confirmed" WHERE id=?')->execute([$did,$id]);
        $db->prepare('INSERT INTO notifications (user_id,message,type) VALUES(?,?,?)')->execute([$did,"You are assigned to order #$id",'delivery']);
        respond(['message'=>'Driver assigned.']);
    }

    $status=trim($b['status']??'');
    if(!in_array($status,['pending','confirmed','preparing','on_the_way','delivered','cancelled'])) respondError('Invalid status.');
    if($order['status']==='cancelled') respondError('Cancelled orders cannot be changed.',403);

    if($role==='client'){
        if($order['user_id']!=$uid) respondError('Not allowed.',403);
        if($status!=='cancelled') respondError('You can only cancel.',403);
        if($order['status']!=='pending') respondError('Cannot cancel this order.',403);
    } elseif($role==='driver'){
        if($order['driver_id']!=$uid) respondError('This order is not assigned to you.',403);
        if(!in_array($status,['on_the_way','delivered'])) respondError('Drivers can only start or complete deliveries.',403);
    }
    // admin: any status

    if($order['status']===$status) respond(['message'=>'Status unchanged.']);

    $db->beginTransaction();
    try {
        $db->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status,$id]);
        if($status==='cancelled'){
            // Give the stock and the loyalty points back
            $it=$db->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?'); $it->execute([$id]);
            $rs=$db->prepare('UPDATE products SET stock=stock+? WHERE id=?');
            foreach($it->fetchAll() as $row) $rs->execute([$row['quantity'],$row['product_id']]);
            $db->prepare('UPDATE users SET points=GREATEST(points-?,0) WHERE id=?')->execute([floor($order['total']),$order['user_id']]);
        }
        if($status==='delivered'){
            $db->prepare('INSERT INTO notifications (user_id,message,type) VALUES(?,?,?)')->execute([$order['user_id'],"Your order #$id has been delivered!",'delivered']);
        }
        $db->commit();
    } catch(Exception $e){ $db->rollBack(); respondError('Could not update the order.',500); }
    respond(['message'=>'Status updated.']);
}
respondError('Not allowed.',405);
