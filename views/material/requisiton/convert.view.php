<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?= $translations['material_requisition'] ?? 'material_requisition' ?></h3>
</div>

<div class="page-content">
    <div class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['requisition_summary'] ?? 'requisition_summary' ?></h4>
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
                            <strong><?= $translations['employee'] ?? 'employee' ?>:</strong>
                            <?= $requisition->getEmployee()->getDisplayName() ?>
                        </div>
                        <div class="col-md-4">
                            <strong><?= $translations['created_at'] ?? 'created_at' ?>:</strong>
                            <?= $requisition->getCreatedDate() ?>
                        </div>
                        <div class="col-md-4">
                            <strong><?= $translations['estimated_value'] ?? 'estimated_value' ?>:</strong>
                            <?= number_format($requisition->getEstimatedValue(), 2, ',', ' ') ?> <?= htmlspecialchars($currency_symbol ?? '€') ?>
                        </div>
                    </div>

                    <div class="row mt-5">
                        <div class="col-12 text-center">
                            <h3><?= $translations['centrally_supplied_products'] ?? 'centrally_supplied_products' ?></h3>
                            <button class="btn btn-outline-success btn-sm" id="expand-central-button" onclick="expandCentral()"><?=$translations['expand'] ?? "expand"?></button>
                        </div>

                        <?php foreach ($central_grouped_by_supplier as $central): ?>

                            <div class="row mt-5">
                                <div class="col-8">
                                    <h4><?= $central['supplier_name'] ?></h4>
                                </div>
                                <div class="col-4">
                                    <p>
                                        <?= $translations['estimated_value'] ?? 'estimated_value' ?>:
                                        <span
                                                class="supplier-estimated-value font-bold"
                                                data-supplier-id="<?= $central['id_supplier'] /* albo $open['id_supplier'] */ ?>"
                                        >0,00 <?= APP_CURRENCY_SYMBOL ?></span>
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12 mt-3">
                                    <table class="table table-bordered table-hover text-sm" data-source="central" >
                                        <thead>
                                        <tr>
                                            <th style="width: 30%"><?= $translations['material_name'] ?? 'material_name' ?></th>
                                            <th style="width: 20%"><?= $translations['pack'] ?? 'pack' ?></th>
                                            <th style="width: 10%"><?= $translations['qty_to_order'] ?? 'qty_to_order' ?></th>
                                            <th style="width: 10%"><?= $translations['total_supplied'] ?? 'total_supplied' ?></th>
                                            <th style="width: 20%"><?= $translations['total_net_value'] ?? 'total_net_value' ?></th>
                                            <th style="width: 5%"></th>
                                            <th style="width: 5%"></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($central['categories'] as $category): ?>
                                            <tr class="bg-light-secondary"
                                                onclick="showHideRow('cat_central_<?= $category['id_category'] ?>_supp_<?= $central['id_supplier'] ?>')">
                                                <td colspan="6"><?= $category['category_name'] ?></td>
                                                <td>
                                                    <button class="btn btn-outline-success float-end" type="button"
                                                    >+
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php foreach ($category['materials'] as $material): ?>
                                                <?php
                                                $qty = $material->getQtyToOrder();
                                                $price = $material->getBaseUnitPriceGross();
                                                $total = $qty * $price;

                                                ?>
                                                <tr class="cat_central_<?= $category['id_category'] ?>_supp_<?= $central['id_supplier'] ?> hideRow">
                                                    <td><?= $material->getMaterialName() ?></td>
                                                    <td>
                                                        <?php if (!empty($material->getPacks())): ?>
                                                            <select class="form-select mt-2 pack-select text-sm"
                                                                    onchange="updateCosts(this)">
                                                                <option disabled
                                                                        selected><?= $translations['select_pack'] ?? 'Select pack' ?></option>
                                                                <?php foreach ($material->getPacks() as $pack): ?>
                                                                    <option
                                                                            value="<?= $pack->getId() ?>"
                                                                            data-id_material="<?= $material->getIdMaterial() ?>"
                                                                            data-material_name="<?= $material->getMaterialName() ?>"
                                                                            data-id_supplier="<?= $pack->getIdSupplier() ?>"
                                                                            data-supplier_name="<?= $pack->getSupplierName() ?>"
                                                                            data-id_pack="<?= $pack->getId() ?>"
                                                                            data-pack_size_in_base_unit="<?= $pack->getPackageSizeInBaseUnit() ?>"
                                                                            data-id_unit="<?= $pack->getIdUnit() ?>"
                                                                            data-unit_name="<?= $pack->getUnitName() ?>"
                                                                            data-pack_price_net="<?= $pack->getPackPriceNet() ?>"
                                                                            data-vat_rate="<?= $pack->getVatRate() ?>"
                                                                            data-supplier_sku="<?= $pack->getSupplierSku() ?>"
                                                                        <?= $pack->isDefault() ? 'selected' : '' ?>
                                                                    >
                                                                        <?= htmlspecialchars($pack->getDisplayLabel()) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="qty-cell"
                                                        data-qty="<?= $qty ?>"><?= $qty . ' ' . htmlspecialchars(\App\User\Core\UnitLabel::of($material->getUnitName(), $unitLabels ?? [])) ?></td>
                                                    <td class="supplied-cell"></td>
                                                    <td class="total-cell"><?= number_format($total, 2, ',', ' ') ?> <?= APP_CURRENCY_SYMBOL ?></td>
                                                    <td>
                                                        <button class="btn btn-success" type="button"
                                                                onclick="addPack(this)">+
                                                        </button>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-danger" type="button"
                                                                onclick="subPack(this)">-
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
                        <?php endforeach; ?>
                    </div>

                    <div class="row mt-5">
                        <div class="col-12 text-center">
                            <h3><?= $translations['other_products'] ?? 'other_products' ?></h3>
                            <button class="btn btn-outline-success btn-sm" id="expand-open-button" onclick="expandOpen()"><?=$translations['expand'] ?? "expand"?></button>

                        </div>
                        <?php foreach ($open_grouped_by_supplier as $open): ?>


                            <div class="row mt-5">
                                <div class="col-8">
                                    <h4><?= $open['supplier_name'] ?></h4>
                                </div>
                                <div class="col-4">
                                    <p>
                                        <?= $translations['estimated_value'] ?? 'estimated_value' ?>:
                                        <span
                                                class="supplier-estimated-value font-bold"
                                                data-supplier-id="<?= $open['id_supplier'] /* albo $open['id_supplier'] */ ?>"
                                        >0,00 <?= APP_CURRENCY_SYMBOL ?></span>
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12 mt-3">
                                    <table class="table table-bordered table-hover text-sm" data-source="open">
                                        <thead>
                                        <tr>
                                            <th style="width: 30%"><?= $translations['material_name'] ?? 'material_name' ?></th>
                                            <th style="width: 20%"><?= $translations['pack'] ?? 'pack' ?></th>
                                            <th style="width: 10%"><?= $translations['qty_to_order'] ?? 'qty_to_order' ?></th>
                                            <th style="width: 10%"><?= $translations['total_supplied'] ?? 'total_supplied' ?></th>
                                            <th style="width: 20%"><?= $translations['total_net_value'] ?? 'total_net_value' ?></th>
                                            <th style="width: 5%"></th>
                                            <th style="width: 5%"></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($open['categories'] as $category): ?>
                                            <tr class="bg-light-secondary"
                                                onclick="showHideRow('cat_open_<?= $category['id_category'] ?>_supp_<?= $open['id_supplier'] ?>')">
                                                <td colspan="6"><?= $category['category_name'] ?></td>
                                                <td>
                                                    <button class="btn btn-outline-success float-end" type="button"
                                                    >+
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php foreach ($category['materials'] as $material): ?>
                                                <?php
                                                $qty = $material->getQtyToOrder();
                                                $price = $material->getBaseUnitPriceGross();
                                                $total = $qty * $price;

                                                ?>
                                                <tr class="cat_open_<?= $category['id_category'] ?>_supp_<?= $open['id_supplier'] ?> hideRow">
                                                    <td><?= $material->getMaterialName() ?></td>
                                                    <td>
                                                        <?php if (!empty($material->getPacks())): ?>
                                                            <select class="form-select mt-2 pack-select text-sm"
                                                                    onchange="updateCosts(this)">
                                                                <option disabled
                                                                        selected><?= $translations['select_pack'] ?? 'Select pack' ?></option>
                                                                <?php foreach ($material->getPacks() as $pack): ?>
                                                                    <option
                                                                            value="<?= $pack->getId() ?>"
                                                                            data-id_material="<?= $material->getIdMaterial() ?>"
                                                                            data-material_name="<?= $material->getMaterialName() ?>"
                                                                            data-id_supplier="<?= $pack->getIdSupplier() ?>"
                                                                            data-supplier_name="<?= $pack->getSupplierName() ?>"
                                                                            data-id_pack="<?= $pack->getId() ?>"
                                                                            data-pack_size_in_base_unit="<?= $pack->getPackageSizeInBaseUnit() ?>"
                                                                            data-id_unit="<?= $pack->getIdUnit() ?>"
                                                                            data-unit_name="<?= $pack->getUnitName() ?>"
                                                                            data-pack_price_net="<?= $pack->getPackPriceNet() ?>"
                                                                            data-vat_rate="<?= $pack->getVatRate() ?>"
                                                                            data-supplier_sku="<?= $pack->getSupplierSku() ?>"
                                                                        <?= $pack->isDefault() ? 'selected' : '' ?>
                                                                    >
                                                                        <?= htmlspecialchars($pack->getDisplayLabel()) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="qty-cell"
                                                        data-qty="<?= $qty ?>"><?= $qty . ' ' . htmlspecialchars(\App\User\Core\UnitLabel::of($material->getUnitName(), $unitLabels ?? [])) ?></td>
                                                    <td class="supplied-cell"></td>
                                                    <td class="total-cell"><?= number_format($total, 2, ',', ' ') ?> <?= APP_CURRENCY_SYMBOL ?></td>
                                                    <td>
                                                        <button class="btn btn-success" type="button"
                                                                onclick="addPack(this)">+
                                                        </button>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-danger" type="button"
                                                                onclick="subPack(this)">-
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
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>

                <button class="btn btn-success mt-4" onclick="runOrderSummaryModel()" type="button">
                    <?= $translations['summary'] ?? "summary" ?>
                </button>

                <a href="<?= ROOT ?>/materials/requisitions" class="btn btn-secondary mt-4  float-end">
                    <?= $translations['back'] ?? 'back' ?>
                </a>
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
                    id="orderSummaryModalLabel"><?= $translations['order_summary'] ?? 'Order Summary' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="orderSummaryContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal"><?= $translations['close'] ?? 'Close' ?></button>
                <button type="button" class="btn btn-primary"
                        onclick="submitOrder()"><?= $translations['submit_order'] ?? 'submit_order' ?></button>
            </div>
        </div>
    </div>
</div>


<?php $this->view("page_components/footer"); ?>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script type="text/javascript">

    const suppliersInfo = <?= json_encode(
        array_reduce(
            $suppliers,
            fn(array $acc, $s) => $acc + [
                    $s->getId() => [
                        'leadTime' => $s->getLeadTimeHours(),          // int
                        'days' => $s->getDeliveryDayNumbers(),     // array
                    ],
                ],
            []
        ),
        JSON_UNESCAPED_UNICODE
    ) ?>;

    function initFlatpickr() {
        document.querySelectorAll('.flatpickr-input').forEach(input => {
            // parsowanie dni i lead-time
            let days = [];
            try {
                days = JSON.parse(input.getAttribute('data-delivery-days') || '[]')
                    .map(n => parseInt(n, 10));
            } catch (e) {
                console.warn('Niepoprawny JSON delivery-day-numbers', e);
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


        document.querySelectorAll('.pack-select').forEach(select => {

            // 0 = placeholder „Select pack”, >0 = faktyczna opcja
            if (select.selectedIndex > 0) {
                // isDefault już ustawiony w PHP – tylko przeliczamy koszt
                updateCosts(select);
                colorizeRowBySupplier(select.closest('tr'));
                return;
            }

            // --- brak domyślnego packa => wybieramy najtańszy ---
            let cheapestIdx = -1;
            let cheapestPrice = Infinity;

            for (let i = 1; i < select.options.length; i++) { // zaczynamy od 1, bo 0 to placeholder
                const opt = select.options[i];
                const price = parseFloat(opt.getAttribute('data-pack_price_net'));
                if (!isNaN(price) && price < cheapestPrice) {
                    cheapestPrice = price;
                    cheapestIdx = i;
                }
            }

            if (cheapestIdx !== -1) {
                select.selectedIndex = cheapestIdx;
                updateCosts(select);
                colorizeRowBySupplier(select.closest('tr'));
            }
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

    function updateCosts(select) {
        /* ------------------------------------------------------------------ *
         * 0. Kontekst wiersza i poprzedni dostawca (przed zmianą)
         * ------------------------------------------------------------------ */
        const row = select.closest('tr');
        const prevSupplierId = row.dataset.idSupplier || null;

        /* ------------------------------------------------------------------ *
         * 1. Dane z aktualnie wybranej opcji
         * ------------------------------------------------------------------ */
        const opt = select.options[select.selectedIndex];
        if (!opt) return;                                  // brak opcji → nic nie robimy

        const {
            pack_size_in_base_unit: size,
            pack_price_net: priceNet,
            vat_rate: vat,
            unit_name: unitName,
            id_supplier: supplierId              // ← może różnić się od prevSupplierId
        } = opt.dataset;

        const packSize = parseFloat(size);
        const packPriceNet = parseFloat(priceNet);
        const vatRate = parseFloat(vat);

        /* ------------------------------------------------------------------ *
         * 2. Elementy i dane z wiersza
         * ------------------------------------------------------------------ */
        const qtyCell = row.querySelector('.qty-cell');
        const suppliedCell = row.querySelector('.supplied-cell');
        const totalCell = row.querySelector('.total-cell');
        if (!qtyCell || !suppliedCell || !totalCell) return;

        const qtyRequired = parseFloat(qtyCell.dataset.qty);

        if (isNaN(qtyRequired) || isNaN(packSize) || packSize <= 0 ||
            isNaN(packPriceNet) || isNaN(vatRate)) {
            return;                                     // niepoprawne dane – wycofujemy się
        }

        /* ------------------------------------------------------------------ *
         * 3. Liczba paczek
         * ------------------------------------------------------------------ */
        let packCount = parseInt(row.dataset.packCount, 10);
        if (isNaN(packCount) || packCount < 1) {
            packCount = Math.ceil(qtyRequired / packSize);  // domyślna minimalna ilość
        }

        /* ------------------------------------------------------------------ *
         * 4. Koszty i ilości
         * ------------------------------------------------------------------ */
        const packPriceGross = packPriceNet * (1 + vatRate / 100);
        const suppliedQty = packCount * packSize;
        const totalCost = packCount * packPriceGross;

        /* ------------------------------------------------------------------ *
         * 5. Aktualizacja widoku wiersza
         * ------------------------------------------------------------------ */
        suppliedCell.textContent = `${suppliedQty}${unitName}`;
        const unitCost = packPriceNet / packSize;
        totalCell.innerHTML = `
              ${totalCost.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
              (${packCount} <?=$translations['pack_short']?>)
              <br><small class="text-muted">
                ${unitCost.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?> / ${unitName}
              </small>`;

        /* ------------------------------------------------------------------ *
         * 6. Zapis atrybutów pomocniczych
         * ------------------------------------------------------------------ */
        row.dataset.packCount = packCount;    // ile paczek
        row.dataset.totalCost = totalCost;    // wartość brutto wiersza
        row.dataset.idSupplier = supplierId;   // bieżący dostawca (może się zmienić)

        /* ------------------------------------------------------------------ *
         * 7. Rekalkulacja sum „Estimated value”
         * ------------------------------------------------------------------ */
        // najpierw nowy dostawca (aby natychmiast pokazać prawidłową kwotę)
        recalcSupplierTotal(supplierId);

        // jeżeli wiersz „odszedł” od poprzedniego dostawcy – przeliczamy także tamtego
        if (prevSupplierId && prevSupplierId !== supplierId) {
            recalcSupplierTotal(prevSupplierId);
        }

        colorizeRowBySupplier(row);
    }


    function updateRowByPackCount(row, packCount) {
        const select = row.querySelector('.pack-select');
        if (!select) return;
        const selectedOption = select.options[select.selectedIndex];
        const packSize = parseFloat(selectedOption.getAttribute('data-pack_size_in_base_unit'));
        const packPriceNet = parseFloat(selectedOption.getAttribute('data-pack_price_net'));
        const vatRate = parseFloat(selectedOption.getAttribute('data-vat_rate'));
        const unitName = selectedOption.getAttribute('data-unit_name');

        const suppliedCell = row.querySelector('.supplied-cell');
        const totalCell = row.querySelector('.total-cell');

        const packPriceGross = packPriceNet * (1 + (vatRate / 100));
        const suppliedQty = packCount * packSize;
        const totalCost = packCount * packPriceGross;

        // aktualizuj DOM
        suppliedCell.textContent = `${suppliedQty}${unitName}`;
        const unitCost = packPriceNet / packSize;
        totalCell.innerHTML = `
              ${totalCost.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?>
              (${packCount} <?=$translations['pack_short']?>)
              <br><small class="text-muted">
                ${unitCost.toFixed(2).replace('.', ',')} <?= APP_CURRENCY_SYMBOL ?> / ${unitName}
              </small>`;

        // zapisz nową liczbę opakowań jako data-atrybut
        row.setAttribute('data-pack-count', packCount);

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

        const out = document.querySelector(
            `.supplier-estimated-value[data-supplier-id="${supplierId}"]`
        );
        if (out) {
            out.textContent = total
                    .toFixed(2)                 // 1234.50
                    .replace('.', ',') +         // 1234,50
                ` <?= APP_CURRENCY_SYMBOL ?>`;   // spacja NBSP + waluta
        }
    }


    function addPack(button) {
        const row = button.closest('tr');
        let packCount = parseInt(row.getAttribute('data-pack-count')) || 0;
        packCount += 1;
        updateRowByPackCount(row, packCount);
    }

    function subPack(button) {
        const row = button.closest('tr');
        let packCount = parseInt(row.getAttribute('data-pack-count')) || 1;
        if (packCount >= 1) {
            packCount -= 1;
            updateRowByPackCount(row, packCount);
        }
    }

    function getOrderSummary() {
        const summaryBySupplier = {};

        document.querySelectorAll('.pack-select').forEach(select => {
            // pomijamy placeholder „Select pack”
            if (select.selectedIndex <= 0) return;

            const opt = select.options[select.selectedIndex];
            const ds = opt.dataset;

            const supplierId = ds.id_supplier;
            const row = select.closest('tr');

            /* --- obliczenia ilości i kosztów ----------------------------------- */
            const packSize = parseFloat(ds.pack_size_in_base_unit);
            const packPriceNet = parseFloat(ds.pack_price_net);
            const vatRate = parseFloat(ds.vat_rate);
            const unitName = ds.unit_name;
            const idUnit = ds.id_unit;

            // jeżeli użytkownik nie zmieniał +/–, atrybutu może jeszcze nie być
            let packQuantity = parseInt(row.getAttribute('data-pack-count'), 10);
            if (isNaN(packQuantity)) {
                const qty = parseFloat(row.querySelector('.qty-cell').dataset.qty);
                packQuantity = Math.ceil(qty / packSize);
            }

            if (isNaN(packQuantity) || packQuantity < 1) {
                return;
            }


            const totalQty = packQuantity * packSize;
            const packPriceGross = packPriceNet * (1 + vatRate / 100);
            const totalCost = +(packQuantity * packPriceGross).toFixed(2);      // liczba z dwoma miejscami

            /* --- dodawanie do podsumowania ------------------------------------- */

            if (!summaryBySupplier[supplierId]) {
                const supplierName = ds.supplier_name;
                summaryBySupplier[supplierId] = {
                    id_supplier: supplierId,
                    supplier_name: supplierName,
                    total_cost: 0,          // ① nowy licznik kosztu
                    items: []
                };
            }


            summaryBySupplier[supplierId].items.push({
                id_material: ds.id_material,
                material_name: ds.material_name,
                id_pack: ds.id_pack,
                supplier_sku: ds.supplier_sku,
                unit_name: unitName,
                id_unit: idUnit,
                pack_size_in_base_unit: packSize,
                pack_quantity: packQuantity,
                total_quantity_in_base_unit: totalQty,
                pack_price_net: packPriceNet,
                vat_rate: vatRate,
                total_cost: totalCost
            });

            summaryBySupplier[supplierId].total_cost += totalCost;   // ② inkrementujemy

        });


        // zwracamy w postaci tablicy, łatwiej to później zapisać JSON-em
        return Object.values(summaryBySupplier);
    }

    function runOrderSummaryModel() {
        const summary = getOrderSummary();

        if (summary.length === 0) {
            alert("<?= $translations['no_items_to_order'] ?? 'no_items_to_order' ?>");
            return;
        }

        let html = "";

        summary.forEach(supplier => {
            const meta = suppliersInfo[supplier.id_supplier] || {leadTime: 0, days: []};

            const approxPrice = supplier.total_cost       // ← nowe pole
                .toFixed(2)
                .replace('.', ',');

            html += `
      <div class="supplier-header">
      <div class="row">

        <div class="col-3 mb-3">
        <h5 class="fw-bold mb-0">${supplier.supplier_name}</h5>
        </div>

        <div class="col-3 mb-3">
            <?= $translations['estimated_value'] ?? 'estimated_value' ?>:
              <span class="font-bold">${approxPrice} <?= APP_CURRENCY_SYMBOL ?></span>
          </div>

        <div class="col-5 mb-3">
        <input
            type="text"
            class="form-control flatpickr-input"
            name="delivery_date[${supplier.id_supplier}]"
            placeholder="<?= $translations['select_delivery_date'] ?? 'select_delivery_date' ?>"
            data-delivery-days='${JSON.stringify(meta.days)}'
            data-lead-time-hours='${meta.leadTime}'
            readonly
            style="max-width: 400px"
        >
        </div>

        <div class="col-1 mb-3">
          <button class="btn btn-outline-success w-100" onclick="showHideElem('supplier_${supplier.id_supplier}')">
            +
          </button>
        </div>


      </div>
    `;

            /* --- sama tabela (BEZ wiersza z nazwą dostawcy) ----------- */
            html += `<div class="supplier_${supplier.id_supplier} hideElem">
      <table class="table table-bordered table-hover text-sm mb-4">
        <thead>
          <tr>
            <th><?= $translations['material_name'] ?? 'material_name' ?></th>
            <th><?= $translations['pack'] ?? 'pack' ?></th>
            <th><?= $translations['quantity'] ?? 'quantity' ?></th>
            <th><?= $translations['unit_price'] ?? 'unit_price' ?></th>
            <th><?= $translations['total_cost'] ?? 'total_cost' ?></th>
          </tr>
        </thead>
        <tbody>
    `;

            supplier.items.sort((a, b) => a.material_name.localeCompare(b.material_name));

            supplier.items.forEach(item => {
                html += `
          <tr>
            <td>${item.material_name}</td>
            <td>${item.pack_size_in_base_unit} ${panelUnit(item.unit_name)} (${item.supplier_sku})</td>
            <td>${item.pack_quantity}x</td>
            <td>${item.pack_price_net.toFixed(2).replace('.', ',')} <?=APP_CURRENCY_SYMBOL?></td>
            <td>${item.total_cost.toFixed(2).replace('.', ',')} <?=APP_CURRENCY_SYMBOL?></td>
          </tr>`;
            });

            html += `</tbody></table></div>`;
        });


        document.getElementById('orderSummaryContent').innerHTML = html;
        initFlatpickr();

        // wyświetlamy modal
        const modal = new bootstrap.Modal(document.getElementById('orderSummaryModal'));
        modal.show();
    }


    function submitOrder() {
        const summary = getOrderSummary();
        const id_requisition = <?= $requisition->getId() ?>;
        if (summary.length === 0) {
            alert("<?= $translations['no_items_to_order'] ?? 'no_items_to_order' ?>");
            return;
        }

        const deliveryDates = {};
        let hasErrors = false;

        summary.forEach(supplier => {
            const deliveryDateInput = document.querySelector(`input[name="delivery_date[${supplier.id_supplier}]"]`);
            if (deliveryDateInput) {
                const dateValue = deliveryDateInput.value.trim();
                if (!dateValue) {
                    alert("<?= $translations['select_delivery_date'] ?? 'select_delivery_date' ?> " + supplier.supplier_name);
                    hasErrors = true;
                    return;
                }
                supplier.expected_date = dateValue;
            } else {
                alert("<?= $translations['missing_delivery_date'] ?? 'missing_delivery_date' ?> " + supplier.supplier_name);
                hasErrors = true;
                return;
            }
        });

        if (hasErrors) return;


        api(`/ajax/materials/requisitions/${id_requisition}/convert`, {
            method: "POST",
            data: summary
        })
            .then(data => {
                if (data.ok) {
                    alert("<?= $translations['order_submitted'] ?? 'order_submitted' ?>");
                    window.location.href = "<?= ROOT ?>/material-orders/pending";
                } else {
                    alert("<?= $translations['order_submission_failed'] ?? 'order_submission_failed' ?>: " + data.error);
                }
            })
    }

    function expandCentral(){
        const centralRows = document.querySelectorAll('table[data-source="central"] tbody tr.hideRow');
        centralRows.forEach(row => {
            row.classList.remove('hideRow');
        });

        const expandButton = document.getElementById('expand-central-button');
        if (expandButton) {
            expandButton.textContent = "<?= $translations['collapse'] ?? 'collapse' ?>";
            expandButton.setAttribute('onclick', 'collapseCentral()');
        }
    }

    function collapseCentral(){
        const centralRows = document.querySelectorAll('table[data-source="central"] tbody tr');
        centralRows.forEach(row => {
            if (!row.classList.contains('bg-light-secondary')) {
                row.classList.add('hideRow');
            }
        });

        const expandButton = document.getElementById('expand-central-button');
        if (expandButton) {
            expandButton.textContent = "<?= $translations['expand'] ?? 'expand' ?>";
            expandButton.setAttribute('onclick', 'expandCentral()');
        }
    }

    function expandOpen(){
        const openRows = document.querySelectorAll('table[data-source="open"] tbody tr.hideRow');
        openRows.forEach(row => {
            row.classList.remove('hideRow');
        });

        const expandButton = document.getElementById('expand-open-button');
        if (expandButton) {
            expandButton.textContent = "<?= $translations['collapse'] ?? 'collapse' ?>";
            expandButton.setAttribute('onclick', 'collapseOpen()');
        }
    }

    function collapseOpen(){
        const openRows = document.querySelectorAll('table[data-source="open"] tbody tr');
        openRows.forEach(row => {
            if (!row.classList.contains('bg-light-secondary')) {
                row.classList.add('hideRow');
            }
        });

        const expandButton = document.getElementById('expand-open-button');
        if (expandButton) {
            expandButton.textContent = "<?= $translations['expand'] ?? 'expand' ?>";
            expandButton.setAttribute('onclick', 'expandOpen()');
        }
    }



</script>