<?php
namespace App\User\Repositories\Webshop;
use App\User\Core\ApiClient;

final class SettingsRepository
{
    public function __construct(private ApiClient $api) {}
    public function request(int $shop,?array $data=null):array
    {
        $path='/panel/shops/'.$shop.'/webshop-settings';$response=$data===null?$this->api->get($path):$this->api->put($path,$data);
        // A confirmed save is a save, even when the answer does not repeat the settings: the page then reads them again.
        if($data!==null&&($response['success']??false)&&!is_array($response['data']??null))return [];
        if(!($response['success']??false)||!is_array($response['data']??null))throw new SettingsApiException((string)($response['description']??'Webshop settings failed'),(int)($response['code']??502),(array)($response['errors']??[]));
        return $response['data'];
    }
    public function pickupCutoffs(int $shop, ?array $data = null, ?int $id = null, string $method = 'GET'): array
    {
        $path='/panel/shops/'.$shop.'/webshop-pickup-cutoffs'.($id!==null?'/'.$id:'');
        $response=match($method){
            'POST'=>$this->api->post($path,$data??[]),
            'PUT'=>$this->api->put($path,$data??[]),
            'DELETE'=>$this->api->delete($path),
            default=>$this->api->get($path),
        };

        // The current ApiClient wraps a successful API response in
        // ['success' => true, 'data' => ...]. Older panel deployments passed
        // the API body through directly. The delete endpoint deliberately
        // returns a small direct payload: {'deleted': true, 'id': ...}.
        // Accept it too, otherwise a successful database deletion is shown as
        // a 502 error by panel.
        $payload = is_array($response['data'] ?? null) ? $response['data'] : $response;
        if ($method === 'DELETE' && is_array($payload) && ($payload['deleted'] ?? false) === true) {
            return $payload;
        }

        // Deletion has no follow-up payload to consume. A 200 from the API is
        // therefore a conclusive acknowledgement, even if an older ApiClient
        // cannot decode its response body because it contains legacy output.
        if ($method === 'DELETE' && (int)($response['code'] ?? 0) === 200) {
            return ['deleted' => true, 'id' => $id];
        }

        if ($method === 'DELETE') {
            error_log('[Webshop settings] Pickup-cutoff delete API response: ' . json_encode($response));
        }

        if(!($response['success']??false)||!is_array($response['data']??null))throw new SettingsApiException((string)($response['description']??'Webshop pickup restrictions failed'),(int)($response['code']??502),(array)($response['errors']??[]));
        return $response['data'];
    }
    public function weekdayDiscounts(int $shop, ?array $data = null): array
    {
        $path='/panel/shops/'.$shop.'/webshop-weekday-discounts';
        $response=$data===null?$this->api->get($path):$this->api->put($path,$data);
        if(!($response['success']??false)||!is_array($response['data']??null))throw new SettingsApiException((string)($response['description']??'Webshop weekday discounts failed'),(int)($response['code']??502),(array)($response['errors']??[]));
        // ApiClient::get preserves the API envelope while write methods can
        // already return its data payload. Keep the panel contract identical
        // for both calls.
        $result=$response['data'];
        if(($result['success']??null)===true&&is_array($result['data']??null))$result=$result['data'];
        return $result;
    }
    /** The products the network publishes, with the shop's own choices. Null products: TF Buddy does not know this address yet. */
    public function products(int $shop): array
    {
        $response=$this->api->get('/panel/shops/'.$shop.'/webshop-products');
        if((int)($response['code']??0)===404)return ['products'=>null];
        $result=$this->productsPayload($response);
        $products=$result['products']??$result;
        if(!is_array($products)||!array_is_list($products))throw new SettingsApiException('Webshop products failed',502);
        return ['products'=>$products];
    }
    public function product(int $shop, int $id, array $data): array
    {
        return $this->productsPayload($this->api->put('/panel/shops/'.$shop.'/webshop-products/'.$id,$data));
    }
    private function productsPayload(array $response): array
    {
        if(!($response['success']??false)||!is_array($response['data']??null))throw new SettingsApiException((string)($response['description']??'Webshop products failed'),($response['success']??false)?502:(int)($response['code']??502),(array)($response['errors']??[]));
        // Reads keep the API envelope, writes may already be without it (see weekdayDiscounts).
        $result=$response['data'];
        return ($result['success']??null)===true&&is_array($result['data']??null)?$result['data']:$result;
    }
    public function mail(int $shop, ?array $data=null, bool $test=false): array
    {
        $path='/panel/shops/'.$shop.'/webshop-mail-settings';
        $response=$data===null?$this->api->get($path):($test?$this->api->post($path,$data):$this->api->put($path,$data));
        if(!($response['success']??false)||!is_array($response['data']??null)){
            $code=(int)($response['code']??0);
            if($code<=0)throw new \RuntimeException('Webshop mail API unavailable: '.(string)($response['description']??'unknown transport error'),503);
            throw new \RuntimeException((string)($response['description']??'Webshop mail settings failed'),$code);
        }
        // ApiClient::get deliberately preserves the API envelope, while its
        // write methods already unwrap it. Normalise both shapes for panel.
        $result=$response['data'];
        if(($result['success']??null)===true&&is_array($result['data']??null))$result=$result['data'];
        return $result;
    }
}
