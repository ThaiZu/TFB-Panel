<?php

namespace App\User\Models\Demands;

class DemandAttachmentModel
{
    private ?int    $id;
    private ?int    $demandId;
    private ?string $filename;
    private ?string $storedName;
    private ?string $mimeType;
    private ?int    $sizeBytes;
    private ?string $createdAt;

    public function __construct(array $data)
    {
        $this->id         = $data['id']          ?? null;
        $this->demandId   = $data['demand_id']   ?? null;
        $this->filename   = $data['filename']    ?? null;
        $this->storedName = $data['stored_name'] ?? null;
        $this->mimeType   = $data['mime_type']   ?? null;
        $this->sizeBytes  = $data['size_bytes']  ?? null;
        $this->createdAt  = $data['created_at']  ?? null;
    }

    public function getId(): ?int         { return $this->id; }
    public function getDemandId(): ?int   { return $this->demandId; }
    public function getFilename(): ?string { return $this->filename; }
    public function getStoredName(): ?string { return $this->storedName; }
    public function getMimeType(): ?string { return $this->mimeType; }
    public function getSizeBytes(): ?int  { return $this->sizeBytes; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
