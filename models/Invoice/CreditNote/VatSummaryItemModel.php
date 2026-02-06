<?php
namespace App\User\Models\Invoice\CreditNote;

use JsonSerializable;

class VatSummaryItemModel implements JsonSerializable
{
    private $rate;
    private $net;
    private $vat;
    private $gross;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }

    public function getRate() { return $this->rate; }
    public function getNet() { return $this->net; }
    public function getVat() { return $this->vat; }
    public function getGross() { return $this->gross; }
}
