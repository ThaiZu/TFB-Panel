<?php

namespace App\User\Core\Models\Email;

class EmailTemplateModel
{
    private ?int $id;
    private string $email_type;
    private string $locale;
    private string $subject;
    private string $body;
    private string $franchisee_additional_body;
    private string $franchisor_additional_body;
    private string $bc;
    private string $bcc;

    public function __construct($data)
    {
        $this->id = $data['id'] ?? null;
        $this->email_type = $data['email_type'] ?? "";
        $this->locale = $data['locale'] ?? 'fr';
        $this->subject = $data['subject'] ?? "";
        $this->body = $data['body'] ?? "";
        $this->franchisee_additional_body = $data['franchisee_additional_body'] ?? '';
        $this->franchisor_additional_body = $data['franchisor_additional_body'] ?? '';
        $this->bc = $data['bc'] ?? '';
        $this->bcc = $data['bcc'] ?? '';
    }

    public function getId(): ?int
    {
        return $this->id;
    }
    public function getEmailType(): string
    {
        return $this->email_type;
    }
    public function getLocale(): string
    {
        return $this->locale;
    }
    public function getSubject(): string
    {
        return $this->subject;
    }
    public function getBody(): string
    {
        return $this->body;
    }
    public function getFranchiseeAdditionalBody(): string
    {
        return $this->franchisee_additional_body;
    }
    public function getFranchisorAdditionalBody(): string
    {
        return $this->franchisor_additional_body;
    }
    public function getBc(): string
    {
        return $this->bc;
    }
    public function getBcc(): string
    {
        return $this->bcc;
    }
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

}
