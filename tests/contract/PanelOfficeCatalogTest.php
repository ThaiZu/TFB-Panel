<?php
// Isolated service/route contract and real Twig fixture; no database or mail.
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/repositories/Office/OfficeRepository.php';
require_once dirname(__DIR__, 2) . '/services/Office/OfficeService.php';
use App\User\Core\ApiClient;
use App\User\Repositories\Office\OfficeRepository;
use App\User\Services\Office\OfficeService;
$checks = 0;
$check = function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$api = new class extends ApiClient {
    public array $calls = [];
    public array $response = ['success'=>true, 'data'=>['office'=>['id'=>7]]];
    public function __construct() {}
    public function get($path, $decode_json = true) { $this->calls[] = ['GET', $path]; return $this->response; }
    public function put($path, $data) { $this->calls[] = ['PUT', $path, $data]; return $this->response; }
};
$service = new OfficeService(new OfficeRepository($api));
$check($service->read(2, '/7/assortment', ['shop'=>999])['office']['id'] === 7, 'Read preserves catalog response');
$check($api->calls[0][1] === '/panel/shops/2/offices/7/assortment', 'Session shop controls catalog scope');
$service->write(2, 'PUT', '/7/assortment', ['assortment_mode'=>'custom', 'show_prices'=>true, 'product_ids'=>[10,11], 'id_shop'=>999, 'shop_id'=>999, 'id_employee'=>8, '_csrf'=>'secret']);
$check($api->calls[1][1] === '/panel/shops/2/offices/7/assortment', 'Save uses same office and session shop');
$check($api->calls[1][2] === ['assortment_mode'=>'custom','show_prices'=>true,'product_ids'=>[10,11]], 'Only editable data crosses API boundary');
foreach ([0,-1] as $shop) {
    try { $service->read($shop, '/7/assortment'); throw new Exception('Missing shop accepted'); }
    catch (RuntimeException $e) { $check($e->getCode() === 403, 'Missing shop denied'); }
}
foreach (['/0/assortment','/7/assortment?shop=999','/7/../8/assortment','/7/assortment/extra'] as $path) {
    try { $service->write(2, 'PUT', $path, []); throw new Exception('Unsafe path accepted'); }
    catch (RuntimeException $e) { $check($e->getCode() === 422, 'Unsafe path rejected'); }
}
foreach ([403,404,409,422,503] as $code) {
    $api->response = ['success'=>false,'code'=>$code];
    try { $service->write(2, 'PUT', '/7/assortment', []); throw new Exception('Error swallowed'); }
    catch (RuntimeException $e) { $check($e->getCode() === $code, 'Preserve catalog API failure'); }
}
require_once dirname(__DIR__,2).'/core/FranchiseCsrf.php';
$proof=\App\User\Core\FranchiseCsrf::token();
$check(session_status()===PHP_SESSION_NONE && \App\User\Core\FranchiseCsrf::validate($proof), 'Office form protection has no PHP-session dependency.');
$dispatcher = FastRoute\simpleDispatcher(function (FastRoute\RouteCollector $r) { (require dirname(__DIR__,2).'/core/Routes/Office/OfficeRoutes.php')($r); });
foreach ([['GET','/offices/7/catalog','catalog'],['GET','/ajax/offices/7/assortment','data'],['PUT','/ajax/offices/7/assortment','data']] as [$method,$uri,$action]) {
    $result=$dispatcher->dispatch($method,$uri); $check($result[0]===FastRoute\Dispatcher::FOUND && $result[1]['method']===$action,'Catalog route resolves');
}
$layout='<!doctype html><html lang="{{ lang_code }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css">{% block head %}{% endblock %}</head><body class="fb-ui fb-office-catalog" style="padding:20px">{% block page_heading %}{% endblock %}{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$loader=new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new Twig\Loader\FilesystemLoader(dirname(__DIR__,2).'/views')]);
$twig=new Twig\Environment($loader,['autoescape'=>'html','strict_variables'=>true]);
preg_match_all('/\bt\.([a-zA-Z_][a-zA-Z0-9_]*)/', file_get_contents(dirname(__DIR__,2).'/public/assets/js/office-catalog.js'), $matches);
$scriptKeys=array_unique($matches[1]);
foreach (['pl','en','fr','nl','it'] as $lang) {
    $translations=json_decode(file_get_contents(dirname(__DIR__,2).'/public/resources/lang/page/'.$lang.'/offices.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($scriptKeys as $key) $check(isset($translations[$key]) && $translations[$key] !== '', 'JavaScript translation '.$lang.': '.$key);
    $html=$twig->render('offices/catalog.twig',['translations'=>$translations,'lang_code'=>$lang,'root'=>'/panel','office_id'=>7,'csrf'=>'test-csrf','currency_symbol'=>'€','catalog_version'=>'test','catalog_style_version'=>'test']);
    $check(str_contains($html,'data-office="7"') && str_contains($html,'data-csrf="test-csrf"'),'Fixture has scoped context '.$lang);
    $check(str_contains($html,$translations['catalog_page_title']),'Translated title '.$lang);
    $check(!str_contains($html,'undefined'),'No unresolved translation '.$lang);
    if ($lang==='pl') file_put_contents('/tmp/panel-office-catalog-fixture.html',$html);
}
echo "Panel office catalog: $checks checks PASS; browser fixture /tmp/panel-office-catalog-fixture.html\n";
