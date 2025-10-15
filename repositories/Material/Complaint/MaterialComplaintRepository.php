<?php
namespace App\User\Repositories\Material\Complaint;

class MaterialComplaintRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function recalcAvgPrice($idShop)
    {
        return $this->apiClient->patch("/shops/$idShop/materials/avg-price", []);
    }

    public function getAllReasons()
    {
        $objects = [];
        $res = $this->apiClient->get("/material-complaint-reasons");
        if ($res['data']) {
            foreach ($res['data'] as $item) {
                $objects[] = new \App\User\Models\Materials\Complaint\ComplaintReasonModel($item);
            }
        }
        return $objects;
    }

    public function getAll($idShop)
    {
        $objects = [];
        $res = $this->apiClient->get("/shops/$idShop/material-complaints");
        if ($res['data']) {
            foreach ($res['data'] as $item) {
                    $objects[] = new \App\User\Models\Materials\Complaint\ComplaintModel($item);
            }
        }
        return $objects;
    }

    public function insert($data, $files)
    {
        if (!empty($files) && isset($files['attachments']) && !empty($files['attachments']['name'][0])) {
            $data['contains_attachments'] = 1;
        } else {
            $data['contains_attachments'] = 0;
        }

        $resInsertComplaint = $this->apiClient->post("/material-complaints", $data);
        if (!$resInsertComplaint['success']) {
            return ['complaint' => $resInsertComplaint, 'attachments' => null];
        }

        if (!empty($files) && isset($files['attachments']) && !empty($files['attachments']['name'][0])) {

            // Odfiltruj błędne pliki zanim wyślesz
            $cleanFiles = $_FILES['attachments'];

            $validIndices = array_keys(array_filter($cleanFiles['error'], fn($err) => $err === UPLOAD_ERR_OK));

            if (empty($validIndices)) {
                return ['complaint' => $resInsertComplaint, 'attachments' => ['success' => false, 'message' => 'No valid files to upload']];
            }

            // przebuduj $_FILES dla tylko poprawnych plików
            foreach ($cleanFiles as $key => $values) {
                $cleanFiles[$key] = array_values(array_intersect_key($values, array_flip($validIndices)));
            }

            $response = $this->apiClient->postMultipart(
                "/material-complaints/{$resInsertComplaint['inserted_id']}/attachments",
                [
                    'id_complaint' => $resInsertComplaint['inserted_id'],
                    'attachments' => $cleanFiles
                ]
            );

            return ['complaint' => $resInsertComplaint, 'attachments' => $response];
        }

        return ['complaint' => $resInsertComplaint, 'attachments' => false];
    }

    public function getPresignedUrl($uuid)
    {
        return $this->apiClient->get("/material-complaints/attachments/{$uuid}/presigned-url");
    }
}
