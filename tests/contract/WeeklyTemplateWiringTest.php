<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';require_once __DIR__.'/../../core/ApiClient.php';
$client=new class extends \App\User\Core\ApiClient{public function __construct(){}};
$container=require __DIR__.'/../../core/bootstrap.php';$container->set(\App\User\Core\ApiClient::class,$client);$checks=0;
foreach([\App\User\Repositories\Production\WeeklyTemplateRepository::class,\App\User\Controllers\Production\WeeklyTemplateController::class] as $class){if(!$container->get($class) instanceof $class)throw new RuntimeException('Cannot resolve '.$class);$checks++;}
$dispatcher=FastRoute\simpleDispatcher(require __DIR__.'/../../core/Routes/Production/WeeklyTemplateRoutes.php');
foreach([['GET','/production/weekly-template'],['GET','/production/weekly-template/statistics'],['GET','/production/weekly-template/pdf'],['POST','/production/weekly-template/products/101']] as [$method,$path]){if($dispatcher->dispatch($method,$path)[0]!==FastRoute\Dispatcher::FOUND)throw new RuntimeException('Route not found');$checks++;}
$minimumClient=new class extends \App\User\Core\ApiClient{public function __construct(){}public function put($endpoint,$data){return ['success'=>false,'code'=>422,'description'=>'PRODUCTION_MANDATORY_MINIMUM'];}};
try{(new \App\User\Repositories\Production\WeeklyTemplateRepository($minimumClient))->save(2,101,[]);throw new RuntimeException('Minimum error was not forwarded');}
catch(RuntimeException $error){if($error->getCode()!==422||$error->getMessage()!=='mandatory_minimum')throw $error;$checks++;}
$pdfClient=new class extends \App\User\Core\ApiClient {
    public array $calls=[];public bool $fail=false;public bool $invalid=false;
    public function __construct(){}
    public function get($endpoint,$decode_json=true){$this->calls[]=[$endpoint,$decode_json];return $this->fail?['success'=>false,'code'=>403]:['success'=>true,'data'=>$this->invalid?'not a PDF':'%PDF-1.7 test'];}
};
$pdfRepository=new \App\User\Repositories\Production\WeeklyTemplateRepository($pdfClient);
if($pdfRepository->pdf(2,['days'=>'1,7','shelf_lives'=>'SSL','mandatory'=>'mandatory'])!=='%PDF-1.7 test'||$pdfClient->calls[0]!==['/panel/shops/2/production/weekly-template/pdf?days=1%2C7&shelf_lives=SSL&mandatory=mandatory',false])throw new RuntimeException('Binary PDF proxy');$checks++;
$pdfClient->fail=true;
try{$pdfRepository->pdf(2,[]);throw new RuntimeException('PDF access error swallowed');}catch(RuntimeException $error){if($error->getCode()!==403)throw $error;$checks++;}
$pdfClient->fail=false;$pdfClient->invalid=true;
try{$pdfRepository->pdf(2,[]);throw new RuntimeException('Invalid PDF accepted');}catch(RuntimeException $error){if($error->getCode()!==502)throw $error;$checks++;}
echo "Weekly template panel container/routes: $checks checks PASS\n";
