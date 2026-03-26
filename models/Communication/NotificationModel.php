<?php
namespace App\User\Core\Models\Communication;

use App\User\Core\NotificationRouteMap;

class NotificationModel implements \JsonSerializable
{
    private int $id;
    private string $title;
    private string $message;
    private string $priority;
    private ?string $action_url;
    private ?string $action_label;
    private ?string $last_read_at;
    private int $read_count;
    private ?string $source_type;
    // batch extra fields (populated when source_type = price_change_batch)
    private ?int    $batch_id;
    private ?int    $batch_supplier_id;
    private ?string $batch_status;
    private ?string $batch_read_at;
    private ?int    $batch_item_count;

    public function __construct($data)
    {
        $this->id           = $data['id'] ?? 0;
        $this->title        = $data['title'] ?? "";
        $this->message      = $data['message'] ?? "";
        $this->priority     = $data['priority'] ?? "info";
        $this->action_label = !empty($data['action_label']) ? $data['action_label'] : null;
        $this->last_read_at = $data['last_read_at'] ?? null;
        $this->read_count   = (int)($data['read_count'] ?? 0);
        $this->source_type  = $data['source_type'] ?? null;
        // batch fields
        $this->batch_id          = isset($data['batch_id'])          ? (int)$data['batch_id']          : null;
        $this->batch_supplier_id = isset($data['batch_supplier_id']) ? (int)$data['batch_supplier_id'] : null;
        $this->batch_status      = $data['batch_status']  ?? null;
        $this->batch_read_at     = $data['batch_read_at'] ?? null;
        $this->batch_item_count  = isset($data['batch_item_count'])  ? (int)$data['batch_item_count']  : null;

        $rawActionUrl = $data['action_url'] ?? null;
        $sourceId     = isset($data['source_id']) && $data['source_id'] ? (int)$data['source_id'] : null;
        $sourceType   = $data['source_type'] ?? null;

        if (!empty($rawActionUrl)) {
            if (str_starts_with($rawActionUrl, '/')) {
                // Bezpośredni URL — użyj wprost
                $this->action_url = $rawActionUrl;
            } else {
                // Klucz symboliczny — zawsze używamy source_id jako identyfikatora zasobu.
                // Dla price_change_batch source_id = batch_id (nie notification_id).
                $this->action_url = NotificationRouteMap::resolve($rawActionUrl, $sourceId);
            }
        } else {
            // Fallback: generuj URL na podstawie source_type + source_id
            if ($sourceType) {
                $this->action_url = NotificationRouteMap::resolve($sourceType, $sourceId);
            } else {
                $this->action_url = null;
            }
        }
    }

    public function jsonSerialize(): array {
        return get_object_vars($this);
    }


    public function getId(): int
    {
        return $this->id;
    }
    public function getTitle(): string
    {
        return $this->title;
    }
    public function getMessage(): string
    {
        return $this->message;
    }
    public function getPriority(): string
    {
        return $this->priority;
    }
    public function getActionUrl(): ?string
    {
        return $this->action_url;
    }
    public function getActionLabel(): ?string
    {
        return $this->action_label;
    }
    public function getLastReadAt(): ?string  { return $this->last_read_at; }
    public function getReadCount(): int       { return $this->read_count; }
    public function getSourceType(): ?string  { return $this->source_type; }
    public function getBatchId(): ?int        { return $this->batch_id; }
    public function getBatchSupplierId(): ?int { return $this->batch_supplier_id; }
    public function getBatchStatus(): ?string { return $this->batch_status; }
    public function getBatchReadAt(): ?string { return $this->batch_read_at; }
    public function getBatchItemCount(): ?int { return $this->batch_item_count; }
}