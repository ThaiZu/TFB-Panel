<?php
namespace App\User\Services\Office;

use App\User\Core\ApiClient;
use App\User\Core\UserHeaderProvider;
use RuntimeException;

final class OfficeDocumentService
{
    public function __construct(private ApiClient $api, private UserHeaderProvider $headers) {}
    public function brochure(int $shop,int $office,array $input): string
    {
        if($shop<=0||$office<=0)throw new RuntimeException('OFFICE_ACCESS',403);
        $response=$this->api->postToGetMultiplePDF('/panel/shops/'.$shop.'/offices/'.$office.'/brochure',array_intersect_key($input,array_flip(['catalog','offer_ids'])));
        if(!($response['success']??false)||!is_string($response['data']??null)||!str_starts_with($response['data'],'%PDF-'))throw new RuntimeException('OFFICE_DOCUMENT_UNAVAILABLE',502);
        return $response['data'];
    }
}
