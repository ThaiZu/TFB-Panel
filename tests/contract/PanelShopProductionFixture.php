<?php
// Synthetic transport data only; never inserted into a database.
function shopProductionFixture(): array
{
    $name = '</script><img src=x onerror="window.spXss=1">';
    $settings = ['shop_id'=>7,'revision'=>2,'schema_version'=>1,'persisted'=>true,'timezone'=>'Europe/Warsaw','updated_at'=>null,'updated_by'=>null,
        'config'=>[
            'rules'=>['history_weeks'=>6,'j7_weight_pct'=>'40.0000','safety_pct'=>'10.0000','min_trays'=>0,'recook_threshold_pct'=>'25.0000','overproduction_threshold_pct'=>'150.0000','ready_advance_minutes'=>30,'include_pos_orders'=>true,'include_webshop_orders'=>true,'adjust_j7'=>true,'shortage_mode'=>'production'],
            'cycles'=>[['key'=>'c1','name'=>$name,'start'=>'06:00','end'=>'24:00','share_pct'=>'100.0000','id_sales_daypart'=>null]],
            'weekdays'=>array_map(fn($day)=>['weekday'=>$day,'cycle_count'=>1,'first_cycle_min_pct'=>'60.0000'],range(1,7)),
            'categories'=>[['id_category'=>10,'cycle_keys'=>['c1'],'shares'=>null,'prepare_previous_day'=>false,'allow_carryover'=>true]],
            'products'=>[['id_product'=>101,'required_weekdays'=>[1,2,3,4,5],'required_min'=>'3.2500','sell_until'=>null]],
            'history_days'=>[['date'=>'2026-09-28','status'=>'missing','reason'=>$name]]],
        'catalog'=>['products'=>[['id_product'=>101,'name'=>$name,'id_category'=>10,'is_active'=>true,'is_piece_based'=>true,'is_divisible'=>false,'production_planning_enabled'=>true,'is_personalization_addon'=>false,'shelf_life_category'=>'SSL','supported'=>true,'preparation_configured'=>true,'availability_periods'=>[['id'=>1,'name'=>'Current selection','description'=>'Current synthetic season','start_date'=>'2000-01-01','end_date'=>'2000-12-31','is_recurring'=>true,'is_active'=>true,'webshop_active'=>true],['id'=>9,'name'=>'Winter selection','description'=>'Future synthetic season','start_date'=>'2026-11-01','end_date'=>'2027-02-28','is_recurring'=>true,'is_active'=>true,'webshop_active'=>true]],'sales_avg_4_weeks'=>'12.5000','sales_year_ago'=>'20.0000'],['id_product'=>102,'name'=>'Synthetic weighted','id_category'=>10,'is_active'=>false,'is_piece_based'=>false,'is_divisible'=>true,'production_planning_enabled'=>true,'is_personalization_addon'=>false,'shelf_life_category'=>'MSL','supported'=>false,'preparation_configured'=>false,'availability_periods'=>[],'sales_avg_4_weeks'=>'0.0000','sales_year_ago'=>'0.0000'],['id_product'=>103,'name'=>'Synthetic eligible','id_category'=>11,'is_active'=>true,'is_piece_based'=>true,'is_divisible'=>false,'production_planning_enabled'=>true,'is_personalization_addon'=>false,'shelf_life_category'=>'LSL','supported'=>true,'preparation_configured'=>false,'availability_periods'=>[['id'=>4,'name'=>'Summer selection','description'=>'Inactive synthetic season','start_date'=>'2026-06-01','end_date'=>'2026-08-31','is_recurring'=>false,'is_active'=>false,'webshop_active'=>false]],'sales_avg_4_weeks'=>'2.0000','sales_year_ago'=>'0.0000']],'categories'=>[['id_category'=>10,'name'=>$name],['id_category'=>11,'name'=>'Synthetic second category']],'configured_categories'=>[['id_category'=>999,'name'=>'Synthetic retired category']],'sales_dayparts'=>[]],
        'warnings'=>[['code'=>'PRODUCTION_CYCLES_REQUIRE_CONFIGURATION','details'=>[]]]];
    $resources = ['shop_id'=>7,'revision'=>3,'schema_version'=>1,'persisted'=>true,'updated_at'=>null,'updated_by'=>null,
        'config'=>['ovens'=>[['key'=>'f1','name'=>$name,'capacity_trays'=>10,'heat_minutes'=>15,'change_minutes'=>5,'available_from'=>'04:00','available_until'=>'24:00']],
            'operators'=>[['key'=>'o1','name'=>'Synthetic operator','available_from'=>'04:00','available_until'=>'12:00']],
            'categories'=>[['id_category'=>10,'oven_keys'=>['f1'],'temperature_c'=>230,'bake_minutes'=>25,'pieces_per_tray'=>8,'steps'=>[['key'=>'prepare','name'=>$name,'phase'=>'before','duration_seconds'=>60,'duration_basis'=>'tray','operator_keys'=>['o1']]]]],
            'products'=>[['id_product'=>101,'oven_keys'=>['f1'],'temperature_c'=>null,'bake_minutes'=>null,'pieces_per_tray'=>null,'steps'=>null]]],
        'technology'=>['paths'=>[['id'=>1,'product_id'=>101]],'steps'=>[['id'=>1,'preparation_path_id'=>1,'sort_order'=>1,'description'=>$name,'duration_seconds'=>60,'batch_group_id'=>null,'batch_capacity'=>null,'uses_oven'=>true,'products_per_tray'=>8,'trays_per_oven'=>10]],'batch_groups'=>[]], 'warnings'=>[]];
    return ['settings'=>$settings,'resources'=>$resources];
}
