<?php
if (empty($order)) {
    echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($translations['something_went_wrong']).'</div>';
    return;
}
if (($grouped = $order->getGrouped()) !== null) {
    require __DIR__.'/grouped_delivery.php';
    return;
}
$palletIds=[]; $hasUnassigned=false;
foreach ($order->getProducts() as $item) {
    $id=$item->getPalletId();
    if ($id===null) { $hasUnassigned=true; } else { $palletIds[$id]=$id; }
}
$palletIds=array_values($palletIds); usort($palletIds,'strnatcmp');
$palletEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
?>
<style>
    #sticky-bar {
        position: sticky;
        bottom: 0;
        z-index: 100;
        background: #f8f9fa;
        border-top: 1px solid #dee2e6;
        padding: 10px 20px;
        box-shadow: 0 -2px 8px rgba(0,0,0,0.08);
    }
    #sticky-bar .grand-total-label {
        color: #6c757d;
        font-size: .8rem;
    }
    #sticky-bar #grand-total {
        color: #212529;
        font-size: 1.2rem;
        font-weight: 700;
    }
    #sticky-bar .currency {
        color: #6c757d;
        font-size: .85rem;
    }
    .qty-badge {
        font-size: 1rem;
        font-weight: 600;
        min-width: 2.2rem;
        display: inline-block;
        text-align: center;
    }
    tr.row-ok     td:first-child { color: var(--fb-success); }
    tr.row-diff   td:first-child { color: var(--fb-warning); }
    tr.row-zero   td:first-child { color: var(--fb-danger); }
    tr.row-extra  td:first-child { color: var(--fb-text-2); }
    .info-label { font-size: .75rem; color: #888; text-transform: uppercase; letter-spacing: .04em; }
    .info-value { font-size: .95rem; font-weight: 600; }
    #delivery-table thead th {
        background-color: #f1f3f5;
        color: #495057;
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        border-bottom: 2px solid #dee2e6;
    }
    .price-changed {
        color: #e67e22;
        font-weight: 700;
    }
    .price-changed::after {
        content: ' ✎';
        font-size: .7rem;
        opacity: .7;
    }
</style>

<div class="page-heading">
    <h3><?= $translations['insert_delivery'] ?></h3>
</div>

<div class="page-content">
    <div class="section">

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?= implode("<br>", $errors) ?></div>
        <?php endif; ?>

        <!-- Nagłówek zamówienia — kompaktowe karty -->
        <div class="card fb-card mb-3">
            <div class="card-body py-3">
                <input type="hidden" id="shipment_revision" value="<?= $order->getShipmentRevision() ?>">
                <input type="hidden" id="id_order" value="<?= $order->getId() ?>">
                <div class="row g-3 align-items-center">
                    <div class="col-6 col-md-2">
                        <div class="info-label"><?= $translations['supplier'] ?></div>
                        <div class="info-value"><?= htmlspecialchars($order->getSupplierName()) ?></div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="info-label"><?= $translations['order_date'] ?></div>
                        <div class="info-value"><?= date("d.m.Y", strtotime($order->getOrderDate())) ?></div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="info-label"><?= $translations['expected_delivery_date'] ?></div>
                        <div class="info-value"><?= date("d.m.Y", strtotime($order->getExpectedDate())) ?></div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="info-label"><?= $translations['approximate_value'] ?></div>
                        <div class="info-value"><?= $order->getApproximateValueNet() ?> <?= APP_CURRENCY_SYMBOL ?></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="delivered_on" class="info-label"><?= $translations['delivery_date'] ?></label>
                        <input type="datetime-local" class="form-control form-control-sm"
                               id="delivered_on"
                               value="<?= date('Y-m-d\TH:i') ?>"
                               max="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3"><div class="card-body py-3">
            <label for="pallet-preview" class="form-label"><?= $palletEscape($translations['pallet_preview'] ?? 'Podgląd palety') ?></label>
            <select id="pallet-preview" class="form-select form-select-sm" onchange="applyPalletPreview()" aria-describedby="pallet-preview-notice">
                <option value=""><?= $palletEscape($translations['all_order_items'] ?? 'Wszystkie pozycje zamówienia') ?></option>
                <?php foreach ($palletIds as $palletId): ?><option value="<?= $palletEscape($palletId) ?>"><?= $palletEscape(($translations['pallet'] ?? 'Paleta').' '.$palletId) ?></option><?php endforeach; ?>
                <?php if ($hasUnassigned): ?><option value="_unassigned"><?= $palletEscape($translations['unassigned_pallet'] ?? 'Bez przypisanej palety') ?></option><?php endif; ?>
            </select>
            <p id="pallet-preview-notice" class="small text-muted mt-2 mb-1"><?= $palletEscape($translations['pallet_preview_notice'] ?? 'Wybór palety służy tylko do podglądu. Zapis przyjmie całe zamówienie, również pozycje ukryte przez filtr.') ?></p>
            <?php if (!$palletIds): ?><p class="small text-muted mb-1"><?= $palletEscape($translations['pallet_data_missing'] ?? 'Dostawca nie przekazał numerów palet dla tej dostawy.') ?></p><?php endif; ?>
            <div class="small" role="status" aria-live="polite"><?= $palletEscape($translations['visible_order_items'] ?? 'Widoczne pozycje') ?>: <span id="pallet-preview-count"><?= count($order->getProducts()) ?>/<?= count($order->getProducts()) ?></span></div>
        </div></div>

        <!-- Tabela produktów -->
        <div class="card fb-card">
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0" id="delivery-table">
                    <thead>
                    <tr>
                        <th style="width:18%"><?= $translations['product_name'] ?></th>
                        <th style="width:12%" class="text-muted small"><?= $translations['sku'] ?></th>
                        <th style="width:10%" class="text-center"><?= $translations['ordered_quantity'] ?></th>
                        <th style="width:22%" class="text-center"><?= $translations['delivered_quantity'] ?></th>
                        <th style="width:14%" class="text-end"><?= $translations['total'] ?></th>
                        <th style="width:14%" class="text-end"><?= $translations['price_net'] ?></th>
                        <th style="width:10%" class="text-center"><?= $translations['difference'] ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($order->getProducts())): ?>
                        <?php foreach ($order->getProducts() as $product): ?>
                            <?php
                                $orderedQty  = $product->getOrderedQty();
                                $deliveredQty = $product->getInTransitQty();   // wstępne wypełnienie
                                $packSize    = $product->getPackSizeInBaseUnit();
                                $packPrice   = $product->getPackPriceNet();
                                $totalSize   = $deliveredQty * $packSize;
                                $totalPrice  = $deliveredQty * $packPrice;

                                if ($deliveredQty == 0)           $rowClass = 'row-zero';
                                elseif ($deliveredQty == $orderedQty) $rowClass = 'row-ok';
                                elseif ($deliveredQty > $orderedQty)  $rowClass = 'row-extra';
                                else                                  $rowClass = 'row-diff';

                                $diff = $deliveredQty - $orderedQty;
                            ?>
                            <?php
                                $priceManaged=array_key_exists($product->getIdMaterial(),$managed_open_prices??[]);
                                if($priceManaged){
                                    $unitCode=strtolower(trim($product->getUnitName()));
                                    $factor=in_array($unitCode,['kg','l','lt'],true)?1000:1;
                                    $packPrice=(float)$managed_open_prices[$product->getIdMaterial()]*$packSize*$factor;
                                    $totalPrice=$packPrice*$deliveredQty;
                                }
                            ?>
                            <tr data-price-managed="<?= $priceManaged ? '1':'0' ?>" class="<?= $rowClass ?>"
                                data-pallet-id="<?= $palletEscape($product->getPalletId() ?? '') ?>"
                                data-pack-size="<?= $packSize ?>"
                                data-pack-price="<?= $packPrice ?>"
                                data-original-price="<?= $packPrice ?>"
                                data-ordered="<?= $orderedQty ?>"
                                data-id-material="<?= $product->getIdMaterial() ?>"
                                data-id-unit="<?= $product->getIdUnit() ?>"
                                data-line-key="<?= htmlspecialchars($product->getLineKey() ?? '',ENT_QUOTES) ?>"
                                    data-sku="<?= htmlspecialchars($product->getSupplierSku()) ?>"
                                data-unit="<?= htmlspecialchars($product->getUnitName()) ?>"
                                data-name="<?= htmlspecialchars($product->getMaterialName()) ?>">

                                <td class="align-middle fw-semibold small">
                                    <?= htmlspecialchars($product->getMaterialName()) ?>
                                    <div class="small text-muted"><?= $palletEscape($product->getPalletId()===null ? ($translations['unassigned_pallet'] ?? 'Bez przypisanej palety') : ($translations['pallet'] ?? 'Paleta').' '.$product->getPalletId()) ?></div>
                                </td>
                                <td class="align-middle text-muted small">
                                    <?= htmlspecialchars($product->getSupplierSku()) ?>
                                </td>
                                <td class="align-middle text-center">
                                    <span class="badge bg-secondary"><?= $orderedQty ?></span>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-1">
                                        <button class="btn btn-outline-danger btn-sm px-2 py-0"
                                                onclick="subQty(this)" style="line-height:1.4">−</button>
                                        <span class="qty-badge delivered_qty"><?= $deliveredQty ?></span>
                                        <button class="btn btn-outline-success btn-sm px-2 py-0"
                                                onclick="addQty(this)" style="line-height:1.4">+</button>
                                        <button class="btn btn-outline-secondary btn-sm px-2 py-0"
                                                onclick="openQtyModal(this)"
                                                title="<?= $translations['set_quantity'] ?? 'Wpisz ręcznie' ?>"
                                                style="line-height:1.4">
                                            <i class="bi bi-pencil-fill" style="font-size:.65rem"></i>
                                        </button>
                                    </div>
                                    <div class="text-muted" style="font-size:.7rem; margin-top:2px">
                                        1 <?= $translations['pack_short'] ?> = <span class="package_size"><?= $packSize ?></span> <span class="unit"><?= htmlspecialchars(\App\User\Core\UnitLabel::of($product->getUnitName(), $unitLabels ?? [])) ?></span>
                                    </div>
                                </td>
                                <td class="align-middle text-end small">
                                    <span class="total fw-semibold"><?= number_format($totalSize, 0) ?></span>
                                    <span class="text-muted"><?= htmlspecialchars(\App\User\Core\UnitLabel::of($product->getUnitName(), $unitLabels ?? [])) ?></span>
                                </td>
                                <td class="align-middle text-end small">
                                    <span class="total_price fw-semibold"><?= number_format($totalPrice, 2, ',', ' ') ?></span>
                                    <span class="text-muted"> <?= APP_CURRENCY_SYMBOL ?></span>
                                    <div class="text-muted d-flex align-items-center justify-content-end gap-1" style="font-size:.7rem; margin-top:2px">
                                        <span>1 <?= $translations['pack_short'] ?> =</span>
                                        <span class="unit_price"><?= $packPrice ?></span>
                                        <span><?= APP_CURRENCY_SYMBOL ?></span>
                                        <?php if ($order->getShipmentRevision()===0): ?><button class="btn btn-link p-0 border-0 text-muted"
                                                <?= $priceManaged ? 'hidden' : '' ?> onclick="openQtyModal(this, true)"
                                                title="<?= $translations['edit_price'] ?? 'Zmień cenę' ?>"
                                                style="font-size:.7rem; line-height:1; vertical-align:middle">
                                            <i class="bi bi-pencil"></i>
                                        </button><?php endif; ?>
                                    </div>
                                </td>
                                <td class="align-middle text-center">
                                    <span class="diff-badge <?= $diff > 0 ? 'text-info' : ($diff < 0 ? 'text-warning' : 'text-success') ?> fw-semibold small">
                                        <?= $diff > 0 ? '+' . $diff : ($diff == 0 ? '✓' : $diff) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mb-5"></div><!-- spacer nad sticky -->
    </div>
</div>

<!-- Sticky bar -->
<div id="sticky-bar">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <span class="grand-total-label"><?= $palletEscape($translations['whole_order_value'] ?? 'Wartość całego zamówienia') ?>:</span>
            <span class="ms-2" id="grand-total">0,00</span>
            <span class="currency"><?= APP_CURRENCY_SYMBOL ?></span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= ROOT ?>/material-orders/pending" class="btn btn-outline-secondary btn-sm">
                ← <?= $translations['back'] ?>
            </a>
            <button class="btn btn-success btn-sm px-4" onclick="saveOrder(this)">
                <?= $palletEscape($translations['accept_entire_order'] ?? 'Przyjmij całe zamówienie') ?>
            </button>
        </div>
    </div>
</div>

<!-- Modal: ręczne wpisanie ilości i/lub ceny -->
<div class="modal fade" id="qtyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="qtyModalTitle"><?= $translations['delivered_quantity'] ?></h6>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pb-2">
                <p class="text-muted small mb-3" id="qtyModalProductName"></p>

                <!-- Ilość — ukryta gdy tryb edycji ceny -->
                <div id="qtyModalQtySection">
                    <label for="qtyModalInput" class="form-label small mb-1">
                        <?= $translations['set_quantity'] ?? 'Podaj ilość kartonów' ?>
                    </label>
                    <input type="number" id="qtyModalInput" class="form-control form-control-sm"
                           min="0" step="1">
                </div>

                <!-- Cena — zawsze widoczna, domyślnie zwinięta w trybie qty -->
                <div id="qtyModalPriceSection" class="mt-3">
                    <label for="qtyModalPrice" class="form-label small mb-1">
                        <?= $translations['edit_price'] ?? 'Cena za opakowanie (netto)' ?>
                        <span class="text-muted" style="font-size:.7rem"><?= APP_CURRENCY_SYMBOL ?></span>
                    </label>
                    <input type="number" id="qtyModalPrice" class="form-control form-control-sm"
                           min="0" step="0.01">
                    <div id="priceChangeWarning" class="alert alert-warning py-1 px-2 mt-2 small d-none">
                        ⚠ <?= $translations['price_changed_warning'] ?? 'Cena różni się od ceny zamówienia' ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm"
                        data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                <button type="button" class="btn btn-primary btn-sm"
                        onclick="applyQtyModal()"><?= $translations['confirm'] ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="catalogMappingMismatchModal" tabindex="-1" aria-labelledby="catalogMappingMismatchTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="catalogMappingMismatchTitle"><?= $translations['delivery_mapping_title'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $translations['close'] ?>"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2"><?= $translations['delivery_mapping_text'] ?></p>
                <p class="text-muted small"><?= $translations['delivery_mapping_effect'] ?></p>
                <div id="catalogMappingMismatchItems" class="table-responsive"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= $translations['delivery_mapping_back'] ?></button>
                <button id="confirmExcludeUnmappedProducts" type="button" class="btn btn-warning"><?= $translations['delivery_mapping_confirm'] ?></button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    let _qtyModalRow  = null;
    let _qtyModalMode = `qty`; // `qty` | `price`
    let _deliverySaveButton = null;

    /* ── helpers ─────────────────────────────── */
    function getDeliveredCell(row) { return row.querySelector(`.delivered_qty`); }
    function getDeliveredVal(row)  { return parseInt(getDeliveredCell(row).innerText, 10) || 0; }
    function getCurrentPrice(row)  { return parseFloat(row.dataset.packPrice) || 0; }

    /* ── +/- ─────────────────────────────────── */
    function addQty(btn) {
        const row = btn.closest(`tr`);
        getDeliveredCell(row).innerText = getDeliveredVal(row) + 1;
        updateRow(row);
    }

    function subQty(btn) {
        const row = btn.closest(`tr`);
        const v = getDeliveredVal(row);
        if (v > 0) getDeliveredCell(row).innerText = v - 1;
        updateRow(row);
    }

    /* ── modal ───────────────────────────────── */
    // mode: `qty` (domyślny – ołówek przy ilości) | `price` (ołówek przy cenie)
    function openQtyModal(btn, priceMode = false) {
        _qtyModalRow  = btn.closest(`tr`);
        _qtyModalMode = priceMode ? `price` : `qty`;

        document.getElementById(`qtyModalProductName`).textContent = _qtyModalRow.dataset.name || ``;

        const qtySection   = document.getElementById(`qtyModalQtySection`);
        const priceSection = document.getElementById(`qtyModalPriceSection`);
        const title        = document.getElementById(`qtyModalTitle`);

        const qtyInput   = document.getElementById(`qtyModalInput`);
        const priceInput = document.getElementById(`qtyModalPrice`);
        const managed=_qtyModalRow.dataset.priceManaged==='1';
        if(priceMode&&managed)return;
        priceInput.readOnly=managed;

        qtyInput.value   = getDeliveredVal(_qtyModalRow);
        priceInput.value = getCurrentPrice(_qtyModalRow).toFixed(2);

        if (priceMode) {
            // tryb: tylko cena
            title.textContent  = `<?= $translations['edit_price'] ?? 'Zmień cenę' ?>`;
            qtySection.classList.add(`d-none`);
            priceSection.classList.remove(`d-none`);
            checkPriceWarning(priceInput);
        } else {
            // tryb: ilość + cena (obie sekcje widoczne)
            title.textContent  = `<?= $translations['delivered_quantity'] ?>`;
            qtySection.classList.remove(`d-none`);
            priceSection.classList.remove(`d-none`);
            checkPriceWarning(priceInput);
        }

        const m = new bootstrap.Modal(document.getElementById(`qtyModal`));
        m.show();

        document.getElementById(`qtyModal`).addEventListener(`shown.bs.modal`, function h() {
            (priceMode ? priceInput : qtyInput).focus();
            (priceMode ? priceInput : qtyInput).select();
            this.removeEventListener(`shown.bs.modal`, h);
        });

        qtyInput.onkeydown   = e => { if (e.key === `Enter`) applyQtyModal(); };
        priceInput.onkeydown = e => { if (e.key === `Enter`) applyQtyModal(); };
        priceInput.oninput   = () => checkPriceWarning(priceInput);
    }

    function checkPriceWarning(input) {
        if (!_qtyModalRow) return;
        const original = parseFloat(_qtyModalRow.dataset.originalPrice) || 0;
        const current  = parseFloat(input.value) || 0;
        const warn     = document.getElementById(`priceChangeWarning`);
        if (Math.abs(current - original) > 0.001) {
            warn.classList.remove(`d-none`);
        } else {
            warn.classList.add(`d-none`);
        }
    }

    function applyQtyModal() {
        if (!_qtyModalRow) return;

        const qtyInput   = document.getElementById(`qtyModalInput`);
        const priceInput = document.getElementById(`qtyModalPrice`);
        let valid = true;

        // walidacja ilości (tylko w trybie qty)
        if (_qtyModalMode !== `price`) {
            const v = parseInt(qtyInput.value, 10);
            if (isNaN(v) || v < 0) { qtyInput.classList.add(`is-invalid`); valid = false; }
            else {
                qtyInput.classList.remove(`is-invalid`);
                getDeliveredCell(_qtyModalRow).innerText = v;
            }
        }

        // walidacja ceny (zawsze)
        const p = parseFloat(priceInput.value);
        if (isNaN(p) || p < 0) { priceInput.classList.add(`is-invalid`); valid = false; }
        else {
            priceInput.classList.remove(`is-invalid`);
            const original = parseFloat(_qtyModalRow.dataset.originalPrice) || 0;
            _qtyModalRow.dataset.packPrice = p.toFixed(4);

            // oznacz zmienioną cenę kolorem
            const unitPriceEl = _qtyModalRow.querySelector(`.unit_price`);
            if (unitPriceEl) {
                unitPriceEl.textContent = p.toFixed(2);
                if (Math.abs(p - original) > 0.001) {
                    unitPriceEl.classList.add(`price-changed`);
                } else {
                    unitPriceEl.classList.remove(`price-changed`);
                }
            }
        }

        if (!valid) return;

        updateRow(_qtyModalRow);
        bootstrap.Modal.getInstance(document.getElementById(`qtyModal`)).hide();
        _qtyModalRow = null;
    }

    /* ── przelicz wiersz ─────────────────────── */
    function updateRow(row) {
        const delivered  = getDeliveredVal(row);
        const ordered    = parseInt(row.dataset.ordered, 10);
        const packSize   = parseFloat(row.dataset.packSize);
        const packPrice  = parseFloat(row.dataset.packPrice);

        row.querySelector(`.total`).innerText       = (packSize * delivered).toFixed(0);
        row.querySelector(`.total_price`).innerText = (packPrice * delivered).toFixed(2).replace(`.`, `,`);

        // diff badge
        const diff  = delivered - ordered;
        const badge = row.querySelector(`.diff-badge`);
        badge.textContent = diff > 0 ? `+` + diff : (diff === 0 ? `✓` : String(diff));
        badge.className   = `diff-badge fw-semibold small ` +
            (diff > 0 ? `text-info` : diff < 0 ? `text-warning` : `text-success`);

        // kolor lewej krawędzi
        row.classList.remove(`row-ok`, `row-diff`, `row-zero`, `row-extra`);
        if      (delivered === 0)        row.classList.add(`row-zero`);
        else if (delivered === ordered)  row.classList.add(`row-ok`);
        else if (delivered > ordered)    row.classList.add(`row-extra`);
        else                             row.classList.add(`row-diff`);

        recalcGrandTotal();
    }

    /* ── grand total ─────────────────────────── */
    function recalcGrandTotal() {
        let total = 0;
        document.querySelectorAll(`#delivery-table tbody tr`).forEach(row => {
            total += getDeliveredVal(row) * (parseFloat(row.dataset.packPrice) || 0);
        });
        document.getElementById(`grand-total`).textContent =
            total.toFixed(2).replace(`.`, `,`).replace(/\B(?=(\d{3})+(?!\d))/g, ` `);
    }

    // Preview only: keep every row in the DOM. Totals and saveOrder always use ALL rows.
    function applyPalletPreview() {
        const select=document.getElementById('pallet-preview');
        if (!select) return;
        const rows=Array.from(document.querySelectorAll('#delivery-table tbody tr'));
        let visible=0;
        rows.forEach(row=>{
            const id=row.dataset.palletId || '';
            row.hidden=select.value!=='' && (select.value==='_unassigned' ? id!=='' : id!==select.value);
            if (!row.hidden) visible++;
        });
        document.getElementById('pallet-preview-count').textContent=`${visible}/${rows.length}`;
    }

    /* ── init ────────────────────────────────── */
    document.addEventListener(`DOMContentLoaded`, () => {
        applyPalletPreview();
        document.querySelectorAll(`#delivery-table tbody tr`).forEach(row => updateRow(row));
    });

    /* ── save ────────────────────────────────── */
    const deliveryText = <?= json_encode([
        'notInOrder' => $translations['delivery_mapping_not_in_order'],
        'missing' => $translations['delivery_mapping_missing'],
        'other' => $translations['delivery_mapping_other'],
        'supplier' => $translations['delivery_mapping_supplier'],
        'wrong' => $translations['delivery_mapping_wrong'],
        'material' => $translations['manual_open_delivery_material'],
        'problem' => $translations['delivery_mapping_problem'],
        'receiving' => $translations['delivery_receiving'],
        'receivingText' => $translations['delivery_receiving_text'],
        'changed' => $translations['delivery_changed'],
        'excluded' => $translations['delivery_excluded'],
    ], JSON_HEX_TAG) ?>;

    function mappingReason(issue) {
        const labels = {
            ORDER_ITEM_NOT_FOUND: deliveryText.notInOrder,
            MAPPING_NOT_FOUND: deliveryText.missing,
            MAPPING_POINTS_TO_ANOTHER_MATERIAL: deliveryText.other,
            SUPPLIER_NOT_INTEGRATED: deliveryText.supplier
        };
        return labels[issue.reason] || deliveryText.wrong;
    }

    function showCatalogMappingMismatch(issues, saveButton) {
        _deliverySaveButton = saveButton;
        const target = document.getElementById(`catalogMappingMismatchItems`);
        target.innerHTML = `<table class="table table-sm align-middle mb-0"><thead><tr><th>${deliveryText.material}</th><th>SKU</th><th>${deliveryText.problem}</th></tr></thead><tbody>${issues.map(issue => `<tr><td>${String(issue.material_name || `#${issue.material_id}`).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]))}</td><td>${String(issue.supplier_sku || `—`).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]))}</td><td>${mappingReason(issue)}</td></tr>`).join(``)}</tbody></table>`;
        new bootstrap.Modal(document.getElementById(`catalogMappingMismatchModal`)).show();
    }

    document.getElementById(`confirmExcludeUnmappedProducts`).addEventListener(`click`, () => {
        const modalElement = document.getElementById(`catalogMappingMismatchModal`);
        bootstrap.Modal.getInstance(modalElement)?.hide();
        if (_deliverySaveButton) saveOrder(_deliverySaveButton, true);
    });

    async function saveOrder(btn, confirmExcludeUnmappedProducts = false) {
        try {
            btn.disabled = true;
            const origText = btn.textContent.trim();
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>` + origText;

            const deliveredOn = document.getElementById(`delivered_on`).value;
            if (!deliveredOn) {
                alert(`<?= $translations['delivery_date'] ?>`);
                btn.disabled = false;
                btn.textContent = origText;
                return;
            }

            const materials = [];
            document.querySelectorAll(`#delivery-table tbody tr`).forEach(row => {
                const ds           = row.dataset;
                const deliveredQty = getDeliveredVal(row);
                const orderedQty   = parseInt(ds.ordered, 10);
                materials.push({
                    line_key               : ds.lineKey === '' ? null : ds.lineKey,
                    supplier_sku           : ds.sku,
                    id_material            : ds.idMaterial,
                    material_name          : ds.name,
                    ordered_pack_qty       : orderedQty,
                    delivered_pack_qty     : deliveredQty,
                    pack_diff_qty          : deliveredQty - orderedQty,
                    pack_size_in_base_unit : parseFloat(ds.packSize),
                    pack_price             : parseFloat(ds.packPrice),   // ← aktualna cena (może być zmieniona)
                    id_unit                : ds.idUnit
                });
            });

            const id_order = document.getElementById(`id_order`).value;
            Swal.fire({
                title: deliveryText.receiving,
                html: deliveryText.receivingText,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });
            const result = await api(`/ajax/material-orders/${id_order}/delivery`, {
                method: `POST`,
                data: { id_order, shipment_revision: parseInt(document.getElementById('shipment_revision').value,10), delivered_on: deliveredOn, materials, confirm_exclude_unmapped_products: confirmExcludeUnmappedProducts }
            });
            Swal.close();

            // Przywróć przycisk przed Swalem
            btn.disabled = false;
            btn.textContent = origText;

            if (!result.success) {
                const issues = result.errors?.unmapped_products;
                if (!confirmExcludeUnmappedProducts && Array.isArray(issues) && issues.length) {
                    showCatalogMappingMismatch(issues, btn);
                    return;
                }
                // Całkowity błąd — request nie przeszedł
                Swal.fire({
                    icon: `error`,
                    title: `<?= $translations['error'] ?? 'Błąd' ?>`,
                    text: result.description === 'DELIVERY_SHIPMENT_UPDATED' ? deliveryText.changed : result.description || `<?= $translations['something_went_wrong'] ?>`,
                    confirmButtonText: `OK`
                });
                return;
            }

            const deliveryOk  = result.data?.success_insert_delivery   === true;
            const costsOk     = result.data?.success_recalculate_costs  === true;
            const excludedCount = Array.isArray(result.data?.excluded_unmapped_products)
                ? result.data.excluded_unmapped_products.length
                : 0;
            const excludedNotice = excludedCount
                ? `<br><span class="text-warning">${deliveryText.excluded.replace('{count}', excludedCount)}</span>`
                : ``;

            if (deliveryOk && costsOk) {
                // ✅ Wszystko OK
                await Swal.fire({
                    icon: `success`,
                    title: `<?= $translations['delivery_saved'] ?? 'Dostawa zapisana' ?>`,
                    html: `<span class="text-success">✔ <?= $translations['delivery_insert_success'] ?? 'Dostawa została zarejestrowana.' ?></span><br>
                           <span class="text-success">✔ <?= $translations['costs_recalculated_success'] ?? 'Koszty zostały przeliczone.' ?></span>${excludedNotice}`,
                    confirmButtonText: `OK`
                });
                window.location.href = `<?= ROOT ?>/material-orders/pending`;

            } else if (deliveryOk && !costsOk) {
                // ⚠ Dostawa OK, ale przeliczenie kosztów nie wyszło
                await Swal.fire({
                    icon: `warning`,
                    title: `<?= $translations['delivery_saved_partial'] ?? 'Dostawa zapisana (częściowo)' ?>`,
                    html: `<span class="text-success">✔ <?= $translations['delivery_insert_success'] ?? 'Dostawa została zarejestrowana.' ?></span><br>
                           <span class="text-danger">✘ <?= $translations['costs_recalculated_error'] ?? 'Nie udało się przeliczyć kosztów. Skontaktuj się z administratorem.' ?></span>`,
                    confirmButtonText: `OK`
                });
                window.location.href = `<?= ROOT ?>/material-orders/pending`;

            } else if (!deliveryOk && costsOk) {
                // ❌ Dostawa nie weszła, ale koszty przeliczone (edge case)
                Swal.fire({
                    icon: `error`,
                    title: `<?= $translations['error'] ?? 'Błąd' ?>`,
                    html: `<span class="text-danger">✘ <?= $translations['delivery_insert_error'] ?? 'Nie udało się zarejestrować dostawy.' ?></span><br>
                           <span class="text-success">✔ <?= $translations['costs_recalculated_success'] ?? 'Koszty zostały przeliczone.' ?></span>`,
                    confirmButtonText: `OK`
                });

            } else {
                // ❌ Oba failed
                Swal.fire({
                    icon: `error`,
                    title: `<?= $translations['error'] ?? 'Błąd' ?>`,
                    html: `<span class="text-danger">✘ <?= $translations['delivery_insert_error'] ?? 'Nie udało się zarejestrować dostawy.' ?></span><br>
                           <span class="text-danger">✘ <?= $translations['costs_recalculated_error'] ?? 'Nie udało się przeliczyć kosztów.' ?></span>`,
                    confirmButtonText: `OK`
                });
            }

        } catch (err) {
            console.error(err);
            Swal.close();
            btn.disabled = false;
            showSnack(false, err.message || `<?= $translations['something_went_wrong'] ?>`);
        }
    }
</script>
