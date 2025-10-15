<?php
namespace App\User\Models\Materials\Complaint;

class ComplaintFileModel
{
    private $uuid;
    private $original_name;
    private $mime_type;
    private $s3_key;
    private $size_bytes;
    private $checksum_sha256;
    private $issued_at;

    public function __construct(array $data)
    {
        $this->uuid = $data['uuid'] ?? null;
        $this->original_name = $data['original_name'] ?? null;
        $this->mime_type = $data['mime_type'] ?? null;
        $this->s3_key = $data['s3_key'] ?? null;
        $this->size_bytes = $data['size_bytes'] ?? null;
        $this->checksum_sha256 = $data['checksum_sha256'] ?? null;
        $this->issued_at = $data['issued_at'] ?? null;
    }

    public function getUuid()
    {
        return $this->uuid;
    }

    public function getOriginalName()
    {
        return $this->original_name;
    }

    public function getMimeType()
    {
        return $this->mime_type;
    }

    public function getS3Key()
    {
        return $this->s3_key;
    }

    public function getSizeBytes()
    {
        return $this->size_bytes;
    }

    public function getChecksumSha256()
    {
        return $this->checksum_sha256;
    }

    public function getIssuedAt()
    {
        return $this->issued_at;
    }


    
}