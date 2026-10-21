<?php
declare(strict_types=1);
require_once __DIR__.'/PanelShopProductionFixture.php';

/** Synthetic DTOs solely for isolated transport/render/browser tests. */
function shopProductionWorkspaceFixture(): array
{
    $data=shopProductionFixture(); $name=$data['settings']['catalog']['products'][0]['name'];
    $date='2026-10-05'; $plan='9007199254740993'; $cycle='9007199254740994'; $receipt='9007199254740995';
    $actor=['type'=>'panel','identity_type'=>'auth_user','id_auth_user'=>3,'id_panel_employee'=>null];
    $common=['shop_id'=>7,'date'=>$date,'today'=>$date,'timezone'=>'Europe/Warsaw'];
    $data['date']=$date;
    $data['physical_return_sales']=['shop_id'=>7,'date'=>$date,'sales'=>[],'next_cursor'=>null];
    $data['readiness']=['shop_id'=>7,'state'=>'ACTIVE','revision'=>1,'activated_at'=>'2026-10-05T02:00:00Z','cutover_at'=>'2026-10-05T02:00:00Z','ledger_active'=>true,'ready'=>true,'blockers'=>[],'warnings'=>[]];
    $data['forecast']=$common+['as_of'=>'2026-10-05T06:00:00Z','settings_revision'=>2,'schema_version'=>1,
        'basis'=>['requested_dates'=>['2026-09-28'],'days'=>[['date'=>'2026-09-28','status'=>'observed','weight'=>'1.0000']],'completeness'=>'unverified','source_digest'=>'sha256:fixture'],
        'opening_stock'=>['kind'=>'actual','as_of'=>'2026-10-05T06:00:00Z','confirmed_for_date'=>$date],
        'lines'=>[['id_product'=>101,'name'=>$name,'id_category'=>10,'unit'=>'whole_product','sales_avg_4_weeks'=>'8.0000','spontaneous_quantity'=>'10.0000','ordered_quantity'=>'2.0000','safety_quantity'=>'1.0000','j7_adjustment'=>'0.0000',
            'hourly'=>[['start'=>$date.'T08:00:00+02:00','end'=>$date.'T09:00:00+02:00','spontaneous_quantity'=>'2.0000','ordered_quantity'=>'1.0000']],
            'cycles'=>[['cycle_key'=>'c1','spontaneous_quantity'=>'10.0000','safety_quantity'=>'1.0000','ordered_quantity'=>'2.0000','stock_credit'=>'1.0000','suggested_quantity'=>'12.0000','trays'=>2,'produced_quantity'=>'2.0000']],
            'j7'=>['available'=>false,'heuristic'=>true,'sold_quantity'=>null,'counter_sold_quantity'=>null,'pos_order_quantity'=>null,'webshop_order_quantity'=>null,'last_sale_hour'=>null,'waste_quantity'=>null,'estimated_lost_quantity'=>null,'increase_quantity'=>'0.0000','decrease_quantity'=>'0.0000']]],
        'orders'=>[['id_order'=>45,'pickup_at'=>$date.'T10:00:00+02:00','channel'=>'pos','preparation_status'=>'new','eligible'=>true,'lines'=>[['id_product'=>101,'quantity'=>'2.0000']]]],
        'prepare_tomorrow'=>['date'=>'2026-10-06','settings_revision'=>2,'lines'=>[],'warnings'=>[]],'excluded_products'=>[['id_product'=>102,'name'=>'Weighted test','reason'=>'weighted_unsupported','quantity'=>'1.0000']],
        'warnings'=>[['code'=>'SOURCE_COMPLETENESS_UNVERIFIED','id_product'=>null,'details'=>[]]]];
    $r=['id'=>$receipt,'id_plan'=>$plan,'id_cycle_line'=>$cycle,'original_id_cycle_line'=>$cycle,'id_product'=>101,'quantity'=>'2.0000','corrected_quantity'=>'2.0000','received_at'=>'2026-10-05T05:00:00Z','plan_revision'=>1,'actor'=>$actor,'id_product_movement'=>'9007199254740996','corrections'=>[],'assignment'=>null];
    $data['forecast']['plan_products']=array_map(static fn(array $product): array => [
        'id_product'=>$product['id_product'],'name'=>$product['name'],'id_category'=>$product['id_category'],
        'is_active'=>$product['is_active'],'supported'=>$product['supported'],'availability_periods'=>$product['availability_periods'],
    ],$data['settings']['catalog']['products']);
    $data['plans']=$common+['exists'=>true,'id'=>$plan,'revision'=>4,'day_revision'=>6,'day_status'=>'open','settings_revision'=>2,'resources_revision'=>3,
        'snapshot'=>['schema_version'=>1,'settings'=>$data['settings'],'forecast'=>$data['forecast'],'technology'=>$data['resources']['technology'],'resources'=>$data['resources'],'saved_at'=>'2026-10-05T03:00:00Z'],
        'current_basis_digest'=>'sha256:fixture','basis_changed'=>false,
        'cycles'=>[['id_cycle'=>'9007199254741000','key'=>'c1','name'=>'Morning','start_at'=>$date.'T06:00:00+02:00','end_at'=>'2026-10-06T00:00:00+02:00',
            'lines'=>[['id_cycle_line'=>$cycle,'id_line'=>'9007199254741001','id_product'=>101,'planned_quantity'=>'12.0000','produced_quantity'=>'2.0000','remaining_quantity'=>'10.0000']]]],
        'forecast'=>$data['forecast'],
        'lines'=>[['id_line'=>'9007199254741001','id_product'=>101,'name'=>$name,'id_category'=>10,'planned_quantity'=>'12.0000','produced_quantity'=>'2.0000','remaining_quantity'=>'10.0000']],
        'receipts'=>[$r],'unallocated_receipts'=>[],'excluded_products'=>[],'warnings'=>[],'updated_at'=>'2026-10-05T05:00:00Z','updated_by'=>$actor];
    $data['plans']['snapshot']['settings']['catalog']=['products'=>[],'categories'=>[],'sales_dayparts'=>[]];
    $data['plans']['snapshot']['resources']=['revision'=>3];
    unset($data['plans']['snapshot']['technology']);
    foreach ($data['plans']['snapshot']['forecast']['lines'] as &$line) unset($line['hourly']);
    unset($line);
    $data['tracking']=$common+['as_of'=>'2026-10-05T06:00:00Z','day_status'=>'open','day_revision'=>6,'plan_revision'=>4,'plan_basis_changed'=>false,
        'lines'=>[['id_product'=>101,'name'=>$name,'opening_quantity'=>'3.1250','received_quantity'=>'2.0000','sold_quantity'=>'1.0000','ordered_issued_quantity'=>'1.0000','waste_quantity'=>'1.0000','adjustment_quantity'=>'0.0000','current_stock'=>'2.1250','initialized'=>true,'last_movement_id'=>'9007199254740996','cycles'=>[],
            'hourly'=>[['start_at'=>$date.'T07:00:00+02:00','kind'=>'actual','stock_quantity'=>'2.1250','spontaneous_quantity'=>'1.0000','ordered_quantity'=>'1.0000','waste_quantity'=>'1.0000','received_quantity'=>'2.0000'],['start_at'=>$date.'T08:00:00+02:00','kind'=>'projected','stock_quantity'=>'12.1250','spontaneous_quantity'=>'0.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'0.0000','received_quantity'=>'10.0000']],
            'recook'=>['status'=>'unknown','needed_quantity'=>null,'suggested_quantity'=>null,'ready_by'=>null,'last_allowed_at'=>null,'reason'=>'SOURCE_COMPLETENESS_UNVERIFIED']]],'alerts'=>[],'warnings'=>[]];
    $data['closing']=$common+['id_closing'=>null,'day_status'=>'open','day_revision'=>6,'closing_revision'=>0,'reconciliation_required'=>false,'closed_at'=>null,'closed_by'=>null,
        'lines'=>[['id_product'=>101,'id_category'=>10,'name'=>$name,'opening_quantity'=>'3.1250','current_stock'=>'2.1250','calculated_remaining'=>'2.1250','initialized'=>true,'expected_last_movement_id'=>'9007199254740996','received_quantity'=>'2.0000','sold_quantity'=>'1.0000','ordered_issued_quantity'=>'1.0000','waste_already_recorded'=>'1.0000','allow_carryover'=>true,'counted_quantity'=>null,'keep_quantity'=>null,'new_waste_quantity'=>null,'last_sale_at'=>null,'lost_demand_estimate'=>null,'carryover_to'=>null,'later_count_boundary'=>null]],'warnings'=>[],
        'execution_gaps'=>[],'unallocated_receipts'=>[],'execution_exceptions'=>[]];
    $data['events']=['shop_id'=>7,'date'=>$date,'events'=>[['id'=>'9007199254741010','id_product'=>101,'source_type'=>'POS_WASTE','source_event_key'=>'fixture-event','occurred_at'=>null,'state'=>'RECONCILIATION_REQUIRED','quantity'=>'1.0000','unit_kind'=>'WHOLE_PRODUCT','id_product_movement'=>null,'reason'=>'damage','evidence'=>[],'resolution'=>null]],'next_cursor'=>null];
    $data['schedule']=['shop_id'=>7,'date'=>$date,'timezone'=>'Europe/Warsaw','exists'=>true,'persisted'=>true,'id'=>'9007199254741020','revision'=>2,'plan_revision'=>4,'resources_revision'=>3,'basis_changed'=>false,'feasible'=>true,
        'tasks'=>[['key'=>'task_1','id_cycle_line'=>$cycle,'id_product'=>101,'quantity'=>'12.0000','trays'=>2,'phase'=>'bake','resource_type'=>'oven','resource_key'=>'f1','start_at'=>$date.'T05:00:00+02:00','end_at'=>$date.'T05:30:00+02:00','ready_by'=>$date.'T06:00:00+02:00','delay_seconds'=>0,'id_batch_group'=>null,'members'=>[['id_cycle_line'=>$cycle,'id_product'=>101,'quantity'=>'12.0000','trays'=>2]],'scheduled'=>true]],
        'loads'=>[['resource_type'=>'oven','resource_key'=>'f1','occupied_seconds'=>1800,'available_seconds'=>72000,'utilization_pct'=>2.5]],'warnings'=>[],'snapshot'=>[]];
    return completeTrackingHoursFixture($data);
}

/**
 * Purpose-built tracking sample for the reference UI.
 *
 * Keep the base fixture small: it is shared by transport and error-path tests.
 * This variant supplies the three shelf-life classes, two production cycles and
 * both actual and projected hours required to test the tracking presentation.
 */
function shopProductionTrackingReferenceFixture(): array
{
    $data=shopProductionWorkspaceFixture();
    $date=$data['date'];
    $products=&$data['settings']['catalog']['products'];
    $products[0]['name']='Short-life reference';
    $products[0]['shelf_life_category']='SSL';
    $products[1]=array_replace($products[1],[
        'id_product'=>102,'name'=>'Medium-life reference','id_category'=>10,
        'is_active'=>true,'is_piece_based'=>true,'is_divisible'=>false,
        'supported'=>true,'preparation_configured'=>true,'shelf_life_category'=>'MSL',
    ]);
    $products[2]=array_replace($products[2],[
        'id_product'=>103,'name'=>'Long-life reference','id_category'=>11,
        'is_active'=>true,'is_piece_based'=>true,'is_divisible'=>false,
        'supported'=>true,'preparation_configured'=>true,'shelf_life_category'=>'LSL',
    ]);
    unset($products);

    $data['plans']['cycles']=[
        ['id_cycle'=>'9007199254741000','key'=>'morning','name'=>'Morning','start_at'=>$date.'T06:00:00+02:00','end_at'=>$date.'T10:30:00+02:00','lines'=>[
            ['id_cycle_line'=>'9007199254740994','id_line'=>'9007199254741001','id_product'=>101,'planned_quantity'=>'12.0000','produced_quantity'=>'2.0000','remaining_quantity'=>'10.0000'],
            ['id_cycle_line'=>'9007199254741002','id_line'=>'9007199254741003','id_product'=>102,'planned_quantity'=>'8.0000','produced_quantity'=>'0.0000','remaining_quantity'=>'8.0000'],
        ]],
        ['id_cycle'=>'9007199254741004','key'=>'afternoon','name'=>'Afternoon','start_at'=>$date.'T13:00:00+02:00','end_at'=>$date.'T16:30:00+02:00','lines'=>[
            ['id_cycle_line'=>'9007199254741005','id_line'=>'9007199254741006','id_product'=>103,'planned_quantity'=>'6.0000','produced_quantity'=>'6.0000','remaining_quantity'=>'0.0000'],
        ]],
    ];
    $data['plans']['lines']=[
        ['id_line'=>'9007199254741001','id_product'=>101,'name'=>'Short-life reference','id_category'=>10,'planned_quantity'=>'12.0000','produced_quantity'=>'2.0000','remaining_quantity'=>'10.0000'],
        ['id_line'=>'9007199254741003','id_product'=>102,'name'=>'Medium-life reference','id_category'=>10,'planned_quantity'=>'8.0000','produced_quantity'=>'0.0000','remaining_quantity'=>'8.0000'],
        ['id_line'=>'9007199254741006','id_product'=>103,'name'=>'Long-life reference','id_category'=>11,'planned_quantity'=>'6.0000','produced_quantity'=>'6.0000','remaining_quantity'=>'0.0000'],
    ];
    $data['tracking']['as_of']=$date.'T11:30:00Z';
    $data['tracking']['lines']=[
        ['id_product'=>101,'name'=>'Short-life reference','opening_quantity'=>'3.0000','received_quantity'=>'2.0000','sold_quantity'=>'8.0000','ordered_issued_quantity'=>'1.0000','waste_quantity'=>'1.0000','adjustment_quantity'=>'0.0000','current_stock'=>'-5.0000','initialized'=>true,'last_movement_id'=>'9007199254740996','cycles'=>[],
            'hourly'=>[
                ['start_at'=>$date.'T07:00:00+02:00','kind'=>'actual','stock_quantity'=>'2.0000','spontaneous_quantity'=>'1.0000','average_spontaneous_quantity'=>'1.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'0.0000','received_quantity'=>'0.0000'],
                ['start_at'=>$date.'T08:00:00+02:00','kind'=>'actual','stock_quantity'=>'-2.0000','spontaneous_quantity'=>'4.0000','average_spontaneous_quantity'=>'3.0000','ordered_quantity'=>'1.0000','waste_quantity'=>'0.0000','received_quantity'=>'0.0000'],
                ['start_at'=>$date.'T13:00:00+02:00','kind'=>'projected','stock_quantity'=>'-5.0000','spontaneous_quantity'=>'3.0000','average_spontaneous_quantity'=>'3.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'0.0000','received_quantity'=>'0.0000'],
            ],'recook'=>['status'=>'recook','needed_quantity'=>'5.0000','suggested_quantity'=>'6.0000','ready_by'=>$date.'T12:45:00Z','last_allowed_at'=>$date.'T15:00:00Z','reason'=>'CONSERVATIVE_BATCH_RESOURCE_PROPOSAL']],
        ['id_product'=>102,'name'=>'Medium-life reference','opening_quantity'=>'8.0000','received_quantity'=>'0.0000','sold_quantity'=>'2.0000','ordered_issued_quantity'=>'0.0000','waste_quantity'=>'0.0000','adjustment_quantity'=>'0.0000','current_stock'=>'6.0000','initialized'=>true,'last_movement_id'=>'9007199254741007','cycles'=>[],
            'hourly'=>[
                ['start_at'=>$date.'T07:00:00+02:00','kind'=>'actual','stock_quantity'=>'7.0000','spontaneous_quantity'=>'1.0000','average_spontaneous_quantity'=>'1.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'0.0000','received_quantity'=>'0.0000'],
                ['start_at'=>$date.'T13:00:00+02:00','kind'=>'projected','stock_quantity'=>'6.0000','spontaneous_quantity'=>'1.0000','average_spontaneous_quantity'=>'1.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'0.0000','received_quantity'=>'0.0000'],
            ],'recook'=>['status'=>'sufficient','needed_quantity'=>'0.0000','suggested_quantity'=>'0.0000','ready_by'=>null,'last_allowed_at'=>null,'reason'=>'SUFFICIENT_STOCK']],
        ['id_product'=>103,'name'=>'Long-life reference','opening_quantity'=>'1.0000','received_quantity'=>'6.0000','sold_quantity'=>'2.0000','ordered_issued_quantity'=>'0.0000','waste_quantity'=>'1.0000','adjustment_quantity'=>'0.0000','current_stock'=>'4.0000','initialized'=>true,'last_movement_id'=>'9007199254741008','cycles'=>[],
            'hourly'=>[
                ['start_at'=>$date.'T07:00:00+02:00','kind'=>'actual','stock_quantity'=>'5.0000','spontaneous_quantity'=>'2.0000','average_spontaneous_quantity'=>'2.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'0.0000','received_quantity'=>'6.0000'],
                ['start_at'=>$date.'T13:00:00+02:00','kind'=>'projected','stock_quantity'=>'4.0000','spontaneous_quantity'=>'1.0000','average_spontaneous_quantity'=>'1.0000','ordered_quantity'=>'0.0000','waste_quantity'=>'1.0000','received_quantity'=>'0.0000'],
            ],'recook'=>['status'=>'overproduction','needed_quantity'=>'0.0000','suggested_quantity'=>'0.0000','ready_by'=>null,'last_allowed_at'=>null,'reason'=>'PROJECTED_OVERPRODUCTION']],
    ];
    $data['tracking']['alerts']=[
        ['code'=>'RECOOK_RECOOK','id_product'=>101,'severity'=>'warning','details'=>['reason'=>'CONSERVATIVE_BATCH_RESOURCE_PROPOSAL']],
        ['code'=>'RECOOK_OVERPRODUCTION','id_product'=>103,'severity'=>'warning','details'=>['reason'=>'PROJECTED_OVERPRODUCTION']],
    ];
    return completeTrackingHoursFixture($data);
}

/** Complete the source DTO before exercising its compact transport. */
function completeTrackingHoursFixture(array $data): array
{
    foreach ($data['tracking']['lines'] as &$line) foreach ($line['hourly'] as &$hour) {
        $hour['end_at']??=(new DateTimeImmutable($hour['start_at']))->modify('+1 hour')->format(DATE_ATOM);
        if (!array_key_exists('average_spontaneous_quantity',$hour)) $hour['average_spontaneous_quantity']=null;
    }
    unset($hour,$line);
    return $data;
}
