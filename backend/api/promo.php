<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method=$_SERVER['REQUEST_METHOD']; $db=getDB();
if($method==='GET'){
    if(!empty($_GET['code'])){
        $total=floatval($_GET['total']??0);
        $s=$db->prepare('SELECT * FROM promo_codes WHERE code=? AND active=1 AND used_count<max_uses'); $s->execute([strtoupper(trim($_GET['code']))]); $promo=$s->fetch();
        if(!$promo) respondError('Invalid or expired promo code.');
        if($total<$promo['min_order']) respondError('Min order $'.number_format($promo['min_order'],2).' required.');
        $discount=$promo['discount_type']==='percent'?round($total*$promo['discount_value']/100,2):min($promo['discount_value'],$total);
        respond(['valid'=>true,'discount'=>$discount,'type'=>$promo['discount_type'],'value'=>$promo['discount_value']]);
    }
    requireAdmin(); respond($db->query('SELECT * FROM promo_codes ORDER BY created_at DESC')->fetchAll());
}
if($method==='POST'){ requireAdmin(); $b=getBody(); $code=strtoupper(trim($b['code']??'')); $val=floatval($b['discount_value']??0); if(!$code||$val<=0) respondError('Code and value required.'); try{ $db->prepare('INSERT INTO promo_codes (code,discount_type,discount_value,min_order,max_uses) VALUES(?,?,?,?,?)')->execute([$code,$b['discount_type']??'percent',$val,floatval($b['min_order']??0),intval($b['max_uses']??100)]); respond(['message'=>'Created.'],201); }catch(Exception $e){ respondError('Code already exists.',409); } }
if($method==='DELETE'){ requireAdmin(); $id=intval($_GET['id']??0); $db->prepare('DELETE FROM promo_codes WHERE id=?')->execute([$id]); respond(['message'=>'Deleted.']); }
respondError('Not allowed.',405);
