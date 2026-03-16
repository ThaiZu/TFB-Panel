<?php

namespace App\User\Controllers\Sale;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class TransactionController extends Controller
{
    private $transactionService;
    private $clientService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->transactionService = $serviceFactory->createTransactionService();
        $this->clientService = $serviceFactory->createClientService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        $data['b2b_clients'] = $this->clientService->getB2BClients();
        $data['b2c_clients'] = $this->clientService->getB2CClients();

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;

        $this->view("sale/transaction", $data);
    }

    public function getTransactions()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');

        if(is_null($date)){
            return $this->json([], 404);
        }

        $resp = $this->transactionService->getByShopAndDate($date);
        return $this->json($resp);
    }

    public function getById($id)
    {
        $includeProducts = false;

        $request = Request::createFromGlobals();
        $include = $request->query->get('include') ?? "";
        $splitted = explode(',', $include);

        if(in_array('products', $splitted)){
            $includeProducts = true;
        }

        $resp = $this->transactionService->getById($id, $includeProducts);
        return $this->json($resp);
    }

    public function updateTransaction($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->transactionService->patch($id, $data);

        return $this->json($resp, $resp['code']);
    }
}