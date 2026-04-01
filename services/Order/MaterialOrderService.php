<?php
namespace App\User\Services;

use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\MaterialOrderRepository;
use App\User\Repositories\MaterialRepository;


class MaterialOrderService {
    private $materialOrderRepository;

    public function __construct(
        MaterialOrderRepository $materialOrderRepository
    ) {
        $this->materialOrderRepository = $materialOrderRepository;
    }

    public function insert($idSupplier, $data, $sendToProduction = false){
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        $idShop = \GlobalRegistry::get('user')->getIdShop();

        return $this->materialOrderRepository->insert($idShop, $idSupplier, $data);
    }

    public function getDeliveredOrderSummary($idOrder)
    {
        return $this->materialOrderRepository->getDeliveredOrderSummary($idOrder);
    }

    public function saveDelivery($idOrder, $data){
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->materialOrderRepository->saveDelivery($idOrder, $data);
    }

    public function patch($idOrder, $data){
        return $this->materialOrderRepository->patch($idOrder, $data);
    }

    public function sendEmail($idOrder, $data){
        return $this->materialOrderRepository->sendEmail($idOrder, $data);
    }

    public function getPDFData($idOrder)
    {
        return $this->materialOrderRepository->getPDFData($idOrder);
    }

    public function getByStatus(array $status, ?int $idMaterial = null)
    {
        $orders = $this->materialOrderRepository->getByStatus(
            \GlobalRegistry::get('user')->getIdShop(),
            $status,
            $idMaterial
        );

        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_pending_orders"));
        }
        return $orders;
    }

    public function getOrderedMaterials()
    {
        return $this->materialOrderRepository->getOrderedMaterials(
            \GlobalRegistry::get('user')->getIdShop()
        );
    }

    public function getWithProducts($idOrder)
    {
        $orders = $this->materialOrderRepository->getById($idOrder, true);
        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_elements"));
        }
        return $orders;
    }
    public function getWithProductsAndInTransit($idOrder)
    {
        $orders = $this->materialOrderRepository->getById($idOrder, true, true);
        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_elements"));
        }
        return $orders;
    }

//    public function sendToProduction($idOrder, $data)
//    {
//        return $this->materialOrderRepository->sendToProduction($idOrder, $data);
//    }

    public function sortProductsByName($products)
    {
        usort($products, function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        return $products;
    }

    public function handleReportPDF($response)
    {
        $filename = htmlspecialchars($response['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}");
        header('Content-Length: '.strlen($response['data']));

        echo $response['data'];
    }

    public function splitBySupplierType($orders)
    {
        $data = [
            'integrated' => [],
            'standard' => []
        ];

        if(count($orders) > 0){
            foreach ($orders as $order) {
                if($order->integratedSupplier()) {
                    $data['integrated'][] = $order;
                } else {
                    $data['standard'][] = $order;
                }
            }
        }

        return $data;
    }

    public function getOrderProformaPresignedURL($idOrder)
    {
        return $this->materialOrderRepository->getOrderProformaPresignedURL($idOrder);
    }
}