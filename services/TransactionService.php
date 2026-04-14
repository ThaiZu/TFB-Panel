<?php

namespace App\User\Services;

use App\User\Models\DeviceIncomeModel;
use App\User\Repositories\TransactionRepository;

class TransactionService
{
    private $transactionRepository;
    private $deviceService;


    /**
     * @param TransactionRepository $transactionRepository
     */
    public function __construct(
        TransactionRepository $transactionRepository,
        DeviceService $deviceService
    )
    {
        $this->transactionRepository = $transactionRepository;
        $this->deviceService = $deviceService;
    }


    public function getByShopAndDate($date) {
        return $this->transactionRepository->getByShopAndDate(\GlobalRegistry::get('user')->getIdShop(), $date);
    }

    public function patch($id, $data) {
        return $this->transactionRepository->patch($id, $data);
    }

    public function getToInvoice() {
        return $this->transactionRepository->getToInvoice(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getClientsWaitingForInvoice() {
        return $this->transactionRepository->getClientsWaitingForInvoice(\GlobalRegistry::get('user')->getIdShop());
    }


    public function getSplittedClientsOfPendingToInvoice()
    {
        $clients = $this->getClientsWaitingForInvoice();

        $response['b2b'] = [];
        $response['b2c'] = [];

        if(!empty($clients)){
            foreach ($clients as $client){
                if($client->getIsB2B() == 1){
                    if(!isset($response['b2b'][$client->getId()]))
                        $response['b2b'][$client->getId()] = ['id' => $client->getId(), 'name' => $client->getCompanyName()];
                } else {
                    if(!isset($response['b2c'][$client->getId()]))
                        $response['b2c'][$client->getId()] = ['id' => $client->getId(), 'name' => $client->getFullname()];
                }
            }
        }

        return $response;
    }

    public function getListOfClientsWithUngeneratedInvoices()
    {
        $transactions = $this->getToInvoice();

        $clients['b2b'] = [];
        $clients['b2c'] = [];

        if(!empty($transactions)) {
            foreach ($transactions as $transaction) {

                if($transaction->getIsClientB2B() == 1){
                    if(!isset($clients['b2b'][$transaction->getIdClient()]))
                        $clients['b2b'][$transaction->getIdClient()] = ['id' => $transaction->getIdClient(), 'name' => $transaction->getClientName()];
                } else {
                    if(!isset($clients['b2c'][$transaction->getIdClient()]))
                        $clients['b2c'][$transaction->getIdClient()] = ['id' => $transaction->getIdClient(), 'name' => $transaction->getClientName()];
                }

            }
        }

        return $clients;
    }

    public function getListOfClientsWithDeferralPayment()
    {
        return $this->transactionRepository->getClientsWaitingForDeferral(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getNotGeneratedInvoiceTicketsByClient($id_client)
    {
        return $this->transactionRepository->getNotGeneratedInvoiceTicketsByClient(\GlobalRegistry::get('user')->getIdShop(), $id_client);
    }

    public function getDeferralTicketsByClient($id_b2b_client)
    {
        return $this->transactionRepository->getDeferralTicketsByClient(\GlobalRegistry::get('user')->getIdShop(), $id_b2b_client);
    }

    public function getById($id_transaction, $includeProducts = false)
    {
        return $this->transactionRepository->getById($id_transaction, $includeProducts);
    }

    /**
     * Fetches receipt PDF binary for a transaction without an invoice.
     */
    public function getReceiptPdf(int $id): array
    {
        return $this->transactionRepository->getReceiptPdf($id);
    }

    public function getTotalSalesByShopAndDateGroupedByDevice($date)
    {
        $device_income_objects = [];

        $transactions = $this->getByShopAndDate($date);
        if(empty($transactions) || !$transactions) return [];

        $devices = $this->deviceService->getByShop(\GlobalRegistry::get('user')->getIdShop());
        $summary_grouped_by_device = $this->groupTransactionsByDevice($transactions);

        if(!empty($summary_grouped_by_device) && !empty($devices)){
            foreach ($devices as $device) {
                if(!isset($summary_grouped_by_device[$device->getId()])){
                    $device_income_objects[] = new DeviceIncomeModel([
                        'id_device' => $device->getId(),
                        'device_name' => $device->getName(),
                        'id_shop' => \GlobalRegistry::get('user')->getIdShop(),
                        'income_date' => $date,
                        'total_income' => 0,
                        'total_cash_income' => 0,
                        'total_card_income' => 0
                    ]);
                } else {
                    $deviceIncomeObj = $summary_grouped_by_device[$device->getId()];
                    $deviceIncomeObj->setDeviceName($device->getName());

                    $device_income_objects[] = $deviceIncomeObj;
                }
            }
        }

        return $device_income_objects;
    }


    private function groupTransactionsByDevice($transactions){
        $response = [];

        if(!empty($transactions))
        {
            foreach ($transactions as $transaction){
                if(!isset($response[$transaction->getIdDevice()])){



                    $response[$transaction->getIdDevice()] = new DeviceIncomeModel([
                        'id_device' => $transaction->getIdDevice(),
                        'id_shop' => \GlobalRegistry::get('user')->getIdShop(),
                        'income_date' => $transaction->getInsertTimestamp(),
                        'total_income' => 0,
                        'total_cash_income' => 0,
                        'total_card_income' => 0
                    ]);
                }

                $obj = $response[$transaction->getIdDevice()];
                $obj->addTotalIncome($transaction->getTotalGrossAmountAfterDiscount());

                if($transaction->getIdPaymentType() == 1){
                    $obj->addCashIncome($transaction->getTotalGrossAmountAfterDiscount());
                } else if($transaction->getIdPaymentType() == 2){
                    $obj->addCardIncome($transaction->getTotalGrossAmountAfterDiscount());
                }

            }
        }

        return $response;
    }

}