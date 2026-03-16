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
                                                            <strong><?= $productOption->getPpc() ?> <?= $material->getUnitName() ?></strong>
                                                            <br>
                                                            <small class="text-muted">SKU: <?= $productOption->getSupplierSku() ?></small>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted"><?= $translations['no_option_available'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $material->getInStockQuantity() ?></td>
                                                <td class="qty-cell"
                                                    data-qty="<?= $qty ?>"><?= $qty . ' ' . $material->getUnitName() ?></td>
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

                <button class="btn btn-success mt-4" onclick="runOrderSummaryModel()" type="button">
                    <?= $translations['summary'] ?>
                </button>

                <a href="<?= ROOT ?>/materials/requisitions" class="btn btn-secondary mt-4  float-end">
                    <?= $translations['back'] ?>
                </a>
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

<div class="modal fade" id="orderSummaryModal" tabindex="-1" aria-labelledby="orderSummaryModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"
                    id="orderSummaryModalLabel"><?= $translations['summary'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="orderSummaryContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                <button type="button" class="btn btn-primary"
                        onclick="submitOrder(this)"><?= $translations['submit_order'] ?></button>
            </div>
        </div>
    </div>
</div>


<?php $this->view("page_components/footer"); ?>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script type="text/javascript">

    const supplierInfo = <?= json_encode([
        'leadTime' => $supplier->getLeadTimeHours() ?? 0,
        'days' => $supplier->getDeliveryDayNumbers() ?? [],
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

    function runOrderSummaryModel() {
        const summary = getOrderSummary();

        // Sprawdzenie czy summary jest puste (brak dostawcy)
        if (!summary || !summary.items || summary.items.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["no_items_to_order"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`
            });
            return;
        }

        // Sprawdzenie czy łączna liczba kartonów jest większa niż 0
        const totalCartons = summary.items.reduce((sum, item) => sum + item.pack_quantity, 0);
        if (totalCartons === 0) {
            Swal.fire({
                icon: 'warning',
                title: `<?= $translations["warning"]?>`,
                text: `<?= $translations["no_cartons_selected"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`
            });
            return;
        }

        let html = "";

        const meta = supplierInfo || {leadTime: 0, days: []};

        const approxPrice = summary.total_cost       // ← nowe pole
            .toFixed(2)
            .replace('.', ',');

        html += `
      <div class="supplier-header">
      <div class="row">

        <div class="col-3 mb-3">
        <h5 class="fw-bold mb-0">${summary.supplier_name}</h5>
        </div>

        <div class="col-3 mb-3">
            <?= $translations['estimated_value'] ?>:
              <span class="font-bold">${approxPrice} <?= APP_CURRENCY_SYMBOL ?></span>
          </div>

        <div class="col-5 mb-3">
        <input
            type="text"
            class="form-control flatpickr-input"
            name="delivery_date[${summary.id_supplier}]"
            placeholder="<?= $translations['select_delivery_date'] ?>"
            data-delivery-days='${JSON.stringify(meta.days)}'
            data-lead-time-hours='${meta.leadTime}'
            readonly
            style="max-width: 400px"
        >
        </div>

        <div class="col-1 mb-3">
          <button class="btn btn-outline-success w-100" onclick="showHideElem('supplier_${summary.id_supplier}')">
            +
          </button>
        </div>


      </div>
    `;

        /* --- sama tabela (BEZ wiersza z nazwą dostawcy) ----------- */
        html += `<div class="supplier_${summary.id_supplier} hideElem">
      <table class="table table-bordered table-hover text-sm mb-4">
        <thead>
          <tr>
          </tr>
        </thead>
        <tbody>
    `;

        summary.items.sort((a, b) => a.material_name.localeCompare(b.material_name));

        summary.items.forEach(item => {
            html += `
          <tr>
            <td>${item.material_name}</td>
            <td>${item.pack_size_in_base_unit} ${item.unit_name} (${item.supplier_sku})</td>
            <td>${item.pack_quantity}x</td>
            <td>${item.pack_price_net.toFixed(2).replace('.', ',')} <?=APP_CURRENCY_SYMBOL?></td>
            <td>${item.total_cost.toFixed(2).replace('.', ',')} <?=APP_CURRENCY_SYMBOL?></td>
          </tr>`;
        });

        html += `</tbody></table></div>`;


        document.getElementById('orderSummaryContent').innerHTML = html;
        initFlatpickr();

        // wyświetlamy modal
        const modal = new bootstrap.Modal(document.getElementById('orderSummaryModal'));
        modal.show();
    }


    function submitOrder(btn) {

        //spinner in btn
        btn.disabled = true;
        const spinner = document.createElement('span');
        spinner.classList.add('spinner-border', 'spinner-border-sm', 'me-2');
        btn.prepend(spinner);
        btn.textContent = `<?= $translations['submitting'] ?>`;
        //end spinner in btn


        const summary = getOrderSummary();
        const id_requisition = <?= $requisition->getId() ?>;

        // Sprawdzenie czy summary jest puste (brak dostawcy)
        if (!summary || !summary.items || summary.items.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["no_items_to_order"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`
            });

            btn.disabled = false;
            btn.removeChild(spinner);
            btn.textContent = `<?= $translations['submit_order']?>`;
            return;
        }

        // Sprawdzenie czy łączna liczba kartonów jest większa niż 0
        const totalCartons = summary.items.reduce((sum, item) => sum + item.pack_quantity, 0);
        if (totalCartons === 0) {
            Swal.fire({
                icon: 'warning',
                title: `<?= $translations["warning"] ?>`,
                text: `<?= $translations["no_cartons_selected"] ?>`,
                confirmButtonText: `<?= $translations["ok"] ?>`
            });

            btn.disabled = false;
            btn.removeChild(spinner);
            btn.textContent = `<?= $translations['submit_order'] ?>`;
            return;
        }

        const deliveryDateInput = document.querySelector(`input[name="delivery_date[${summary.id_supplier}]"]`);
        if (deliveryDateInput) {
            const dateValue = deliveryDateInput.value.trim();
            if (!dateValue) {
                Swal.fire({
                    icon: 'warning',
                    title: `<?= $translations["warning"] ?>`,
                    text: `<?= $translations["select_delivery_date"]?> - ` + summary.supplier_name,
                    confirmButtonText: `<?= $translations["ok"] ?>`
                });

                btn.disabled = false;
                btn.removeChild(spinner);
                btn.textContent = `<?= $translations['submit_order'] ?>`;
                return;
            }
            summary.expected_date = dateValue;
        } else {
            Swal.fire({
                icon: 'error',
                title: `<?= $translations["error"] ?>`,
                text: `<?= $translations["missing_delivery_date"]?> - ` + summary.supplier_name,
                confirmButtonText: `<?= $translations["ok"] ?>`
            });

            btn.disabled = false;
            btn.removeChild(spinner);
            btn.textContent = `<?= $translations['submit_order']  ?>`;
            return;
        }

        api(`/ajax/materials/requisitions/${id_requisition}/convert`, {
            method: "POST",
            data: summary
        })
            .then(data => {
                if (data.ok) {
                    Swal.fire({
                        icon: 'success',
                        title: `<?= $translations["success"] ?>`,
                        text: `<?= $translations["order_submitted"] ?>`,
                        confirmButtonText: `<?= $translations["ok"] ?>`
                    }).then(() => {
                        window.location.href = "<?= ROOT ?>/material-orders/pending";
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: `<?= $translations["error"] ?>`,
                        text: `<?= $translations["order_submission_failed"] ?>` + ': ' + (data.error || data.message || `<?= $translations["unknown_error"] ?>`),
                        confirmButtonText: `<?= $translations["ok"] ?>`
                    });

                    btn.disabled = false;
                    btn.removeChild(spinner);
                    btn.textContent = `<?= $translations['submit_order'] ?>`;
                }
            })
            .catch(() => {
                Swal.fire({
                    icon: 'error',
                    title: `<?= $translations["error"] ?>`,
                    text: `<?= $translations["connection_error"] ?>`,
                    confirmButtonText: `<?= $translations["ok"]  ?>`
                });

                btn.disabled = false;
                btn.removeChild(spinner);
                btn.textContent = `<?= $translations['submit_order'] ?>`;
            });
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














