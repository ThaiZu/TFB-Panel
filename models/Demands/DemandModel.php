<?php

namespace App\User\Models\Demands;

use App\Employee\app\Models\Attachment\AttachmentMetaModel;

/**
 * DemandModel - Simplified structure matching API
 *
 * API structure:
 * - Common fields: id, ref, type, status, demandeur, email, shop_id
 * - Main content: title, description
 * - Type-specific data: meta_json (decoded to meta array)
 */
class DemandModel
{
    // Common fields
    private ?int    $id;
    private ?string $ref;
    private ?string $type;              // SOCIAL_MEDIA | NEW_PRODUCT | SAAS_DEV
    private ?string $status;
    private ?string $demandeur;
    private ?string $email;
    private ?int    $shopId;
    private ?string $shopName;
    private ?int    $createdByUserId;
    private ?string $createdAt;
    private ?string $updatedAt;

    // Main content
    private ?string $title;
    private ?string $description;

    // Type-specific data (parsed from meta_json)
    private array $meta = [];
    private array $attachments = [];
    private array $comments    = [];
    private array $history     = [];

    public function __construct(array $data)
    {
        $this->id              = $data['id']                ?? null;
        $this->ref             = $data['ref']               ?? null;
        $this->type            = $data['type']              ?? null;
        $this->status          = $data['status']            ?? 'NEW';
        $this->demandeur       = $data['demandeur']         ?? null;
        $this->email           = $data['email']             ?? null;
        $this->shopId          = isset($data['shop_id']) ? (int)$data['shop_id'] : null;
        $this->shopName        = $data['shop_name']      ?? null;
        $this->createdByUserId = isset($data['created_by_user_id']) ? (int)$data['created_by_user_id'] : null;
        $this->createdAt       = $data['created_at']        ?? null;
        $this->updatedAt       = $data['updated_at']        ?? null;

        $this->title           = $data['title']             ?? null;
        $this->description     = $data['description']       ?? null;

        // Parse meta_json if present
        if (isset($data['meta_json']) && is_string($data['meta_json'])) {
            $this->meta = json_decode($data['meta_json'], true) ?: [];
        } elseif (isset($data['meta']) && is_array($data['meta'])) {
            $this->meta = $data['meta'];
        }

        // demandeur i email są przechowywane w meta_json
        $this->demandeur = $data['demandeur'] ?? $this->meta['demandeur'] ?? null;
        $this->email     = $data['email']     ?? $this->meta['email']     ?? null;

        if (isset($data['attachments']) && !empty($data['attachments'])) {
            foreach ($data['attachments'] as $file) {
                $this->attachments[] = new AttachmentMetaModel($file);
            }
        }

        if (isset($data['comments']) && is_array($data['comments'])) {
            foreach ($data['comments'] as $comment) {
                $this->comments[] = new DemandCommentModel($comment);
            }
        }

        if (isset($data['history']) && is_array($data['history'])) {
            foreach ($data['history'] as $entry) {
                $this->history[] = new DemandStatusHistoryModel($entry);
            }
        }
    }

    // Common getters
    public function getId(): ?int           { return $this->id; }
    public function getRef(): ?string       { return $this->ref; }
    public function getType(): ?string      { return $this->type; }
    public function getStatus(): ?string    { return $this->status; }
    public function getDemandeur(): ?string { return $this->demandeur; }
    public function getEmail(): ?string     { return $this->email; }
    public function getShopId(): ?int          { return $this->shopId; }
    public function getShopName(): ?string     { return $this->shopName; }
    public function getCreatedByUserId(): ?int { return $this->createdByUserId; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    // Content getters
    public function getTitle(): ?string        { return $this->title; }
    public function getDescription(): ?string  { return $this->description; }
    public function getMeta(): array           { return $this->meta; }
    public function getAttachments(): array    { return $this->attachments; }
    public function getComments(): array       { return $this->comments; }
    public function getHistory(): array        { return $this->history; }

    /**
     * Get specific meta field
     */
    public function getMetaField(string $key, $default = null)
    {
        return $this->meta[$key] ?? $default;
    }

    // Helper methods

    /**
     * Display label for the type
     */
    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'SOCIAL_MEDIA'      => 'Publication RS',
            'NEW_PRODUCT'  => 'Nouveau produit',
            'SAAS_DEV'     => 'Développement SaaS',
            default        => $this->type ?? '',
        };
    }

    /**
     * Get primary subject/title for display
     */
    public function getDisplaySubject(): string
    {
        return $this->title ?? '—';
    }

    /**
     * Get deadline (applicable for SOCIAL_MEDIA)
     */
    public function getDeadlineDate(): ?string
    {
        if ($this->type === 'SOCIAL_MEDIA') {
            return $this->getMetaField('deadline_date');
        }
        return null;
    }

    /**
     * Get priority (applicable for SAAS_DEV)
     */
    public function getPriority(): ?string
    {
        if ($this->type === 'SAAS_DEV') {
            return $this->getMetaField('priority');
        }
        return null;
    }

    /**
     * Get platforms (applicable for SOCIAL_MEDIA)
     */
    public function getPlatforms(): array
    {
        if ($this->type === 'SOCIAL_MEDIA') {
            $platforms = $this->getMetaField('platforms', []);
            return is_array($platforms) ? $platforms : [];
        }
        return [];
    }

    /**
     * Get content type (applicable for SOCIAL_MEDIA)
     */
    public function getContentType(): ?string
    {
        if ($this->type === 'SOCIAL_MEDIA') {
            return $this->getMetaField('content_type');
        }
        return null;
    }

    /**
     * Get visual notes (applicable for SOCIAL_MEDIA)
     */
    public function getVisualNotes(): ?string
    {
        if ($this->type === 'SOCIAL_MEDIA') {
            return $this->getMetaField('visual_notes');
        }
        return null;
    }

    /**
     * Get category (applicable for NEW_PRODUCT)
     */
    public function getCategory(): ?string
    {
        if ($this->type === 'NEW_PRODUCT') {
            return $this->getMetaField('category');
        }
        return null;
    }

    /**
     * Get expected volume (applicable for NEW_PRODUCT)
     */
    public function getExpectedVolume(): ?string
    {
        if ($this->type === 'NEW_PRODUCT') {
            return $this->getMetaField('expected_volume');
        }
        return null;
    }

    /**
     * Get estimated price (applicable for NEW_PRODUCT)
     */
    public function getEstimatedPriceGross()
    {
        if ($this->type === 'NEW_PRODUCT') {
            return $this->getMetaField('estimated_price_gross');
        }
        return null;
    }

    /**
     * Get context/motivation (applicable for NEW_PRODUCT)
     */
    public function getContextMotivation(): ?string
    {
        if ($this->type === 'NEW_PRODUCT') {
            return $this->getMetaField('context_motivation');
        }
        return null;
    }

    /**
     * Get role (applicable for SAAS_DEV)
     */
    public function getRole(): ?string
    {
        if ($this->type === 'SAAS_DEV') {
            return $this->getMetaField('role');
        }
        return null;
    }

    /**
     * Get request types (applicable for SAAS_DEV)
     */
    public function getRequestTypes(): array
    {
        if ($this->type === 'SAAS_DEV') {
            $types = $this->getMetaField('request_types', []);
            return is_array($types) ? $types : [];
        }
        return [];
    }

    /**
     * Get expected benefit (applicable for SAAS_DEV)
     */
    public function getExpectedBenefit(): ?string
    {
        if ($this->type === 'SAAS_DEV') {
            return $this->getMetaField('expected_benefit');
        }
        return null;
    }

    /**
     * Get notes (applicable for SAAS_DEV)
     */
    public function getNotes(): ?string
    {
        if ($this->type === 'SAAS_DEV') {
            return $this->getMetaField('notes');
        }
        return null;
    }
}
