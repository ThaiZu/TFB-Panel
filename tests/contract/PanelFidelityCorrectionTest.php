<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/models/Sale/TransactionCorrectionStateModel.php';
require_once dirname(__DIR__,2).'/repositories/Sale/SalesCorrectionRepository.php';
require_once dirname(__DIR__,2).'/services/Sale/SalesCorrectionService.php';
$root=dirname(__DIR__,2);
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/clients.twig'=>'{% block content %}{% endblock %}']),new Twig\Loader\FilesystemLoader($root.'/views')
]),['autoescape'=>'html']);
$check=function($ok,$message){if(!$ok)throw new RuntimeException($message);};
$base=['id_transaction_product'=>7,'product_name_snapshot'=>'Pain <script>alert(1)</script>','quantity_sold'=>'3.000','quantity_corrected'=>'0.000',
    'quantity_available'=>'3.000','gross_available'=>'10.00','unit_gross_price_snapshot'=>'5.00','item_tax_perc_snapshot'=>'6'];
foreach(['pl','en','fr','nl'] as $lang){
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/sale.json'),true);
    foreach(['correction_paid_units','correction_gift_units','correction_gift_hint','correction_allocation_invalid'] as $key)$check(!empty($translations[$key]),$key);
    $state=new App\User\Models\Sale\TransactionCorrectionStateModel(['transaction'=>['id'=>1],'flags'=>[],
        'items'=>[$base+['return_allocation'=>['paid_available'=>2,'gift_available'=>1]],array_replace($base,['id_transaction_product'=>8])],'corrections'=>[]]);
    $html=$twig->render('sale/sales_corrections/create.twig',['translations'=>$translations,'state'=>$state,'transactionId'=>1,'errors'=>[],
        'root'=>'/panel','currency_symbol'=>'€','refundPaymentTypes'=>[],'dispositions'=>['WASTE']]);
    $check(substr_count($html,'class="form-control form-control-sm item-paid"')===1,'Paid input only for allocated line');
    $check(substr_count($html,'class="form-control form-control-sm item-gift"')===1,'Gift input only for allocated line');
    $check(str_contains($html,'data-paid-available="2"'),'Paid capacity');
    $check(!str_contains($html,'<script>alert(1)</script>'),'Product name escaped');
    $check(str_contains($html,$translations['correction_gift_hint']),'Gift rule shown');
    if(in_array('--html',$argv,true)&&$lang==='pl')echo $html;
}
$repo=new class extends App\User\Repositories\Sale\SalesCorrectionRepository {
    public array $payload=[];
    public function __construct(){}
    public function create(int $id,array $payload):array{$this->payload=$payload;return ['success'=>true];}
};
$service=new App\User\Services\Sale\SalesCorrectionService($repo);
$service->create(1,['items'=>[['id_transaction_product'=>7,'quantity'=>'1','return_allocation'=>['paid'=>'0','gift'=>'1']]]]);
$check($repo->payload['items'][0]['return_allocation']===['paid'=>'0','gift'=>'1'],'Panel forwards allocation');
if(!in_array('--html',$argv,true))echo "PASS: correction form in four languages, mixed-only fields, escaping and allocation transport\n";
