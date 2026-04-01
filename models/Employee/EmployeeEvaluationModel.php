<?php

namespace App\User\Models\Employee;

class EmployeeEvaluationModel
{
    private ?int    $id;
    private ?int    $idSchedule;
    private ?int    $idEmployee;
    private ?string $employeeName;
    private ?string $evaluatedDate;
    private ?string $startHour;
    private ?string $endHour;
    private int     $rating;
    private ?string $note;
    private ?int    $evaluatedBy;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(array $data)
    {
        $this->id            = isset($data['id'])           ? (int)$data['id']           : null;
        $this->idSchedule    = isset($data['id_schedule'])  ? (int)$data['id_schedule']  : null;
        $this->idEmployee    = isset($data['id_employee'])  ? (int)$data['id_employee']  : null;
        $this->employeeName  = $data['employee_name']       ?? null;
        $this->evaluatedDate = $data['evaluated_date']      ?? null;
        $this->startHour     = $data['start_hour']          ?? null;
        $this->endHour       = $data['end_hour']            ?? null;
        $this->rating        = isset($data['rating'])       ? (int)$data['rating']        : 0;
        $this->note          = $data['note']                ?? null;
        $this->evaluatedBy   = isset($data['evaluated_by']) ? (int)$data['evaluated_by'] : null;
        $this->createdAt     = $data['created_at']          ?? null;
        $this->updatedAt     = $data['updated_at']          ?? null;
    }

    public function getId(): ?int            { return $this->id; }
    public function getIdSchedule(): ?int    { return $this->idSchedule; }
    public function getIdEmployee(): ?int    { return $this->idEmployee; }
    public function getEmployeeName(): ?string { return $this->employeeName; }
    public function getEvaluatedDate(): ?string { return $this->evaluatedDate; }
    public function getStartHour(): ?string  { return $this->startHour; }
    public function getEndHour(): ?string    { return $this->endHour; }
    public function getRating(): int         { return $this->rating; }
    public function getNote(): ?string       { return $this->note; }
    public function getEvaluatedBy(): ?int   { return $this->evaluatedBy; }
    public function getCreatedAt(): ?string  { return $this->createdAt; }
    public function getUpdatedAt(): ?string  { return $this->updatedAt; }

    /**
     * Zwraca ocenę jako ciąg gwiazdek, np. "★★★☆☆" dla rating=3.
     */
    public function getStars(): string
    {
        $filled = str_repeat('★', max(0, min(5, $this->rating)));
        $empty  = str_repeat('☆', max(0, 5 - $this->rating));
        return $filled . $empty;
    }
}

