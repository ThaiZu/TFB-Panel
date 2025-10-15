<?php
namespace App\User\Core\Models\Communication;

class NotificationModel implements \JsonSerializable
{
    private int $id;
    private string $title;
    private string $message;
    private string $priority;

    public function __construct($data)
    {
        $this->id = $data['id'] ?? 0;
        $this->title = $data['title'] ?? "";
        $this->message = $data['message'] ?? "";
        $this->priority = $data['priority'] ?? "info";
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
}