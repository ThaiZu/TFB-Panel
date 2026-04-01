<?php

namespace App\User\Models\Demands;

class DemandCommentModel
{
    private ?int    $id;
    private ?int    $demandId;
    private ?int    $authorId;
    private ?string $authorName;
    private ?string $body;
    private bool    $isInternal;
    private ?string $createdAt;

    public function __construct(array $data)
    {
        $this->id         = $data['id']                                       ?? null;
        $this->demandId   = $data['demand_id']                                ?? null;
        $this->authorId   = $data['author_user_id'] ?? $data['author_id']    ?? null;
        $this->authorName = $data['author_name']    ?? ($this->authorId ? '#' . $this->authorId : null);
        $this->body       = $data['body']                                     ?? null;
        $this->isInternal = (bool)($data['is_internal']                       ?? true);
        $this->createdAt  = $data['created_at']                               ?? null;
    }

    public function getId(): ?int          { return $this->id; }
    public function getDemandId(): ?int    { return $this->demandId; }
    public function getAuthorId(): ?int    { return $this->authorId; }
    public function getAuthorName(): ?string { return $this->authorName; }
    public function getBody(): ?string     { return $this->body; }
    public function isInternal(): bool     { return $this->isInternal; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
