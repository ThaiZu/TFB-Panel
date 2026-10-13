<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/services/Office/OfficeDocumentService.php';
use App\User\Core\ApiClient;
use App\User\Core\UserHeaderProvider;
use App\User\Services\Office\OfficeDocumentService;
$checks=0;$check=function(bool $ok,string $message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$api=new class extends ApiClient{
 public array $data=[],$calls=[];public bool $success=true;
 public string $pdf="%PDF-1.7\nfixture";
 public function postToGetMultiplePDF($url,$data){$this->calls[]=[$url,$data];return ['success'=>$this->success,'data'=>$this->pdf];}
 public function __construct(){}
 public function get($url,$decode_json=true){$this->calls[]=$url;return ['success'=>$this->success,'data'=>$this->data];}
};
$headers=new class extends UserHeaderProvider{public string $lang='pl';public function getLanguage(){return $this->lang;}};
$service=new OfficeDocumentService($api,$headers);
$api->success=true;$check(str_starts_with($service->brochure(2,18,['catalog'=>true,'offer_ids'=>[5],'id_shop'=>99,'_csrf'=>'test']),'%PDF-'),'Return PDF bytes');
$check(end($api->calls)===['/panel/shops/2/offices/18/brochure',['catalog'=>true,'offer_ids'=>[5]]],'Forward selected sections without scope overrides');
$api->pdf='<html>Error</html>';try{$service->brochure(2,18,[]);throw new Exception('HTML accepted as PDF');}catch(RuntimeException $e){$check($e->getCode()===502,'Reject non-PDF body');}
echo "Panel office brochure: $checks checks PASS\n";
