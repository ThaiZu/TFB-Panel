<?php

namespace App\User\Models\Demands;

/**
 * DemandSocialMediaModel - Social Media publication request details
 * Related to: demand.type = 'SOCIAL_MEDIA'
 * Table: demand_social_media
 */
class DemandSocialMediaModel
{
    private ?int    $id;
    private ?int    $demandId;
    private ?string $subject;
    private ?string $contentType;
    private ?array  $platforms;
    private ?string $description;
    private ?string $visualNotes;
    private ?string $deadlineDate;

    public function __construct(array $data)
    {
        $this->id           = $data['id']           ?? null;
        $this->demandId     = $data['demand_id']    ?? null;
        $this->subject      = $data['subject']      ?? null;
        $this->contentType  = $data['content_type'] ?? null;
        $this->platforms    = is_string($data['platforms'] ?? null)
                                ? json_decode($data['platforms'], true)
                                : ($data['platforms'] ?? []);
        $this->description  = $data['description']  ?? null;
        $this->visualNotes  = $data['visual_notes'] ?? null;
        $this->deadlineDate = $data['deadline_date'] ?? null;
    }

    public function getId(): ?int           { return $this->id; }
    public function getDemandId(): ?int     { return $this->demandId; }
    public function getSubject(): ?string   { return $this->subject; }
    public function getContentType(): ?string { return $this->contentType; }
    public function getPlatforms(): array   { return $this->platforms ?? []; }
    public function getDescription(): ?string { return $this->description; }
    public function getVisualNotes(): ?string { return $this->visualNotes; }
    public function getDeadlineDate(): ?string { return $this->deadlineDate; }

    /**
     * Get content type label (translated)
     */
    public function getContentTypeLabel(): string
    {
        return match ($this->contentType) {
            'photo'     => 'Photo',
            'video'     => 'Vidéo',
            'carousel'  => 'Carrousel',
            'story'     => 'Story',
            'reel'      => 'Reel',
            'event'     => 'Événement / Promo',
            default     => $this->contentType ?? '—',
        };
    }

    /**
     * Get platforms as comma-separated string
     */
    public function getPlatformsString(): string
    {
        return implode(', ', $this->platforms ?? []);
    }
}

