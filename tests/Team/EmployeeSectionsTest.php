<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../repositories/Employee/TeamManagementRepository.php';
require_once __DIR__.'/../../services/Employee/EmployeeSections.php';
use App\User\Repositories\Employee\TeamManagementRepository;
use App\User\Services\Employee\EmployeeSections;

$checks=0;
$check=static function (bool $ok,string $label) use (&$checks): void { if (!$ok) throw new RuntimeException($label); $checks++; };
$stations=[['id'=>1,'name'=>'Production Boulangerie','sector_id'=>7],['id'=>2,'name'=>'Vente','sector_id'=>null],
    ['id'=>3,'name'=>'Nettoyage','sector_id'=>null],['id'=>4,'name'=>'Production Traiteur','sector_id'=>9],['id'=>5,'name'=>'Vente','sector_id'=>7],['id'=>0,'name'=>'x','sector_id'=>7]];
$products=[['id'=>1,'sector_id'=>7,'sector_name'=>''],['id'=>2,'sector_id'=>7,'sector_name'=>'Boulangerie'],['id'=>3,'sector_id'=>null]];
$map=EmployeeSections::map($stations,$products);
$check($map[1]===['name'=>'Boulangerie','counter'=>false],'sector name from the products, empty names skipped');
$check($map[2]===['name'=>null,'counter'=>true],'sales workstation without a sector is the counter');
$check($map[3]===['name'=>null,'counter'=>false],'other workstation without a sector keeps its own name');
$check($map[4]===['name'=>'Secteur 9','counter'=>false],'sector without a named product, as in the planning');
$check($map[5]===['name'=>'Boulangerie','counter'=>false],'a sector wins over the counter');
$check(!isset($map[0]),'invalid id skipped');

$client=new class extends \App\User\Core\ApiClient {
    public array $calls=[]; public array $answers=[];
    public function __construct() {}
    public function get($endpoint,...$rest) { $this->calls[]=$endpoint; return $this->answers[$endpoint] ?? ['success'=>false,'code'=>503]; }
};
$client->answers=['/operational-framework/workstations'=>['success'=>true,'data'=>$stations],'/shops/2/products/available'=>['success'=>true,'data'=>$products]];
$service=new EmployeeSections(new TeamManagementRepository($client));
$check($service->forShop(2)===$map && $client->calls===['/operational-framework/workstations','/shops/2/products/available'],'reads the shop of the user only');
unset($client->answers['/shops/2/products/available']);
try { $service->forShop(2); $check(false,'an outage must not look like empty sections'); } catch (RuntimeException $e) { $check($e->getCode()===503,'outage reported'); }
echo "PASS: $checks employee section checks\n";
