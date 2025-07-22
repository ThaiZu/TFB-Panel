<?php
namespace App\User\Models;

/**
 * Model dla produktów w transakcjach
 */
class WithdrawingMoneyModel implements \JsonSerializable {

    private $id;
    private $id_employee;
    private $id_device;
    private $amount;
    private $id_reason;
    private $withdrawing_timestamp;
    private $employee_display_name;
    private $reason_content;


    public function __construct($data) {

        $this->id = $data['id'] ?? null;
        $this->id_employee = $data['id_employee'] ?? null;
        $this->id_device = $data['id_device'] ?? null;
        $this->amount = $data['amount'] ?? null;
        $this->id_reason = $data['id_reason'] ?? null;
        $this->withdrawing_timestamp = $data['withdrawing_timestamp'] ?? null;
        $this->employee_display_name = $data['employee_display_name'] ?? null;
        $this->reason_content = $data['reason_content'] ?? null;

    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_employee' => $this->id_employee,
            'id_device' => $this->id_device,
            'amount' => $this->amount,
            'id_reason' => $this->id_reason,
            'withdrawing_timestamp' => $this->withdrawing_timestamp,
            'employee_display_name' => $this->employee_display_name,
            'reason_content' => $this->reason_content
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdEmployee() {
        return $this->id_employee;
    }

    public function getIdDevice() {
        return $this->id_device;
    }

    public function getAmount() {
        return $this->amount;
    }

    public function getIdReason() {
        return $this->id_reason;
    }

    public function getWithdrawingTimestamp() {
        return $this->withdrawing_timestamp;
    }

    public function getEmployeeDisplayName() {
        return $this->employee_display_name;
    }

    public function getReasonContent() {
        return $this->reason_content;
    }


}
