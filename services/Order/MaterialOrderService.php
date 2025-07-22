<?php
namespace App\User\Services;

use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\MaterialOrderRepository;
use App\User\Repositories\MaterialRepository;


class MaterialOrderService {
    private $materialOrderRepository;


    public function __construct(MaterialOrderRepository $materialOrderRepository) {
        $this->materialOrderRepository = $materialOrderRepository;
    }

    public function insert($idSupplier, $data){
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->materialOrderRepository->insert(\GlobalRegistry::get('user')->getIdShop(), $idSupplier, $data);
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

    public function getByStatus($status)
    {
        $orders = $this->materialOrderRepository->getByStatus(\GlobalRegistry::get('user')->getIdShop() ,$status);
        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_pending_orders"));
        }
        return $orders;
    }

    public function getWithProducts($idOrder)
    {
        $orders = $this->materialOrderRepository->getById($idOrder, true);
        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_elements"));
        }
        return $orders;
    }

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
        header("Content-Disposition: attachment; filename={$filename}.pdf");
        header('Content-Length: '.strlen($response['data']));

        echo $response['data'];
    }
}