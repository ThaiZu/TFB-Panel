<?php

namespace App\User\Core\Services\Email;

use App\User\Core\Models\Email\EmailTemplateModel;

class EmailTemplateRepository
{

    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getByType($idShop, $emailType, string $locale = 'fr')
    {
        $query = http_build_query(['type' => $emailType, 'locale' => $locale]);

        $response = $this->apiClient->get("/shops/$idShop/email-templates?$query");
        return $response['data'] ? EmailTemplateModel::fromArray($response['data']) : null;
    }

    public function patch($id, $data)
    {
        return $this->apiClient->patch("/email-templates/$id", $data);
    }
}
