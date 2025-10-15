<?php

namespace App\User\Controllers\Material\Complaint;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Material\Complaint\MaterialComplaintService;
use App\User\Services\MaterialOrderService;
use App\User\Services\MaterialSupplierService;

class ComplaintController extends Controller
{

    private MaterialComplaintService $complaintService;
    private MaterialOrderService $materialOrderService;
    private MaterialSupplierService $materialSupplierService;


    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialOrderService = $serviceFactory->createMaterialOrderService();
        $this->complaintService = $serviceFactory->createMaterialComplaintService();
        $this->materialSupplierService = $serviceFactory->createMaterialSupplierService();
    }

    public function byOrderAndMaterial($idOrder, $idMaterial)
    {
        $data['complaint_reasons'] = $this->complaintService->getAllReasons();

        $data['order'] = $this->materialOrderService->getDeliveredOrderSummary($idOrder);
        $data['supplier'] = $this->materialSupplierService->getById($data['order']->getIdSupplier());
        $products = $data['order']->getProducts();
        $data['material'] = null;
        foreach ($products as $product) {
            if ($product->getIdMaterial() == $idMaterial) {
                $data['material'] = $product;
                break;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] == "POST") {

            $files = [];
            if(isset($_FILES))
            {
                $files = $_FILES;
            }
            $res = $this->complaintService->insert($_POST, $files);

            if (
                ($res['complaint']['success'] && is_array($res['attachments']) && $res['attachments']['success']) ||
                ($res['complaint']['success'] && ($res['attachments'] === null || $res['attachments'] === false))
            ) {
                header('Location: ' . ROOT . '/material-complaints');
                exit;
            } else {
                if(isset($res['complaint']['description']) && $res['complaint']['description'] != "")
                {
                    $this->errors[] = $res['complaint']['description'];
                }

                if(isset($res['attachments']['description']) && $res['attachments']['description'] != "")
                {
                    $this->errors[] = $res['attachments']['description'];
                }
            }
        }

        $this->view("order/complaint/from_order", $data);
    }

    public function overview()
    {
        $data['complaints'] = $this->complaintService->getAll();
        //sort by created_at desc
        usort($data['complaints'], function ($a, $b) {
            return strtotime($b->getCreatedAt()) - strtotime($a->getCreatedAt());
        });
        $data['complaint_reasons'] = $this->complaintService->getAllReasons();

        $this->view("order/complaint/overview", $data);
    }

    public function ajaxGetPresignedUrl($uuid)
    {
        $resp = $this->complaintService->getPresignedURL($uuid);
        return $this->json($resp, $resp['code']);
    }

}
