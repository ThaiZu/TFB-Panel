<?php
$root=dirname(__DIR__,2);require $root.'/public/vendor/autoload.php';require $root.'/core/functions.php';chdir($root.'/public');
define('ROOT','/panel');define('SHARED_FILES_URL','/shared');define('APP_CURRENCY_SYMBOL','€');define('THEME_CONFIG_PATH','/tmp/no-theme-fixture');GlobalRegistry::set('lang_code','pl');GlobalRegistry::set('appMode','panel');
$route=['id'=>1,'id_shop'=>2,'version'=>1,'name'=>'Centrum','short_name'=>'CTR','active'=>1,'start_time'=>'08:00','weekdays'=>'1,2,3,4,5','vehicle'=>'Van','driver'=>'Jan','color'=>'#8d1d2c','site_ids'=>[1],'return_to_depot'=>1,'max_orders'=>null,'max_offices'=>10,'base_cost'=>'5.00','cost_per_km'=>'0.85','depot_address'=>'Rue de la Loi 1, Bruxelles','postcodes'=>'1000'];
$site=['id'=>1,'id_shop'=>2,'version'=>1,'name'=>'Biuro Centrum','address'=>'Rue Royale 10, Bruxelles','access_minutes'=>5,'id_client'=>2,'office_ids'=>[18],'latitude'=>50.847,'longitude'=>4.36,'postal_code'=>'1000','city'=>'Bruxelles','place_id'=>'','active'=>1];
$data=['date'=>'2026-09-16','csrf_token'=>'fixture-csrf','routes'=>[$route],'sites'=>[$site,array_replace($site,['id'=>2,'name'=>'Nowe miejsce','office_ids'=>[],'latitude'=>50.86,'longitude'=>4.4])],'offices'=>[['id'=>18,'name'=>'Biuro Centrum','delivery_site_id'=>1,'route_id'=>1,'office_site_id'=>8,'id_company_client'=>2]],'clients'=>[['id'=>2,'company_name'=>'Test B2B','name'=>'','surname'=>'']],'orders'=>[['id'=>17,'id_client'=>2,'pick_up_datetime'=>'2026-09-16 09:00:00']],'assignments'=>[],'depot_address'=>$route['depot_address'],'errorKey'=>null,'builderVersions'=>['js'=>'fixture','css'=>'fixture']];

$data['routes'][]=array_replace($route,['id'=>2,'name'=>'Trasa druga','short_name'=>'DR','site_ids'=>[2]]);
$data['sites'][]=array_replace($site,['id'=>3,'name'=>'Punkt do usunięcia','office_ids'=>[]]);
$data['orders']=[
 ['id'=>17,'id_client'=>3,'client_name'=>'Anna Testowa','client_phone'=>'123456789','client_email'=>'anna@example.test','company_name'=>'','comment'=>'Recepcja, parter','pick_up_datetime'=>'2026-09-16 09:00:00','id_order_status'=>1,'office_id'=>18,'office_name'=>'Biuro Centrum','office_candidates'=>[['id'=>18,'name'=>'Biuro Centrum','site_ids'=>[1],'reason'=>'order_context']],'eligible_site_ids'=>[1]],
 ['id'=>18,'id_client'=>4,'client_name'=>'Jan Testowy','client_phone'=>'987654321','client_email'=>'jan@example.test','company_name'=>'','comment'=>'','pick_up_datetime'=>'2026-09-16 10:00:00','id_order_status'=>1,'office_id'=>null,'office_name'=>null,'office_candidates'=>[],'eligible_site_ids'=>[2,3]]
];
$data['officeTranslations']=array_merge(loadTranslations('page','pl','page_components'),loadTranslations('page','pl','offices'));
$data['shop_id']=2;
ob_start();(new App\User\Controllers\Controller())->view('franchise_delivery/index',$data);$html=ob_get_clean();file_put_contents('/tmp/delivery-hub.html',$html);file_put_contents('/tmp/delivery-hub-data.json',json_encode($data));echo "Rendered ".strlen($html)." bytes\n";
