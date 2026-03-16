<?php

namespace App\User\Models\Demands;

/**
 * DemandSaasDevModel - SaaS development request details
 * Related to: demand.type = 'SAAS_DEV'
 * Table: demand_saas_dev
 */
class DemandSaasDevModel
{
    private ?int    $id;
    private ?int    $demandId;
    private ?string $role;
    private ?array  $requestTypes;
    private ?string $title;
    private ?string $description;
    private ?string $expectedBenefit;
    private ?string $priority;
    private ?string $notes;

    public function __construct(array $data)
    {
        $this->id              = $data['id']              ?? null;
        $this->demandId        = $data['demand_id']       ?? null;
        $this->role            = $data['role']            ?? null;
        $this->requestTypes    = is_string($data['request_types'] ?? null)
                                    ? json_decode($data['request_types'], true)
                                    : ($data['request_types'] ?? []);
        $this->title           = $data['title']           ?? null;
        $this->description     = $data['description']     ?? null;
        $this->expectedBenefit = $data['expected_benefit'] ?? null;
        $this->priority        = $data['priority']        ?? 'MEDIUM';
        $this->notes           = $data['notes']           ?? null;
    }

    public function getId(): ?int             { return $this->id; }
    public function getDemandId(): ?int       { return $this->demandId; }
    public function getRole(): ?string        { return $this->role; }
    public function getRequestTypes(): array  { return $this->requestTypes ?? []; }
    public function getTitle(): ?string       { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getExpectedBenefit(): ?string { return $this->expectedBenefit; }
    public function getPriority(): ?string    { return $this->priority; }
    public function getNotes(): ?string       { return $this->notes; }

    /**
     * Get role label (translated)
     */
    public function getRoleLabel(): string
    {
        return match ($this->role) {
            'franchisee' => 'Franchisé',
            'manager'    => 'Manager',
            'employee'   => 'Employé',
            default      => $this->role ?? '—',
        };
    }

    /**
     * Get priority label with color class
     */
    public function getPriorityBadgeClass(): string
    {
        return match ($this->priority) {
            'CRITICAL' => 'badge bg-danger',
            'HIGH'     => 'badge bg-warning text-dark',
            'MEDIUM'   => 'badge bg-info',
            'LOW'      => 'badge bg-secondary',
            default    => 'badge bg-light text-dark',
        };
    }

    /**
     * Get priority label (translated)
     */
    public function getPriorityLabel(): string
    {
        return match ($this->priority) {
            'CRITICAL' => 'Critique',
            'HIGH'     => 'Haute',
            'MEDIUM'   => 'Moyenne',
            'LOW'      => 'Basse',
            default    => $this->priority ?? '—',
        };
    }

    /**
     * Get request types as comma-separated string
     */
    public function getRequestTypesString(): string
    {
        $labels = array_map(function($type) {
            return match($type) {
                'new_feature'   => 'Nouvelle fonctionnalité',
                'bug_fix'       => 'Correction de bug',
                'improvement'   => 'Amélioration',
                'integration'   => 'Intégration',
                'report'        => 'Rapport',
                'access_rights' => 'Droits d\'accès',
                'other'         => 'Autre',
                default         => $type,
            };
        }, $this->requestTypes ?? []);

        return implode(', ', $labels);
    }
}

