<?php
namespace App\User\Services\B2B;

use App\User\Models\Client\ClientShopProfileModel;
use App\User\Repositories\B2B\B2BClientRepository;

/**
 * Serwis dla modułu zarządzania klientami B2B.
 *
 * Odpowiada za logikę pobierania listy klientów B2B sklepu
 * oraz operacje na profilu per-sklep (upsert konfiguracji obsługi).
 */
class B2BClientService
{
    public function __construct(private B2BClientRepository $repository, private BelgianCompanyRegister $companies) {}

    /**
     * Zwraca listę klientów B2B dla sklepu z opcjonalnymi filtrami.
     *
     * @param int   $shopId
     * @param array $filters  score, service_mode, client_type, search, limit, offset
     * @return \App\User\Models\ClientModel[]
     */
    public function getClients(int $shopId, array $filters = []): array
    {
        return $this->repository->getList($shopId, $filters);
    }

    /**
     * Zwraca klienta B2B dla sklepu z opcjonalnymi filtrami.
     *
     * @param int   $shopId
     * @param int   $id
     * @param array $filters  score, service_mode, client_type, search, limit, offset
     * @return \App\User\Models\ClientModel[]
     */
    public function getById(int $shopId, int $id, array $filters = []): array
    {
        return $this->repository->getById($shopId, $id, $filters);
    }

    /**
     * Zwraca profil klienta w kontekście sklepu.
     */
    public function getProfile(int $shopId, int $clientId): ?ClientShopProfileModel
    {
        return $this->repository->getProfile($shopId, $clientId);
    }

    /**
     * Zapisuje (upsert) profil klienta per-sklep.
     * Waliduje dane wejściowe przed wysłaniem do API.
     *
     * @param int   $shopId
     * @param int   $clientId
     * @param array $data
     * @return array  Odpowiedź API z kluczami success, code, message
     */
    public function saveProfile(int $shopId, int $clientId, array $data): array
    {
        $allowed = [
            'score'          => $data['score'] ?? null,
            'client_type'    => $data['client_type'] ?? null,
            'service_mode'   => $data['service_mode'] ?? null,
            'credit_enabled' => isset($data['credit_enabled']) ? (bool)$data['credit_enabled'] : null,
            'credit_limit'   => isset($data['credit_limit']) ? (float)$data['credit_limit'] : null,
        ];

        // Usuń pola z null — nie nadpisuj danych których nie wysyłamy
        $payload = array_filter($allowed, fn($v) => $v !== null);

        if (empty($payload)) {
            return ['success' => false, 'code' => 422, 'message' => panelMessage('nothing_to_save')];
        }

        return $this->repository->upsertProfile($shopId, $clientId, $payload);
    }

    /**
     * Zwraca historię zamówień klienta w kontekście danego sklepu (live z api).
     */
    public function getOrderHistory(int $shopId, int $clientId, int $limit = 20): ?array
    {
        return $this->repository->getOrderHistory($shopId, $clientId, $limit);
    }

    /**
     * Pobiera oficjalne dane firmy bez sprawdzania lokalnej bazy: firma belgijska z rejestru BCE,
     * pozostałe (lub gdy rejestr nie odpowiada) z VIES.
     */
    public function viesFetch(int $shopId, string $vatNumber): array
    {
        $company = $this->companies->find($vatNumber);
        return $company !== null ? ['success' => true, 'data' => $company]
            : $this->repository->viesFetch($shopId, BelgianCompanyRegister::vat($vatNumber));
    }

    /**
     * Weryfikuje numer VAT w VIES przez API.
     * Zwraca dane firmy lub informację o istniejącym kliencie.
     */
    public function vatLookup(int $shopId, string $vatNumber): array
    {
        return $this->repository->vatLookup($shopId, $vatNumber);
    }
    /**
     * Tworzy nowego klienta B2B na podstawie numeru VAT.
     * Jeśli klient już istnieje — zwraca jego dane z flagą already_added.
     */
    public function createFromVat(int $shopId, string $vatNumber): array
    {
        return $this->repository->createFromVat($shopId, $vatNumber);
    }

    /**
     * Częściowa aktualizacja danych podstawowych klienta B2B.
     * Dozwolone pola: company_name, tax_number, street, street_number, city, zip, email, phone.
     */
    public function updateBasicData(int $shopId, int $clientId, array $data): array
    {
        return $this->repository->updateBasicData($shopId, $clientId, $data);
    }
}
