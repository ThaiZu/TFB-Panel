<?php
namespace App\User\Controllers\KnowledgeBase;



use App\User\Controllers\Controller;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceCategoryService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceService;
use App\User\Services\ShopService;

class KnowledgeBaseResourceController extends Controller
{
    public function __construct(
        private KnowledgeBaseResourceService $knowledgeBaseResourceService,
        private KnowledgeBaseResourceCategoryService $knowledgeBaseResourceCategoryService
    ){}

    public function overview()
    {
        $data['resources'] = $this->knowledgeBaseResourceService->getByShop();
        $data['categories'] = $this->knowledgeBaseResourceCategoryService->getAll();
        $this->view("knowledge_base/resource/overview", $data);
    }

}