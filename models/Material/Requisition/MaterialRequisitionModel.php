<?php

namespace App\User\Models;

use App\User\Models\Material\Supplier\ProductOptionModel;

class MaterialRequisitionModel
{

    private $id;
    private $id_shop;
    private $id_employee;
    private $requisition_period_days;
    private $beginning_of_period;
    private $sales_forecast;
    private $type_of_requisition;
    private $status;
    private $created_at;
    private $updated_at;
    private $estimated_value;
    private EmployeeModel $employee;
    private $materials;
    private $available_suppliers = [];

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_employee = $data['id_employee'] ?? null;
        $this->requisition_period_days = $data['requisition_period_days'] ?? null;
        $this->beginning_of_period = $data['beginning_of_period'] ?? null;
        $this->sales_forecast = $data['sales_forecast'] ?? null;
        $this->type_of_requisition = $data['type_of_requisition'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        $this->estimated_value = $data['estimated_value'] ?? null;
        $this->employee = $data['employee'] ?? null;
        $this->materials = $data['materials'] ?? null;
        $this->available_suppliers = $data['available_suppliers'] ?? [];

    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'id_employee' => $this->id_employee,
            'requisition_period_days' => $this->requisition_period_days,
            'beginning_of_period' => $this->beginning_of_period,
            'sales_forecast' => $this->sales_forecast,
            'type_of_requisition' => $this->type_of_requisition,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'estimated_value' => $this->estimated_value,
            'employee' => $this->employee,
            'materials' => $this->materials,
            'available_suppliers' => $this->available_suppliers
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

    public function getIdEmployee()
    {
        return $this->id_employee;
    }

    public function getRequisitionPeriodDays()
    {
        return $this->requisition_period_days;
    }

    public function getBeginningOfPeriod()
    {
        return $this->beginning_of_period;
    }

    public function getSalesForecast()
    {
        return $this->sales_forecast;
    }

    public function getTypeOfRequisition()
    {
        return $this->type_of_requisition;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getCreatedDate()
    {
        return $this->created_at;
    }

    public function getUpdatedDate()
    {
        return $this->updated_at;
    }

    public function getEmployee()
    {
        return $this->employee;
    }

    public function getEstimatedValue()
    {
        return $this->estimated_value;
    }

    public function getMaterials()
    {
        return $this->materials;
    }

    public function getAvailableSuppliers()
    {
        return $this->available_suppliers;
    }

    public function setAvailableSuppliers($suppliers)
    {
        $this->available_suppliers = $suppliers;
    }

    public static function fromArray(array $data): self
    {
        $employee = isset($data['employee'])
            ? EmployeeModel::fromArray($data['employee'])
            : null;

        $materials = array_map(function(array $mat){
            // domyślny pack
            $defaultPack = isset($mat['default_pack'])
                ? MaterialPackExtendedModel::fromArray(
                    $mat['default_pack'],
                    MaterialSupplierModel::fromArray($mat['default_pack']['supplier'])
                )
                : null;

            // wszystkie packi
            $packs = array_map(
                fn($p) => MaterialPackExtendedModel::fromArray(
                    $p,
                    isset($p['supplier'])
                        ? MaterialSupplierModel::fromArray($p['supplier'])
                        : null
                ),
                $mat['packs'] ?? []
            );

            $option = isset($mat['supplier_product_option']) ? new ProductOptionModel($mat['supplier_product_option']) : null;



            return RequisitionItemModel::fromArray($mat, $packs, $defaultPack, $option);
        }, $data['materials'] ?? []);

        // nadpisujemy w raw array, żeby konstruktor dostał już gotowe modele
        $data['employee']  = $employee;
        $data['materials'] = $materials;

        $data['available_suppliers'] = array_map(fn($s) => MaterialSupplierModel::fromArray($s), $data['available_suppliers'] ?? []);

        return new self($data);
    }

}