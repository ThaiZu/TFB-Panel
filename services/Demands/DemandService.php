<?php

namespace App\User\Services\Demands;

use App\User\Models\Demands\DemandModel;
use App\User\Repositories\Demands\DemandAttachmentRepository;
use App\User\Repositories\Demands\DemandCommentRepository;
use App\User\Repositories\Demands\DemandRepository;
use App\User\Repositories\Demands\DemandStatusHistoryRepository;

class DemandService
{
    public const ALLOWED_STATUSES = [
        'NEW', 'IN_PROGRESS', 'IN_REVIEW', 'APPROVED', 'PUBLISHED', 'REJECTED',
    ];

    public const ALLOWED_TYPES = ['SOCIAL_MEDIA', 'NEW_PRODUCT', 'SAAS_DEV'];

    public const ALLOWED_PRIORITIES = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'video/mp4',
        'application/pdf',
    ];

    private const MAX_FILES = 10;

    public function __construct(
        private DemandRepository              $demandRepository,
        private DemandAttachmentRepository    $attachmentRepository,
        private DemandCommentRepository       $commentRepository,
        private DemandStatusHistoryRepository $historyRepository,
    ) {}

    // ----------------------------------------------------------------
    // Scoped helpers (uses GlobalRegistry for current user)
    // ----------------------------------------------------------------

    private function getShopId(): ?int
    {
        $user = \GlobalRegistry::get('user');
        return $user ? $user->getIdShop() : null;
    }

    private function isAdmin(): bool
    {
        $user = \GlobalRegistry::get('user');
        return $user && strtolower($user->getRole()) === 'admin';
    }

    // ----------------------------------------------------------------
    // READ
    // ----------------------------------------------------------------

    public function list(array $filters = []): array
    {
        $shopId = $this->isAdmin() ? null : $this->getShopId();
        return $this->demandRepository->search($filters, $shopId);
    }

    public function getById(int $id, $include = []): ?DemandModel
    {
        return $this->demandRepository->findById($id, $include);
    }

    public function stats(): array
    {
        $shopId = $this->isAdmin() ? null : $this->getShopId();
        return $this->demandRepository->stats($shopId);
    }

    public function getAttachments(int $demandId): array
    {
        return $this->attachmentRepository->listByDemand($demandId);
    }

    public function getComments(int $demandId): array
    {
        return $this->commentRepository->listByDemand($demandId);
    }

    public function getStatusHistory(int $demandId): array
    {
        return $this->historyRepository->listByDemand($demandId);
    }

    // ----------------------------------------------------------------
    // WRITE
    // ----------------------------------------------------------------

    /**
     * Validate and create a demand.
     *
     * @param string $type  One of ALLOWED_TYPES
     * @param array  $data  Form fields
     * @param array  $files $_FILES style array (optional)
     * @return array  ['success' => bool, 'errors' => [], 'inserted_id' => int|null]
     */
    public function createDemand(string $type, array $data, array $files = []): array
    {
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return ['success' => false, 'errors' => ['Invalid demand type.']];
        }

        $errors = $this->validateCommon($data);

        $errors = match ($type) {
            'SOCIAL_MEDIA' => array_merge($errors, $this->validateSocialMedia($data)),
            'NEW_PRODUCT'  => array_merge($errors, $this->validateNewProduct($data)),
            'SAAS_DEV'     => array_merge($errors, $this->validateSaasDev($data)),
            default        => $errors,
        };

        $fileErrors = $this->validateFiles($files);
        $errors     = array_merge($errors, $fileErrors);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Auto-populate shop_id from GlobalRegistry
        $shopId = $this->getShopId();
        if (!$shopId) {
            return ['success' => false, 'errors' => ['Unable to determine shop ID.']];
        }

        // Build API payload with title, description, meta structure
        $payload = [
            'type'        => $type,
            'demandeur'   => $data['demandeur'] ?? '',
            'email'       => $data['email'] ?? '',
            'shop_id'     => $shopId,
        ];

        // Extract title and description based on type, pack rest into meta
        switch ($type) {
            case 'SOCIAL_MEDIA':
                $payload['title'] = $data['subject'] ?? '';
                $payload['description'] = $data['description'] ?? '';
                $payload['meta'] = [
                    'content_type' => $data['content_type'] ?? '',
                    'platforms' => $data['platforms'] ?? [],
                    'visual_notes' => $data['visual_notes'] ?? '',
                    'deadline_date' => $data['deadline_date'] ?? null,
                ];
                break;

            case 'NEW_PRODUCT':
                $payload['title'] = $data['product_name'] ?? '';
                $payload['description'] = $data['product_description'] ?? '';
                $payload['meta'] = [
                    'category' => $data['category'] ?? '',
                    'expected_volume' => $data['expected_volume'] ?? '',
                    'estimated_price_gross' => $data['estimated_price_gross'] ?? null,
                    'context_motivation' => $data['context_motivation'] ?? '',
                ];
                break;

            case 'SAAS_DEV':
                $payload['title'] = $data['title'] ?? '';
                $payload['description'] = $data['description'] ?? '';
                $payload['meta'] = [
                    'role' => $data['role'] ?? '',
                    'request_types' => $data['request_types'] ?? [],
                    'expected_benefit' => $data['expected_benefit'] ?? '',
                    'priority' => $data['priority'] ?? 'MEDIUM',
                    'notes' => $data['notes'] ?? '',
                ];
                break;
        }

        $result = $this->demandRepository->create($payload, $files);

        return $result;
    }

    public function updateStatus(int $id, string $status, ?string $comment = null): array
    {
        if (!$this->isAdmin()) {
            return ['success' => false, 'code' => 403, 'errors' => ['Forbidden.']];
        }

        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            return ['success' => false, 'errors' => ['Invalid status value.']];
        }

        return $this->demandRepository->updateStatus($id, $status, $comment);
    }

    public function addComment(int $demandId, array $payload): array
    {
        if (!$this->isAdmin()) {
            return ['success' => false, 'code' => 403, 'errors' => ['Forbidden.']];
        }

        $body = trim($payload['body'] ?? '');
        if (empty($body)) {
            return ['success' => false, 'errors' => ['Comment body is required.']];
        }

        $user = \GlobalRegistry::get('user');

        return $this->commentRepository->add($demandId, [
            'body'        => htmlspecialchars($body, ENT_QUOTES, 'UTF-8'),
            'is_internal' => (bool)($payload['is_internal'] ?? true),
            'author_name' => $user ? $user->getDisplayName() : 'Admin',
        ]);
    }

    public function downloadAttachment(int $attachmentId): array
    {
        return $this->demandRepository->downloadAttachment($attachmentId);
    }

    // ----------------------------------------------------------------
    // Validation helpers
    // ----------------------------------------------------------------

    private function validateCommon(array $d): array
    {
        $errors = [];

        if (empty($d['demandeur'])) {
            $errors[] = 'demandeur is required.';
        }

        if (empty($d['email']) || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email is required.';
        }

        // shop_id is auto-populated from GlobalRegistry, no manual validation needed here

        return $errors;
    }

    private function validateSocialMedia(array $d): array
    {
        $errors = [];

        if (empty($d['subject'])) {
            $errors[] = 'Subject is required for Social Media demand.';
        }

        if (empty($d['content_type'])) {
            $errors[] = 'Content type is required for Social Media demand.';
        }

        return $errors;
    }

    private function validateNewProduct(array $d): array
    {
        $errors = [];

        if (empty($d['product_name'])) {
            $errors[] = 'Product name is required.';
        }

        if (empty($d['product_description'])) {
            $errors[] = 'Product description is required.';
        }

        return $errors;
    }

    private function validateSaasDev(array $d): array
    {
        $errors = [];

        if (empty($d['title'])) {
            $errors[] = 'Title is required for SaaS Dev demand.';
        }

        if (empty($d['description'])) {
            $errors[] = 'Description is required for SaaS Dev demand.';
        }

        if (isset($d['priority']) && !in_array($d['priority'], self::ALLOWED_PRIORITIES, true)) {
            $errors[] = 'Invalid priority value.';
        }

        return $errors;
    }

    private function validateFiles(array $files): array
    {
        $errors = [];

        if (empty($files)) {
            return $errors;
        }

        $fileList = $files['attachments'] ?? $files;

        $count = is_array($fileList['name'] ?? null) ? count($fileList['name']) : 1;

        if ($count > self::MAX_FILES) {
            $errors[] = 'Maximum ' . self::MAX_FILES . ' files allowed.';
            return $errors;
        }

        $names  = is_array($fileList['name'] ?? null) ? $fileList['name']  : [$fileList['name']];
        $types  = is_array($fileList['type'] ?? null) ? $fileList['type']  : [$fileList['type']];
        $errs   = is_array($fileList['error'] ?? null) ? $fileList['error'] : [$fileList['error']];

        foreach ($names as $i => $name) {
            if (($errs[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $mime = $types[$i] ?? '';
            if (!in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
                $errors[] = "File \"{$name}\" has an unsupported type ({$mime}).";
            }
        }

        return $errors;
    }
}
