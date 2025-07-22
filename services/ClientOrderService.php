<?php

namespace App\User\Services;

use App\User\Repositories\ClientOrderRepository;

class ClientOrderService
{
    private $clientOrderRepository;

    /**
     * @param ClientOrderRepository $clientOrderRepository
     */
    public function __construct(
        ClientOrderRepository $clientOrderRepository
    )
    {
        $this->clientOrderRepository = $clientOrderRepository;
    }

    public function patch($id_order, $data) {
        return $this->clientOrderRepository->patch($id_order, $data);
    }

    public function delete($id_order) {
        return $this->clientOrderRepository->delete($id_order);
    }

    public function getById($id_order) {
        return $this->clientOrderRepository->getById($id_order);
    }

    public function getByPickUpDate($pick_up_date) {
        return $this->clientOrderRepository->getByPickUpDate(\GlobalRegistry::get('user')->getIdShop(), $pick_up_date);
    }

    public function getUnpickedOrders()
    {
        $apiResponse = $this->clientOrderRepository->getUnpickedOrders(\GlobalRegistry::get('user')->getIdShop());
        if(empty($apiResponse) || !$apiResponse) return [];

        $unique_clients = array_unique(array_map(function($data) {
            return $data->getClientName();
        }, $apiResponse));
        sort($unique_clients);


        return ['orders' => $apiResponse, 'unique_clients' => $unique_clients];
    }

    public function getClientsWithOrder()
    {
        return $this->clientOrderRepository->getClientsWithOrder(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getOrderRejectionReasons()
    {
        return $this->clientOrderRepository->getOrderRejectionReasons();
    }


    public function getClientsWithOrderSplittedByType()
    {
        $splitted_clients = ['b2b' => [], 'b2c' => []];
        $clients = $this->getClientsWithOrder();

        if(empty($clients) || !$clients) return $splitted_clients;

        foreach ($clients as $client){
            if($client->getIsB2B() == true || $client->getIsB2B() == 1){
                array_push($splitted_clients['b2b'], $client);
            } else {
                array_push($splitted_clients['b2c'], $client);
            }
        }

        return  $splitted_clients;
    }


}