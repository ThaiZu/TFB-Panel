<script src="<?= ROOT ?>/assets/js/offer-pdf-language.js?v=1"></script>


<div class="page-heading">
    <h3><?= $translations['personalized_offer'] ?></h3>
</div>
<style>
    .offer-products-table .choices.is-open { z-index: 1050; }
    .offer-products-table .choices.is-flipped .choices__list--dropdown {
        top: 100%;
        bottom: auto;
        margin-top: -1px;
        margin-bottom: 0;
        border-radius: 0 0 .25rem .25rem;
    }
    .offer-products-table .choices.is-flipped.is-open .choices__inner { border-radius: 2.5px 2.5px 0 0; }
</style>
<div class="page-content">
    <div class="section">

        <?php if ($action == "new"): ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4><?= $translations['new_offer'] ?></h4>
                </div>
                <div class="card-body fb-card-body">

                    <?php if (!empty($information)): ?>
                        <?php foreach ($information as $inf): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-info text-center" role="alert"><?= $inf ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <?php foreach ($errors as $error): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-danger text-center" role="alert"><?= $error ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <a href="<?= ROOT ?>/Offer/list"
                                   class="btn btn-secondary"><?= $translations['back'] ?></a>
                            </div>
                        </div>
                    <?php else: ?>

                        <form method="POST" class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label"><?= $translations['offer_name'] ?></label>
                                    <input type="text" class="form-control" id="name" name="name"
                                           value="<?= old_value('name') ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="description"
                                           class="form-label"><?= $translations['description'] ?></label>
                                    <textarea class="form-control" id="description" name="description"
                                              rows="3"><?= old_value('description') ?></textarea>
                                </div>

                                <?php if(isset($client)): ?>
                                    <div class="mb-3">
                                        <label for="id_client" class="form-label"><?= $translations['client'] ?></label>
                                        <input type="text" class="form-control" value="<?= $client->getAbsoluteName() ?>"
                                               disabled>
                                        <input type="hidden" name="id_client" value="<?= $client->getId() ?>">
                                    </div>
                                <?php else: ?>

                                    <div class="mb-3">

                                        <label class="form-label d-block"><?= $translations['client'] ?? "client" ?></label>

                                        <!-- Switch B2B / B2C -->
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="clientTypeSwitch">
                                            <label class="form-check-label" for="clientTypeSwitch">
                                                <?= $translations['b2b_client'] ?? 'b2b_client' ?>
                                            </label>
                                        </div>

                                        <!-- Select B2B -->
                                        <div id="b2bSelectWrapper" class="mb-2" style="display:none;">
                                            <label for="client_b2b" class="form-label"><?= $translations['select_b2b_client'] ?? 'select_b2b_client' ?></label>
                                            <select id="client_b2b" class="form-select choices">
                                                <option value="" disabled selected hidden><?= $translations['select'] ?></option>
                                                <?php foreach ($b2b_clients as $c): ?>
                                                    <option value="<?= $c->getId() ?>"
                                                        <?= old_value('id_client') == $c->getId() ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($c->getAbsoluteName()) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <!-- Select B2C -->
                                        <div id="b2cSelectWrapper" class="mb-2">
                                            <label for="client_b2c" class="form-label"><?= $translations['select_b2c_client'] ?? 'select_b2c_client' ?></label>
                                            <select id="client_b2c" class="form-select choices">
                                                <option value="" disabled selected hidden><?= $translations['select'] ?></option>
                                                <?php foreach ($b2c_clients as $c): ?>
                                                    <option value="<?= $c->getId() ?>"
                                                        <?= old_value('id_client') == $c->getId() ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($c->getAbsoluteName()) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <!-- Wspólne pole przesyłane w formularzu -->
                                        <input type="hidden" name="id_client" id="id_client_hidden"
                                               value="<?= old_value('id_client') ?>">

                                    </div>

                                <?php endif; ?>



                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="in_store_pickup"
                                           name="in_store_pickup" value="1"
                                        <?= old_checkbox('in_store_pickup', 1) ?>>
                                    <label class="form-check-label"
                                           for="in_store_pickup"><?= $translations['in_store_pickup'] ?></label>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="delivery_street"
                                               class="form-label"><?= $translations['delivery_street'] ?></label>
                                        <input type="text" class="form-control" id="delivery_street"
                                               name="delivery_street"
                                               value="<?= old_value('delivery_street') ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="delivery_zip"
                                               class="form-label"><?= $translations['delivery_zip'] ?></label>
                                        <input type="text" class="form-control" id="delivery_zip" name="delivery_zip"
                                               value="<?= old_value('delivery_zip') ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="delivery_city"
                                               class="form-label"><?= $translations['delivery_city'] ?></label>
                                        <input type="text" class="form-control" id="delivery_city" name="delivery_city"
                                               value="<?= old_value('delivery_city') ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="delivery_cost" class="form-label">
                                        <?= $translations['delivery_cost'] ?> [<?= APP_CURRENCY_SYMBOL ?>]
                                    </label>
                                    <input type="number" class="form-control" id="delivery_cost" name="delivery_cost"
                                           step="0.01" value="<?= old_value('delivery_cost') ?>">
                                </div>
                            </div>

                            <div class="col-md-1"></div>

                            <div class="col-md-5">

                                <div class="mb-3">
                                    <label for="conditions"
                                           class="form-label"><?= $translations['conditions'] ?></label>
                                    <textarea class="form-control" id="conditions" name="conditions"
                                              rows="3"><?= old_value('conditions') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="event_day" class="form-label"><?= $translations['event_day'] ?></label>
                                    <input type="datetime-local" class="form-control" id="event_day" name="event_day"
                                           value="<?= old_value('event_day') ?>">
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="active" name="active" value="1"
                                        <?= old_checkbox('active', 1, true) /* domyślnie zaznaczone */ ?>>
                                    <label class="form-check-label" for="active"><?= $translations['active'] ?></label>
                                </div>
                            </div>

                            <hr class="my-4 w-100">

                            <div id="productSection" class="col-12 mb-3">
                                <div class="row">
                                    <div class="col-6">
                                        <h5><?= $translations['offer_products'] ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <div id="offerSummary" class="text-end text-xl">
                                            <strong><?= $translations['offer_value'] ?>: </strong>
                                            <span id="totalPriceSummary">0.00 <?= APP_CURRENCY_SYMBOL ?></span><br>
                                            <span class="text-muted"
                                                  id="totalMargeSummary">(<?= $translations['marge'] ?>: 0.00 <?= APP_CURRENCY_SYMBOL ?>)</span>
                                        </div>
                                    </div>
                                </div>
                                <table class="table text-sm mt-5 offer-products-table">
                                    <thead class="text-sm">
                                    <tr>
                                        <th style="width:35%"><?= $translations['product'] ?></th>
                                        <th style="width:8%"><?= $translations['quantity'] ?></th>
                                        <th style="width:9%"><?= $translations['unit_price_short'] ?><br><span
                                                    class="text-muted text-sm">(<?= $translations['marge'] ?>)</span>
                                        </th>
                                        <th style="width:9%"><?= $translations['discount_type'] ?></th>
                                        <th style="width:9%"><?= $translations['discount_value'] ?></th>
                                        <th style="width:10%"><?= $translations['calculated_discount_pieces'] ?></th>
                                        <th style="width:10%"><?= $translations['calculated_discount_total'] ?></th>
                                        <th style="width:10%"><?= $translations['total'] ?> [<?= APP_CURRENCY_SYMBOL ?>]<br><span
                                                    class="text-muted text-sm">(<?= $translations['marge'] ?>)</span>
                                        </th>
                                        <th style="width:5%"></th>
                                    </tr>
                                    </thead>
                                    <tbody id="products_table">
                                    <?php if (!empty($_POST['products'])): ?>
                                        <?php foreach ($_POST['products'] as $product): ?>
                                            <tr>
                                                <td>
                                                    <?= $product['product_name'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][product_name]"
                                                           value="<?= $product['product_name'] ?>">
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][id_product]"
                                                           value="<?= $product['id_product'] ?>">
                                                </td>
                                                <td>
                                                    <?= $product['quantity'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][quantity]"
                                                           value="<?= $product['quantity'] ?>">
                                                </td>
                                                <td>
                                                    <?= $product['unit_price'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][unit_price]"
                                                           value="<?= $product['unit_price'] ?>">
                                                </td>
                                                <td>
                                                    <?= $product['id_discount_type'] == 1 ? $translations['percentage'] : APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][id_discount_type]"
                                                           value="<?= $product['id_discount_type'] ?>">
                                                </td>
                                                <td>
                                                    <?= $product['discount_value'] ?> <?= $product['id_discount_type'] == 1 ? "%" : APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][discount_value]"
                                                           value="<?= $product['discount_value'] ?>">
                                                </td>
                                                <td>
                                                    <?php if($product['id_discount_type'] == 1): ?>
                                                        <?= number_format(($product['unit_price']*$product['discount_value'])/100, 2, '.') ?>
                                                    <?php else: ?>
                                                        <?= $product['discount_amount'] . APP_CURRENCY_SYMBOL ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= $product['discount_amount'] . APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][discount_amount]"
                                                           value="<?= $product['discount_amount'] ?>">
                                                </td>
                                                <td>
                                                    <?= $product['final_total_price'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $product['id_product'] ?>][final_total_price]"
                                                           value="<?= $product['final_total_price'] ?>">
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger" type="button">×
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                    <tbody>
                                    <tr>
                                        <td>
                                            <select id="productSelect" class="form-select choices">
                                                <option value="" disabled selected hidden>
                                                    <?= $translations['select_product'] ?>
                                                </option>
                                                <?php foreach ($products as $p): ?>
                                                    <option
                                                            value="<?= $p->getId() ?>"
                                                            data-price="<?= number_format($p->getPortionPrice(), 2, '.', '') ?>"
                                                    ><?= htmlspecialchars($p->getName()) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input id="quantityInput" type="number" class="form-control" min="1"
                                                   value="1">
                                        </td>
                                        <td class="price-cell">—</td>
                                        <td>
                                            <select id="discountType" class="form-select">
                                                <option value="1"
                                                        data-sign="%"><?= $translations['percentage'] ?></option>
                                                <option value="2"
                                                        data-sign="<?= APP_CURRENCY_SYMBOL ?>"><?= APP_CURRENCY_SYMBOL ?></option>
                                            </select>
                                        </td>
                                        <td>
                                            <input id="discountInput" type="number" class="form-control" step="0.01"
                                                   placeholder="0.00">
                                        </td>
                                        <td class="calculated-discount-cell">—</td>
                                        <td class="calculated-total-discount-cell">—</td>
                                        <td class="final-price-cell">—</td>
                                        <td>
                                            <button id="addProductBtn" type="button"
                                                    class="btn btn-success btn-sm float-end">
                                                <i class="icon dripicons-plus"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="col-6">
                                <button type="submit"
                                        class="btn btn-primary"><?= $translations['create_offer'] ?></button>
                            </div>
                            <div class="col-6 text-end">
                                <a href="<?= ROOT ?>/Offer/list"
                                   class="btn btn-secondary"><?= $translations['back'] ?></a>
                            </div>
                        </form>

                    <?php endif; ?>
                </div>
            </div>

            <script>
                // mapa cen z PHP
                const productPrices = <?= json_encode(array_reduce(
                    $products,
                    fn($a, $p) => $a + [$p->getId() => number_format($p->getPortionPrice(), 2, '.', '')],
                    []
                )) ?>;
                const productCosts = {}; // Costs/margins are supplied by the central API.

                // Dodajemy stałą z symbolem waluty
                const currencySymbol = '<?= APP_CURRENCY_SYMBOL ?>';
                const offerMarginText = value => value == null ? '—' : Number(value).toFixed(2);


                document.addEventListener('DOMContentLoaded', () => {

                    // Po załadowaniu DOM, zaraz na początku
                    const inStorePickupCheckbox = document.getElementById('in_store_pickup');
                    const deliveryFieldIds = [
                        'delivery_street',
                        'delivery_zip',
                        'delivery_city',
                        'delivery_cost'
                    ];

                    function toggleDeliveryInputs() {
                        const disabled = inStorePickupCheckbox.checked;
                        deliveryFieldIds.forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.disabled = disabled;
                        });
                    }

                    const select = document.getElementById('productSelect');
                    if (select.choices) {
                        select.choices.destroy();
                    }
                    select.choices = new Choices(select, {
                        searchResultLimit: 30 // nowy limit
                    });

                    inStorePickupCheckbox.addEventListener('change', toggleDeliveryInputs);
                    toggleDeliveryInputs();

                    const productSelect = document.getElementById('productSelect');
                    const quantityInput = document.getElementById('quantityInput');
                    const priceCell = document.querySelector('.price-cell');
                    const discountType = document.getElementById('discountType');
                    const discountInput = document.getElementById('discountInput');
                    const calcDiscountCell = document.querySelector('.calculated-discount-cell');
                    const calcTotalDiscountCell = document.querySelector('.calculated-total-discount-cell');
                    const finalPriceCell = document.querySelector('.final-price-cell');
                    const addBtn = document.getElementById('addProductBtn');
                    const tbody = document.getElementById('products_table');


                    const economicsCache = new Map();
                    let economicsGeneration = 0;
                    async function refreshOfferEconomics() {
                        const generation = ++economicsGeneration;
                        const quote = (id, gross) => {
                            if (!id || !Number.isFinite(gross) || gross < 0) return Promise.resolve({});
                            const key = id + ':' + gross.toFixed(8);
                            if (!economicsCache.has(key)) economicsCache.set(key,
                                getJSON('Offer', 'economics/' + encodeURIComponent(id) + '?sale_price_gross=' + encodeURIComponent(gross.toFixed(8)), {}, 'GET')
                                    .then(result => { if (!result || !Object.prototype.hasOwnProperty.call(result, 'margin_status')) economicsCache.delete(key); return result || {}; })
                                    .catch(() => { economicsCache.delete(key); return {}; }));
                            return economicsCache.get(key);
                        };
                        const paint = (cell, value) => {
                            if (!cell) return;
                            let span = cell.querySelector('span.text-muted');
                            if (!span) { span=document.createElement('span');span.className='text-muted text-sm';cell.appendChild(document.createElement('br'));cell.appendChild(span); }
                            span.textContent='(NET: ' + offerMarginText(value) + ')';
                        };
                        const pending=[];
                        tbody.querySelectorAll('tr').forEach(row => {
                            const id=row.querySelector('input[name$="[id_product]"]')?.value;
                            const qty=Number(row.querySelector('input[name$="[quantity]"]')?.value || 0);
                            const unit=Number(row.querySelector('input[name$="[unit_price]"]')?.value || 0);
                            const final=Number(row.querySelector('input[name$="[final_total_price]"]')?.value || 0);
                            paint(row.cells[2],null);paint(row.cells[7],null);
                            pending.push(Promise.all([quote(id,unit),qty>0?quote(id,final/qty):Promise.resolve({})]).then(([regular,discounted])=>{
                                if(generation!==economicsGeneration || !row.isConnected)return null;
                                paint(row.cells[2],regular.margin_value);
                                const value=discounted.margin_value == null ? null : Number(discounted.margin_value)*qty;
                                paint(row.cells[7],value);return value;
                            }));
                        });
                        const currentId=productSelect.value;
                        const currentQty=Number(quantityInput.value)||0;
                        const regularGross=parseFloat(priceCell.innerText)||0;
                        const finalGross=parseFloat(finalPriceCell.innerText)||0;
                        paint(priceCell,null);paint(finalPriceCell,null);
                        Promise.all([quote(currentId,regularGross),currentQty>0?quote(currentId,finalGross/currentQty):Promise.resolve({})]).then(([regular,discounted])=>{
                            if(generation!==economicsGeneration)return;
                            paint(priceCell,regular.margin_value);
                            paint(finalPriceCell,discounted.margin_value==null?null:Number(discounted.margin_value)*currentQty);
                        });
                        document.getElementById('totalMargeSummary').textContent='(NET: —)';
                        const values=await Promise.all(pending);
                        if(generation!==economicsGeneration)return;
                        const total=values.some(v=>v===null)?null:values.reduce((a,b)=>a+b,0);
                        document.getElementById('totalMargeSummary').textContent='(NET: '+offerMarginText(total)+' '+currencySymbol+')';
                    }

                    // oblicza kwotę zniżki na jednostkę
                    function updateCalculated(unitPrice) {
                        const val = parseFloat(discountInput.value) || 0;
                        let discountAmt = discountType.value === '1'
                            ? unitPrice * val / 100
                            : val;
                        discountAmt = parseFloat(discountAmt.toFixed(2));
                        // zawsze używamy symbolu waluty, niezależnie od typu zniżki
                        calcDiscountCell.innerText = discountAmt.toFixed(2) + currencySymbol;
                        calcTotalDiscountCell.innerText = (discountAmt * (parseInt(quantityInput.value, 10) || 0)).toFixed(2) + currencySymbol;
                        return discountAmt;
                    }

                    // oblicza i wyświetla cenę finalną za wszystkie sztuki
                    function updateFinal(unitPrice, discountAmt, unitCost) {
                        const qty = parseInt(quantityInput.value, 10) || 0;
                        let final = parseFloat(((unitPrice - discountAmt) * qty).toFixed(2));
                        const finalMarge = null;
                        finalPriceCell.innerHTML = `${final.toFixed(2)}<br><span class="text-muted text-sm">(${offerMarginText(finalMarge)})</span>`;
                        return final;
                    }

                    function refreshAll() {
                        queueMicrotask(refreshOfferEconomics);
                        const unitPrice = parseFloat(productPrices[productSelect.value] || 0);
                        const unitCost = parseFloat(productCosts[productSelect.value] || 0);
                        const marge = null;
                        priceCell.innerHTML = `${unitPrice.toFixed(2)}<br><span class="text-muted text-sm">(${offerMarginText(marge)})</span>`;

                        // najpierw obliczamy zniżkę
                        const discountAmt = updateCalculated(unitPrice);

                        // potem sprawdzamy, czy finalna cena byłaby ujemna
                        const qty = parseInt(quantityInput.value, 10) || 0;
                        const potentialFinal = parseFloat(((unitPrice - discountAmt) * qty).toFixed(2));

                        //dodajemy total marge i total price w totalPriceSummary i totalMargeSummary

                        let totalPrice = 0;
                        tbody.querySelectorAll('tr').forEach(row => {
                            const finalPriceCell = row.cells[7];
                            if (finalPriceCell) {
                                const priceText = finalPriceCell.innerText.split('\n')[0]; // bierzemy tylko cenę, ignorujemy marżę
                                totalPrice += parseFloat(priceText) || 0;

                            }
                        });

                        document.getElementById('totalPriceSummary').innerText = totalPrice.toFixed(2) + ' ' + currencySymbol;
                        document.getElementById('totalMargeSummary').innerText = '(NET: —)';


                        if (potentialFinal < 0) {
                            alert('<?=$translations['discount_cant_be_higher']?>');
                            // zerujemy wartość zniżki
                            discountInput.value = '';
                            // wymuszamy odświeżenie: zniżka = 0
                            const zeroDiscount = updateCalculated(unitPrice);
                            updateFinal(unitPrice, zeroDiscount, unitCost);
                            return;
                        }

                        // w normalnym przypadku po prostu wyświetlamy cenę końcową
                        updateFinal(unitPrice, discountAmt, unitCost);
                    }

                    productSelect.addEventListener('change', refreshAll);
                    quantityInput.addEventListener('input', refreshAll);
                    discountType.addEventListener('change', refreshAll);
                    discountInput.addEventListener('input', refreshAll);

                    // inicjalne przeliczenie
                    refreshAll();

                    tbody.addEventListener('click', (e) => {
                        if (e.target.matches('button.btn-danger')) {
                            e.target.closest('tr').remove();
                            refreshAll();
                        }
                    });

                    addBtn.addEventListener('click', () => {
                        // Pobieramy wybrane ID produktu
                        const prodId = productSelect.value;

                        // 1) Zabezpieczenie przed dodaniem tego samego produktu dwukrotnie
                        if (tbody.querySelector(`input[name="products[${prodId}][id_product]"]`)) {
                            alert('<?=$translations['product_already_added']?>');
                            return;
                        }

                        // 2) Zabezpieczenie przed ujemną wartością zniżki
                        if (parseFloat(discountInput.value) < 0) {
                            alert('<?=$translations['discount_cant_be_negative']?>');
                            discountInput.value = '';
                            refreshAll();
                            return;
                        }

                        const prodName = productSelect.selectedOptions[0].text;
                        const qty = parseInt(quantityInput.value, 10) || 0;
                        const unitPrice = parseFloat(priceCell.innerText) || 0;
                        const unitCost = parseFloat(productCosts[prodId] || 0);
                        const discountAmt = updateCalculated(unitPrice);
                        const discountAmtTotal = parseFloat((discountAmt * qty).toFixed(2));
                        const finalPrice = updateFinal(unitPrice, discountAmt, unitCost);
                        const dtypeText = discountType.selectedOptions[0].text;
                        const dtype = discountType.value;
                        const dval = parseFloat(discountInput.value) || 0;

                        const row = tbody.insertRow();
                        row.insertCell(0).innerHTML = `
        ${prodName}
        <input type="hidden" name="products[${prodId}][product_name]" value="${prodName}">
        <input type="hidden" name="products[${prodId}][id_product]" value="${prodId}">
      `;
                        row.insertCell(1).innerHTML = `
        ${qty}
        <input type="hidden" name="products[${prodId}][quantity]" value="${qty}">
      `;
                        row.insertCell(2).innerHTML = `
        ${unitPrice.toFixed(2)}
        <input type="hidden" name="products[${prodId}][unit_price]" value="${unitPrice.toFixed(2)}"><br>
        <span class="text-muted text-sm">(—)</span>
      `;
                        row.insertCell(3).innerHTML = `
        <input type="hidden" name="products[${prodId}][id_discount_type]" value="${dtype}">
        ${dtypeText}
      `;
                        row.insertCell(4).innerHTML = `
        <input type="hidden" name="products[${prodId}][discount_value]" value="${dval.toFixed(2)}">
        ${dval.toFixed(2)}${discountType.selectedOptions[0].dataset.sign}
      `;
                        row.insertCell(5).innerHTML = `
        ${discountAmt.toFixed(2)}${currencySymbol}
      `;
                        row.insertCell(6).innerHTML = `
        <input type="hidden" name="products[${prodId}][discount_amount]" value="${discountAmtTotal.toFixed(2)}">
        ${discountAmtTotal.toFixed(2)}${currencySymbol}
      `;
                        row.insertCell(7).innerHTML = `
        <input type="hidden" name="products[${prodId}][final_total_price]" value="${finalPrice.toFixed(2)}">
${finalPrice.toFixed(2)}<br><span class="text-muted text-sm">(—)</span>`;

                        row.insertCell(8).innerHTML = `
        <button class="btn btn-danger btn-sm float-end" type="button">×</button>
      `;

                        tbody.addEventListener('click', (e) => {
                            if (e.target.matches('button.btn-danger')) {
                                e.target.closest('tr').remove();
                                refreshAll();
                            }
                        });

                        // reset
                        productSelect.selectedIndex = 0;
                        quantityInput.value = 1;
                        discountType.selectedIndex = 0;
                        discountInput.value = '';
                        refreshAll();
                    });
                });

                document.addEventListener('DOMContentLoaded', () => {

                    const switchEl   = document.getElementById('clientTypeSwitch');
                    const b2bWrap    = document.getElementById('b2bSelectWrapper');
                    const b2cWrap    = document.getElementById('b2cSelectWrapper');
                    const selectB2B  = document.getElementById('client_b2b');
                    const selectB2C  = document.getElementById('client_b2c');
                    const hiddenId   = document.getElementById('id_client_hidden');

                    function updateHidden() {
                        if (switchEl.checked) {
                            hiddenId.value = selectB2B.value || '';
                        } else {
                            hiddenId.value = selectB2C.value || '';
                        }
                    }

                    // przełączanie widoczności selectów
                    switchEl.addEventListener('change', () => {
                        if (switchEl.checked) {
                            b2bWrap.style.display = 'block';
                            b2cWrap.style.display = 'none';
                            updateHidden();
                        } else {
                            b2bWrap.style.display = 'none';
                            b2cWrap.style.display = 'block';
                            updateHidden();
                        }
                    });

                    // zmiana wartości w selectach ustawia hidden
                    selectB2B.addEventListener('change', updateHidden);
                    selectB2C.addEventListener('change', updateHidden);

                    // inicjalizacja widoku + hidden
                    switchEl.dispatchEvent(new Event('change'));
                });
            </script>

        <?php elseif ($action == "edit"): ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?= $translations['edit_offer'] ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body fb-card-body ">

                        <?php if (!empty($errors)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-danger text-center" role="alert">
                                        <?= implode("<br>", $errors) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($messages)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-success text-center" role="alert">
                                        <?= implode("<br>", $messages) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($warnings)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-warning text-center" role="alert">
                                        <?= implode("<br>", $warnings) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="row">
                            <input type="hidden" name="id_offer" value="<?= $row->getId() ?>">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label"><?= $translations['offer_name'] ?></label>
                                    <input type="text" class="form-control" id="name" name="name"
                                           value="<?= old_value('name', $row->getName()) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="description"
                                           class="form-label"><?= $translations['description'] ?></label>
                                    <textarea class="form-control" id="description" name="description"
                                              rows="3"><?= old_value('description', $row->getDescription()) ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="id_client" class="form-label"><?= $translations['client'] ?></label>
                                    <input type="text" class="form-control"
                                           value="<?= htmlspecialchars($row->getClient()->getAbsoluteName()) ?>"
                                           disabled>
                                    <input type="hidden" name="id_client" value="<?= $row->getClient()->getId() ?>">
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox"
                                           id="in_store_pickup" name="in_store_pickup" value="1"
                                        <?= old_checkbox('in_store_pickup', '1', $row->getInStorePickup()) ?>>
                                    <label class="form-check-label"
                                           for="in_store_pickup"><?= $translations['in_store_pickup'] ?></label>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="delivery_street"
                                               class="form-label"><?= $translations['delivery_street'] ?></label>
                                        <input type="text" class="form-control" id="delivery_street"
                                               name="delivery_street"
                                               value="<?= old_value('delivery_street', $row->getDeliveryStreet()) ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="delivery_zip"
                                               class="form-label"><?= $translations['delivery_zip'] ?></label>
                                        <input type="text" class="form-control" id="delivery_zip" name="delivery_zip"
                                               value="<?= old_value('delivery_zip', $row->getDeliveryZip()) ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="delivery_city"
                                               class="form-label"><?= $translations['delivery_city'] ?></label>
                                        <input type="text" class="form-control" id="delivery_city" name="delivery_city"
                                               value="<?= old_value('delivery_city', $row->getDeliveryCity()) ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="delivery_cost" class="form-label">
                                        <?= $translations['delivery_cost'] ?> [<?= APP_CURRENCY_SYMBOL ?>]
                                    </label>
                                    <input type="number" class="form-control" id="delivery_cost" name="delivery_cost"
                                           step="0.01"
                                           value="<?= old_value('delivery_cost', $row->getDeliveryCost()) ?>">
                                </div>
                            </div>

                            <div class="col-md-1"></div>

                            <div class="col-md-5">
                                <div class="mb-3">
                                    <label for="conditions"
                                           class="form-label"><?= $translations['conditions'] ?></label>
                                    <textarea class="form-control" id="conditions" name="conditions"
                                              rows="3"><?= old_value('conditions', $row->getConditions()) ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="event_day" class="form-label"><?= $translations['event_day'] ?></label>
                                    <input type="datetime-local" class="form-control" id="event_day" name="event_day"
                                           value="<?= old_value('event_day', $row->getEventDay()) ?>">
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox"
                                           id="active" name="active" value="1"
                                        <?= old_checkbox('active', '1', $row->getActive()) ?>>
                                    <label class="form-check-label" for="active"><?= $translations['active'] ?></label>
                                </div>
                            </div>

                            <hr class="my-4 w-100">

                            <div id="productSection" class="col-12 mb-3">
                                <div class="row">
                                    <div class="col-6">
                                        <h5><?= $translations['offer_products'] ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <div id="offerSummary" class="text-end text-xl">
                                            <strong><?= $translations['offer_value'] ?>: </strong>
                                            <span id="totalPriceSummary">0.00 <?= APP_CURRENCY_SYMBOL ?></span><br>
                                            <span class="text-muted"
                                                  id="totalMargeSummary">(<?= $translations['marge'] ?>: 0.00 <?= APP_CURRENCY_SYMBOL ?>)</span>
                                        </div>
                                    </div>
                                </div>
                                <table class="table text-sm mt-5 offer-products-table">
                                    <thead class="text-sm">
                                    <tr>
                                        <th style="width:35%"><?= $translations['product'] ?></th>
                                        <th style="width:8%"><?= $translations['quantity'] ?></th>
                                        <th style="width:9%"><?= $translations['unit_price_short'] ?><br><span
                                                    class="text-muted text-sm">(<?= $translations['marge'] ?>)</span>
                                        </th>
                                        <th style="width:9%"><?= $translations['discount_type'] ?></th>
                                        <th style="width:9%"><?= $translations['discount_value'] ?></th>
                                        <th style="width:10%"><?= $translations['calculated_discount_pieces'] ?></th>
                                        <th style="width:10%"><?= $translations['calculated_discount_total'] ?></th>
                                        <th style="width:10%"><?= $translations['total'] ?> [<?= APP_CURRENCY_SYMBOL ?>]<br><span
                                                    class="text-muted text-sm">(<?= $translations['marge'] ?>)</span>
                                        </th>
                                        <th style="width:5%"></th>
                                    </tr>
                                    </thead>
                                    <tbody id="products_table">
                                    <?php if (!empty($_POST['products'])): ?>
                                        <?php foreach ($_POST['products'] as $p): ?>
                                            <tr>
                                                <td>
                                                    <?= htmlspecialchars($p['product_name']) ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][product_name]"
                                                           value="<?= htmlspecialchars($p['product_name']) ?>">
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][id_product]"
                                                           value="<?= $p['id_product'] ?>">
                                                </td>
                                                <td>
                                                    <?= number_format($p['quantity'], 0, '.', '') ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][quantity]"
                                                           value="<?= $p['quantity'] ?>">
                                                </td>
                                                <td>
                                                    <?= $p['unit_price'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][unit_price]"
                                                           value="<?= $p['unit_price'] ?>">
                                                </td>
                                                <td>
                                                    <?= $p['id_discount_type'] == 1 ? $translations['percentage'] : $translations['fixed_amount'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][id_discount_type]"
                                                           value="<?= $p['id_discount_type'] ?>">
                                                </td>
                                                <td>
                                                    <?= $p['discount_value'] ?> <?= $p['id_discount_type'] == 1 ? '%' : APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][discount_value]"
                                                           value="<?= $p['discount_value'] ?>">
                                                </td>
                                                <td>
                                                    <?php if($p['id_discount_type'] == 1): ?>
                                                        <?= number_format(($p['unit_price']*$p['discount_value'])/100, 2, '.') ?>
                                                    <?php else: ?>
                                                        <?= $p['discount_amount'] . APP_CURRENCY_SYMBOL ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= $p['discount_amount'] . APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][discount_amount]"
                                                           value="<?= $p['discount_amount'] ?>">
                                                </td>
                                                <td>
                                                    <?= $p['final_total_price'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $p['id_product'] ?>][final_total_price]"
                                                           value="<?= $p['final_total_price'] ?>">
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger" type="button">×
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?php foreach ($row->getProducts() as $prod): ?>
                                            <tr>
                                                <td>
                                                    <?= htmlspecialchars($prod->getProductName()) ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][product_name]"
                                                           value="<?= htmlspecialchars($prod->getProductName()) ?>">
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][id_product]"
                                                           value="<?= $prod->getIdProduct() ?>">
                                                </td>
                                                <td>
                                                    <?= number_format($prod->getQuantity(), 0, '.', '') ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][quantity]"
                                                           value="<?= $prod->getQuantity() ?>">
                                                </td>
                                                <td>
                                                    <?= number_format($prod->getUnitPrice(), 2, '.', '') ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][unit_price]"
                                                           value="<?= number_format($prod->getUnitPrice(), 2, '.', '') ?>">
                                                </td>
                                                <td>
                                                    <?= $prod->getIdDiscountType() == 1 ? $translations['percentage'] : $translations['fixed_amount'] ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][id_discount_type]"
                                                           value="<?= $prod->getIdDiscountType() ?>">
                                                </td>
                                                <td>
                                                    <?= $prod->getDiscountValue() ?> <?= $prod->getIdDiscountType() == 1 ? '%' : APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][discount_value]"
                                                           value="<?= $prod->getDiscountValue() ?>">
                                                </td>
                                                <td>
                                                    <?= number_format($prod->getDiscountAmount()/$prod->getQuantity(), 2, '.', '') . APP_CURRENCY_SYMBOL ?>
                                                </td>
                                                <td>
                                                    <?= number_format($prod->getDiscountAmount(), 2, '.', '') . APP_CURRENCY_SYMBOL ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][discount_amount]"
                                                           value="<?= number_format($prod->getDiscountAmount(), 2, '.', '') ?>">
                                                </td>
                                                <td>
                                                    <?= number_format($prod->getFinalTotalPrice(), 2, '.', '') ?>
                                                    <input type="hidden"
                                                           name="products[<?= $prod->getIdProduct() ?>][final_total_price]"
                                                           value="<?= number_format($prod->getFinalTotalPrice(), 2, '.', '') ?>">
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger" type="button">×
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                    <tbody>
                                    <tr>
                                        <td>
                                            <select id="productSelect" class="form-select choices">
                                                <option value="" disabled selected
                                                        hidden><?= $translations['select_product'] ?></option>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= $p->getId() ?>"
                                                            data-price="<?= number_format($p->getPortionPrice(), 2, '.', '') ?>">
                                                        <?= htmlspecialchars($p->getName()) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input id="quantityInput" type="number" class="form-control" min="1"
                                                   value="1">
                                        </td>
                                        <td class="price-cell">—</td>
                                        <td>
                                            <select id="discountType" class="form-select">
                                                <option value="1"
                                                        data-sign="%"><?= $translations['percentage'] ?></option>
                                                <option value="2"
                                                        data-sign="<?= APP_CURRENCY_SYMBOL ?>"><?= $translations['fixed_amount'] ?></option>
                                            </select>
                                        </td>
                                        <td>
                                            <input id="discountInput" type="number" class="form-control" step="0.01"
                                                   placeholder="0.00">
                                        </td>
                                        <td class="calculated-discount-cell">—</td>
                                        <td class="calculated-total-discount-cell">—</td>
                                        <td class="final-price-cell">—</td>
                                        <td>
                                            <button id="addProductBtn" type="button"
                                                    class="btn btn-success btn-sm float-end">
                                                <i class="icon dripicons-plus"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="row mt-4">
                                <div class="col-6">
                                    <button type="submit"
                                            class="btn btn-success"><?= $translations['save_changes'] ?></button>
                                </div>
                                <div class="col-6 text-end">
                                    <a href="<?= ROOT ?>/Offer/list"
                                       class="btn btn-secondary"><?= $translations['back'] ?></a>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <script>
                // mapa cen z PHP
                const productPrices = <?= json_encode(array_reduce(
                    $products,
                    fn($a, $p) => $a + [$p->getId() => number_format($p->getPortionPrice(), 2, '.', '')],
                    []
                )) ?>;
                const productCosts = {}; // Costs/margins are supplied by the central API.

                // Dodajemy stałą z symbolem waluty
                const currencySymbol = '<?= APP_CURRENCY_SYMBOL ?>';
                const offerMarginText = value => value == null ? '—' : Number(value).toFixed(2);

                document.addEventListener('DOMContentLoaded', () => {

                    // Po załadowaniu DOM, zaraz na początku
                    const inStorePickupCheckbox = document.getElementById('in_store_pickup');
                    const deliveryFieldIds = [
                        'delivery_street',
                        'delivery_zip',
                        'delivery_city',
                        'delivery_cost'
                    ];

                    function toggleDeliveryInputs() {
                        const disabled = inStorePickupCheckbox.checked;
                        deliveryFieldIds.forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.disabled = disabled;
                        });
                    }

                    const select = document.getElementById('productSelect');
                    if (select.choices) {
                        select.choices.destroy();
                    }
                    select.choices = new Choices(select, {
                        searchResultLimit: 30 // nowy limit
                    });

                    inStorePickupCheckbox.addEventListener('change', toggleDeliveryInputs);
                    toggleDeliveryInputs();

                    const productSelect = document.getElementById('productSelect');
                    const quantityInput = document.getElementById('quantityInput');
                    const priceCell = document.querySelector('.price-cell');
                    const discountType = document.getElementById('discountType');
                    const discountInput = document.getElementById('discountInput');
                    const calcDiscountCell = document.querySelector('.calculated-discount-cell');
                    const calcTotalDiscountCell = document.querySelector('.calculated-total-discount-cell');
                    const finalPriceCell = document.querySelector('.final-price-cell');
                    const addBtn = document.getElementById('addProductBtn');
                    const tbody = document.getElementById('products_table');


                    const economicsCache = new Map();
                    let economicsGeneration = 0;
                    async function refreshOfferEconomics() {
                        const generation = ++economicsGeneration;
                        const quote = (id, gross) => {
                            if (!id || !Number.isFinite(gross) || gross < 0) return Promise.resolve({});
                            const key = id + ':' + gross.toFixed(8);
                            if (!economicsCache.has(key)) economicsCache.set(key,
                                getJSON('Offer', 'economics/' + encodeURIComponent(id) + '?sale_price_gross=' + encodeURIComponent(gross.toFixed(8)), {}, 'GET')
                                    .then(result => { if (!result || !Object.prototype.hasOwnProperty.call(result, 'margin_status')) economicsCache.delete(key); return result || {}; })
                                    .catch(() => { economicsCache.delete(key); return {}; }));
                            return economicsCache.get(key);
                        };
                        const paint = (cell, value) => {
                            if (!cell) return;
                            let span = cell.querySelector('span.text-muted');
                            if (!span) { span=document.createElement('span');span.className='text-muted text-sm';cell.appendChild(document.createElement('br'));cell.appendChild(span); }
                            span.textContent='(NET: ' + offerMarginText(value) + ')';
                        };
                        const pending=[];
                        tbody.querySelectorAll('tr').forEach(row => {
                            const id=row.querySelector('input[name$="[id_product]"]')?.value;
                            const qty=Number(row.querySelector('input[name$="[quantity]"]')?.value || 0);
                            const unit=Number(row.querySelector('input[name$="[unit_price]"]')?.value || 0);
                            const final=Number(row.querySelector('input[name$="[final_total_price]"]')?.value || 0);
                            paint(row.cells[2],null);paint(row.cells[7],null);
                            pending.push(Promise.all([quote(id,unit),qty>0?quote(id,final/qty):Promise.resolve({})]).then(([regular,discounted])=>{
                                if(generation!==economicsGeneration || !row.isConnected)return null;
                                paint(row.cells[2],regular.margin_value);
                                const value=discounted.margin_value == null ? null : Number(discounted.margin_value)*qty;
                                paint(row.cells[7],value);return value;
                            }));
                        });
                        const currentId=productSelect.value;
                        const currentQty=Number(quantityInput.value)||0;
                        const regularGross=parseFloat(priceCell.innerText)||0;
                        const finalGross=parseFloat(finalPriceCell.innerText)||0;
                        paint(priceCell,null);paint(finalPriceCell,null);
                        Promise.all([quote(currentId,regularGross),currentQty>0?quote(currentId,finalGross/currentQty):Promise.resolve({})]).then(([regular,discounted])=>{
                            if(generation!==economicsGeneration)return;
                            paint(priceCell,regular.margin_value);
                            paint(finalPriceCell,discounted.margin_value==null?null:Number(discounted.margin_value)*currentQty);
                        });
                        document.getElementById('totalMargeSummary').textContent='(NET: —)';
                        const values=await Promise.all(pending);
                        if(generation!==economicsGeneration)return;
                        const total=values.some(v=>v===null)?null:values.reduce((a,b)=>a+b,0);
                        document.getElementById('totalMargeSummary').textContent='(NET: '+offerMarginText(total)+' '+currencySymbol+')';
                    }

                    // oblicza kwotę zniżki na jednostkę
                    function updateCalculated(unitPrice) {
                        const val = parseFloat(discountInput.value) || 0;
                        let discountAmt = discountType.value === '1'
                            ? unitPrice * val / 100
                            : val;
                        discountAmt = parseFloat(discountAmt.toFixed(2));
                        // zawsze używamy symbolu waluty, niezależnie od typu zniżki
                        calcDiscountCell.innerText = discountAmt.toFixed(2) + currencySymbol;
                        calcTotalDiscountCell.innerText = (discountAmt * (parseInt(quantityInput.value, 10) || 0)).toFixed(2) + currencySymbol;
                        return discountAmt;
                    }

                    // oblicza i wyświetla cenę finalną za wszystkie sztuki
                    function updateFinal(unitPrice, discountAmt, unitCost) {
                        const qty = parseInt(quantityInput.value, 10) || 0;
                        let final = parseFloat(((unitPrice - discountAmt) * qty).toFixed(2));
                        const finalMarge = null;
                        finalPriceCell.innerHTML = `${final.toFixed(2)}<br><span class="text-muted text-sm">(${offerMarginText(finalMarge)})</span>`;
                        return final;
                    }


                    //dodaj marżę do każdego produktu już istniejącego w tabeli który został dodany na etapie inicjalizacji strony
                    tbody.querySelectorAll('tr').forEach(row => {
                        const unitPrice = parseFloat(row.cells[2].innerText) || 0;
                        const prodId = row.querySelector('input[name^="products"]').name.match(/products\[(\d+)\]/)[1];
                        const unitCost = parseFloat(productCosts[prodId] || 0);
                        const qty = parseInt(row.cells[1].innerText, 10) || 0;
                        const finalPriceCell = row.cells[7];
                        if (finalPriceCell) {
                            const finalPrice = parseFloat(finalPriceCell.innerText.split('\n')[0]) || 0;
                            const finalMarge = null;
                            // aktualizujemy komórkę z ceną końcową, dodając marżę
                            const finalPriceCellContent = finalPriceCell.innerHTML;
                            finalPriceCell.innerHTML = `${finalPriceCellContent}<br><span class="text-muted text-sm">(${offerMarginText(finalMarge)})</span>`;
                        }

                        // aktualizujemy również komórkę z ceną jednostkową, dodając marżę
                        const priceCell = row.cells[2];
                        if (priceCell) {
                            const marge = null;
                            const priceCellContent = priceCell.innerHTML;
                            priceCell.innerHTML = `${priceCellContent}<br><span class="text-muted text-sm">(${offerMarginText(marge)})</span>`;
                        }
                    });

                    function refreshAll() {
                        queueMicrotask(refreshOfferEconomics);
                        const unitPrice = parseFloat(productPrices[productSelect.value] || 0);
                        const unitCost = parseFloat(productCosts[productSelect.value] || 0);
                        const marge = null;
                        priceCell.innerHTML = `${unitPrice.toFixed(2)}<br><span class="text-muted text-sm">(${offerMarginText(marge)})</span>`;

                        // najpierw obliczamy zniżkę
                        const discountAmt = updateCalculated(unitPrice);

                        // potem sprawdzamy, czy finalna cena byłaby ujemna
                        const qty = parseInt(quantityInput.value, 10) || 0;
                        const potentialFinal = parseFloat(((unitPrice - discountAmt) * qty).toFixed(2));

                        let totalPrice = 0;
                        tbody.querySelectorAll('tr').forEach(row => {
                            const finalPriceCell = row.cells[7];
                            if (finalPriceCell) {
                                const priceText = finalPriceCell.innerText.split('\n')[0]; // bierzemy tylko cenę, ignorujemy marżę
                                totalPrice += parseFloat(priceText) || 0;

                            }
                        });

                        document.getElementById('totalPriceSummary').innerText = totalPrice.toFixed(2) + ' ' + currencySymbol;
                        document.getElementById('totalMargeSummary').innerText = '(NET: —)';


                        if (potentialFinal < 0) {
                            alert('<?=$translations['discount_cant_be_higher']?>');
                            // zerujemy wartość zniżki
                            discountInput.value = '';
                            // wymuszamy odświeżenie: zniżka = 0
                            const zeroDiscount = updateCalculated(unitPrice);
                            updateFinal(unitPrice, zeroDiscount, unitCost);
                            return;
                        }

                        // w normalnym przypadku po prostu wyświetlamy cenę końcową
                        updateFinal(unitPrice, discountAmt, unitCost);
                    }

                    productSelect.addEventListener('change', refreshAll);
                    quantityInput.addEventListener('input', refreshAll);
                    discountType.addEventListener('change', refreshAll);
                    discountInput.addEventListener('input', refreshAll);

                    // inicjalne przeliczenie
                    refreshAll();

                    tbody.addEventListener('click', (e) => {
                        if (e.target.matches('button.btn-danger')) {
                            e.target.closest('tr').remove();
                            refreshAll();
                        }
                    });

                    addBtn.addEventListener('click', () => {
                        // Pobieramy wybrane ID produktu
                        const prodId = productSelect.value;

                        // 1) Zabezpieczenie przed dodaniem tego samego produktu dwukrotnie
                        if (tbody.querySelector(`input[name="products[${prodId}][id_product]"]`)) {
                            alert('<?=$translations['product_already_added']?>');
                            return;
                        }

                        // 2) Zabezpieczenie przed ujemną wartością zniżki
                        if (parseFloat(discountInput.value) < 0) {
                            alert('<?=$translations['discount_cant_be_negative']?>');
                            discountInput.value = '';
                            refreshAll();
                            return;
                        }

                        const prodName = productSelect.selectedOptions[0].text;
                        const qty = parseInt(quantityInput.value, 10) || 0;
                        const unitPrice = parseFloat(priceCell.innerText) || 0;
                        const unitCost = parseFloat(productCosts[prodId] || 0);
                        const discountAmt = updateCalculated(unitPrice);
                        const discountAmtTotal = parseFloat((discountAmt * qty).toFixed(2));
                        const finalPrice = updateFinal(unitPrice, discountAmt, unitCost);
                        const dtypeText = discountType.selectedOptions[0].text;
                        const dtype = discountType.value;
                        const dval = parseFloat(discountInput.value) || 0;

                        const row = tbody.insertRow();
                        row.insertCell(0).innerHTML = `
        ${prodName}
        <input type="hidden" name="products[${prodId}][product_name]" value="${prodName}">
        <input type="hidden" name="products[${prodId}][id_product]" value="${prodId}">
      `;
                        row.insertCell(1).innerHTML = `
        ${qty}
        <input type="hidden" name="products[${prodId}][quantity]" value="${qty}">
      `;
                        row.insertCell(2).innerHTML = `
        ${unitPrice.toFixed(2)}
        <input type="hidden" name="products[${prodId}][unit_price]" value="${unitPrice.toFixed(2)}"><br>
        <span class="text-muted text-sm">(—)</span>
      `;
                        row.insertCell(3).innerHTML = `
        <input type="hidden" name="products[${prodId}][id_discount_type]" value="${dtype}">
        ${dtypeText}
      `;
                        row.insertCell(4).innerHTML = `
        <input type="hidden" name="products[${prodId}][discount_value]" value="${dval.toFixed(2)}">
        ${dval.toFixed(2)}${discountType.selectedOptions[0].dataset.sign}
      `;
                        row.insertCell(5).innerHTML = `
        ${discountAmt.toFixed(2)}${currencySymbol}
      `;
                        row.insertCell(6).innerHTML = `
        <input type="hidden" name="products[${prodId}][discount_amount]" value="${discountAmtTotal.toFixed(2)}">
        ${discountAmtTotal.toFixed(2)}${currencySymbol}
      `;
                        row.insertCell(7).innerHTML = `
        <input type="hidden" name="products[${prodId}][final_total_price]" value="${finalPrice.toFixed(2)}">
${finalPrice.toFixed(2)}<br><span class="text-muted text-sm">(—)</span>`;

                        row.insertCell(8).innerHTML = `
        <button class="btn btn-danger btn-sm float-end" type="button">×</button>
      `;


                        // reset
                        productSelect.selectedIndex = 0;
                        quantityInput.value = 1;
                        discountType.selectedIndex = 0;
                        discountInput.value = '';
                        refreshAll();
                    });
                });


            </script>


        <?php elseif ($action == "delete"): ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?= $translations['delete_offer'] ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body fb-card-body ">
                        <?php if (!empty($errors)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-danger text-center"
                                         role="alert"><?= implode("<br>", $errors) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($messages)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-success text-center"
                                         role="alert"><?= implode("<br>", $messages) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label class="form-label" for="name">
                                                <?= $translations['offer_name'] ?>
                                            </label>
                                            <input class="form-control" name="name" id="name"
                                                   value="<?= $row->getName(); ?>">
                                        </div>
                                    </div>
                                    <div class="row mt-4">
                                        <div class="col-6">
                                            <button class="btn btn-danger"><?= $translations['confirm'] ?></button>
                                        </div>
                                        <div class="col-6">
                                            <a href="<?= ROOT ?>/Offer/manage/delete/<?= $row->getId() ?>" role="button"
                                               class="btn btn-secondary float-end"><?= $translations['back'] ?></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title">
                        <?= $translations['offers'] ?>
                        <a href="<?=ROOT?>/Offer/manage/new" class="btn btn-primary" role="button"><?=$translations['add']?></a>
                    </h4>
                </div>
                <div class="card-content">
                    <div class="card-body fb-card-body ">

                        <?php if (!empty($information)): ?>
                            <?php foreach ($information as $inf): ?>
                                <div class="row">

                                    <div class="col-12 col-md-6">
                                        <div class="alert alert-info text-center" role="alert"><?= $inf ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($errors)): ?>
                            <?php foreach ($errors as $error): ?>
                                <div class="row">

                                    <div class="col-12 col-md-6">
                                        <div class="alert alert-danger text-center" role="alert"><?= $error ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>

                            <div class="row">
                                <div class="col-12">
                                    <div class="form-check float-end">
                                        <div class="checkbox">
                                            <input type="checkbox" class="form-check-input" id="showRealised">
                                            <label class="form-check-label" for="showRealised"><?= $translations['show_realised'] ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="table-responsive" tabindex="0"><table class="table table-hover text-sm">
                                        <thead>
                                        <tr>
                                            <th style="width:17%"><?= $translations['name'] ?></th>
                                            <th style="width:17%"><?= $translations['client'] ?></th>
                                            <th style="width:15%"><?= $translations['event_day'] ?></th>
                                            <th style="width:10%"><?= $translations['created'] ?></th>
                                            <th style="width:7%"></th>
                                            <th style="width:10%"></th>
                                            <th style="width:10%"></th>
                                            <th style="width:4%"></th>
                                            <th style="width:4%"></th>
                                            <th style="width:4%"></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (!empty($rows)): ?>
                                            <?php foreach ($rows as $row): ?>
                                            <?php $class = $row->getStatus() == 0 ? "" : "hideRow realised-offer bg-light-success" ?>
                                                <tr class="<?=$class?>">
                                                    <td><?= htmlspecialchars($row->getName()) ?></td>
                                                    <td><?= htmlspecialchars($row->getClient()->getAbsoluteName()) ?></td>
                                                    <td><?= $row->getEventDay() ?? '-' ?></td>
                                                    <td><?= date('Y-m-d', strtotime($row->getCreateTimestamp())) ?></td>
                                                    <td><?= $row->getOfferValue() . APP_CURRENCY_SYMBOL ?></td>
                                                    <td>
                                                        <button class="btn btn-outline-primary btn-sm" role="button"
                                                                onclick="convertToOrder(<?= $row->getId() ?>, this)"><?= $translations['convert_to_order'] ?></button>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-primary btn-sm" role="button"
                                                                onclick="sendEmail(<?= $row->getId() ?>, this)"><?= $translations['email'] ?></button>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-info btn-sm" role="button"
                                                                onclick="getOfferPDF(<?= $row->getId() ?>)"><?= $translations['pdf'] ?></button>
                                                    </td>
                                                    <td>
                                                        <a href="<?= ROOT ?>/Offer/manage/edit/<?= $row->getId() ?>"
                                                           class="btn btn-warning btn-sm" aria-label="<?= $translations['edit'] ?>">
                                                            <i class="icon dripicons-document-edit"></i>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <a href="<?= ROOT ?>/Offer/manage/delete/<?= $row->getId() ?>"
                                                           class="btn btn-danger btn-sm" aria-label="<?= $translations['delete'] ?>">
                                                            <i class="icon dripicons-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9"
                                                    class="text-center"><?= $translations['no_records'] ?></td>
                                            </tr>
                                        <?php endif; ?>
                                        </tbody>
                                    </table></div>
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>
                </div>
            </div>


            <!-- Modal: Wybierz datę i godzinę odbioru -->
            <div class="modal fade" id="pickupDatetimeModal" tabindex="-1" aria-labelledby="pickupDatetimeModalLabel"
                 aria-hidden="true">
                <div class="modal-dialog">
                    <form id="pickupDatetimeForm">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"
                                    id="pickupDatetimeModalLabel"><?= $translations['select_pickup_datetime'] ?? 'select_pickup_datetime' ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="<?= $translations['close'] ?? 'Zamknij' ?>"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="pickupDatetime"
                                           class="form-label"><?= $translations['pickup_datetime'] ?? 'pickup_datetime' ?></label>
                                    <input type="datetime-local" class="form-control" id="pickupDatetime"
                                           name="pickup_datetime" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal"><?= $translations['cancel'] ?? 'Anuluj' ?></button>
                                <button type="submit"
                                        class="btn btn-primary"><?= $translations['confirm'] ?? 'Potwierdź' ?></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <script type="text/javascript">

                document.getElementById('showRealised').addEventListener('change', function() {
                    const rows = document.querySelectorAll('table tbody tr');
                    rows.forEach(row => {
                        if (this.checked) {
                            row.classList.remove('hideRow');
                        } else {
                            if (row.classList.contains('realised-offer')) {
                                row.classList.add('hideRow');
                            }
                        }
                    });
                });

                function sendEmail(id_offer, btn) {
                    const data = {
                        id: id_offer
                    };

                    btn.disabled = true;
                    btn.innerHTML = `
                    <div class="spinner-border" style="width: 1rem; height: 1rem;" role="status">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                                </div>`;

                    getJSON('Offer', 'sendOfferByEmail', data, 'POST', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            showSnack(res);
                            btn.disabled = false;
                            btn.innerHTML = `<?=$translations['email']?>`;

                            if (res) {
                                btn.parentNode.innerText = "<?=$translations['sent']?>";
                            }
                        })
                        .catch();
                }

                async function getOfferPDF(idOffer) {
                    try {
                        await downloadOfferInLanguage(idOffer, <?= json_encode(['title'=>$translations['offer_pdf_language'],'help'=>$translations['offer_pdf_language_help'],'download'=>$translations['offer_pdf_download'],'cancel'=>$translations['offer_pdf_cancel'],'language'=>$lang_code ?? 'fr'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);

                    } catch (err) {
                        console.error(err);
                        showSnack(false, err.message || `Something went wrong.`);
                    }
                }

                function showPickupDatetimeModal(callback) {
                    const modal = new bootstrap.Modal(document.getElementById('pickupDatetimeModal'));
                    const form = document.getElementById('pickupDatetimeForm');
                    form.reset();
                    form.onsubmit = function (e) {
                        e.preventDefault();
                        const dt = document.getElementById('pickupDatetime').value;
                        if (dt) {
                            modal.hide();
                            if (typeof callback === 'function') callback(dt);
                        }
                    };
                    modal.show();
                }

                function convertToOrder(idOffer, btn) {

                    showPickupDatetimeModal(function (pickupDatetime) {

                        const formattedDatetime = pickupDatetime.replace('T', ' ');
                        const data = {
                            "pick_up_datetime": formattedDatetime,
                            "id_offer" : idOffer
                        }

                        api(`/ajax/client-offers/${idOffer}/convert-to-order`, {
                            method: "POST",
                            data
                        })
                            .then(res => {
                                if(res.ok){
                                    showSnack(true, `<?=$translations['offer_converted_to_order']?>`);
                                    btn.parentNode.parentNode.classList.add('hideRow');
                                } else {
                                    showSnack(false, res.message || `<?=$translations['something_went_wrong']?>`);
                                }
                            })
                            .catch(err => {
                                console.error(err);
                                showSnack(false, err.message || `<?=$translations['something_went_wrong']?>`);
                            });
                    });
                }

            </script>


        <?php endif; ?>

    </div>
</div>
