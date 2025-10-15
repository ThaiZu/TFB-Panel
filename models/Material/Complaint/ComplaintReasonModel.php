<?php
namespace App\User\Models\Materials\Complaint;

class ComplaintReasonModel
{
    private $code;
    private $name;

       public function __construct(array $data) {
           $this->code = $data['code'] ?? null;
           $this->name = $data['name'] ?? null;
       }

    public function getCode() {
        return $this->code;
    }

    public function getName() {
        return $this->name;
    }
}