<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?= $translations['material_requisition'] ?></h3>
</div>

<div class="page-content">
    <div class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['requisition_summary'] ?></h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="row">
                        <div class="col-4"></div>
                        <div class="col-4">
                            <div class="alert alert-danger text-center"
                                 role="alert"><?= implode("<br>", $errors) ?></div>
                        </div>
                    </div>
                <?php else: ?>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <strong><?= $translations['employee'] ?>:</strong>
                            <?= $requisition->getEmployee()->getDisplayName() ?>
                        </div>
                        <div class="col-md-4">
                            <strong><?= $translations['created_at'] ?>:</strong>
                            <?= $requisition->getCreatedDate() ?>
                        </div>
                        <div class="col-md-4">
                            <strong><?= $translations['estimated_value'] ?>:</strong>
                            <?php
                            // Obliczenie wartości na podstawie product_option
                            $totalEstimatedValue = 0;
                            foreach ($requisition_grouped_data['categories'] as $category) {
                                foreach ($category['materials'] as $material) {
                                    if ($productOption = $material->getProductOption()) {
                                        $qtyToOrder = $material->getQtyToOrder();
                                        $packSize = $productOption->getPpc();
                                        $packPriceNet = $productOption->getCurrentPriceNet();

                                        // Minimalna liczba kartonów
                                        $minCartons = ceil($qtyToOrder / $packSize);
                                        $totalEstimatedValue += $minCartons * $packPriceNet;
                                    }
                                }
                            }
                            ?>
                            <span id="total-estimated-value"><?= number_format($totalEstimatedValue, 2, ',', ' ') ?></span> <?= APP_CURRENCY_SYMBOL ?>
                        </div>
                    </div>

                    <div class="row mt-5">

                        <div class="row mt-5">
                            <div class="col-8">
                                <h4><?= $supplier->getName(); ?></h4>
                            </div>
                            <div class="col-4">
                                <p>
                                    <?= $translations['estimated_value'] ?>:
                                    <span
                                            class="supplier-estimated-value font-bold"
                                            data-supplier-id="<?= $requisition_grouped_data['id_supplier'] ?>"
                                    >0,00 <?= APP_CURRENCY_SYMBOL ?></span>
                                </p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 mt-3">
                                <table class="table table-bordered table-hover text-sm" data-source="central">
                                    <thead>
                                    <tr>
                                        <th style="width: 25%"><?= $translations['material_name'] ?></th>
                                        <th style="width: 20%"><?= $translations['pack'] ?></th>
                                        <th style="width: 10%"><?= $translations['in_stock'] ?></th>
                                        <th style="width: 10%"><?= $translations['qty_to_order'] ?></th>
                                        <th style="width: 10%"><?= $translations['total_supplied'] ?></th>
                                        <th style="width: 15%"><?= $translations['total_net_value'] ?></th>
                                        <th style="width: 5%"></th>
                                        <th style="width: 5%">
                                            <button class="btn btn-outline-success btn-sm" id="expand-central-button"
                                                    onclick="expandCentral()"><?= $translations['expand'] ?></button>
                                        </th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($requisition_grouped_data['categories'] as $category): ?>
                                        <tr class="bg-light-secondary"
                                            onclick="showHideRow('cat_central_<?= $category['id_category'] ?>_supp_<?= $requisition_grouped_data['id_supplier'] ?>')">
                                            <td colspan="7"><?= $category['category_name'] ?></td>
                                            <td>
                                                <button class="btn btn-outline-success float-end" type="button"
                                                >+
                                                </button>
                                            </td>
                                        </tr>
                                        <?php foreach ($category['materials'] as $material): ?>
                                            <?php
                                            $qty = $material->getQtyToOrder();
                                            $productOption = $material->getProductOption();

                                            // Obliczamy wartość na podstawie product_option
                                            $total = 0;
                                            if ($productOption) {
                                                $packSize = $productOption->getPpc();
                                                $packPriceNet = $productOption->getCurrentPriceNet();
                                                $minCartons = ceil($qty / $packSize);
                                                $total = $minCartons * $packPriceNet;
                                            }
                                            ?>
                                            <tr class="cat_central_<?= $category['id_category'] ?>_supp_<?= $requisition_grouped_data['id_supplier'] ?> hideRow"
                                                data-id_material="<?= $material->getIdMaterial() ?>"
                                                data-material_name="<?= $material->getMaterialName() ?>"
                                                <?php if ($productOption): ?>
                                                    data-id_supplier="<?= $requisition_grouped_data['id_supplier'] ?>"
                                                    data-supplier_name="<?= $requisition_grouped_data['supplier_name'] ?>"
                                                    data-catalog_position_id="<?= $productOption->getCatalogPositionId() ?>"
                                                    data-pack_size_in_base_unit="<?= $productOption->getPpc() ?>"
                                                    data-id_unit="<?= $material->getIdUnit() ?>"
                                                    data-unit_name="<?= $material->getUnitName() ?>"
                                                    data-pack_price_net="<?= $productOption->getCurrentPriceNet() ?>"
                                                    data-supplier_sku="<?= $productOption->getSupplierSku() ?>"
                                                    data-vat_rate="0"
                                                <?php endif; ?>
                                            >
                                                <td><?= $material->getMaterialName() ?></td>
                                                <td>
                                                    <?php if ($productOption): ?>
                                                        <div class="text-sm">
                                                            <strong><?= $productOption->getPpc() ?> <?= htmlspecialchars(\App\User\Core\UnitLabel::of($material->getUnitName(), $unitLabels ?? [])) ?></strong>
                                                            <br>
                                                            <small class="text-muted">SKU: <?= $productOption->getSupplierSku() ?></small>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted"><?= $translations['no_option_available'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $material->getInStockQuantity() ?></td>
                                                <td class="qty-cell"
                                                    data-qty="<?= $qty ?>"><?= $qty . ' ' . htmlspecialchars(\App\User\Core\UnitLabel::of($material->getUnitName(), $unitLabels ?? [])) ?></td>
                                                <td class="supplied-cell">-</td>
                                                <td class="total-cell">-</td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <button class="btn btn-success btn-sm" type="button"
                                                                onclick="addCarton(this)">+
                                                        </button>
                                                        <button class="btn btn-outline-secondary btn-sm" type="button"
                                                                title="<?= $translations['set_quantity'] ?>"
                                                                onclick="openSetQuantityModal(this)">
                                                            <i class="bi bi-pencil-fill" style="font-size:0.7rem"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger btn-sm" type="button"
                                                            onclick="subCarton(this)">-
                                                    </button>
                                                </td>

                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <hr>
                    </div>


                <?php endif; ?>

                <button class="btn btn-success mt-4" onclick="openSplitSection()" type="button" id="btn-open-split">
                    <?= $translations['summary'] ?> →
                </button>

                <a href="<?= ROOT ?>/materials/requisitions" class="btn btn-secondary mt-4 float-end">
                    <?= $translations['back'] ?>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     SEKCJA INLINE: SKŁADANIE ZAMÓWIENIA / SPLIT
     Domyślnie ukryta; pojawia się po kliknięciu "Podsumowanie →"
     ══════════════════════════════════════════════════════════════════════ -->
<div id="order-split-section" class="d-none">
<div class="page-content mt-0">
    <div class="section">

        <!-- ── Nagłówek sekcji z przyciskiem powrotu ── -->
        <div class="card mb-3">
            <div class="card-body py-2 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-secondary btn-sm" onclick="closeSplitSection()">
                        ← <?= $translations['back'] ?>
                    </button>
                    <strong><?= $supplier->getName() ?></strong>
                    <span class="text-muted small"><?= $translations['requisition_summary'] ?></span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted small"><?= $translations['estimated_value'] ?>:</span>
                    <strong id="split-section-total">—</strong>
                </div>
            </div>
        </div>

        <!-- ── Tryb dostawy ── -->
        <div class="card mb-3">
            <div class="card-header py-2">
                <h6 class="card-title mb-0 text-uppercase text-muted small fw-bold">
                    <?= $translations['split_delivery_mode'] ?>
                </h6>
            </div>
            <div class="card-body py-3">
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" id="split-btn-single"
                            class="btn btn-primary"
                            onclick="setSplitMode(1)">
                        🚚 <?= $translations['split_single'] ?>
                    </button>
                    <!-- Druga dostawa pozostaje nieaktywna do potwierdzenia na wspolnym TEST, tak jak w kreatorze
                         nowego zamowienia (views/order/new_by_supplier.twig). Obsluga trybu zostaje nietknieta. -->
                    <button type="button" id="split-btn-two" style="display: none"
                            class="btn btn-outline-primary"
                            onclick="setSplitMode(2)">
                        🚚🚚 <?= $translations['split_two'] ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- ── Daty dostawy ── -->
        <div class="card mb-3">
            <div class="card-header py-2">
                <h6 class="card-title mb-0 text-uppercase text-muted small fw-bold">
                    <?= $translations['delivery_date'] ?>
                </h6>
            </div>
            <div class="card-body py-3">
                <div class="row g-3">
                    <div class="col-md-4" id="split-date1-col">
                        <label class="form-label small fw-bold" id="split-date1-label">
                            <?= $translations['select_delivery_date'] ?>
                        </label>
                        <input type="text" class="form-control flatpickr-input" id="split-date1"
                               placeholder="<?= $translations['select_delivery_date'] ?>"
                               data-delivery-days='<?= json_encode($supplier->getDeliveryDayNumbers() ?? []) ?>'
                               data-lead-time-hours='<?= $supplier->getLeadTimeHours() ?? 0 ?>'
                               readonly>
                    </div>
                    <div class="col-md-4 d-none" id="split-date2-col">
                        <label class="form-label small fw-bold">
                            <?= $translations['split_date_2'] ?>
                        </label>
                        <input type="text" class="form-control flatpickr-input" id="split-date2"
                               placeholder="<?= $translations['split_date_2'] ?>"
                               data-delivery-days='<?= json_encode($supplier->getDeliveryDayNumbers() ?? []) ?>'
                               data-lead-time-hours='<?= $supplier->getLeadTimeHours() ?? 0 ?>'
                               readonly>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Slider podziału (tylko split=2) ── -->
        <div class="card mb-3 d-none" id="split-slider-card">
            <div class="card-header py-2 d-flex align-items-center justify-content-between">
                <h6 class="card-title mb-0 text-uppercase text-muted small fw-bold">
                    <?= $translations['split_percentage'] ?>
                </h6>
                <div class="d-flex gap-2">
                    <span class="badge bg-primary" id="split-pct1-badge">50%</span>
                    <span class="badge bg-success" id="split-pct2-badge">50%</span>
                </div>
            </div>
            <div class="card-body py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="fw-bold text-primary small" style="min-width:34px" id="split-pct1-lbl">50%</span>
                    <input type="range" class="form-range flex-grow-1" id="split-slider"
                           min="10" max="90" step="5" value="50"
                           oninput="onSplitSlider(this.value)">
                    <span class="fw-bold text-success small" style="min-width:34px;text-align:right" id="split-pct2-lbl">50%</span>
                </div>
                <div class="d-flex justify-content-between mt-1 small text-muted">
                    <span>🚚 <?= $translations['split_delivery_1'] ?>:
                        <strong class="text-primary" id="split-val1-lbl">—</strong>
                    </span>
                    <span><?= $translations['split_delivery_2'] ?>:
                        <strong class="text-success" id="split-val2-lbl">—</strong> 🚚
                    </span>
                </div>
                <!-- Informacje o kosztach dostawy i minimum per dostawa -->
                <div id="split-freight-info-1" class="mt-2"></div>
                <div id="split-freight-info-2" class="mt-1"></div>
                <?php if (!empty($deliveryConfig['min_order_value']) && $deliveryConfig['min_order_value'] > 0): ?>
                    <div class="text-muted small mt-2">
                        <?= $translations['order_minimum'] ?? 'Min. zamówienie' ?>:
                        <strong><?= number_format($deliveryConfig['min_order_value'], 2, ',', ' ') ?> <?= $deliveryConfig['currency_code'] ?? 'EUR' ?></strong>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Tabela zamówienia / podziału ── -->
        <div class="card mb-3">
            <div class="card-header py-2 d-flex align-items-center justify-content-between">
                <h6 class="card-title mb-0 text-uppercase text-muted small fw-bold"
                    id="split-table-title">
                    <?= $translations['summary'] ?>
                </h6>
                <div id="split-table-totals" class="d-flex gap-3 small"></div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-sm mb-0" id="split-order-table">
                        <thead id="split-order-thead"></thead>
                        <tbody id="split-order-tbody"></tbody>
                        <tfoot id="split-order-tfoot"></tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- ── Pasek akcji (złóż zamówienie) ── -->
        <div class="card">
            <div class="card-body py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <button class="btn btn-outline-secondary" onclick="closeSplitSection()">
                    ← <?= $translations['back'] ?>
                </button>
                <button class="btn btn-success" id="btn-submit-order" onclick="submitOrder(this)">
                    <?= $translations['submit_order'] ?>
                </button>
            </div>
        </div>

    </div>
</div>
</div>


<!-- Modal: ustaw ilość kartonów -->
<div class="modal fade" id="setQuantityModal" tabindex="-1" aria-labelledby="setQuantityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="setQuantityModalLabel"><?= $translations['set_quantity'] ?></h6>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pb-2">
                <p class="text-muted small mb-2" id="setQuantityMaterialName"></p>
                <label class="form-label small mb-1" for="setQuantityInput"><?= $translations['enter_carton_count'] ?></label>
                <input type="number" id="setQuantityInput" class="form-control form-control-sm"
                       min="0" step="1" placeholder="0">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm"
                        data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                <button type="button" class="btn btn-primary btn-sm"
                        onclick="applySetQuantity()"><?= $translations['ok'] ?></button>
            </div>
        </div>
    </div>
</div>





<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script type="text/javascript">

    const supplierInfo = <?= json_encode([
        'leadTime'       => $supplier->getLeadTimeHours() ?? 0,
        'days'           => $supplier->getDeliveryDayNumbers() ?? [],
        'minOrderValue'  => (float) ($deliveryConfig['min_order_value'] ?? 0),
        'currency'       => $deliveryConfig['currency_code'] ?? 'EUR',
        'deliveryTiers'  => $deliveryConfig['tiers'] ?? [],
    ], JSON_UNESCAPED_UNICODE) ?>;

    function initFlatpickr() {
        document.querySelectorAll('.flatpickr-input').forEach(input => {
            // parsowanie dni i lead-time
            let days = [];
            try {
                days = JSON.parse(input.getAttribute('data-delivery-days') || '[]')
                    .map(n => parseInt(n, 10));
            } catch (e) {
                console.warn(`Niepoprawny JSON delivery-day-numbers`, e);
            }
            const leadTime = parseInt(input.getAttribute('data-lead-time-hours'), 10) || 0;

            flatpickr(input, {
                locale: {firstDayOfWeek: 1},
                dateFormat: "Y-m-d",
                altInput: true, altFormat: "d/m/Y", altInputClass: "form-control",
                disableMobile: true,
                enable: [
                    function (date) {
                        // 1) dzień tygodnia
                        const dow = date.getDay();
                        if (!days.includes(dow)) return false;

                        // 2) lead-time w godzinach
                        const now = new Date();
                        const delivery = new Date(date);
                        delivery.setHours(0, 0, 1, 0);      // 00:00:01 danego dnia
                        const diffHours = (delivery - now) / 3_600_000;

                        return diffHours >= leadTime;       // true = dzień dostępny
                    }
                ]
            });
        });
    }


    document.addEventListener('DOMContentLoaded', () => {
        // Inicjalizacja kosztów dla wszystkich wierszy z product_option
        document.querySelectorAll('tr[data-catalog_position_id]').forEach(row => {
            updateCosts(row);
            colorizeRowBySupplier(row);
        });
    });

    function colorizeRowBySupplier(row) {
        // 1) supplierId zapisany w data-atrybucie (ten z wybranego packa)
        const currentId = row.dataset.idSupplier;

        // 2) supplierId, do którego *fizycznie* należy sekcja w tabeli
        //    – wyciągamy z klasy cat_*_supp_X   lub   bg-light-secondary itd.
        const match = row.className.match(/supp_(\d+)/);
        if (!match) return;                       // brak wzorca = nie obsługujemy

        const groupId = match[1];                 // "2" z "supp_2"

        if (currentId !== groupId) {
            row.classList.add('bg-light-danger');
        } else {
            row.classList.remove('bg-light-danger');
        }
    }

    function updateCosts(rowOrSelect) {
        /* ------------------------------------------------------------------ *
         * 0. Jeśli przekazano wiersz bezpośrednio, używamy go
         * ------------------------------------------------------------------ */
        const row = rowOrSelect instanceof HTMLElement && rowOrSelect.tagName === 'TR'
            ? rowOrSelect
            : rowOrSelect.closest('tr');

        if (!row) return;

        const prevSupplierId = row.dataset.idSupplier || null;

        /* ------------------------------------------------------------------ *
         * 1. Dane z data-atrybutów wiersza (product_option)
         * ------------------------------------------------------------------ */
        const {
            pack_size_in_base_unit: size,
            pack_price_net: priceNet,
            unit_name: unitName,
            id_supplier: supplierId
        } = row.dataset;

        const packSize = parseFloat(size);
        const packPriceNet = parseFloat(priceNet);

        // Zakładamy VAT 0% (lub pobierz z atrybutów jeśli istnieje)
        const vatRate = parseFloat(row.dataset.vat_rate || 0);

        /* ------------------------------------------------------------------ *
         * 2. Elementy i dane z wiersza
         * ------------------------------------------------------------------ */
        const qtyCell = row.querySelector('.qty-cell');
        const suppliedCell = row.querySelector('.supplied-cell');
        const totalCell = row.querySelector('.total-cell');
        if (!qtyCell || !suppliedCell || !totalCell) return;

        const qtyRequired = parseFloat(qtyCell.dataset.qty);

        if (isNaN(qtyRequired) || isNaN(packSize) || packSize <= 0 || isNaN(packPriceNet)) {
            return;
        }

        /* ------------------------------------------------------------------ *
         * 3. Liczba kartonów - oblicz minimalną tylko jeśli nie jest ustawiona
         * ------------------------------------------------------------------ */
        let packCount = parseInt(row.dataset.packCount, 10);
        if (isNaN(packCount)) {
            // Przy pierwszym załadowaniu - oblicz minimalną liczbę kartonów
            packCount = Math.ceil(qtyRequired / packSize);
        }
        // ⚠️ Nie wymuszamy packCount >= 1, user może chcieć 0

        /* ------------------------------------------------------------------ *
         * 4. Koszty i ilości
         * ------------------------------------------------------------------ */
        const packPriceGross = packPriceNet * (1 + vatRate / 100);
        const suppliedQty = packCount * packSize;
        const totalCost = packCount * packPriceGross;

        /* ------------------------------------------------------------------ *
         * 5. Aktualizacja widoku wiersza
         * ------------------------------------------------------------------ */
        suppliedCell.textContent = packCount === 0 ? '0' : `${suppliedQty} ${unitName || ''}`;

        if (packCount === 0) {
            totalCell.innerHTML = `0,00 <?= APP_CURRENCY_SYMBOL ?>`;
        } else {
            const unitCostNet = packPriceNet / packSize;
            totalCell.innerHTML = `
                  ${totalCost.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                  (${packCount} <?=$translations['pack_short']?>)
                  <br><small class="text-muted">
                    ${unitCostNet.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?> / ${unitName || ''}
                  </small>`;
        }

        /* ------------------------------------------------------------------ *
         * 6. Zapis atrybutów pomocniczych
         * ------------------------------------------------------------------ */
        row.dataset.packCount = packCount;
        row.dataset.totalCost = totalCost;
        row.dataset.idSupplier = supplierId;

        /* ------------------------------------------------------------------ *
         * 7. Rekalkulacja sum „Estimated value"
         * ------------------------------------------------------------------ */
        recalcSupplierTotal(supplierId);

        if (prevSupplierId && prevSupplierId !== supplierId) {
            recalcSupplierTotal(prevSupplierId);
        }

        colorizeRowBySupplier(row);
    }


    function updateRowByPackCount(row, packCount) {
        // Pobieramy dane bezpośrednio z data-atrybutów wiersza
        const packSize = parseFloat(row.dataset.pack_size_in_base_unit);
        const packPriceNet = parseFloat(row.dataset.pack_price_net);
        const vatRate = parseFloat(row.dataset.vat_rate || 0);
        const unitName = row.dataset.unit_name;

        const suppliedCell = row.querySelector('.supplied-cell');
        const totalCell = row.querySelector('.total-cell');

        const packPriceGross = packPriceNet * (1 + (vatRate / 100));
        const suppliedQty = packCount * packSize;
        const totalCost = packCount * packPriceGross;

        // aktualizuj DOM - nawet jeśli packCount = 0
        suppliedCell.textContent = packCount === 0 ? '0' : `${suppliedQty} ${unitName || ''}`;

        if (packCount === 0) {
            totalCell.innerHTML = `0,00 <?= APP_CURRENCY_SYMBOL ?>`;
        } else {
            const unitCostNet = packPriceNet / packSize;
            totalCell.innerHTML = `
                  ${totalCost.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                  (${packCount} <?=$translations['pack_short']?>)
                  <br><small class="text-muted">
                    ${unitCostNet.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?> / ${unitName || ''}
                  </small>`;
        }

        // zapisz nową liczbę kartonów jako data-atrybut
        row.dataset.packCount = packCount;
        row.dataset.totalCost = totalCost;

        recalcSupplierTotal(row.dataset.idSupplier);
        colorizeRowBySupplier(row);
    }

    function recalcSupplierTotal(supplierId) {
        let total = 0;

        // każdy wiersz materiału ma data-id-supplier oraz data-total-cost
        document.querySelectorAll(`tr[data-id-supplier="${supplierId}"]`)
            .forEach(row => {
                const c = parseFloat(row.dataset.totalCost);
                if (!isNaN(c)) total += c;
            });

        // Aktualizacja wartości dostawcy
        const out = document.querySelector(
            `.supplier-estimated-value[data-supplier-id="${supplierId}"]`
        );
        if (out) {
            out.textContent = total
                    .toFixed(2)                 // 1234.50
                    .replace('.', ',') +         // 1234,50
                ` <?= APP_CURRENCY_SYMBOL ?>`;   // spacja NBSP + waluta
        }

        // Aktualizacja górnej wartości szacunkowej
        const totalEstimatedValueEl = document.getElementById('total-estimated-value');
        if (totalEstimatedValueEl) {
            totalEstimatedValueEl.textContent = total.toFixed(2).replace('.', ',');
        }
    }


    function addCarton(button) {
        const row = button.closest('tr');
        let packCount = parseInt(row.getAttribute('data-pack-count'), 10);

        // Jeśli packCount nie jest ustawiony (NaN), ustaw na 0
        if (isNaN(packCount)) {
            packCount = 0;
        }

        packCount += 1;
        updateRowByPackCount(row, packCount);
    }

    function subCarton(button) {
        const row = button.closest('tr');
        let packCount = parseInt(row.getAttribute('data-pack-count'), 10);

        // Jeśli packCount nie jest ustawiony, oblicz minimalną liczbę kartonów
        if (isNaN(packCount)) {
            const qtyRequired = parseFloat(row.querySelector('.qty-cell').dataset.qty);
            const packSize = parseFloat(row.dataset.pack_size_in_base_unit);
            packCount = Math.ceil(qtyRequired / packSize);
        }

        // Można zejść do 0 - user może nie chcieć zamawiać tego produktu
        if (packCount > 0) {
            packCount -= 1;
            updateRowByPackCount(row, packCount);
        }
    }

    // Zmienna przechowująca referencję do aktualnie edytowanego wiersza
    let _setQtyTargetRow = null;

    function openSetQuantityModal(button) {
        const row = button.closest('tr');
        _setQtyTargetRow = row;

        // Pobierz aktualną liczbę kartonów
        let packCount = parseInt(row.dataset.packCount, 10);
        if (isNaN(packCount)) {
            const qtyRequired = parseFloat(row.querySelector('.qty-cell').dataset.qty);
            const packSize = parseFloat(row.dataset.pack_size_in_base_unit);
            packCount = Math.ceil(qtyRequired / packSize);
        }

        // Ustaw nazwę materiału i wartość w inpucie
        document.getElementById('setQuantityMaterialName').textContent = row.dataset.material_name || '';
        const input = document.getElementById('setQuantityInput');
        input.value = packCount;

        const modal = new bootstrap.Modal(document.getElementById('setQuantityModal'));
        modal.show();

        // Po otwarciu ustaw focus i zaznacz całą wartość
        document.getElementById('setQuantityModal').addEventListener('shown.bs.modal', function handler() {
            input.focus();
            input.select();
            this.removeEventListener('shown.bs.modal', handler);
        });

        // Obsługa Enter w inpucie
        input.onkeydown = function(e) {
            if (e.key === 'Enter') applySetQuantity();
        };
    }

    function applySetQuantity() {
        if (!_setQtyTargetRow) return;

        const input = document.getElementById('setQuantityInput');
        const newCount = parseInt(input.value, 10);

        if (isNaN(newCount) || newCount < 0) {
            input.classList.add('is-invalid');
            return;
        }
        input.classList.remove('is-invalid');

        updateRowByPackCount(_setQtyTargetRow, newCount);

        // Zamknij modal
        bootstrap.Modal.getInstance(document.getElementById('setQuantityModal')).hide();
        _setQtyTargetRow = null;
    }

    function getOrderSummary() {
        const summaryBySupplier = {};

        // Przegląd wszystkich wierszy z product_option
        document.querySelectorAll('tr[data-catalog_position_id]').forEach(row => {
            const ds = row.dataset;
            const supplierId = ds.id_supplier;

            if (!supplierId) return;

            /* ---------- dane liczbowe ---------- */
            const packSize     = parseFloat(ds.pack_size_in_base_unit);
            const packPriceNet = parseFloat(ds.pack_price_net);
            const vatRate      = parseFloat(ds.vat_rate || 0);

            let packQuantity = parseInt(row.dataset.packCount, 10);

            // Jeśli packQuantity nie jest ustawione, oblicz minimalną liczbę kartonów
            if (isNaN(packQuantity)) {
                const qtyRequired = parseFloat(row.querySelector('.qty-cell').dataset.qty);
                packQuantity = Math.ceil(qtyRequired / packSize);
            }

            // ⚠️ WAŻNE: Jeśli packQuantity === 0, pomiń ten materiał w zamówieniu
            // (user świadomie ustawił na 0, nie chce tego zamawiać)
            if (packQuantity === 0) return;

            const packPriceGross = packPriceNet * (1 + vatRate / 100);
            const totalCost      = +(packQuantity * packPriceGross).toFixed(2);

            /* ---------- inicjalizacja wpisu dostawcy ---------- */
            if (!summaryBySupplier[supplierId]) {
                summaryBySupplier[supplierId] = {
                    id_supplier:   supplierId,
                    supplier_name: ds.supplier_name,
                    total_cost:    0,
                    items:         []
                };
            }

            /* ---------- kumulacja ---------- */
            summaryBySupplier[supplierId].items.push({
                id_material: ds.id_material,
                material_name: ds.material_name,
                catalog_position_id: ds.catalog_position_id,
                supplier_sku: ds.supplier_sku,
                unit_name: ds.unit_name,
                id_unit: ds.id_unit,
                pack_size_in_base_unit: packSize,
                pack_quantity: packQuantity,
                total_quantity_in_base_unit: packQuantity * packSize,
                pack_price_net: packPriceNet,
                vat_rate: vatRate,
                total_cost: totalCost
            });

            summaryBySupplier[supplierId].total_cost += totalCost;
        });

        return Object.values(summaryBySupplier)[0] || {};
    }

    // ══════════════════════════════════════════════════════════════════
    // SEKCJA INLINE — OTWIERANIE / ZAMYKANIE
    // ══════════════════════════════════════════════════════════════════

    function openSplitSection() {
        const summary = getOrderSummary();

        if (!summary || !summary.items || summary.items.length === 0) {
            Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["no_items_to_order"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`});
            return;
        }
        const totalCartons = summary.items.reduce((s, i) => s + i.pack_quantity, 0);
        if (totalCartons === 0) {
            Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["no_cartons_selected"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`});
            return;
        }

        // Zwinąć sekcję produktów
        document.querySelector('.page-content').classList.add('d-none');
        document.getElementById('order-split-section').classList.remove('d-none');

        // Aktualizuj total w nagłówku
        document.getElementById('split-section-total').textContent =
            summary.total_cost.toFixed(2).replace('.', ',') + ' <?= APP_CURRENCY_SYMBOL ?>';

        // Zresetuj tryb i zainicjuj flatpickr
        setSplitMode(1);
        initFlatpickr();

        // Renderuj tabelę
        renderSplitTable();

        window.scrollTo({top: 0, behavior: 'smooth'});
    }

    function closeSplitSection() {
        document.getElementById('order-split-section').classList.add('d-none');
        document.querySelector('.page-content').classList.remove('d-none');
        window.scrollTo({top: 0, behavior: 'smooth'});
    }

    // ══════════════════════════════════════════════════════════════════
    // TRYB PODZIAŁU
    // ══════════════════════════════════════════════════════════════════

    let _splitMode = 1;

    function setSplitMode(mode) {
        _splitMode = mode;
        const isSplit = mode === 2;

        document.getElementById('split-btn-single').classList.toggle('btn-primary', !isSplit);
        document.getElementById('split-btn-single').classList.toggle('btn-outline-primary', isSplit);
        document.getElementById('split-btn-two').classList.toggle('btn-primary', isSplit);
        document.getElementById('split-btn-two').classList.toggle('btn-outline-primary', !isSplit);

        document.getElementById('split-date1-label').textContent = isSplit
            ? `<?= $translations['split_date_1'] ?>`
            : `<?= $translations['select_delivery_date'] ?>`;

        document.getElementById('split-date2-col').classList.toggle('d-none', !isSplit);
        document.getElementById('split-slider-card').classList.toggle('d-none', !isSplit);

        // Reinicjalizacja flatpickr dla nowo odkrytego inputu
        if (isSplit) {
            const d2 = document.getElementById('split-date2');
            if (d2 && !d2._flatpickr) initFlatpickr();
        }

        // Renderuj tabelę w nowym trybie
        renderSplitTable();

        if (isSplit) {
            onSplitSlider(document.getElementById('split-slider').value);
        }
    }

    // ══════════════════════════════════════════════════════════════════
    // SLIDER — pomocniczy, przelicza inputy w tabeli
    // ══════════════════════════════════════════════════════════════════

    function onSplitSlider(val) {
        const pct1 = parseInt(val);
        const pct2 = 100 - pct1;

        document.getElementById('split-pct1-badge').textContent = pct1 + '%';
        document.getElementById('split-pct2-badge').textContent = pct2 + '%';
        document.getElementById('split-pct1-lbl').textContent   = pct1 + '%';
        document.getElementById('split-pct2-lbl').textContent   = pct2 + '%';

        // Przelicz każdy wiersz tabeli podziału
        document.querySelectorAll('#split-order-tbody tr[data-split-pid]').forEach(row => {
            const total = parseInt(row.dataset.splitTotal, 10);
            if (isNaN(total)) return;
            const q1 = Math.floor(total * pct1 / 100);
            const q2 = total - q1;
            _setSplitRowQty(row, q1, q2);
        });

        _recalcSplitTotals();
    }

    // ══════════════════════════════════════════════════════════════════
    // TABELA PODZIAŁU — renderowanie
    // ══════════════════════════════════════════════════════════════════

    function renderSplitTable() {
        const isSplit = _splitMode === 2;
        const summary = getOrderSummary();
        if (!summary || !summary.items) return;

        const thead = document.getElementById('split-order-thead');
        const tbody = document.getElementById('split-order-tbody');
        const tfoot = document.getElementById('split-order-tfoot');

        document.getElementById('split-table-title').textContent = isSplit
            ? `<?= $translations['summary'] ?> — <?= $translations['split_delivery_mode'] ?>`
            : `<?= $translations['summary'] ?>`;

        // ── NAGŁÓWEK ──────────────────────────────────────────────────────
        if (isSplit) {
            thead.innerHTML = `
            <tr>
                <th rowspan="2" style="min-width:180px"><?= $translations['material_name'] ?></th>
                <th rowspan="2" class="text-center"><?= $translations['pack'] ?></th>
                <th colspan="3" class="text-center table-primary">🚚 <?= $translations['split_delivery_1'] ?></th>
                <th colspan="3" class="text-center table-success">🚚 <?= $translations['split_delivery_2'] ?></th>
                <th colspan="2" class="text-center table-secondary"><?= $translations['total_cost'] ?></th>
            </tr>
            <tr>
                <th class="text-center table-primary" style="min-width:90px"><?= $translations['pack_quantity'] ?></th>
                <th class="text-end table-primary"><?= $translations['pack_price_net'] ?></th>
                <th class="text-end table-primary"><?= $translations['total_net_value'] ?></th>
                <th class="text-center table-success" style="min-width:90px"><?= $translations['pack_quantity'] ?></th>
                <th class="text-end table-success"><?= $translations['pack_price_net'] ?></th>
                <th class="text-end table-success"><?= $translations['total_net_value'] ?></th>
                <th class="text-center table-secondary"><?= $translations['pack_quantity'] ?></th>
                <th class="text-end table-secondary"><?= $translations['total_net_value'] ?></th>
            </tr>`;
        } else {
            thead.innerHTML = `
            <tr>
                <th style="min-width:180px"><?= $translations['material_name'] ?></th>
                <th class="text-center"><?= $translations['pack'] ?></th>
                <th class="text-center"><?= $translations['pack_quantity'] ?></th>
                <th class="text-end"><?= $translations['pack_price_net'] ?></th>
                <th class="text-end"><?= $translations['total_net_value'] ?></th>
            </tr>`;
        }

        // ── WIERSZE ───────────────────────────────────────────────────────
        tbody.innerHTML = '';
        const items = [...summary.items].sort((a, b) =>
            a.material_name.localeCompare(b.material_name));

        items.forEach(item => {
            const total = item.pack_quantity;
            const pct1  = parseInt(document.getElementById('split-slider')?.value || 50);
            const q1    = isSplit ? Math.floor(total * pct1 / 100) : total;
            const q2    = isSplit ? total - q1 : 0;
            const priceNet = item.pack_price_net;

            const tr = document.createElement('tr');
            tr.dataset.splitPid   = item.id_material;
            tr.dataset.splitTotal = total;
            tr.dataset.priceNet   = priceNet;

            if (isSplit) {
                tr.innerHTML = `
                <td>
                    <div class="fw-medium">${item.material_name}</div>
                    <small class="text-muted">${item.pack_size_in_base_unit} ${panelUnit(item.unit_name)}</small>
                </td>
                <td class="text-center text-muted small">${item.supplier_sku}</td>
                <td class="text-center table-primary p-1">
                    <input type="number"
                           class="form-control form-control-sm text-center split-qty-d1 font-monospace"
                           style="width:80px;margin:0 auto"
                           min="0" max="${total}" value="${q1}"
                           data-pid="${item.id_material}"
                           oninput="onSplitQtyChange(this, 1)">
                </td>
                <td class="text-end table-primary small font-monospace">
                    ${priceNet.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>
                <td class="text-end table-primary font-monospace split-subtotal-d1" id="split-st1-${item.id_material}">
                    ${(q1 * priceNet).toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>
                <td class="text-center table-success p-1">
                    <input type="number"
                           class="form-control form-control-sm text-center split-qty-d2 font-monospace"
                           style="width:80px;margin:0 auto"
                           min="0" max="${total}" value="${q2}"
                           data-pid="${item.id_material}"
                           oninput="onSplitQtyChange(this, 2)">
                </td>
                <td class="text-end table-success small font-monospace">
                    ${priceNet.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>
                <td class="text-end table-success font-monospace split-subtotal-d2" id="split-st2-${item.id_material}">
                    ${(q2 * priceNet).toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>
                <td class="text-center table-secondary font-monospace fw-bold split-total-qty" id="split-tq-${item.id_material}">
                    ${total}
                </td>
                <td class="text-end table-secondary font-monospace fw-bold split-total-val" id="split-tv-${item.id_material}">
                    ${(total * priceNet).toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>`;
            } else {
                tr.innerHTML = `
                <td>
                    <div class="fw-medium">${item.material_name}</div>
                    <small class="text-muted">${item.pack_size_in_base_unit} ${panelUnit(item.unit_name)}</small>
                </td>
                <td class="text-center text-muted small">${item.supplier_sku}</td>
                <td class="text-center font-monospace fw-bold">${total}</td>
                <td class="text-end small font-monospace">
                    ${priceNet.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>
                <td class="text-end font-monospace fw-bold">
                    ${(total * priceNet).toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
                </td>`;
            }
            tbody.appendChild(tr);
        });

        // ── STOPKA ────────────────────────────────────────────────────────
        _recalcSplitTotals();
    }

    // ══════════════════════════════════════════════════════════════════
    // ZMIANA ILOŚCI W TABELI — walidacja spójności q1 + q2 = total
    // ══════════════════════════════════════════════════════════════════

    function onSplitQtyChange(input, delivery) {
        const pid   = input.dataset.pid;
        const row   = input.closest('tr');
        const total = parseInt(row.dataset.splitTotal, 10);
        let val     = parseInt(input.value, 10);

        // Korekta wartości poza zakresem
        if (isNaN(val) || val < 0) val = 0;
        if (val > total)           val = total;
        input.value = val;

        // Wymuś spójność: q_other = total - val
        if (delivery === 1) {
            const q2input = row.querySelector('.split-qty-d2');
            if (q2input) q2input.value = total - val;
            _setSplitRowQty(row, val, total - val);
        } else {
            const q1input = row.querySelector('.split-qty-d1');
            if (q1input) q1input.value = total - val;
            _setSplitRowQty(row, total - val, val);
        }

        // Aktualizuj slider informacyjnie (bez wymuszania przeliczenia innych wierszy)
        _updateSliderFromTable();
        _recalcSplitTotals();
    }

    // Aktualizuje komórki subtotal dla jednego wiersza
    function _setSplitRowQty(row, q1, q2) {
        const pid      = row.dataset.splitPid;
        const priceNet = parseFloat(row.dataset.priceNet);

        const q1input = row.querySelector('.split-qty-d1');
        const q2input = row.querySelector('.split-qty-d2');
        if (q1input) q1input.value = q1;
        if (q2input) q2input.value = q2;

        const st1 = document.getElementById(`split-st1-${pid}`);
        const st2 = document.getElementById(`split-st2-${pid}`);
        if (st1) st1.textContent = (q1 * priceNet).toFixed(2).replace('.', ',') + ' <?= APP_CURRENCY_SYMBOL ?>';
        if (st2) st2.textContent = (q2 * priceNet).toFixed(2).replace('.', ',') + ' <?= APP_CURRENCY_SYMBOL ?>';
    }

    // Aktualizuje pozycję slidera na podstawie aktualnych wartości w tabeli (średnia ważona)
    function _updateSliderFromTable() {
        const slider = document.getElementById('split-slider');
        if (!slider) return;
        let totalQ = 0, totalQ1 = 0;
        document.querySelectorAll('#split-order-tbody tr[data-split-pid]').forEach(row => {
            const q1 = parseInt(row.querySelector('.split-qty-d1')?.value || 0);
            const q2 = parseInt(row.querySelector('.split-qty-d2')?.value || 0);
            totalQ  += q1 + q2;
            totalQ1 += q1;
        });
        if (totalQ > 0) {
            const pct = Math.round(totalQ1 / totalQ * 100);
            slider.value = pct;
            document.getElementById('split-pct1-badge').textContent = pct + '%';
            document.getElementById('split-pct2-badge').textContent = (100 - pct) + '%';
            document.getElementById('split-pct1-lbl').textContent   = pct + '%';
            document.getElementById('split-pct2-lbl').textContent   = (100 - pct) + '%';
        }
    }

    // ══════════════════════════════════════════════════════════════════
    // KOSZTY DOSTAWY — logika progów
    // ══════════════════════════════════════════════════════════════════

    /**
     * Oblicza koszt dostawy dla danej wartości zamówienia na podstawie
     * progów pobranych z konfiguracji dostawcy (supplierInfo.deliveryTiers).
     *
     * @returns {cost, isFranco, gapToNextTier, nextTierCost, label}
     */
    function getDeliveryCost(orderValue, tiers, currency) {
        if (!tiers || tiers.length === 0) {
            return {cost: 0, isFranco: true, gapToNextTier: 0, nextTierCost: null, label: null};
        }

        // Tiery posortowane rosnąco wg min_order_value
        const sorted = [...tiers].sort((a, b) => a.min_order_value - b.min_order_value);

        let currentTier = null;
        let nextTier    = null;

        for (let i = 0; i < sorted.length; i++) {
            const t   = sorted[i];
            const min = t.min_order_value;
            const max = t.max_order_value;   // null = bez limitu
            const inRange = orderValue >= min && (max === null || orderValue < max);
            if (inRange) {
                currentTier = t;
                nextTier    = sorted[i + 1] ?? null;
                break;
            }
        }

        // Powyżej wszystkich zdefiniowanych progów → franco
        if (!currentTier) {
            return {cost: 0, isFranco: true, gapToNextTier: 0, nextTierCost: null, label: null};
        }

        const cost     = parseFloat(currentTier.fee_amount);
        const isFranco = cost === 0;
        const gapToNextTier = nextTier
            ? Math.max(0, Math.ceil(nextTier.min_order_value - orderValue))
            : 0;

        return {
            cost,
            isFranco,
            gapToNextTier,
            nextTierCost:  nextTier ? parseFloat(nextTier.fee_amount) : null,
            label:         currentTier.label ?? null,
            currency:      currency ?? supplierInfo.currency ?? 'EUR',
        };
    }

    // Formatuje wartość jako string z symbolem waluty
    function _fmtDeliveryCost(result) {
        const c = result.currency ?? supplierInfo.currency ?? 'EUR';
        return result.isFranco
            ? `✓ <?= $translations['franco'] ?? 'Darmowa dostawa' ?>`
            : `${result.cost.toFixed(2).replace('.', ',')} ${c}`;
    }

    // Przelicza i aktualizuje stopkę tabeli + karty sum
    function _recalcSplitTotals() {
        const isSplit    = _splitMode === 2;
        const tfoot      = document.getElementById('split-order-tfoot');
        const totalsEl   = document.getElementById('split-table-totals');
        const tiers      = supplierInfo.deliveryTiers ?? [];
        const currency   = supplierInfo.currency ?? 'EUR';
        const minVal     = supplierInfo.minOrderValue ?? 0;
        let sum1 = 0, sum2 = 0, sumTotal = 0;

        document.querySelectorAll('#split-order-tbody tr[data-split-pid]').forEach(row => {
            const priceNet = parseFloat(row.dataset.priceNet);
            if (isSplit) {
                const q1 = parseInt(row.querySelector('.split-qty-d1')?.value || 0);
                const q2 = parseInt(row.querySelector('.split-qty-d2')?.value || 0);
                sum1     += q1 * priceNet;
                sum2     += q2 * priceNet;
                sumTotal += (q1 + q2) * priceNet;
            } else {
                const q  = parseInt(row.dataset.splitTotal || 0);
                sum1      = sumTotal += q * priceNet;
            }
        });

        const fmt = n => n.toFixed(2).replace('.', ',') + ' <?= APP_CURRENCY_SYMBOL ?>';

        // ── Oblicz koszty dostawy ──────────────────────────────────────
        const fee1 = getDeliveryCost(sum1, tiers, currency);
        const fee2 = isSplit ? getDeliveryCost(sum2, tiers, currency) : null;

        const total1WithFee = sum1 + (fee1.cost ?? 0);
        const total2WithFee = isSplit ? sum2 + (fee2?.cost ?? 0) : 0;
        const fmtC = (v) => v.toFixed(2).replace('.', ',') + ' ' + currency;

        // ── Stopka tabeli ─────────────────────────────────────────────
        if (isSplit) {
            const feeRow1 = fee1.isFranco
                ? `<td class="text-end table-primary text-success small" colspan="3">✓ <?= $translations['franco'] ?? 'Darmowa dostawa' ?></td>`
                : `<td colspan="2" class="text-end table-primary text-warning small"><?= $translations['delivery_cost'] ?? 'Koszt dostawy' ?>:</td>
                   <td class="text-end table-primary fw-bold text-warning">${fmtC(fee1.cost)}</td>`;

            const feeRow2 = fee2?.isFranco
                ? `<td class="text-end table-success text-success small" colspan="3">✓ <?= $translations['franco'] ?? 'Darmowa dostawa' ?></td>`
                : `<td colspan="2" class="text-end table-success text-warning small"><?= $translations['delivery_cost'] ?? 'Koszt dostawy' ?>:</td>
                   <td class="text-end table-success fw-bold text-warning">${fmtC(fee2?.cost ?? 0)}</td>`;

            tfoot.innerHTML = `
            <tr class="fw-bold">
                <td colspan="2" class="text-end text-muted small"><?= $translations['total_cost'] ?>:</td>
                <td class="text-center table-primary">${_sumQty(1)}</td>
                <td class="table-primary"></td>
                <td class="text-end table-primary">${fmt(sum1)}</td>
                <td class="text-center table-success">${_sumQty(2)}</td>
                <td class="table-success"></td>
                <td class="text-end table-success">${fmt(sum2)}</td>
                <td class="text-center table-secondary">${_sumQty(1) + _sumQty(2)}</td>
                <td class="text-end table-secondary">${fmt(sumTotal)}</td>
            </tr>
            ${tiers.length > 0 ? `
            <tr class="small">
                <td colspan="2" class="text-end text-muted"><?= $translations['delivery_cost'] ?? 'Koszt dostawy' ?>:</td>
                ${feeRow1}
                ${feeRow2}
                <td colspan="2"></td>
            </tr>
            <tr class="fw-bold border-top border-2">
                <td colspan="2" class="text-end text-muted small"><?= $translations['total_with_fees'] ?? 'Razem z kosztami' ?>:</td>
                <td colspan="3" class="text-end table-primary">${fmtC(total1WithFee)}</td>
                <td colspan="3" class="text-end table-success">${fmtC(total2WithFee)}</td>
                <td colspan="2" class="text-end table-secondary">${fmtC(total1WithFee + total2WithFee)}</td>
            </tr>` : ''}`;

            // Karty sum
            let badgesHtml = `
                <span class="badge bg-primary">🚚 D1: ${fmt(sum1)}</span>
                <span class="badge bg-success">🚚 D2: ${fmt(sum2)}</span>
                <span class="badge bg-secondary"><?= $translations['total_cost'] ?>: ${fmt(sumTotal)}</span>`;

            if (tiers.length > 0) {
                badgesHtml += `<span class="badge ${fee1.isFranco ? 'bg-success' : 'bg-warning text-dark'}">D1 port: ${_fmtDeliveryCost(fee1)}</span>`;
                badgesHtml += `<span class="badge ${fee2?.isFranco ? 'bg-success' : 'bg-warning text-dark'}">D2 port: ${_fmtDeliveryCost(fee2)}</span>`;
            }
            totalsEl.innerHTML = badgesHtml;

            // Aktualizuj wartości przy sliderze
            const v1 = document.getElementById('split-val1-lbl');
            const v2 = document.getElementById('split-val2-lbl');
            if (v1) v1.textContent = fmt(sum1);
            if (v2) v2.textContent = fmt(sum2);

        } else {
            const feeRowSingle = tiers.length > 0 ? `
            <tr class="small">
                <td colspan="2" class="text-end text-muted"><?= $translations['delivery_cost'] ?? 'Koszt dostawy' ?>:</td>
                <td class="text-end ${fee1.isFranco ? 'text-success' : 'text-warning fw-bold'}">${_fmtDeliveryCost(fee1)}</td>
                <td></td><td></td>
            </tr>
            <tr class="fw-bold border-top border-2">
                <td colspan="2" class="text-end text-muted small"><?= $translations['total_with_fees'] ?? 'Razem z kosztami' ?>:</td>
                <td class="text-center"></td><td></td>
                <td class="text-end">${fmtC(total1WithFee)}</td>
            </tr>` : '';

            tfoot.innerHTML = `
            <tr class="fw-bold">
                <td colspan="2" class="text-end text-muted small"><?= $translations['total_cost'] ?>:</td>
                <td class="text-center">${_sumQty(0)}</td>
                <td></td>
                <td class="text-end">${fmt(sumTotal)}</td>
            </tr>
            ${feeRowSingle}`;

            totalsEl.innerHTML = `
                <span class="badge bg-secondary"><?= $translations['total_cost'] ?>: ${fmt(sumTotal)}</span>
                ${tiers.length > 0 ? `<span class="badge ${fee1.isFranco ? 'bg-success' : 'bg-warning text-dark'}"><?= $translations['delivery_cost'] ?? 'Port' ?>: ${_fmtDeliveryCost(fee1)}</span>` : ''}`;
        }

        // ── Informacja "brakuje X do następnego progu" ─────────────────
        _renderFreightInfo(fee1, sum1, 'split-freight-info-1', currency);
        if (isSplit) _renderFreightInfo(fee2, sum2, 'split-freight-info-2', currency);

        // ── Walidacja minimum — aktualizacja przycisku submit ──────────
        _updateSubmitButtonState(isSplit ? [sum1, sum2] : [sum1], minVal, currency);

        // Aktualizuj nagłówek sekcji
        document.getElementById('split-section-total').textContent = fmt(sumTotal);
    }

    // Renderuje informację o brakującej kwocie do następnego progu
    function _renderFreightInfo(feeResult, orderValue, elementId, currency) {
        const el = document.getElementById(elementId);
        if (!el) return;

        const minVal = supplierInfo.minOrderValue ?? 0;

        if (!feeResult) { el.innerHTML = ''; return; }

        let html = '';

        // Blokada minimum
        if (minVal > 0 && orderValue < minVal) {
            const gap = (minVal - orderValue).toFixed(2).replace('.', ',');
            html += `<div class="alert alert-danger py-1 px-2 small mb-1">
                        ⛔ <?= $translations['order_minimum'] ?? 'Min. zamówienie' ?>: ${minVal.toFixed(2).replace('.', ',')} ${currency}.
                        <?= $translations['missing'] ?? 'Brakuje' ?>: <strong>${gap} ${currency}</strong>
                     </div>`;
        }

        // Info o koszcie dostawy + gap do następnego progu
        if (!feeResult.isFranco) {
            html += `<div class="alert alert-warning py-1 px-2 small mb-1">
                        🚚 <?= $translations['delivery_cost'] ?? 'Koszt dostawy' ?>: <strong>${feeResult.cost.toFixed(2).replace('.', ',')} ${currency}</strong>`;
            if (feeResult.gapToNextTier > 0) {
                const nextCostLabel = feeResult.nextTierCost === 0
                    ? '<?= $translations['franco'] ?? 'darmowa dostawa' ?>'
                    : feeResult.nextTierCost?.toFixed(2).replace('.', ',') + ' ' + currency;
                html += ` — <?= $translations['missing_to_next_tier'] ?? 'Brakuje' ?> <strong>${feeResult.gapToNextTier.toFixed(2).replace('.', ',')} ${currency}</strong> <?= $translations['to_next_tier'] ?? 'do następnego progu' ?> (${nextCostLabel})`;
            }
            html += `</div>`;
        } else if (orderValue > 0) {
            html += `<div class="alert alert-success py-1 px-2 small mb-1">✓ <?= $translations['franco'] ?? 'Darmowa dostawa' ?></div>`;
        }

        el.innerHTML = html;
    }

    // Blokuje lub odblokowuje przycisk submit na podstawie minimum
    function _updateSubmitButtonState(orderValues, minVal, currency) {
        const submitBtn = document.getElementById('btn-submit-order');
        if (!submitBtn) return;

        if (minVal <= 0) {
            submitBtn.disabled = false;
            return;
        }

        const failingValues = orderValues.filter(v => v < minVal && v > 0);
        const allZero = orderValues.every(v => v === 0);

        if (allZero || failingValues.length > 0) {
            submitBtn.disabled = true;
            submitBtn.title = `<?= $translations['order_minimum'] ?? 'Min. zamówienie' ?>: ${minVal.toFixed(2).replace('.', ',')} ${currency}`;
        } else {
            submitBtn.disabled = false;
            submitBtn.title = '';
        }
    }

    // Suma kartonów z kolumny delivery (1 lub 2; 0 = pojedyncze zamówienie)
    function _sumQty(delivery) {
        let sum = 0;
        if (_splitMode === 2 && delivery > 0) {
            const cls = delivery === 1 ? '.split-qty-d1' : '.split-qty-d2';
            document.querySelectorAll(`#split-order-tbody ${cls}`).forEach(inp => {
                sum += parseInt(inp.value || 0);
            });
        } else {
            document.querySelectorAll('#split-order-tbody tr[data-split-pid]').forEach(row => {
                sum += parseInt(row.dataset.splitTotal || 0);
            });
        }
        return sum;
    }

    // ══════════════════════════════════════════════════════════════════
    // UUID v4 — generowanie po stronie klienta
    // ══════════════════════════════════════════════════════════════════

    function generateUUIDv4() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        });
    }

    // ══════════════════════════════════════════════════════════════════
    // BUDOWANIE PAYLOADÓW Z TABELI PODZIAŁU
    // ══════════════════════════════════════════════════════════════════

    function _buildItemsFromSplitTable(delivery) {
        // delivery: 1, 2 lub null (pojedyncze)
        const summary = getOrderSummary();
        const isSplit = _splitMode === 2;
        const result  = [];

        if (!summary || !summary.items) return result;

        summary.items.forEach(item => {
            let qty;
            if (!isSplit) {
                qty = item.pack_quantity;
            } else {
                const row = document.querySelector(`#split-order-tbody tr[data-split-pid="${item.id_material}"]`);
                if (!row) return;
                const cls = delivery === 1 ? '.split-qty-d1' : '.split-qty-d2';
                qty = parseInt(row.querySelector(cls)?.value || 0);
            }
            if (qty <= 0) return;

            result.push({
                id_material:            item.id_material,
                material_name:          item.material_name,
                catalog_position_id:    item.catalog_position_id,
                supplier_sku:           item.supplier_sku,
                unit_name:              item.unit_name,
                id_unit:                item.id_unit,
                pack_size_in_base_unit: item.pack_size_in_base_unit,
                pack_quantity:          qty,
                pack_price_net:         item.pack_price_net,
                vat_rate:               item.vat_rate,
            });
        });
        return result;
    }

    // ══════════════════════════════════════════════════════════════════
    // SUBMIT
    // ══════════════════════════════════════════════════════════════════

    function submitOrder(btn) {
        btn.disabled = true;
        const spinner = document.createElement('span');
        spinner.classList.add('spinner-border', 'spinner-border-sm', 'me-2');
        btn.prepend(spinner);
        btn.textContent = `<?= $translations['submitting'] ?>`;

        const summary        = getOrderSummary();
        const id_requisition = <?= $requisition->getId() ?>;
        const date1          = document.getElementById('split-date1')?.value.trim() || '';

        // Walidacja pozycji
        if (!summary || !summary.items || summary.items.length === 0) {
            Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["no_items_to_order"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`});
            _resetSubmitBtn(btn, spinner);
            return;
        }

        // Walidacja daty 1
        if (!date1) {
            Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["select_delivery_date"] ?> — ${summary.supplier_name}`,
                confirmButtonText: `<?= $translations["ok"] ?>`});
            _resetSubmitBtn(btn, spinner);
            return;
        }

        if (_splitMode === 2) {
            const date2 = document.getElementById('split-date2')?.value.trim() || '';

            // Walidacja daty 2
            if (!date2) {
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["split_date_2"] ?> — ${summary.supplier_name}`,
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }
            if (date1 === date2) {
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["split_date_must_differ"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }
            if (date2 < date1) {
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["split_date_2_must_be_later"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }

            // Walidacja: każda dostawa musi mieć przynajmniej 1 pozycję > 0
            const batch1 = _buildItemsFromSplitTable(1);
            const batch2 = _buildItemsFromSplitTable(2);

            if (batch1.length === 0) {
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["split_delivery_1"] ?>: <?= $translations["no_items_to_order"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }
            if (batch2.length === 0) {
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["split_delivery_2"] ?>: <?= $translations["no_items_to_order"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }

            // Walidacja minimalnej wartości zamówienia per dostawa
            const minVal = supplierInfo.minOrderValue ?? 0;
            if (minVal > 0) {
                const val1 = batch1.reduce((s, i) => s + i.pack_quantity * i.pack_price_net, 0);
                const val2 = batch2.reduce((s, i) => s + i.pack_quantity * i.pack_price_net, 0);
                const currency = supplierInfo.currency ?? 'EUR';
                const fmtMin = minVal.toFixed(2).replace('.', ',') + ' ' + currency;

                if (val1 < minVal) {
                    Swal.fire({icon: 'error',
                        title: `<?= $translations["order_minimum_not_met"] ?? 'Minimalna wartość zamówienia' ?>`,
                        text: `<?= $translations["split_delivery_1"] ?>: ${val1.toFixed(2).replace('.', ',')} ${currency}. <?= $translations["minimum_required"] ?? 'Wymagane minimum' ?>: ${fmtMin}`,
                        confirmButtonText: `<?= $translations["ok"] ?>`});
                    _resetSubmitBtn(btn, spinner);
                    return;
                }
                if (val2 < minVal) {
                    Swal.fire({icon: 'error',
                        title: `<?= $translations["order_minimum_not_met"] ?? 'Minimalna wartość zamówienia' ?>`,
                        text: `<?= $translations["split_delivery_2"] ?>: ${val2.toFixed(2).replace('.', ',')} ${currency}. <?= $translations["minimum_required"] ?? 'Wymagane minimum' ?>: ${fmtMin}`,
                        confirmButtonText: `<?= $translations["ok"] ?>`});
                    _resetSubmitBtn(btn, spinner);
                    return;
                }
            }

            const orderBatchKey = generateUUIDv4();
            _submitSplitOrder(btn, spinner, id_requisition, summary, orderBatchKey, date1, batch1, date2, batch2);

        } else {
            // Tryb 1 — pojedyncze zamówienie
            const items = _buildItemsFromSplitTable(null);
            if (items.length === 0) {
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["no_items_to_order"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }

            // Walidacja minimalnej wartości zamówienia
            const minVal = supplierInfo.minOrderValue ?? 0;
            if (minVal > 0) {
                const orderVal = items.reduce((s, i) => s + i.pack_quantity * i.pack_price_net, 0);
                const currency = supplierInfo.currency ?? 'EUR';
                if (orderVal < minVal) {
                    Swal.fire({icon: 'error',
                        title: `<?= $translations["order_minimum_not_met"] ?? 'Minimalna wartość zamówienia' ?>`,
                        text: `${orderVal.toFixed(2).replace('.', ',')} ${currency} / ${minVal.toFixed(2).replace('.', ',')} ${currency}`,
                        confirmButtonText: `<?= $translations["ok"] ?>`});
                    _resetSubmitBtn(btn, spinner);
                    return;
                }
            }

            _submitSingleOrder(btn, spinner, id_requisition, summary, date1, items);
        }
    }

    async function _submitSingleOrder(btn, spinner, id_requisition, summary, date1, items) {
        try {
            const data = await api(`/ajax/materials/requisitions/${id_requisition}/convert`, {
                method: 'POST',
                data: {
                    id_supplier:   summary.id_supplier,
                    supplier_name: summary.supplier_name,
                    expected_date: date1,
                    items:         items
                }
            });
            if (data.ok) {
                Swal.fire({icon: 'success', title: `<?= $translations["success"] ?>`,
                    text: `<?= $translations["order_submitted"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`
                }).then(() => { window.location.href = '<?= ROOT ?>/material-orders/pending'; });
            } else {
                Swal.fire({icon: 'error', title: `<?= $translations["error"] ?>`,
                    text: `<?= $translations["order_submission_failed"] ?>: ` +
                          (data.error || data.message || `<?= $translations["unknown_error"] ?>`),
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
            }
        } catch (e) {
            Swal.fire({icon: 'error', title: `<?= $translations["error"] ?>`,
                text: `<?= $translations["connection_error"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`});
            _resetSubmitBtn(btn, spinner);
        }
    }

    async function _submitSplitOrder(btn, spinner, id_requisition, summary, orderBatchKey, date1, batch1, date2, batch2) {
        // ── Dostawa 1 ────────────────────────────────────────────────
        try {
            const data1 = await api(`/ajax/materials/requisitions/${id_requisition}/convert`, {
                method: 'POST',
                data: {
                    id_supplier:     summary.id_supplier,
                    supplier_name:   summary.supplier_name,
                    expected_date:   date1,
                    order_batch_key: orderBatchKey,
                    batch_index:     1,
                    items:           batch1
                }
            });
            if (!data1.ok) {
                Swal.fire({icon: 'error', title: `<?= $translations["error"] ?>`,
                    text: `<?= $translations["split_submit_error_first"] ?>: ` +
                          (data1.error || data1.message || `<?= $translations["unknown_error"] ?>`),
                    confirmButtonText: `<?= $translations["ok"] ?>`});
                _resetSubmitBtn(btn, spinner);
                return;
            }
        } catch (e) {
            Swal.fire({icon: 'error', title: `<?= $translations["error"] ?>`,
                text: `<?= $translations["split_submit_error_first"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`});
            _resetSubmitBtn(btn, spinner);
            return;
        }

        // ── Dostawa 2 (po sukcesie dostawy 1) ───────────────────────
        try {
            const data2 = await api(`/ajax/materials/requisitions/${id_requisition}/convert`, {
                method: 'POST',
                data: {
                    id_supplier:     summary.id_supplier,
                    supplier_name:   summary.supplier_name,
                    expected_date:   date2,
                    order_batch_key: orderBatchKey,
                    batch_index:     2,
                    items:           batch2
                }
            });
            if (data2.ok) {
                Swal.fire({icon: 'success', title: `<?= $translations["success"] ?>`,
                    text: `<?= $translations["split_submit_success"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`
                }).then(() => { window.location.href = '<?= ROOT ?>/material-orders/pending'; });
            } else {
                // Dostawa 1 OK, dostawa 2 nieudana
                Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["split_warning_partial_order"] ?>`,
                    confirmButtonText: `<?= $translations["ok"] ?>`
                }).then(() => { window.location.href = '<?= ROOT ?>/material-orders/pending'; });
            }
        } catch (e) {
            Swal.fire({icon: 'warning', title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["split_warning_partial_order"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`
            }).then(() => { window.location.href = '<?= ROOT ?>/material-orders/pending'; });
        }
    }

    function _resetSubmitBtn(btn, spinner) {
        btn.disabled = false;
        if (spinner?.parentNode) spinner.parentNode.removeChild(spinner);
        btn.textContent = `<?= $translations['submit_order'] ?>`;
    }

    function expandCentral() {
        const centralRows = document.querySelectorAll('table[data-source="central"] tbody tr.hideRow');
        centralRows.forEach(row => {
            row.classList.remove('hideRow');
        });

        const expandButton = document.getElementById('expand-central-button');
        if (expandButton) {
            expandButton.textContent = `<?= $translations['collapse'] ?>`;
            expandButton.setAttribute('onclick', 'collapseCentral()');
        }
    }

    function collapseCentral() {
        const centralRows = document.querySelectorAll('table[data-source="central"] tbody tr');
        centralRows.forEach(row => {
            if (!row.classList.contains('bg-light-secondary')) {
                row.classList.add('hideRow');
            }
        });

        const expandButton = document.getElementById('expand-central-button');
        if (expandButton) {
            expandButton.textContent = `<?= $translations['expand'] ?>`;
            expandButton.setAttribute('onclick', 'expandCentral()');
        }
    }
</script>

<?php $this->view("page_components/footer"); ?>















