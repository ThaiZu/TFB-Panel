<?php

namespace App\User\Services;

use App\User\Exceptions\DataNotFoundException;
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

    public function insert($data) {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_accepting_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->clientOrderRepository->insert($data);
    }

    public function delete($id_order) {
        return $this->clientOrderRepository->delete($id_order);
    }

    public function getEditorOrder(int $id): array
    {
        return $this->clientOrderRepository->getEditorOrder($id);
    }

    public function getById($id_order) {
        return $this->clientOrderRepository->getById($id_order);
    }

    public function getForShop($optionalParams = [], $includeProducts = false) {

        $elems = $this->clientOrderRepository->getByShop(\GlobalRegistry::get('user')->getIdShop(), $includeProducts, $optionalParams);
        if(empty($elems) || !$elems) {
            throw new DataNotFoundException(getMessageDirectTranslation("client_order", "no_orders_for_pickup_date"));
        }
        return $elems;
    }

    public function groupByStatus($orders)
    {
        $ordersGroupedByStatus = [];

        foreach ($orders as $order) {
            $status = $order->getIdOrderStatus();
            $ordersGroupedByStatus[$status][] = $order;
        }
        ksort($ordersGroupedByStatus);

        return $ordersGroupedByStatus;
    }

    public function getOrderStatuses()
    {
        return [
            1 => getDirectTranslation('page', "client", "new_order"),
            2 => getDirectTranslation('page', "client", "completed_order"),
            3 => getDirectTranslation('page', "client", "picked_up_order"),
            4 => getDirectTranslation('page', "client", "unpicked_order"),
            5 => getDirectTranslation('page', "client", "in_production_order"),
        ];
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