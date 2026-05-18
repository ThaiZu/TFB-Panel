<?php
namespace App\User\Repositories\Cases;
use App\User\Core\ApiClient;
/**
 * Repozytorium modułu Cases w aplikacji panel.
 * Proxy do API:
 *  - POST   /cases
 *  - POST   /cases/{id}/attachments
 *  - GET    /cases (lista)
 *  - GET    /cases/{id} (szczegóły)
 *  - GET    /cases/stats (statystyki)
 *  - GET    /attachments/{id}/presigned-url (URL do pobrania pliku)
 */
class CaseRequestRepository
{
    public function __construct(private ApiClient $apiClient) {}
    /**
     * Tworzy nowy case_request w API.
     * Jeśli przekazano pliki, uploaduje je do nowo utworzonego case'a.
     */
    public function create(array $payload, array $files = []): array
    {
        $result = $this->apiClient->post('/cases', $payload);
        if (!($result['success'] ?? false)) {
            return $result;
        }
        $caseId = $result['inserted_id'] ?? null;
        if ($caseId && !empty($files['attachments']['name'][0])) {
            $uploadResult = $this->apiClient->postMultipart(
                "/cases/{$caseId}/attachments",
                [],
                $files
            );
            $result['attachments'] = $uploadResult;
        }
        return $result;
    }
    /**
     * Lista zgłoszeń (z filtrami).
     * @param array{status?:string, area_key?:string, q?:string} $filters
     */
    public function list(array $filters = []): array
    {
        $qs = http_build_query(array_filter($filters, fn($v) => $v !== null && $v !== ''));
        $endpoint = '/cases' . ($qs !== '' ? '?' . $qs : '');
        $response = $this->apiClient->get($endpoint);
        // ApiClient::get zwraca tablicę z polami success/data/code lub bezpośrednio dane —
        // konwencja zgodna z DemandRepository: zwracamy listę pod 'data'.
        return is_array($response) ? $response : [];
    }
    /**
     * Szczegóły pojedynczego zgłoszenia (z załącznikami).
     */
    public function getById(int $id): array
    {
        $response = $this->apiClient->get("/cases/{$id}?include=attachments");

        return is_array($response) ? $response : [];
    }
    /**
     * Statystyki zgłoszeń (total + by_status + by_area).
     */
    public function getStats(): array
    {
        $response = $this->apiClient->get('/cases/stats');
        return is_array($response) ? $response : [];
    }
    /**
     * Presigned URL do pobrania załącznika (np. podgląd obrazu w modalu).
     */
    public function getAttachmentUrl(int $attachmentId): array
    {
        $response = $this->apiClient->get("/attachments/{$attachmentId}/presigned-url");
        return is_array($response) ? $response : [];
    }
}
