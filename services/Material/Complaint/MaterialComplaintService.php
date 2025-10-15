<?php
namespace App\User\Services\Material\Complaint;

use App\User\Repositories\Material\Complaint\MaterialComplaintRepository;

class MaterialComplaintService
{

    private MaterialComplaintRepository $materialComplaintRepository;

    public function __construct(
        MaterialComplaintRepository $materialComplaintRepository
    )
    {
        $this->materialComplaintRepository = $materialComplaintRepository;
    }

    public function getAllReasons()
    {
        return $this->materialComplaintRepository->getAllReasons();
    }

    public function insert($data, $files)
    {
        return $this->materialComplaintRepository->insert($data, $files);
    }

    public function getAll()
    {
        return $this->materialComplaintRepository->getAll(\GlobalRegistry::get('user')->getIdShop());
    }

    function getPresignedURL($uuid)
    {
        return $this->materialComplaintRepository->getPresignedURL($uuid);
    }
}
