<?php

namespace App\User\Services;

use App\User\Exceptions\DataNotFoundException;
use App\User\Models\MaterialPackExtendedModel;
use App\User\Models\MaterialSupplierModel;
use App\User\Models\RequisitionItemModel;
use App\User\Repositories\MaterialOrderRepository;
use App\User\Repositories\MaterialRepository;
use App\User\Repositories\MaterialRequisitionRepository;


class MaterialRequisitionService
{
    private $materialRequisitonRepository;


    public function __construct(MaterialRequisitionRepository $materialRequisitonRepository)
    {
        $this->materialRequisitonRepository = $materialRequisitonRepository;
    }

    public function getRequisitionData($data)
    {
        if (!isset($data['requisition_period_days']) || !isset($data['beginning_of_period']) || !isset($data['sales_forecast']) || !isset($data['type_of_requisition'])) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "MISSING_DATA"));
        }
        return $this->materialRequisitonRepository->getRequisitionData(\GlobalRegistry::get("user")->getIdShop(), $data);
    }

    public function insert($data)
    {
        $data['id_employee'] = \GlobalRegistry::get("user")->getId();
        $data['id_shop'] = \GlobalRegistry::get("user")->getIdShop();

        return $this->materialRequisitonRepository->insert(\GlobalRegistry::get("user")->getIdShop(), $data);
    }

    public function update($idRequisition, $data)
    {
        return $this->materialRequisitonRepository->patch($idRequisition, $data);
    }

    public function convertToOrder($idRequisition, $data)
    {
        $data['id_requisition'] = $idRequisition;
        $data['id_employee'] = \GlobalRegistry::get("user")->getId();
        $data['id_shop'] = \GlobalRegistry::get("user")->getIdShop();

        return $this->materialRequisitonRepository->convertToOrder($idRequisition, $data);
    }

    public function getDocument($id)
    {
        return $this->materialRequisitonRepository->getDocument($id);
    }

    public function getAll()
    {
        return $this->materialRequisitonRepository->getAll(\GlobalRegistry::get("user")->getIdShop());
    }

    public function getByStatus($status)
    {
        return $this->materialRequisitonRepository->getByStatus(\GlobalRegistry::get("user")->getIdShop(), $status);
    }

    public function getById($id)
    {
        $requisition = $this->materialRequisitonRepository->getById($id);
        if (!$requisition) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "REQUISITION_NOT_FOUND"));
        }

        return $requisition;
    }

    public function groupRequisitionsByCategory($requisitions)
    {
        usort($requisitions, function ($a, $b) {
            return strcmp($a->getMaterialName(), $b->getMaterialName());
        });

        $groupedRequisitions = [];
        foreach ($requisitions as $requisition) {
            if (!isset($groupedRequisitions[$requisition->getIdCategory()])) {
                $groupedRequisitions[$requisition->getIdCategory()] = [
                    'id_category' => $requisition->getIdCategory(),
                    'category_name' => $requisition->getCategoryName(),
                    'materials' => []
                ];
            }
            $groupedRequisitions[$requisition->getIdCategory()]['materials'][] = $requisition;
        }


        usort($groupedRequisitions, function ($a, $b) {
            return strcmp($a['category_name'], $b['category_name']);
        });
        return $groupedRequisitions;
    }

    public function splitBySourceType($requisitionItems)
    {
        $resp = [
            "central" => [],
            "open" => []
        ];

        foreach ($requisitionItems as $material) {
            if ($material->getSourceType() === "OPEN") {
                $resp["open"][] = $material;
            } else {
                $resp["central"][] = $material;
            }
        }
        return $resp;
    }

    public function groupBySupplier(array $requisitionItems): array
    {
        $groupsBySupplier = [];
        $withoutSupplier = [];

        foreach ($requisitionItems as $material) {

            // ① ZAINICJUJ GRUPY DLA WSZYSTKICH SUPPLIERÓW WYSTĘPUJĄCYCH W PACKACH
            foreach ($material->getPacks() ?? [] as $p) {
                $s = $p->getSupplier();
                $sid = $s->getId();

                if (!isset($groupsBySupplier[$sid])) {
                    $groupsBySupplier[$sid] = [
                        'id_supplier' => $sid,
                        'supplier_name' => $s->getName(),
                        'type' => $s->getType(),
                        'delivery_day_numbers' => $s->getDeliveryDayNumbers(),
                        'lead_time_hours' => $s->getLeadTimeHours(),
                        'categories' => [],   // na razie pusto
                    ];
                }
            }

            // ② DOTYCHCZASOWY WYBÓR PACKA (jak był)
            if ($defaultPack = $material->getDefaultPack()) {
                $pack = $defaultPack;

            } elseif ($packs = $material->getPacks()) {
                $pack = array_reduce(
                    $packs,
                    fn($min, $p) => $min === null
                    || $p->getPackPriceNet() < $min->getPackPriceNet() ? $p : $min
                );

            } else {                    // w ogóle brak packów
                $withoutSupplier[] = $material;
                continue;
            }

            // ③ MATERIAŁ TRAFIA TYLKO DO GRUPY WYBRANEGO SUPPLIERA
            $supplier = $pack->getSupplier();
            $sid = $supplier->getId();

            // kategoria
            $cid = $material->getIdCategory();
            $cname = $material->getCategoryName();

            if (!isset($groupsBySupplier[$sid]['categories'][$cid])) {
                $groupsBySupplier[$sid]['categories'][$cid] = [
                    'id_category' => $cid,
                    'category_name' => $cname,
                    'materials' => [],
                ];
            }
            $groupsBySupplier[$sid]['categories'][$cid]['materials'][] = $material;
        }

        // ④ Uporządkuj kategorie w każdej grupie
        foreach ($groupsBySupplier as &$sup) {
            $sup['categories'] = array_values($sup['categories']);
        }
        unset($sup);

        // ⑤ Przepisz na tablicę numeryczną
        $result = array_values($groupsBySupplier);

        // ⑥ Grupa „bez dostawcy” – bez zmian
        if ($withoutSupplier) {
            $cats = [];
            foreach ($withoutSupplier as $mat) {
                $cid = $mat->getIdCategory();
                $cname = $mat->getCategoryName();
                $cats[$cid]['id_category'] ??= $cid;
                $cats[$cid]['category_name'] ??= $cname;
                $cats[$cid]['materials'][] = $mat;
            }
            $result[] = [
                'id_supplier' => null,
                'supplier_name' => '-',
                'type' => null,
                'categories' => array_values($cats),
            ];
        }

        return $result;
    }

    public function groupByCategory($materials)
    {
        usort($materials, function ($a, $b) {
            return strcmp($a->getMaterialName(), $b->getMaterialName());
        });


        $groupedMaterials = [];
        foreach ($materials as $material) {
            $idCategory = $material->getIdCategory();
            if (!isset($groupedMaterials[$idCategory])) {
                $groupedMaterials[$idCategory] = [
                    'id_category' => $idCategory,
                    'category_name' => $material->getCategoryName(),
                    'materials' => []
                ];
            }
            $groupedMaterials[$idCategory]['materials'][] = $material;
        }

        usort($groupedMaterials, function ($a, $b) {
            return strcmp($a['category_name'], $b['category_name']);
        });

        return array_values($groupedMaterials);
    }

    public function getAvailableSuppliers($requisitionItems)
    {
        $suppliers = [];
        if (!empty($requisitionItems)) {
            foreach ($requisitionItems as $item) {
                 if($item->getQtyToOrder() > $item->getOrderedQty()) {
                    foreach ($item->getPacks() as $pack) {
                        $supplier = $pack->getSupplier();
                        if (!isset($suppliers[$supplier->getId()])) {
                            $suppliers[$supplier->getId()] = new MaterialSupplierModel([
                                'id' => $supplier->getId(),
                                'name' => $supplier->getName(),
                                'type' => $supplier->getType(),
                                'delivery_day_numbers' => $supplier->getDeliveryDayNumbers(),
                                'lead_time_hours' => $supplier->getLeadTimeHours(),
                            ]);
                        }
                    }
                }
            }
        }

        return array_values($suppliers);
    }

    public function getRequisitionByIdWithItemsBySupplier($idRequisition, $idSupplier)
    {
        return $this->materialRequisitonRepository->getRequisitionByIdWithItemsBySupplier($idRequisition, $idSupplier);
    }

    public function getItemsBySupplier(array $requisitionItems, int $supplierId): array
    {
        $group           = null;  // jedyna grupa dla wybranego dostawcy
        $withoutSupplier = [];    // materiały zupełnie bez packów

        usort($requisitionItems, static fn(RequisitionItemModel $a, RequisitionItemModel $b): int =>
            strcmp($a->getMaterialName(), $b->getMaterialName())
        );

        foreach ($requisitionItems as $material) {

            /* ──────────────────────────────────────────────────��──────────
             * 0. Sprawdź, czy potrzeba już pokryta - TYLKO jeśli coś jest planowane do zamówienia
             * ───────────────────────────────────────────────────────────── */
            $toOrder   = (float) $material->getQtyToOrder();   // planowana ilość
            $ordered   = (float) $material->getOrderedQty();   // już zamówiona

            // Pomiń tylko jeśli jest coś do zamówienia I jest już w pełni zamówione
            if ($toOrder > 0 && $ordered >= $toOrder) {
                continue;                                     // wszystko już zamówione
            }

            /* pozostała do zamówienia ilość */
            $remaining = max(0, $toOrder - $ordered);
            $material->setQtyToOrder($remaining);             // <- aktualizujemy obiekt

            /* ─────────────────────────────────────────────────────────────
             * 1. Packi danego dostawcy
             * ───────────────────────────────────────────────────────────── */
            $packsFromSupplier = array_filter(
                $material->getPacks() ?? [],
                static fn(MaterialPackExtendedModel $p): bool =>
                    (int) $p->getSupplier()->getId() === $supplierId
            );

            /* brak packów w ogóle → "bez dostawcy" */
            if (!$material->getPacks()) {
                $withoutSupplier[] = $material;
                continue;
            }

            /* brak packów tego dostawcy → pomijamy materiał */
            if (!$packsFromSupplier) {
                continue;
            }

            /* ─────────────────────────────────────────────────────────────
             * 2. Zostaw tylko packi dostawcy + popraw defaultPack
             * ───────────────────────────────────────────────────────────── */
            $material->setPacks($packsFromSupplier);

            $default = $material->getDefaultPack();
            if (!$default || (int) $default->getSupplier()->getId() !== $supplierId) {
                $default = array_reduce(
                    $packsFromSupplier,
                    fn(?MaterialPackExtendedModel $min, MaterialPackExtendedModel $p): MaterialPackExtendedModel =>
                    $min === null || $p->getPackPriceNet() < $min->getPackPriceNet() ? $p : $min
                );
                $material->setDefaultPack($default);
            }

            /* ─────────────────────────────────────────────────────────────
             * 3. Zainicjuj strukturę grupy (tylko raz)
             * ───────────────────────────────────────────────────────────── */
            if ($group === null) {
                $sup = $default->getSupplier();
                $group = [
                    'id_supplier'          => $sup->getId(),
                    'supplier_name'        => $sup->getName(),
                    'type'                 => $sup->getType(),
                    'delivery_day_numbers' => $sup->getDeliveryDayNumbers(),
                    'lead_time_hours'      => $sup->getLeadTimeHours(),
                    'categories'           => [],
                ];
            }

            /* ─────────────────────────────────────────────────────────────
             * 4. Dodaj materiał do odpowiedniej kategorii
             * ───────────────────────────────────────────────────────────── */
            $cid = $material->getIdCategory();

            if (!isset($group['categories'][$cid])) {
                $group['categories'][$cid] = [
                    'id_category'   => $cid,
                    'category_name' => $material->getCategoryName(),
                    'materials'     => [],
                ];
            }
            $group['categories'][$cid]['materials'][] = $material;
        }

        /* ────────────────────────────────────────────────────────────────
         * 5. Porządkujemy wynik
         * ──────────────────────────────────────────────────────────────── */
        $result = [];

        if ($group !== null) {
            $group['categories'] = array_values($group['categories']);
            $result[] = $group;
        }

        if ($withoutSupplier) {
            $cats = [];
            foreach ($withoutSupplier as $mat) {
                $cid = $mat->getIdCategory();
                $cats[$cid]['id_category']   ??= $cid;
                $cats[$cid]['category_name'] ??= $mat->getCategoryName();
                $cats[$cid]['materials'][]     = $mat;
            }
            $result[] = [
                'id_supplier'   => null,
                'supplier_name' => '-',
                'type'          => null,
                'categories'    => array_values($cats),
            ];
        }

        //sort categories by name
        foreach ($result as &$group) {
            if (isset($group['categories'])) {
                usort($group['categories'], function ($a, $b) {
                    return strcmp($a['category_name'], $b['category_name']);
                });
            }
        }

        return $result ? $result[0] : [];
    }

}