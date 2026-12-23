<?php

namespace App\User\Controllers\Material\Complaint;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Material\Complaint\MaterialComplaintService;
use App\User\Services\MaterialOrderService;
use App\User\Services\MaterialSupplierService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class ComplaintController extends Controller
{
    public function __construct(
        private MaterialComplaintService $complaintService,
        private MaterialOrderService $materialOrderService,
        private MaterialSupplierService $materialSupplierService,

    ) {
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
        if ($screen = ShopDashboardScreen::data('complaints', 'pdb_claims', 'produits')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['complaints'] = $this->complaintService->getAll();
        //sort by created_at desc
        usort($data['complaints'], function ($a, $b) {
            return strtotime($b->getCreatedAt()) - strtotime($a->getCreatedAt());
        });
        $data['complaint_reasons'] = $this->complaintService->getAllReasons();
        $data['filterStatus'] = $_GET['status'] ?? 'all';

        $this->view("order/complaint/overview", $data);
    }

    public function nonProduct()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($screen = ShopDashboardScreen::data('complaints', 'pdb_claims', 'hors'))) { $this->view('shop-dashboard/index', $screen); return; }
        $data['retryComplaintId'] = null;
        $data['retryUploadRequired'] = false;
        $data['complaint_reasons'] = $this->complaintService->getNonProductReasons();
        $data['suppliers'] = $this->materialSupplierService->getAll();
        $data['orders'] = $this->safeFetch([$this->materialOrderService, 'getByStatus'], $this->errors, [['DELIVERED']]);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $files = $_FILES ?? [];
            $retryComplaintId = (int) ($_POST['retry_complaint_id'] ?? 0);
            $retryUploadRequired = ($_POST['retry_upload_required'] ?? '0') === '1';
            $hasAttachments = !empty($files['attachments']['name'][0]);

            if ($retryComplaintId > 0 && $retryUploadRequired && !$hasAttachments) {
                $this->errors[] = panelMessage('attachments_again');
                $data['retryComplaintId'] = $retryComplaintId;
                $data['retryUploadRequired'] = true;
                $this->view('order/complaint/non_product', $data);
                return;
            }

            $res = $retryComplaintId > 0
                ? $this->complaintService->retryNonProduct($retryComplaintId, $files)
                : $this->complaintService->insertNonProduct($_POST, $files);
            if (
                $res['complaint']['success']
                && ($res['attachments'] === false || ($res['attachments']['success'] ?? false))
                && ($res['finalization']['success'] ?? false)
            ) {
                header('Location: ' . ROOT . '/material-complaints');
                exit;
            }
            if (!empty($res['complaint']['inserted_id'])) {
                $data['retryComplaintId'] = (int) $res['complaint']['inserted_id'];
                $data['retryUploadRequired'] = ($res['attachments'] !== false && !($res['attachments']['success'] ?? false));
            }
            foreach (['complaint', 'attachments', 'finalization'] as $key) {
                if (!empty($res[$key]['description'])) $this->errors[] = $res[$key]['description'];
            }
        }
        $this->view('order/complaint/non_product', $data);
    }

    public function ajaxGetPresignedUrl($id)
    {
        $resp = $this->complaintService->getPresignedURL($id);
        return $this->json($resp);
    }

}
