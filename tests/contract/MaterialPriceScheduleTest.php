<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/public/vendor/autoload.php';

use App\User\Repositories\Material\Price\PriceListRepository;
use App\User\Services\Material\Price\PriceListService;

$today=date('Y-m-d');$past=date('Y-m-d',strtotime('-30 days'));$next=date('Y-m-d',strtotime('+3 days'));$later=date('Y-m-d',strtotime('+10 days'));
$repository=new class($today,$past,$next,$later) extends PriceListRepository {
    public array $entries;
    public function __construct($today,$past,$next,$later) {
        $item=['product_id'=>11,'name'=>'Produkt <test>','sku'=>'SKU-11','package_size'=>10,'package_unit'=>'kg','vat_rate'=>8];
        $this->entries=[1=>[
            $item+['valid_from'=>$later,'price_net'=>'45.00'],
            $item+['valid_from'=>$past,'price_net'=>'10.00'],
            $item+['valid_from'=>$next,'price_net'=>'40.00'],
            $item+['valid_from'=>$today,'price_net'=>'30.00'],
            array_replace($item,['product_id'=>22,'name'=>'Tylko przyszła','valid_from'=>$next,'price_net'=>'50.00']),
            array_replace($item,['product_id'=>33,'name'=>'Cena zero','valid_from'=>$today,'price_net'=>'0.00']),
        ],2=>[$item+['valid_from'=>$today,'price_net'=>'60.00']]];
    }
    public function getGlobalPriceListSchedule($idSupplier): array { return $this->entries[$idSupplier] ?? []; }
};
$suppliers=[];
foreach ([1,2] as $id) {
    $suppliers[]=new class($id) {
        public function __construct(private int $id) {}
        public function getId(): int { return $this->id; }
        public function getName(): string { return 'Ten sam dostawca'; }
    };
}
$service=new PriceListService($repository);$products=$service->getGroupedGlobalPriceSchedule($suppliers);
$checks=0;
$check=static function(bool $ok,string $message) use (&$checks) { $checks++;if(!$ok)throw new RuntimeException($message); };
$check(count($products)===4,'Each supplier/product is represented once, even for equal supplier names.');
$byKey=[];foreach($products as $product){$byKey[$product['supplier_id'].':'.$product['product_id']]=$product;}
$product=$byKey['1:11'];
$check($product['current']['price_net']==='30.00' && $product['current']['valid_from']===$today,'Today is current, older prices are history.');
$check(array_column($product['scheduled'],'valid_from')===[$next,$later],'Future schedule is ascending despite API order.');
$check(count($product['history'])===4 && array_column($product['history'],'valid_from')===[$past,$today,$next,$later],'Trend retains all dated entries.');
$check($byKey['2:11']['current']['price_net']==='60.00' && $byKey['2:11']['scheduled']===[],'Same product from another supplier has independent history.');
$check($byKey['1:22']['current']===null && count($byKey['1:22']['scheduled'])===1,'Future-only product never gains a false current price.');
$check($byKey['1:33']['current']['price_net']==='0.00','A current zero price remains a real price.');
$check($service->getGroupedGlobalPriceSchedule([])===[],'Empty supplier list remains empty.');
$check(count($service->getAggregatedGlobalPriceSchedule($suppliers))===7,'Existing flat schedule contract remains unchanged.');

$root=dirname(__DIR__,2);
$base='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/assets/css/bootstrap.css"><script src="/assets/js/bootstrap.bundle.min.js"></script></head><body style="padding:20px">{% block page_heading %}{% endblock %}{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/operations.twig'=>$base]),new Twig\Loader\FilesystemLoader($root.'/views')
]),['autoescape'=>'html','strict_variables'=>true]);
foreach (['pl','en','fr','it','nl'] as $language) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$language.'/material.json'),true,512,JSON_THROW_ON_ERROR);
    $html=$twig->render('material/material/price_list.twig',['root'=>'http://material-price.test','schedule'=>$products,'suppliers'=>$suppliers,'translations'=>$translations]);
    $dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);$xpath=new DOMXPath($dom);
    $check($xpath->query('//table[@id="materialPriceTable"]/tbody/tr[@data-row]')->length===4,'One rendered row per supplier/product: '.$language);
    $check($xpath->query('//button[@data-price-schedule]')->length===2,'Only future schedules have a schedule button: '.$language);
    $check(str_contains($html,$translations['price_schedule_no_current']),'Future-only price has a translated explanation: '.$language);
    $check(str_contains($html,'Produkt &lt;test&gt;'),'Product names are escaped: '.$language);
    if ($language==='pl') { file_put_contents('/tmp/panel-material-price-schedule-test.html',$html); }
    $empty=$twig->render('material/material/price_list.twig',['root'=>'','schedule'=>[],'suppliers'=>[],'translations'=>$translations]);
    $check(str_contains($empty,$translations['no_price_list_rows']),'Empty list is renderable: '.$language);
}
echo "PASS: material price grouping, dates, independent suppliers, history, future-only/zero prices and translated rendering ($checks checks)\n";
