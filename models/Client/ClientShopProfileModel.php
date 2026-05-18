<?php
namespace App\User\Models\Client;

/**
 * Model profilu klienta B2B w kontekście konkretnego sklepu.
 *
 * Przechowuje wyłącznie dane konfiguracyjne zarządzane ręcznie przez operatora:
 * - typ klienta, tryb obsługi, limit kredytowy, scoring A/B/C/D.
 *
 * Dane globalne klienta (adres, NIP, etc.) są w ClientModel.
 * Metryki historyczne (zamówienia, obrót, ostatnia data) są pobierane
 * on-demand z api przy otwarciu drawera — nie są przechowywane tutaj.
 */
class ClientShopProfileModel implements \JsonSerializable
{
    private ?int    $id;
    private int     $clientId;
    private int     $shopId;
    private ?string $clientType;
    private ?string $serviceMode;
    private bool    $creditEnabled;
    private ?float  $creditLimit;
    private ?string $score;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(array $data)
    {
        $this->id            = isset($data['id']) ? (int)$data['id'] : null;
        $this->clientId      = (int)($data['client_id'] ?? 0);
        $this->shopId        = (int)($data['shop_id'] ?? 0);
        $this->clientType    = $data['client_type'] ?? null;
        $this->serviceMode   = $data['service_mode'] ?? null;
        $this->creditEnabled = (bool)($data['credit_enabled'] ?? false);
        $this->creditLimit   = isset($data['credit_limit']) ? (float)$data['credit_limit'] : null;
        $this->score         = $data['score'] ?? null;
        $this->createdAt     = $data['created_at'] ?? null;
        $this->updatedAt     = $data['updated_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'             => $this->id,
            'client_id'      => $this->clientId,
            'shop_id'        => $this->shopId,
            'client_type'    => $this->clientType,
            'service_mode'   => $this->serviceMode,
            'credit_enabled' => $this->creditEnabled,
            'credit_limit'   => $this->creditLimit,
            'score'          => $this->score,
            'created_at'     => $this->createdAt,
            'updated_at'     => $this->updatedAt,
        ];
    }

    public function getId(): ?int             { return $this->id; }
    public function getClientId(): int        { return $this->clientId; }
    public function getShopId(): int          { return $this->shopId; }
    public function getClientType(): ?string  { return $this->clientType; }
    public function getServiceMode(): ?string { return $this->serviceMode; }
    public function isCreditEnabled(): bool   { return $this->creditEnabled; }
    public function getCreditLimit(): ?float  { return $this->creditLimit; }
    public function getScore(): ?string       { return $this->score; }
    public function getCreatedAt(): ?string   { return $this->createdAt; }
    public function getUpdatedAt(): ?string   { return $this->updatedAt; }
}

