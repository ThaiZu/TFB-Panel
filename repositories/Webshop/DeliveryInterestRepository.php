<?php
namespace App\User\Repositories\Webshop;
use App\User\Core\ApiClient;
final class DeliveryInterestRepository
{
    public function __construct(private ApiClient $api) {}
    public function list(int $shop): array
    {
        $response=$this->api->get('/panel/shops/'.$shop.'/webshop-delivery-interests');
        $items=$response['data']['data']['items']??null;
        if(!($response['success']??false)||!is_array($items))throw new \RuntimeException((string)($response['description']??'Delivery interests failed'),(int)($response['code']??502));
        return $items;
    }
    public function updateStatus(int $shop,int $id,string $status): array
    {
        $response=$this->api->patch('/panel/shops/'.$shop.'/webshop-delivery-interests/'.$id,['management_status'=>$status]);
        // ApiClient::patch() already unwraps the API's top-level `data` key.
        $item=$response['data']??null;
        if(!($response['success']??false)||!is_array($item))throw new \RuntimeException((string)($response['description']??'Delivery interest update failed'),(int)($response['code']??502));
        return $item;
    }
}
