<?php
namespace App\User\Repositories\Peppol;

use App\User\Core\ApiClient;
use App\User\Models\Shop\PeppolParticipantModel;

class PeppolRepository
{

    public function __construct(
        private ApiClient $apiClient
    ) {}

    public function getParticipantsByIdShop($idShop)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/peppol-participants");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new PeppolParticipantModel($object);
            }
        }

        return $objects;
    }

    public function generatePeppolParticipants($idShop)
    {
        return $this->apiClient->post("/shops/{$idShop}/peppol-participants", []);
    }
}