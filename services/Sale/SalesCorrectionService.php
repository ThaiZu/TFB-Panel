<?php

namespace App\User\Services\Sale;

use App\User\Models\Sale\SalesCorrectionDetailsModel;
use App\User\Models\Sale\TransactionCorrectionStateModel;
use App\User\Repositories\Sale\SalesCorrectionRepository;
use GlobalRegistry;

class SalesCorrectionService
{
    private const STATUSES = ['SETTLED', 'CANCELLED'];
    private const DISPOSITIONS = ['WASTE', 'CUSTOMER_KEEPS_PRODUCT', 'RETURN_TO_STOCK'];

    private const REFUND_PAYMENT_TYPES = [
        ['id' => 1, 'code' => 'CASH', 'translation_key' => 'payment_cash'],
        ['id' => 2, 'code' => 'CARD', 'translation_key' => 'payment_card'],
        ['id' => 15, 'code' => 'WEBSHOP', 'translation_key' => 'payment_webshop'],
    ];

    public function __construct(private SalesCorrectionRepository $salesCorrectionRepository)
    {
    }

    public function getStatuses(): array
    {
        return self::STATUSES;
    }

    public function getDispositions(): array
    {
        return self::DISPOSITIONS;
    }

    public function getRefundPaymentTypes(): array
    {
        return self::REFUND_PAYMENT_TYPES;
    }

    public function normalizeFilters(array $input): array
    {
        return [
            'created_from' => trim((string)($input['created_from'] ?? '')),
            'created_to' => trim((string)($input['created_to'] ?? '')),
            'sale_from' => trim((string)($input['sale_from'] ?? '')),
            'sale_to' => trim((string)($input['sale_to'] ?? '')),
            'status' => strtoupper(trim((string)($input['status'] ?? ''))),
            'ticket_key' => trim((string)($input['ticket_key'] ?? '')),
            'employee' => trim((string)($input['employee'] ?? '')),
            'refund_payment_type' => trim((string)($input['refund_payment_type'] ?? '')),
            'page' => max(1, (int)($input['page'] ?? 1)),
            'per_page' => min(100, max(1, (int)($input['per_page'] ?? 25))),
        ];
    }

    public function getList(array $filters): array
    {
        $response = $this->salesCorrectionRepository->getByShop(
            (int)GlobalRegistry::get('user')->getIdShop(),
            $this->stripEmptyFilters($filters)
        );

        return [
            'success' => $response['success'] ?? false,
            'items' => $response['data']['items'] ?? [],
            'pagination' => $response['data']['pagination'] ?? ['page' => 1, 'per_page' => 25, 'total' => 0, 'total_pages' => 1],
            'description' => $response['description'] ?? null,
            'code' => $response['code'] ?? 500,
        ];
    }

    public function getTransactionState(int $transactionId): array
    {
        $response = $this->salesCorrectionRepository->getTransactionState($transactionId);

        return [
            'success' => $response['success'] ?? false,
            'state' => ($response['success'] ?? false) ? new TransactionCorrectionStateModel($response['data']) : null,
            'description' => $response['description'] ?? null,
            'code' => $response['code'] ?? 500,
        ];
    }

    public function create(int $transactionId, array $payload): array
    {
        $items = [];
        foreach (($payload['items'] ?? []) as $item) {
            $quantity = trim((string)($item['quantity'] ?? ''));
            if ($quantity === '' || (float)$quantity <= 0) {
                continue;
            }

            $items[] = [
                'id_transaction_product' => (int)($item['id_transaction_product'] ?? 0),
                'quantity' => $quantity,
            ] + (array_key_exists('return_allocation',$item) ? ['return_allocation'=>$item['return_allocation']] : []);
        }

        return $this->salesCorrectionRepository->create($transactionId, [
            'reason' => trim((string)($payload['reason'] ?? '')),
            'id_refund_payment_type' => (int)($payload['id_refund_payment_type'] ?? 0),
            'disposition' => strtoupper(trim((string)($payload['disposition'] ?? 'WASTE'))),
            'idempotency_key' => trim((string)($payload['idempotency_key'] ?? '')),
            'items' => $items,
        ]);
    }

    public function getDetails(int $id): array
    {
        $response = $this->salesCorrectionRepository->getDetails($id);

        return [
            'success' => $response['success'] ?? false,
            'correction' => ($response['success'] ?? false) ? new SalesCorrectionDetailsModel($response['data']) : null,
            'description' => $response['description'] ?? null,
            'code' => $response['code'] ?? 500,
        ];
    }

    public function cancel(int $id, string $reason): array
    {
        return $this->salesCorrectionRepository->cancel($id, trim($reason));
    }

    public function getDocument(int $id): array
    {
        return $this->salesCorrectionRepository->getDocument($id);
    }

    private function stripEmptyFilters(array $filters): array
    {
        return array_filter($filters, static fn($value): bool => $value !== '' && $value !== null);
    }
}
