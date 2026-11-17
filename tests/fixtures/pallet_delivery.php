<?php
declare(strict_types=1);
require __DIR__.'/../../models/Order/OrderModel.php';
require __DIR__.'/../../models/Order/InTransitOrderItemModel.php';
require __DIR__.'/../../models/Order/InTransitOrderModel.php';
if (!defined('ROOT')) define('ROOT','');
if (!defined('APP_CURRENCY_SYMBOL')) define('APP_CURRENCY_SYMBOL','zł');
$mode=$argv[1] ?? 'normal';
$translations=json_decode(file_get_contents(__DIR__.'/../../public/resources/lang/page/pl/order.json'),true,512,JSON_THROW_ON_ERROR);
$errors=[];
$products=[
 ['line_key'=>'0','pallet_id'=>'123','id_material'=>11,'material_name'=>'Paid','supplier_sku'=>'42','pack_price_net'=>12,'pack_size_in_base_unit'=>8,'id_unit'=>5,'unit_name'=>'szt.','ordered_qty'=>3,'in_transit_qty'=>2],
 ['line_key'=>'1','pallet_id'=>'123','id_material'=>11,'material_name'=>'Gift','supplier_sku'=>'42','pack_price_net'=>0,'pack_size_in_base_unit'=>8,'id_unit'=>5,'unit_name'=>'szt.','ordered_qty'=>0,'in_transit_qty'=>1],
 ['line_key'=>'2','pallet_id'=>'456','id_material'=>12,'material_name'=>'Other pallet','supplier_sku'=>'43','pack_price_net'=>2,'pack_size_in_base_unit'=>4,'id_unit'=>5,'unit_name'=>'szt.','ordered_qty'=>3,'in_transit_qty'=>3],
 ['line_key'=>'3','pallet_id'=>null,'id_material'=>14,'material_name'=>'Unassigned','supplier_sku'=>'44','pack_price_net'=>5,'pack_size_in_base_unit'=>2,'id_unit'=>5,'unit_name'=>'szt.','ordered_qty'=>1,'in_transit_qty'=>1],
];
if ($mode==='legacy') foreach ($products as &$product) { unset($product['pallet_id'],$product['line_key']); } unset($product);
if ($mode==='hostile') $products[0]['pallet_id']='123"><img data-attack src=x onerror="window.__xss=1">';
$order=new App\User\Models\Material\InTransitOrderModel(['id'=>7,'supplier_name'=>'Supplier','status'=>'IN_TRANSIT','order_date'=>'2026-11-15','expected_date'=>'2026-11-16','approximate_value_net'=>35,'shipment_revision'=>$mode==='legacy'?0:3,'products'=>$products]);
echo '<!doctype html><html lang="pl"><head><meta charset="UTF-8"></head><body>';
include __DIR__.'/../../views/order/delivery.view.php';
echo '</body></html>';
