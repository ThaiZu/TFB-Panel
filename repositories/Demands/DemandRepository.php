<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandModel;

class DemandRepository
{
    public function __construct(private ApiClient $apiClient) {}

    // ----------------------------------------------------------------
    // READ
    // ----------------------------------------------------------------

    /**
     * Fetch all demands (admin) or demands for a given shop (franchise).
     *
     * @param array $filters  Keys: status, type, search, shop_id, page, per_page
     * @param int|null $shopId  Null = admin view (all); int = franchise view (scoped)
     */
    public function search(array $filters = [], ?int $shopId = null): array
    {
        $endpoint = $shopId
            ? "/shops/{$shopId}/demands"
            : "/demands";

        $response = $this->apiClient->where($endpoint, $filters);

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new DemandModel($item);
            }
        }

        return $objects;
    }

    public function findById(int $id, $include = []): ?DemandModel
    {
        $queryStr = $include ? "?include=" . implode(",", $include) : "";

        $response = $this->apiClient->get("/demands/{$id}$queryStr");

        if (isset($response['data']) && is_array($response['data'])) {
            return new DemandModel($response['data']);
        }

        return null;
    }

    /**
     * Summary statistics: total, new, in_progress, published etc.
     */
    public function stats(?int $shopId = null): array
    {
        $endpoint = $shopId
            ? "/shops/{$shopId}/demands/stats"
            : "/demands/stats";

        $response = $this->apiClient->get($endpoint);

        return $response['data'] ?? [];
    }

    // ----------------------------------------------------------------
    // WRITE
    // ----------------------------------------------------------------

    public function create(array $fields, array $files = []): array
    {
        // 1. Utwórz demand
        $resInsert = $this->apiClient->post('/demands', $fields);

        if (!$resInsert['success']) {
            return [
                'success' => false,
                'code' => $resInsert['code'] ?? 400,
                'message' => $resInsert['message'] ?? 'Failed to create demand',
                'description' => $resInsert['description'] ?? null,
                'errors' => $resInsert['error'] ?? [],
            ];
        }

        $insertedId = $resInsert['inserted_id'] ?? null;

        // 2. Upload załączników (jeśli są)
        $attachmentsInfo = [
            'uploaded' => [],
            'failed' => [],
        ];

        if (!empty($files) && isset($files['attachments']) && !empty($files['attachments']['name'][0])) {
            $cleanFiles = $files['attachments'];
            $validIndices = array_keys(array_filter($cleanFiles['error'], fn($err) => $err === UPLOAD_ERR_OK));

            if (!empty($validIndices)) {
                // Przebuduj $files dla tylko poprawnych plików
                foreach ($cleanFiles as $key => $values) {
                    $cleanFiles[$key] = array_values(array_intersect_key($values, array_flip($validIndices)));
                }

                $attachmentResponse = $this->apiClient->postMultipart(
                    "/demands/{$insertedId}/attachments",
                    [],
                    ['attachments' => $cleanFiles]
                );

                if ($attachmentResponse['success'] ?? false) {
                    $uploadedData = $attachmentResponse['inserted_id'] ?? [];
                    $attachmentsInfo['uploaded'] = $uploadedData['uploaded'] ?? [];
                    $attachmentsInfo['failed'] = $uploadedData['failed'] ?? [];
                } else {
                    // Błąd uploadu załączników - ale demand został utworzony
                    $attachmentsInfo['failed'] = array_map(
                        fn($name) => $name,
                        $cleanFiles['name'] ?? []
                    );
                }
            }
        }

        // 3. Zwróć zunifikowaną odpowiedź
        return [
            'success' => true,
            'inserted_id' => $insertedId,
            'message' => $resInsert['message'] ?? 'Demand created successfully',
            'attachments' => $attachmentsInfo,
            'code' => 201,
        ];
    }

    /**
     * Filter out empty file uploads (error code 4 = UPLOAD_ERR_NO_FILE)
     */
    private function filterEmptyFiles(array $files): array
    {
        if (empty($files)) {
            return [];
        }

        $filtered = [];

        foreach ($files as $key => $file) {
            // Handle multiple files (array structure)
            if (isset($file['error']) && is_array($file['error'])) {
                $hasValidFiles = false;
                $cleanFile = [
                    'name' => [],
                    'type' => [],
                    'tmp_name' => [],
                    'error' => [],
                    'size' => [],
                ];

                foreach ($file['error'] as $index => $error) {
                    // Skip files with UPLOAD_ERR_NO_FILE (4)
                    if ($error === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    $hasValidFiles = true;
                    $cleanFile['name'][] = $file['name'][$index] ?? '';
                    $cleanFile['type'][] = $file['type'][$index] ?? '';
                    $cleanFile['tmp_name'][] = $file['tmp_name'][$index] ?? '';
                    $cleanFile['error'][] = $error;
                    $cleanFile['size'][] = $file['size'][$index] ?? 0;
                }

                if ($hasValidFiles) {
                    $filtered[$key] = $cleanFile;
                }
            }
            // Handle single file
            elseif (isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $filtered[$key] = $file;
            }
        }

        return $filtered;
    }

    public function updateStatus(int $id, string $status, ?string $comment = null): array
    {
        return $this->apiClient->patch("/demands/{$id}/status", [
            'status'  => $status,
            'comment' => $comment,
        ]);
    }

    public function downloadAttachment(int $attachmentId): array
    {
        // Pobierz plik z API - endpoint powinien zwrócić surowe dane pliku
        $response = $this->apiClient->get("/file-attachments/{$attachmentId}/download", false);

        if (!$response['success']) {
            return [
                'success' => false,
                'code' => $response['code'] ?? 404,
                'description' => $response['description'] ?? 'File not found',
            ];
        }

        return [
            'success' => true,
            'data' => $response['data'],
            'filename' => $response['filename'] ?? 'download',
            'code' => 200,
        ];
    }
}
