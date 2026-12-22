<?php
declare(strict_types=1);
require __DIR__.'/../../models/Order/OrderModel.php';
require __DIR__.'/../../models/Order/InTransitOrderModel.php';
define('ROOT','');
define('APP_CURRENCY_SYMBOL','€');
$lang = $argv[1] ?? 'pl';
$translations = json_decode(file_get_contents(__DIR__."/../../public/resources/lang/page/$lang/order.json"), true, 512, JSON_THROW_ON_ERROR);
$pallets = $lines = [];
$statuses = ['PENDING', 'PENDING', 'RECEIVED', 'MISSING', 'MISSING_RESOLVED'];
foreach ($statuses as $key => $status) {
    $id = (string)(100 + $key);
    $pallets[] = ['pallet_id'=>$id,'status'=>$status,'received_at'=>$key < 2 ? null : '2026-12-19 10:30:00',
        'employee'=>'Anna Test','note'=>'Uwaga <img data-test-xss src=x>', 'can_recover'=>$status==='MISSING',
        'extras'=>$key === 2 ? [['name'=>'Mąka','quantity'=>3]] : []];
    $lines[] = ['key'=>(string)$key,'pallet_id'=>$id,'name'=> $key ? 'Bagietka z oliwkami i ziarnami słonecznika' : 'Chleb żytni',
        'sku'=>'SKU-'.$key,'quantity'=>2,'declared'=>2,'pack_size'=>12,'unit'=>'szt.','pack_price_net'=>'24.000000',
        'damaged'=>0,'mapped'=>true,'complaint_key'=>null];
}
$order = new App\User\Models\Material\InTransitOrderModel(['id'=>7,'supplier_name'=>'Piekarnia',
    'grouped'=>['delivery'=>['wdt_number'=>'WDT/23/2026','document_type'=>'WDT','order_keys'=>['ORDER-1','ORDER-2'],
        'pallets'=>$pallets,'status'=>'PARTIALLY_RECEIVED','received'=>1,'total'=>5],
        'lines'=>$lines,'shipment_revision'=>4,'can_receive'=>true]]);
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>"><head><meta charset="UTF-8"></head>
<body class="fb-ui fb-operations fb-material-orders">
<main class="page-content">
<?php include __DIR__.'/../../views/order/delivery.view.php'; ?>
</main>
</body></html>
