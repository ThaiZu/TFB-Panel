<?php
namespace App\User\Repositories\Attachment;


use App\User\Core\ApiClient;
use App\User\Models\Attachment\AttachmentPresignedUrlModel;

class AttachmentRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getPresignedUrl($id)
    {
        $res = $this->apiClient->get("/attachments/$id/presigned-url");
        return $res['data'] ? new AttachmentPresignedUrlModel($res['data']) : null;
    }
}