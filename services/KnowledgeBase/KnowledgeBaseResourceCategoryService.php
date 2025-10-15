<?php
namespace App\User\Services\KnowledgeBase;

use App\User\Repositories\KnowledgeBase\KnowledgeBaseResourceCategoryRepository;

class KnowledgeBaseResourceCategoryService
{
    public function __construct(
        private KnowledgeBaseResourceCategoryRepository $knowledgeBaseResourceCategoryRepository
    )
    {
    }

    //crud
    public function getAll()
    {
        return $this->knowledgeBaseResourceCategoryRepository->getAll();
    }


}