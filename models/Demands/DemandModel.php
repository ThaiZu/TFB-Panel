<?php

namespace App\User\Models\Demands;

class DemandModel
{
    private ?int    $id;
    private ?string $ref;
    private ?string $type;
    private ?string $status;
    private ?string $demandeur;
    private ?string $email;
    private ?string $pdvName;
    private ?string $subject;
    private ?string $typeContenu;
    private ?array  $platforms;
    private ?string $description;
    private ?string $visualNotes;
    private ?string $deadlineDate;
    private ?string $productName;
    private ?string $category;
    private ?string $productDescription;
    private ?string $expectedVolume;
    private ?float  $estimatedPriceGross;
    private ?string $contextMotivation;
    private ?string $role;
    private ?array  $requestTypes;
    private ?string $title;
    private ?string $expectedBenefit;
    private ?string $priority;
    private ?string $notes;
    private ?int    $createdByUserId;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(array $data)
    {
        $this->id                  = $data['id']                    ?? null;
        $this->ref                 = $data['ref']                   ?? null;
        $this->type                = $data['type']                  ?? null;
        $this->status              = $data['status']                ?? 'NOUVELLE';
        $this->demandeur           = $data['demandeur']             ?? null;
        $this->email               = $data['email']                 ?? null;
        $this->pdvName             = $data['pdv_name']              ?? null;
        $this->subject             = $data['subject']               ?? null;
        $this->typeContenu         = $data['type_contenu']          ?? null;
        $this->platforms           = is_string($data['platforms'] ?? null)
                                        ? json_decode($data['platforms'], true)
                                        : ($data['platforms'] ?? []);
        $this->description         = $data['description']           ?? null;
        $this->visualNotes         = $data['visual_notes']          ?? null;
        $this->deadlineDate        = $data['deadline_date']         ?? null;
        $this->productName         = $data['product_name']          ?? null;
        $this->category            = $data['category']              ?? null;
        $this->productDescription  = $data['product_description']   ?? null;
        $this->expectedVolume      = $data['expected_volume']       ?? null;
        $this->estimatedPriceGross = isset($data['estimated_price_gross'])
                                        ? (float)$data['estimated_price_gross']
                                        : null;
        $this->contextMotivation   = $data['context_motivation']    ?? null;
        $this->role                = $data['role']                  ?? null;
        $this->requestTypes        = is_string($data['request_types'] ?? null)
                                        ? json_decode($data['request_types'], true)
                                        : ($data['request_types'] ?? []);
        $this->title               = $data['title']                 ?? null;
        $this->expectedBenefit     = $data['expected_benefit']      ?? null;
        $this->priority            = $data['priority']              ?? 'MEDIUM';
        $this->notes               = $data['notes']                 ?? null;
        $this->createdByUserId     = $data['created_by_user_id']    ?? null;
        $this->createdAt           = $data['created_at']            ?? null;
        $this->updatedAt           = $data['updated_at']            ?? null;
    }

    public function getId(): ?int           { return $this->id; }
    public function getRef(): ?string       { return $this->ref; }
    public function getType(): ?string      { return $this->type; }
    public function getStatus(): ?string    { return $this->status; }
    public function getDemandeur(): ?string { return $this->demandeur; }
    public function getEmail(): ?string     { return $this->email; }
    public function getPdvName(): ?string   { return $this->pdvName; }
    public function getSubject(): ?string   { return $this->subject; }
    public function getTypeContenu(): ?string { return $this->typeContenu; }
    public function getPlatforms(): array   { return $this->platforms ?? []; }
    public function getDescription(): ?string { return $this->description; }
    public function getVisualNotes(): ?string { return $this->visualNotes; }
    public function getDeadlineDate(): ?string { return $this->deadlineDate; }
    public function getProductName(): ?string { return $this->productName; }
    public function getCategory(): ?string  { return $this->category; }
    public function getProductDescription(): ?string { return $this->productDescription; }
    public function getExpectedVolume(): ?string { return $this->expectedVolume; }
    public function getEstimatedPriceGross(): ?float { return $this->estimatedPriceGross; }
    public function getContextMotivation(): ?string { return $this->contextMotivation; }
    public function getRole(): ?string      { return $this->role; }
    public function getRequestTypes(): array { return $this->requestTypes ?? []; }
    public function getTitle(): ?string     { return $this->title; }
    public function getExpectedBenefit(): ?string { return $this->expectedBenefit; }
    public function getPriority(): ?string  { return $this->priority; }
    public function getNotes(): ?string     { return $this->notes; }
    public function getCreatedByUserId(): ?int { return $this->createdByUserId; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /** Helper: display label for the type */
    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'RS_POST'     => 'Demande RS',
            'NEW_PRODUCT' => 'Nouveau produit',
            'SAAS_DEV'    => 'Développement SaaS',
            default       => $this->type ?? '',
        };
    }

    /** Helper: primary subject / title for display */
    public function getDisplaySubject(): string
    {
        return $this->subject
            ?? $this->productName
            ?? $this->title
            ?? '—';
    }
}
