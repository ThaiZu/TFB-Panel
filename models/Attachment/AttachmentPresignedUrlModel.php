<?php
namespace App\User\Models\Attachment;



class AttachmentPresignedUrlModel implements \JsonSerializable{

    private $url;

    private $expires_at;

    public function __construct($data)
    {
        $this->url = $data['url'] ?? null;
        $this->expires_at = $data['expires_at'] ?? null;
    }

    public function getUrl()
    {
        return $this->url;
    }

    public function getExpiresAt()
    {
        return $this->expires_at;
    }

    public function jsonSerialize(): array {
        return [
            'url' => $this->url,
            'expires_at' => $this->expires_at
        ];
    }

}