<?php
namespace App\User\Repositories\Franchise;
use App\User\Core\ApiClient;
use RuntimeException;
class DeliveryRouteRepository
{
    public function __construct(private ApiClient $apiClient) {}
    public function overview(int $shop,string $date): array
    {
        $parsed=preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D',$date)?\DateTimeImmutable::createFromFormat('!Y-m-d',$date):false;
        if(!$parsed || $parsed->format('Y-m-d')!==$date) throw new RuntimeException('Invalid date',422);
        $d=$this->request($shop,'delivery-routes?'.http_build_query(['date'=>$date]));
        if(($d['date']??null)!==$date) throw new RuntimeException('Invalid response',502);
        foreach(['routes','sites','assignments','orders','clients'] as $key) {
            if(!isset($d[$key])||!is_array($d[$key])) throw new RuntimeException('Invalid response',502);
            foreach($d[$key] as $row) {
                if(!is_array($row)|| (in_array($key,['routes','sites','assignments'],true)&&(int)($row['id_shop']??0)!==$shop)) throw new RuntimeException('Invalid shop response',502);
            }
        }
        return $d;
    }
    public function googleSettings(int $shop): array { return $this->request($shop,'delivery-routes/google-settings'); }
    public function hub(int $shop): array { return $this->request($shop,'delivery-hub'); }
    public function postcodes(int $shop,string $query): array
    {
        if(mb_strlen($query)>80) throw new RuntimeException('Invalid query',422);
        return $this->request($shop,'delivery-routes/postcodes?'.http_build_query(['query'=>$query]));
    }
    public function save(int $shop,string $operation,array $data): array
    {
        $path=['google-settings'=>'delivery-routes/google-settings','route'=>'delivery-routes/save','site'=>'delivery-sites/save','site-delete'=>'delivery-sites/delete','assignment'=>'delivery-assignments','calculate'=>'delivery-routes/calculate','wizard'=>'delivery-routes/wizard','preview'=>'delivery-routes/preview','delete'=>'delivery-routes/delete'][$operation]??null;
        if(in_array($operation,['schedule-save','schedule-delete','closure-save','closure-delete','office-site','membership','member-save','member-status','office-delivery'],true)) $path='delivery-hub/'.$operation;
        if(!$path) throw new RuntimeException('Invalid operation',422);
        return $this->request($shop,$path,$data);
    }
    private function request(int $shop,string $path,?array $body=null): array
    {
        if($shop<=0) throw new RuntimeException('Shop required',403);
        $url='/panel/shops/'.$shop.'/franchise/'.$path;
        $r=$body===null?$this->apiClient->get($url):$this->apiClient->post($url,$body);
        if(!($r['success']??false)||!is_array($r['data']??null)) throw new RuntimeException(in_array($r['description']??'',['DELIVERY_ROUTE_NOT_FOUND','DELIVERY_SITE_HAS_ORDERS','DELIVERY_HUB_MIGRATION_REQUIRED','DELIVERY_CLOSURE_HAS_ORDERS','DELIVERY_ROUTE_CLOSED'],true)?$r['description']:'Delivery request failed',(int)($r['code']??502));
        return $r['data'];
    }
}
