<?php
namespace App\User\Repositories\Shop;
use App\User\Core\ApiClient;
final class LabelPrinterRepository
{
 public function __construct(private ApiClient $api) {}
 public function request(int $shop,?array $data=null):array
 {
  if($shop<1)throw new \RuntimeException('Forbidden',403);
  $path='/shops/'.$shop.'/product-label-printing/settings';$r=$data===null?$this->api->get($path):$this->api->put($path,$data);
  if(!($r['success']??false)||!is_array($r['data']??null))throw new \RuntimeException('Label printer unavailable',in_array($r['code']??0,[401,403,409,422],true)?$r['code']:502);
  return $r['data'];
 }
}
