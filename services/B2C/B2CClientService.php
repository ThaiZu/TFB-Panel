<?php

namespace App\User\Services\B2C;

use App\User\Repositories\B2C\B2CClientRepository;

final class B2CClientService
{
    private const FIELDS = [
        'name', 'surname', 'phone', 'email', 'street', 'street_number',
        'city', 'zip', 'comment',
    ];

    public function __construct(private B2CClientRepository $repository)
    {
    }

    public function create(int $shopId, array $input): array
    {
        if ($shopId <= 0) {
            return ['success' => false, 'code' => 403, 'description' => 'Shop access required'];
        }

        $data = [];
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            if (!is_string($input[$field]) && $input[$field] !== null) {
                return ['success' => false, 'code' => 422, 'description' => 'Invalid client data'];
            }
            $data[$field] = trim((string) $input[$field]);
        }

        if (($data['surname'] ?? '') === '' || ($data['phone'] ?? '') === '') {
            return ['success' => false, 'code' => 422, 'description' => 'Surname and phone are required'];
        }

        return $this->repository->create($shopId, $data);
    }
}
