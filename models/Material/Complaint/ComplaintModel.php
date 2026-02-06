<?php
namespace App\User\Models\Materials\Complaint;

use App\Employee\app\Models\Attachment\AttachmentMetaModel;
use App\User\Models\Attachment\AttachmentPresignedUrlModel;

class ComplaintModel
{
    private $id;
    private $id_shop;
    private $id_material;
    private $material_name;
    private $supplier_name;
    private $reason_code;
    private $description;
    private $order_key;
    private $status;
    private $created_at;
    private $updated_at;
    private $reason_name;
    private $files = [];
    private $attachments = [];

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->supplier_name = $data['supplier_name'] ?? null;
        $this->reason_code = $data['reason_code'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->order_key = $data['order_key'] ?? null;
        $this->reason_name = $data['reason_name'] ?? null;

        if (isset($data['attachments']) && !empty($data['attachments'])) {
            foreach ($data['attachments'] as $file) {
                $this->attachments[] = new AttachmentMetaModel($file);
            }
        }
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'id_material' => $this->id_material,
            'material_name' => $this->material_name,
            'supplier_name' => $this->supplier_name,
            'reason_code' => $this->reason_code,
            'description' => $this->description,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'reason_name' => $this->reason_name,
            'order_key' => $this->order_key,
            'files' => $this->files,
            'attachments' => $this->attachments,
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    public function getIdShop()
    {
        return $this->id_shop;
    }

    public function getIdMaterial()
    {
        return $this->id_material;
    }


    public function getMaterialName()
    {
        return $this->material_name;
    }


    public function getSupplierName()
    {
        return $this->supplier_name;
    }

    public function getReasonCode()
    {
        return $this->reason_code;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    public function getUpdatedAt()
    {
        return $this->updated_at;
    }


    public function getReasonName()
    {
        return $this->reason_name;
    }
    public function getOrderKey()
    {
        return $this->order_key;
    }

    public function getFiles()
    {
        return $this->files;
    }

    public function getAttachments()
    {
        return $this->attachments;
    }
}