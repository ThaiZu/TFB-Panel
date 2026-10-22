<?php
namespace App\User\Services\Office;

use App\User\Core\ApiClient;
use App\User\Core\UserHeaderProvider;
use RuntimeException;

final class OfficeDocumentService
{
    public function __construct(private ApiClient $api, private UserHeaderProvider $headers) {}
    public function savedPdf(int $shop,int $office,string $batch): string
    {
        if($shop<=0||$office<=0||!preg_match('/^[1-9][0-9]{0,19}$/D',$batch))throw new RuntimeException('OFFICE_ACCESS',403);
        $response=$this->api->get('/panel/shops/'.$shop.'/offices/'.$office.'/print-batches/'.$batch.'/pdf',false);
        if(!($response['success']??false))throw new RuntimeException('OFFICE_DOCUMENT_UNAVAILABLE',in_array((int)($response['code']??0),[403,404,503],true)?(int)$response['code']:502);
        if(!is_string($response['data']??null)||!str_starts_with($response['data'],'%PDF-'))throw new RuntimeException('OFFICE_DOCUMENT_UNAVAILABLE',502);
        return $response['data'];
    }

    public function printDocument(string $kind,int $shop,int $office,array $input): string
    {
        if(!in_array($kind,['poster','cards'],true)||$shop<=0||$office<=0)throw new RuntimeException('OFFICE_ACCESS',403);
        $keys=$kind==='poster'?['offer_id']:['mode','product_id','valid_to','cards','request_key'];
        $response=$this->api->postToGetMultiplePDF('/panel/shops/'.$shop.'/offices/'.$office.'/'.$kind,array_intersect_key($input,array_flip($keys)));
        if(!($response['success']??false)) {
            $code=(int)($response['error']??502);
            throw new RuntimeException('OFFICE_DOCUMENT_UNAVAILABLE',in_array($code,[403,404,409,422,503],true)?$code:502);
        }
        if(!is_string($response['data']??null)||!str_starts_with($response['data'],'%PDF-'))throw new RuntimeException('OFFICE_DOCUMENT_UNAVAILABLE',502);
        return $response['data'];
    }

    public function brochure(int $shop,int $office,array $input): string
    {
        if($shop<=0||$office<=0)throw new RuntimeException('OFFICE_ACCESS',403);
        $response=$this->api->postToGetMultiplePDF('/panel/shops/'.$shop.'/offices/'.$office.'/brochure',array_intersect_key($input,array_flip(['catalog','offer_ids'])));
        if(!($response['success']??false)||!is_string($response['data']??null)||!str_starts_with($response['data'],'%PDF-'))throw new RuntimeException('OFFICE_DOCUMENT_UNAVAILABLE',502);
        return $response['data'];
    }
}
