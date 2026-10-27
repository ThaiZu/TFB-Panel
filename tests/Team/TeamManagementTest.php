<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../repositories/Employee/TeamManagementRepository.php';
require_once __DIR__.'/../../services/Employee/TeamResponsibilityMap.php';
require_once __DIR__.'/../../services/Employee/TeamManagementService.php';

use App\User\Core\ApiClient;
use App\User\Repositories\Employee\TeamManagementRepository;
use App\User\Services\Employee\TeamResponsibilityMap;
use App\User\Services\Employee\TeamManagementService;

$checks=0;
$check=static function(bool $ok,string $label) use (&$checks): void { ++$checks; if (!$ok) throw new RuntimeException($label); };
$throws=static function(callable $run,int $code) use ($check): void {
    try { $run(); throw new LogicException('Expected rejection'); }
    catch (RuntimeException $error) { $check($error->getCode()===$code,'Unexpected rejection '.$error->getMessage()); }
};
$stations=[['id'=>1,'name'=>'Wypiek','sector_id'=>7],['id'=>2,'name'=>'Ciasto','sector_id'=>7],['id'=>3,'name'=>'Kasa','sector_id'=>null],['id'=>4,'name'=>'Dekorowanie','sector_id'=>8]];
$employees=[
    ['id'=>10,'id_shop'=>1,'name'=>'Anna','surname'=>'Kowalska','workstations'=>[['id'=>1],['id'=>2],['id'=>1]],'password'=>'secret','refresh_token'=>'private'],
    ['id'=>11,'id_shop'=>1,'name'=>'Inactive','soft_delete'=>1,'workstations'=>[['id'=>4]]],
    ['id'=>12,'id_shop'=>2,'name'=>'Foreign','workstations'=>[['id'=>4]]],
    ['id'=>13,'id_shop'=>1,'name'=>'Kasjer','workstations'=>[['id'=>3]]],
    ['id'=>14,'id_shop'=>1,'name'=>'Nowy','workstations'=>[]],
];
$products=[['id'=>1,'name'=>'Chleb','sector_id'=>7,'sector_name'=>'Piekarnia'],['id'=>1,'name'=>'Duplicate','sector_id'=>7,'sector_name'=>'Piekarnia'],
    ['id'=>2,'name'=>'Tort','sector_id'=>8,'sector_name'=>'Cukiernia'],['id'=>3,'name'=>'Bez sektora','sector_id'=>null],
    ['id'=>4,'name'=>'Inactive product','sector_id'=>7,'is_active'=>0],['id'=>5,'name'=>'Not sold here','sector_id'=>7,'sale_enabled'=>0]];
$map=new TeamResponsibilityMap();
$result=$map->build(1,$employees,$stations,$products);
$check($result['summary']===['employees'=>3,'workstations'=>3,'products'=>3,'covered_products'=>1,'uncovered_products'=>2,'uncovered_sectors'=>1],'Unique products, active employees and scope');
$check($result['gaps'][0]['id']===8,'Inactive employees cannot close sector gaps');
$check(count($result['unclassified_products'])===1,'Unknown sector distinct from uncovered sector');
$check(count($result['unlinked_workstations'])===1,'General workstation not silently mapped');
$anna=array_values(array_filter($result['employees'],static fn($person)=>$person['id']===10))[0];
$check($anna['sector_ids']===[7] && $anna['product_ids']===[1] && count($anna['workstations'])===2,'Multiple workstations in same sector are deduplicated');
$check(!str_contains(json_encode($result),'secret') && !str_contains(json_encode($result),'private') && !str_contains(json_encode($result),'Foreign'),'Map exposes no credentials or other-shop employee');
$check($map->build(1,[],[],[])['summary']['products']===0,'Empty source remains empty, not covered');

$client=new class extends ApiClient {
    public array $reads=[], $writes=[], $responses=[];
    public function __construct() {}
    public function get($endpoint,$decode_json=true) { $this->reads[]=$endpoint; return $this->responses[$endpoint] ?? ['success'=>false,'code'=>503]; }
    public function put($endpoint,$data) { $this->writes[]=[$endpoint,$data]; return ['success'=>true,'code'=>204]; }
};
$client->responses=['/shops/1/employees?include=positions'=>['success'=>true,'data'=>$employees],'/operational-framework/workstations'=>['success'=>true,'data'=>$stations],'/shops/1/products/available'=>['success'=>true,'data'=>$products]];
$repository=new TeamManagementRepository($client);
$service=new TeamManagementService($repository,$map);
$check($service->snapshot(1)===$result,'Repository snapshot uses same projection');
$check($client->reads===['/shops/1/employees?include=positions','/operational-framework/workstations','/shops/1/products/available'],'Only scoped catalogue and employees fetched');
$service->assign(1,10,['workstation_ids'=>[4,4],'expected_workstation_ids'=>[2,1]]);
$check($client->writes===[['/employees/10/workstations',['workstation_ids'=>[4]]]],'Writes contain only validated deduplicated IDs');
$service->assign(1,10,['workstation_ids'=>[],'expected_workstation_ids'=>[1,2]]);
$check($client->writes[1][1]['workstation_ids']===[],'Explicit empty list clears assignments');
$before=count($client->writes);
foreach ([true,'1',0,-1,1.5,[],null] as $invalid) {
    $throws(fn()=>$service->assign(1,10,['workstation_ids'=>[$invalid],'expected_workstation_ids'=>[1,2]]),422);
}
$throws(fn()=>$service->assign(1,10,['workstation_ids'=>[999],'expected_workstation_ids'=>[1,2]]),422);
$throws(fn()=>$service->assign(1,12,['workstation_ids'=>[4],'expected_workstation_ids'=>[4]]),404);
$throws(fn()=>$service->assign(1,11,['workstation_ids'=>[4],'expected_workstation_ids'=>[4]]),422);
$throws(fn()=>$service->assign(1,10,['workstation_ids'=>[4],'expected_workstation_ids'=>[]]),409);
$throws(fn()=>$service->assign(1,10,['workstation_ids'=>[4]]),422);
$throws(fn()=>$service->snapshot(0),403);
$check(count($client->writes)===$before,'Rejected requests never write');
$client->responses['/shops/1/products/available']=['success'=>false,'code'=>503];
$throws(fn()=>$service->snapshot(1),503);
$client->responses['/operational-framework/workstations']=['success'=>true,'data'=>[['id'=>1,'name'=>'Missing migration']]];
$throws(fn()=>$repository->workstations(),503);
$client->responses['/shops/1/employees?include=positions']=['success'=>true,'data'=>['unexpected'=>'shape']];
$throws(fn()=>$repository->employees(1),503);
echo "PASS: $checks team map, scope, deduplication, validation and failure checks\n";
