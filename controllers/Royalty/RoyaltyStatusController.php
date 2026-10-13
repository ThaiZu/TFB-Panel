<?php

namespace App\User\Controllers\Royalty;

use App\User\Controllers\Controller;
use App\User\Repositories\Royalty\RoyaltyRepository;

class RoyaltyStatusController extends Controller
{
    public function __construct(
        private RoyaltyRepository $royaltyRepository
    ) {}

    /**
     * GET /ajax/royalties/status
     * Lekki endpoint do navbaru i status badge.
     */
    public function ajaxStatus(): void
    {
        $status = $this->safeFetch([$this->royaltyRepository, 'getNavbarStatus'], $this->warnings, null, []);
        $data   = $status['data']['data'] ?? $status['data'] ?? [];

        $this->json([
            'is_blocked'          => (bool) ($data['is_blocked'] ?? false),
            'payment_state'       => $data['payment_state'] ?? 'clear',
            'oldest_due_date'     => $data['oldest_due_date'] ?? null,
            'amount_due'          => (float) ($data['amount_due'] ?? 0),
            'currency'            => $data['currency'] ?? 'EUR',
            'upcoming_invoice_id' => $data['upcoming_invoice_id'] ?? null,
            'upcoming_due_date'   => $data['upcoming_due_date'] ?? null,
            'upcoming_amount_due' => (float) ($data['upcoming_amount_due'] ?? 0),
            'days_until_due'      => $data['days_until_due'] ?? null,
            'overdue_invoice_ids' => $data['overdue_invoice_ids'] ?? [],
        ])->send();
        exit;
    }
}
