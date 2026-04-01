<?php

namespace App\User\Models\Demands;

class DemandStatusHistoryModel
{
    private ?int    $id;
    private ?int    $demandId;
    private ?string $oldStatus;
    private ?string $newStatus;
    private ?int    $changedBy;
    private ?string $comment;
    private ?string $createdAt;

    public function __construct(array $data)
    {
        $this->id        = $data['id']                                               ?? null;
        $this->demandId  = $data['demand_id']                                        ?? null;
        $this->oldStatus = $data['status_from'] ?? $data['old_status']              ?? null;
        $this->newStatus = $data['status_to']   ?? $data['new_status']              ?? null;
        $this->changedBy = $data['changed_by_user_id'] ?? $data['changed_by']       ?? null;
        $this->comment   = $data['note']        ?? $data['comment']                 ?? null;
        $this->createdAt = $data['created_at']                                       ?? null;
    }

    public function getId(): ?int          { return $this->id; }
    public function getDemandId(): ?int    { return $this->demandId; }
    public function getOldStatus(): ?string { return $this->oldStatus; }
    public function getNewStatus(): ?string { return $this->newStatus; }
    public function getChangedBy(): ?int   { return $this->changedBy; }
    public function getComment(): ?string  { return $this->comment; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
