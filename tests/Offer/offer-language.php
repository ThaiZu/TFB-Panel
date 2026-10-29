<?php
require getenv('TFB_PANEL_TEST_AUTOLOAD') ?: __DIR__.'/../../public/vendor/autoload.php';
use App\User\Core\ApiClient;
use App\User\Repositories\OfferRepository;
use App\User\Services\OfferService;
use App\User\Controllers\Client\OfferController;
class OfferLanguageApi extends ApiClient {
 public array $calls=[];
 public function __construct(){}
 public function get($endpoint,$decode_json=true){$this->calls[]=[$endpoint,$decode_json];return ['success'=>true,'data'=>'%PDF-fixture','filename'=>'Offre_95.pdf'];}
}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS $message\n";}
$api=new OfferLanguageApi();$service=new OfferService(new OfferRepository($api));
$r=new ReflectionClass(OfferController::class);$controller=$r->newInstanceWithoutConstructor();$property=$r->getProperty('clientOfferService');$property->setAccessible(true);$property->setValue($controller,$service);
foreach(['fr','nl','en','pl','it'] as $lang){$_GET=['lang'=>$lang];$response=$controller->getOfferDocument(95);check($response->getStatusCode()===200&&$response->getContent()==='%PDF-fixture',"$lang PDF response preserved");check(end($api->calls)===["/offers/95/document?lang=$lang",false],"$lang forwarded as GET query");}
$count=count($api->calls);foreach(['xx',['fr'],'FR',''] as $invalid){$_GET=['lang'=>$invalid];check($controller->getOfferDocument(95)->getStatusCode()===422,'invalid locale rejected');}check(count($api->calls)===$count,'invalid requests do not reach API');
$_GET=[];$controller->getOfferDocument(95);check(end($api->calls)===['/offers/95/document',false],'legacy downloads remain compatible');
$root=dirname(__DIR__,2);$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/clients.twig'=>'<html><head></head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>']),new Twig\Loader\FilesystemLoader($root.'/views')]),['autoescape'=>'html','strict_variables'=>true]);
foreach(['pl','fr','nl','en','it'] as $lang){$t=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/client.json'),true);$html=$twig->render('client/offer/details.twig',['offer'=>null,'errors'=>[],'root'=>'/panel','translations'=>$t,'lang_code'=>$lang]);check(str_contains($html,'downloadOfferInLanguage'),'details page language picker renders');if($lang==='pl'&&getenv('OFFER_PANEL_OUTPUT'))file_put_contents(getenv('OFFER_PANEL_OUTPUT'),$html);}
