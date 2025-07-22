<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class PackController extends Controller
{
    private $packService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->packService = $serviceFactory->createMaterialPackagingService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function getBySupplierAndMaterial($idSupplier, $idMaterial)
    {

        if(isset($_GET['include']) && $_GET['include'] == "price") {
            $resp = $this->packService->getByShopAndSupplierAndMaterialWithPrice($idSupplier, $idMaterial);
        } else {
            $resp = $this->packService->getBySupplierAndMaterial($idSupplier, $idMaterial);
        }

        return $this->json($resp);
    }

    public function getPacksPossibleToSaleInShopByMaterial($idMaterial)
    {
        $resp = $this->packService->getPacksPossibleToSaleInShopByMaterial($idMaterial);

        return $this->json($resp);
    }

    public function updatePrice($idSupplier, $idPackaging)
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->packService->updatePrice($idSupplier, $idPackaging, $data);
        return $this->json($response, $response['code']);
    }

    public function newPack()
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->packService->newPack($data);
        return $this->json($response, $response['code']);
    }

    public function editPackSupplierConnection($idSupplier, $idPack)
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->packService->editPackSupplierConnection($idSupplier, $idPack, $data);
        return $this->json($response, $response['code']);
    }

}