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

    public function getNonProductReasons()
    {
        $objects = [];
        $res = $this->apiClient->get('/material-non-product-complaint-reasons');
        foreach (($res['data'] ?? []) as $item) {
            $objects[] = new \App\User\Models\Materials\Complaint\ComplaintReasonModel($item);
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

            $response = $this->apiClient->postMultipart(
                "/material-complaints/{$resInsertComplaint['inserted_id']}/attachments",
                [],
                ['attachments' => $files['attachments']]
            );

            return ['complaint' => $resInsertComplaint, 'attachments' => $response];
        }

        return ['complaint' => $resInsertComplaint, 'attachments' => false];
    }

    public function insertNonProduct($data, $files)
    {
        $data['contains_attachments'] = !empty($files['attachments']['name'][0]) ? 1 : 0;
        $complaint = $this->apiClient->post('/material-complaints/non-product', $data);
        if (!$complaint['success']) return ['complaint' => $complaint, 'attachments' => null];

        $complaintId = (int) $complaint['inserted_id'];
        if (empty($files['attachments']['name'][0])) {
            return [
                'complaint' => $complaint,
                'attachments' => false,
                'finalization' => $this->finalizeNonProductExport($complaintId),
            ];
        }

        $response = $this->apiClient->postMultipart('/material-complaints/' . $complaint['inserted_id'] . '/attachments', [], ['attachments' => $files['attachments']]);
        if (!$response['success']) {
            return ['complaint' => $complaint, 'attachments' => $response, 'finalization' => null];
        }

        return [
            'complaint' => $complaint,
            'attachments' => $response,
            'finalization' => $this->finalizeNonProductExport($complaintId),
        ];
    }

    public function retryNonProduct(int $complaintId, array $files): array
    {
        $complaint = ['success' => true, 'inserted_id' => $complaintId];
        if (empty($files['attachments']['name'][0])) {
            return [
                'complaint' => $complaint,
                'attachments' => false,
                'finalization' => $this->finalizeNonProductExport($complaintId),
            ];
        }

        $response = $this->apiClient->postMultipart(
            '/material-complaints/' . $complaintId . '/attachments',
            [],
            ['attachments' => $files['attachments']]
        );
        if (!$response['success']) {
            return ['complaint' => $complaint, 'attachments' => $response, 'finalization' => null];
        }

        return [
            'complaint' => $complaint,
            'attachments' => $response,
            'finalization' => $this->finalizeNonProductExport($complaintId),
        ];
    }

    private function finalizeNonProductExport(int $complaintId): array
    {
        return $this->apiClient->post('/material-complaints/' . $complaintId . '/finalize-export', []);
    }

    public function getPresignedUrl($uuid)
    {
        return $this->apiClient->get("/material-complaints/attachments/{$uuid}/presigned-url");
    }
}
