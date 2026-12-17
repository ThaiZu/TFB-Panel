<?php
declare(strict_types=1);
require __DIR__.'/../models/Order/OrderModel.php';
require __DIR__.'/../models/Order/InTransitOrderItemModel.php';
require __DIR__.'/../models/Order/InTransitOrderModel.php';
require __DIR__.'/../models/Order/DeliveredOrderItemModel.php';
$order=new App\User\Models\Material\InTransitOrderModel(['id'=>7,'status'=>'IN_TRANSIT','shipment_revision'=>3,'expected_date'=>'2026-11-03','in_transit_expected_date'=>'2026-11-04','products'=>[
 ['line_key'=>'0','pallet_id'=>'123','supplier_sku'=>'42','pack_price_net'=>12,'pack_size_in_base_unit'=>8,'ordered_qty'=>3,'in_transit_qty'=>2],
 ['line_key'=>'1','pallet_id'=>'456','supplier_sku'=>'42','pack_price_net'=>0,'pack_size_in_base_unit'=>8,'ordered_qty'=>0,'in_transit_qty'=>1]]]);
$rows=$order->getProducts();
if($order->getExpectedDate()!=='2026-11-04' || $order->getShipmentRevision()!==3 || count($rows)!==2 || $rows[0]->getLineKey()!=='0' || $rows[0]->getPalletId()!=='123' || $rows[1]->getPalletId()!=='456' || $rows[1]->getLineKey()!=='1'
 || (float)$rows[1]->getPackPriceNet()!==0.0 || (float)$rows[0]->getPackSizeInBaseUnit()!==8.0) throw new RuntimeException('Version or paid/gift row identity lost');
$legacy=new App\User\Models\Material\InTransitOrderModel(['products'=>[['supplier_sku'=>'42']]]);
if($legacy->getShipmentRevision()!==0 || $legacy->getProducts()[0]->getLineKey()!==null || $legacy->getProducts()[0]->getPalletId()!==null) throw new RuntimeException('Legacy compatibility lost');
$received=new App\User\Models\Material\DeliveredOrderItemModel(['pallet_id'=>'123']);
$oldReceived=new App\User\Models\Material\DeliveredOrderItemModel([]);
if ($received->getPalletId()!=='123' || $oldReceived->getPalletId()!==null) throw new RuntimeException('Received pallet metadata lost');
$waiting=['status'=>'NEW','erp_progress'=>'PREPARING'];
foreach (['PREPARING','READY'] as $progress) {
    $row = new App\User\Models\Material\OrderModel(array_replace($waiting, ['erp_progress'=>$progress]));
    if ($row->getErpProgress()!==$progress) throw new RuntimeException('ERP progress lost');
}
foreach (['status'=>'IN_TRANSIT','supplier_fulfillment_status'=>'CANCELLED','erp_progress'=>'INVALID'] as $key=>$value) {
    $row = new App\User\Models\Material\OrderModel(array_replace($waiting, [$key=>$value]));
    if ($row->getErpProgress()!==null) throw new RuntimeException('Outdated or invalid ERP progress');
}
echo "PASS: Panel shipment version, paid/gift lines and legacy hydration\n";
