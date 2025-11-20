<?php
namespace App\User\Models\Product\Evidence;


use App\User\Models\Shop\ShopModel;

class WasteEvidenceModel implements \JsonSerializable
{
    private WasteSummaryModel $period_summary;
    private array $waste_categories = [];
    private ShopModel $shop;
    private array $waste_products = [];

    public function __construct($data)
    {
        $this->period_summary = new WasteSummaryModel($data['period_summary'] ?? []);
        $this->shop = new ShopModel($data['shop'] ?? []);
        $this->waste_products = array_map(
            fn($item) => WasteProductModel::fromArray($data),
            $data['products'] ?? []
        );
        $this->waste_categories = array_map(
            fn($item) => WasteCategoryModel::fromArray($item),
            $data['grouped_products'] ?? []
        );
    }

    public function jsonSerialize(): mixed
    {
        return [
            'period_summary' => $this->period_summary,
            'waste_categories' => $this->waste_categories,
            'shop' => $this->shop,
            'waste_products' => $this->waste_products,
        ];
    }

    public function getPeriodSummary(): WasteSummaryModel
    {
        return $this->period_summary;
    }
    public function getWasteCategories(): array
    {
        return $this->waste_categories;
    }
    public function getShop(): ShopModel
    {
        return $this->shop;
    }
    public function getWasteProducts(): array
    {
        return $this->waste_products;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function getGlobalTopReason(): ?array
    {
        $reasonTotals = [];

        foreach ($this->waste_categories as $category) {
            foreach ($category->getProducts() as $product) {

                $reason = $product->getTopReason();
                $count  = $product->getTopReasonCount();

                if (!$reason || $count <= 0) {
                    continue;
                }

                if (!isset($reasonTotals[$reason])) {
                    $reasonTotals[$reason] = 0;
                }

                $reasonTotals[$reason] += $count;
            }
        }

        if (empty($reasonTotals)) {
            return null;
        }

        // sort descending
        arsort($reasonTotals);

        // return top: [reason => count]
        $topReason = array_key_first($reasonTotals);

        return [
            'reason' => $topReason,
            'count'  => $reasonTotals[$topReason]
        ];
    }
}