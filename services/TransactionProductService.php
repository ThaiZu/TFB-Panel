<?php

namespace App\User\Services;

use App\User\Repositories\TransactionProductRepository;

class TransactionProductService
{
    private $transactionProductRepository;

    /**
     * @param TransactionProductRepository $transactionProductRepository
     */
    public function __construct(
        TransactionProductRepository $transactionProductRepository
    )
    {
        $this->transactionProductRepository = $transactionProductRepository;
    }



    public function update($idTransaction, $data) {
        return $this->transactionProductRepository->patch($idTransaction, $data);
    }

}