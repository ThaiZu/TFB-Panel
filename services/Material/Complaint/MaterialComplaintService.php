<?php
namespace App\User\Services\Material\Complaint;

use App\User\Repositories\Attachment\AttachmentRepository;
use App\User\Repositories\Material\Complaint\MaterialComplaintRepository;

class MaterialComplaintService
{

    private MaterialComplaintRepository $materialComplaintRepository;

    public function __construct(
        MaterialComplaintRepository $materialComplaintRepository,
        private AttachmentRepository $attachmentRepository,
    )
    {
        $this->materialComplaintRepository = $materialComplaintRepository;
    }

    public function getAllReasons()
    {
        return $this->materialComplaintRepository->getAllReasons();
    }

    public function getNonProductReasons()
    {
        return $this->materialComplaintRepository->getNonProductReasons();
    }

    public function insert($data, $files)
    {
        return $this->materialComplaintRepository->insert($data, $files);
    }

    public function insertNonProduct($data, $files)
    {
        return $this->materialComplaintRepository->insertNonProduct($data, $files);
    }

    public function retryNonProduct(int $complaintId, array $files)
    {
        return $this->materialComplaintRepository->retryNonProduct($complaintId, $files);
    }

    public function getAll()
    {
        return $this->materialComplaintRepository->getAll(\GlobalRegistry::get('user')->getIdShop());
    }

    function getPresignedURL($id)
    {
        return $this->attachmentRepository->getPresignedURL($id);
    }
}
