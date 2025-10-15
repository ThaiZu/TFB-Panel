<?php
namespace App\User\Services\KnowledgeBase;

use App\User\Repositories\KnowledgeBase\KnowledgeBaseResourceRepository;

class KnowledgeBaseResourceService
{
    public function __construct(
        private KnowledgeBaseResourceRepository $knowledgeBaseResourceRepository
    )
    {
    }

    //crud
    public function getByShop()
    {
        return $this->knowledgeBaseResourceRepository->getByShop(\GlobalRegistry::get('user')->getIdShop());
    }


}