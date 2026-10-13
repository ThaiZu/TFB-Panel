<?php
namespace App\User\Interfaces\Product;

interface IRecipeElement
{
    public function getName(): string;
    public function getType(): string;
    public function getRecipeQuantity(): float;
    public function getIdUnit(): int;
    public function getUnitName(): string;
    public function getAllergens(): array;
    public function getCalculatedReqPriceNet(): ?float;
    public function getCalculatedReqPriceGross(): ?float;
}
