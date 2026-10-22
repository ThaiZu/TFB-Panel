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
 public function get($url,$decode_json=true){$this->calls[]=$url;return ['success'=>$this->success,'data'=>$decode_json?$this->data:$this->pdf];}
};
$headers=new class extends UserHeaderProvider{public string $lang='pl';public function getLanguage(){return $this->lang;}};
$service=new OfficeDocumentService($api,$headers);
$api->success=true;$check(str_starts_with($service->brochure(2,18,['catalog'=>true,'offer_ids'=>[5],'id_shop'=>99,'_csrf'=>'test']),'%PDF-'),'Return PDF bytes');
$check(end($api->calls)===['/panel/shops/2/offices/18/brochure',['catalog'=>true,'offer_ids'=>[5]]],'Forward selected sections without scope overrides');
$api->pdf='<html>Error</html>';try{$service->brochure(2,18,[]);throw new Exception('HTML accepted as PDF');}catch(RuntimeException $e){$check($e->getCode()===502,'Reject non-PDF body');}
$api->pdf="%PDF-1.7\nfixture";
$check(str_starts_with($service->printDocument('cards',2,18,['mode'=>'blank','cards'=>[['name'=>'','code'=>'ABC123']],'product_id'=>1,'valid_to'=>'2027-01-01','request_key'=>str_repeat('a',32),'id_shop'=>99,'_csrf'=>'private']),'%PDF-'),'Return cards PDF');
$call=end($api->calls);$check($call[0]==='/panel/shops/2/offices/18/cards'&&!isset($call[1]['id_shop'])&&!isset($call[1]['_csrf']),'Keep card request in session shop and filter scope fields');
$service->printDocument('poster',2,18,['offer_id'=>5,'id_shop'=>99,'catalog'=>true]);
$check(end($api->calls)===['/panel/shops/2/offices/18/poster',['offer_id'=>5]],'Forward only selected poster offer');
try{$service->printDocument('cards',0,18,[]);throw new Exception('Invalid shop accepted');}catch(RuntimeException $e){$check($e->getCode()===403,'Reject missing shop');}
$check(str_starts_with($service->savedPdf(2,18,'9007199254740993'),'%PDF-'),'Download saved PDF without creating vouchers');
$check(end($api->calls)==='/panel/shops/2/offices/18/print-batches/9007199254740993/pdf','Saved PDF uses the session shop and string batch identifier');
$api->pdf='<html>Error</html>';try{$service->savedPdf(2,18,'1');throw new Exception('Invalid saved PDF accepted');}catch(RuntimeException $e){$check($e->getCode()===502,'Reject malformed saved PDF');}
echo "Panel office brochure: $checks checks PASS\n";
