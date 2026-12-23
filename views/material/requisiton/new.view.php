<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?= $translations['material_requisition'] ?? 'material_requisition' ?></h3>
    </div>
    <div class="page-content">

        <div class="section">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['parameters'] ?></h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body px-3 py-4-5">
                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="row px-2">
                                    <div class="col-3">
                                        <label class="form-label" for="requisition_period_days">
                                            <?= $translations['requisition_period_days'] ?>
                                        </label>
                                        <input type="number" class="form-control" id="requisition_period_days" placeholder="0" value="7" required>
                                    </div>

                                    <div class="col-2">
                                        <label class="form-label" for="beginning_of_period">
                                            <?= $translations['beginning_of_period'] ?>
                                        </label>
                                        <input type="date" class="form-control" id="beginning_of_period"
                                               min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"/>
                                    </div>

                                    <div class="col-4">
                                        <label class="form-label" for="type_of_requisition">
                                            <?= $translations['type_of_requisition'] ?>
                                        </label>
                                        <select class="form-select" id="type_of_requisition">
                                            <option value="stock_minimum"><?= $translations['fill_stock_minimum'] ?></option>
                                            <option value="standard"
                                                    selected><?= $translations['standard_requisition'] ?></option>
                                        </select>
                                    </div>



                                    <div class="col-3">
                                        <label class="form-label" for="sales_forecast">
                                            <?= $translations['planning_sales_perc_av'] ?>
                                        </label>
                                        <input type="range" class="form-range" id="sales_forecast" min="70" max="150"
                                               value="100" oninput="updateSalesValue(this.value)">
                                        <div style="text-align: center; margin-top: 5px; font-weight: bold;">
                                            <span id="salesValue">100%</span>
                                        </div>
                                    </div>

                                    <div class="col-3">
                                        <label class="form-label">
                                            <?= $translations['product_category'] ?>
                                        </label>
                                        <div class="form-check form-switch">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                role="switch"
                                                id="materials" name="materials" value="1" checked disabled>
                                            <label class="form-check-label"
                                                   for="materials"><?= $translations['materials'] ?></label>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <button class="btn btn-primary float-end" style="height: 4rem; width: 20rem" id="generate_requisition"
                                                onclick="getRequisitionData(this)"><?= $translations['generate_requisition_list'] ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['requisition_list'] ?></h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body px-3 py-4">
                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="row">
                                    <div class="col-4 ">
                                        <div class="card border-start border-5 border-dark bg-light-secondary">
                                            <div class="card-header bg-light-secondary">
                                                <h4 class="card-title"><?= $translations['total_items'] ?></h4>
                                            </div>
                                            <div class="card-body">
                                                <h3><span id="total_items">-</span></h3>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-4">
                                        <div class="card border-start border-5 border-dark bg-light-secondary">
                                            <div class="card-header bg-light-secondary">
                                                <h4 class="card-title"><?= $translations['estimated_value'] ?></h4>
                                            </div>
                                            <div class="card-body">
                                                <h3><span id="estimated_value">-</span> <?= APP_CURRENCY_SYMBOL ?></h3>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <table class="table" style="font-size: 0.8rem" id="requisition_table">
                                            <thead>
                                            <tr>
                                                <th style="width: 20%"><?= $translations['product'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['stock_minimum'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['used'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['plus_forecast'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['client_order'] ?></th>
                                                <th style="width: 8%" class="text-center">
                                                    <?= $translations['in_stock'] ?>
                                                    <i class="bi bi-info-circle" data-bs-toggle="tooltip" data-bs-placement="top"
                                                       title="<?= $translations['values_in_stock_and_in_order'] ?? 'values_in_stock_and_in_order' ?>"></i>
                                                </th>

                                                <th style="width: 8%" class="text-center"><?= $translations['to_order'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['avg_unit_price'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['avg_total_price_net'] ?></th>
                                                <th style="width: 8%" class="text-center"><?= $translations['avg_total_price_gross'] ?></th>
                                                <th style="width: 8%" class="text-center"></th>
                                            </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>

                                    <div class="col-12">
                                        <button class="btn btn-success float-end" id="save_requisition"
                                                onclick="saveRequisition()"><?= $translations['save_requisition_list'] ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal do edycji ilości zamawianej -->
    <div class="modal fade" id="editQuantityModal" tabindex="-1" aria-labelledby="editQuantityModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editQuantityModalLabel"><?= $translations['to_order'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $translations['close'] ?>"></button>
                </div>
                <div class="modal-body">
                    <label for="editQuantityInput" class="form-label"><?= $translations['to_order'] ?> [<span id="editedQuantityUnit"></span>]</label>
                    <input type="number" class="form-control" id="editQuantityInput" min="0" step="0.01">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                    <button type="button" class="btn btn-primary" id="saveQuantityBtn" onclick="saveNewQuantity()"><?= $translations['insert'] ?></button>
                </div>
            </div>
        </div>
    </div>


    <script type="text/javascript">

        function updateSalesValue(value) {
            document.getElementById("salesValue").innerText = value + "%";
        }

        function getRequisitionData(btn) {
            //add spinner
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>`;

            const requisitionPeriod = document.getElementById("requisition_period_days").value;
            const beginningOfPeriod = document.getElementById("beginning_of_period").value;
            const salesForecast = document.getElementById("sales_forecast").value;
            const typeOfRequisition = document.getElementById("type_of_requisition").value;

            if (beginningOfPeriod === "") {
                alert("<?=$translations['beginning_of_period_required']?>");
                return;
            }

            api(`/ajax/materials/requisitions/data?requisition_period_days=${requisitionPeriod}&beginning_of_period=${beginningOfPeriod}&sales_forecast=${salesForecast}&type_of_requisition=${typeOfRequisition}`, {
                method: "GET"
            })
                .then(data => {
                    if (data.ok) {
                        const requisitionData = aggregateRequisitionData(data.data);
                        populateRequisitionTable(requisitionData);
                    } else {
                        alert(data.message);
                    }
                    btn.disabled = false;
                    btn.innerText = "<?=$translations['generate_requisition_list']?>";
                })
                .catch(error => console.error('Error:', error));
        }

        function populateRequisitionTable(data) {
            const tbody = document.querySelector("#requisition_table tbody");
            tbody.innerHTML = ""; // Clear existing rows

            data.sort((a, b) => (a?.category_name ?? '').localeCompare(b?.category_name ?? ''));

            let totalItems = 0;
            let estimatedValue = 0;

            if (data.length > 0) {
                let rowIndex = 0;
                for (let i = 0; i < data.length; i++) {
                    // Wiersz kategorii
                    let catRow = tbody.insertRow(tbody.rows.length);
                    catRow.classList.add("bg-light-info");
                    catRow.insertCell(0).innerText = data[i].category_name;
                    for (let c = 1; c < 10; c++) catRow.insertCell(c).innerText = "";
                    catRow.insertCell(10).innerHTML = `<button class="btn btn-outline-success float-end" onclick="showHideRow('cat_row_${i}')">+</button>`;

                    // Produkty w kategorii
                    for (let j = 0; j < data[i].products.length; j++) {
                        let prod = data[i].products[j];
                        let prodRow = tbody.insertRow(tbody.rows.length);
                        prodRow.classList.add(`cat_row_${i}`);
                        prodRow.classList.add("hideRow");
                        prodRow.classList.add("product-row");
                        prodRow.insertCell(0).innerHTML = `${prod.material_name} <input type="hidden" value="${prod.id_material}">`;
                        prodRow.insertCell(1).innerHTML = `${prod.minimum_quantity} <input type="hidden" value="${prod.id_unit}">`;
                        prodRow.insertCell(2).innerText = prod.usage_period;
                        prodRow.insertCell(3).innerText = prod.markup_qty;
                        prodRow.insertCell(4).innerText = prod.order_by_client;
                        prodRow.insertCell(5).innerText = `${prod.in_stock_quantity} (+${prod.in_order})`;
                        prodRow.insertCell(6).innerText = prod.qty_to_order + ' ' + panelUnit(prod.unit_name);
                        prodRow.insertCell(7).innerHTML = `${(prod.base_unit_price_gross).toFixed(5)} (${prod.base_unit_price_net.toFixed(5)}) <input type="hidden" value="${prod.vat_rate}">`;
                        prodRow.insertCell(8).innerText = Number(prod.total_price_net).toFixed(2);
                        prodRow.insertCell(9).innerText = Number(prod.total_price_gross).toFixed(2);
                        prodRow.insertCell(10).innerHTML = `<button class="btn btn-outline-warning" onclick="changeQuantity(this)">+/-</button>`;

                        for (let k = 1; k <= 9; k++) {
                            prodRow.cells[k].classList.add("text-center");
                        }
                    }
                }
            }

            calculateTotalPriceAndItems();
        }

        function saveNewQuantity(){
            const modal = document.getElementById("editQuantityModal");
            const rowIndex = modal.dataset.rowIndex;
            const newQty = parseFloat(document.getElementById("editQuantityInput").value.replace(',', '.'));
            const unit = document.getElementById("editedQuantityUnit").innerText;

            if (isNaN(newQty) || newQty < 0) {
                alert("<?=$translations['invalid_quantity']?>");
                return;
            }

            // Pobierz wiersz produktu do aktualizacji
            const row = document.querySelector("#requisition_table tbody").rows[rowIndex-1];
            // Ustaw nową ilość w odpowiedniej komórce (kolumna 6)
            row.cells[6].innerText = newQty + unit;

            // Zamknij modal
            const bootstrapModal = bootstrap.Modal.getInstance(modal);
            bootstrapModal.hide();

            //zaktualizuj cenę całkowitą
            const priceCell = row.cells[7];
            // Wyciągnij cenę brutto i netto z tekstu, np. "12.34 (10.00)"
            const priceMatch = priceCell.innerText.match(/([\d\.,]+)\s*\(([\d\.,]+)\)/);
            let basePriceGross = 0, basePriceNet = 0;
            if (priceMatch) {
                basePriceGross = parseFloat(priceMatch[1].replace(',', '.'));
                basePriceNet = parseFloat(priceMatch[2].replace(',', '.'));
            }
            const totalPriceNet = (basePriceNet * newQty).toFixed(2);
            const totalPriceGross = (basePriceGross * newQty).toFixed(2);
            row.cells[8].innerText = totalPriceNet;
            row.cells[9].innerText = totalPriceGross;
            calculateTotalPriceAndItems();
        }

        function changeQuantity(button) {
            // Pobierz wiersz produktu, do którego należy przycisk
            const row = button.closest("tr");
            // Pobierz ilość do zamówienia z odpowiedniej komórki (kolumna 7)
            const qtyCell = row.cells[6];
            // Wyodrębnij liczbę z tekstu (może być z jednostką, np. "5kg")
            const qtyMatch = qtyCell.innerText.match(/[\d\.,]+/);

            const unit = qtyCell.innerText.replace(/[\d\.,\s]/g, "");

            // Ustaw jednostkę w modalu
            document.getElementById("editedQuantityUnit").innerText = unit;

            const currentQty = qtyMatch ? parseFloat(qtyMatch[0].replace(',', '.')) : 0;
            // Ustaw wartość w inpucie modala
            document.getElementById("editQuantityInput").value = currentQty;
            // Zapamiętaj wiersz do późniejszej aktualizacji
            document.getElementById("editQuantityModal").dataset.rowIndex = row.rowIndex;
            // Otwórz modal (Bootstrap 5)
            const modal = new bootstrap.Modal(document.getElementById("editQuantityModal"));
            modal.show();
        }


        function calculateTotalPriceAndItems() {
            const tbody = document.querySelector("#requisition_table tbody");
            let totalItems = 0;
            let netEstimatedValue = 0;
            let grossEstimatedValue = 0;

            for (let i = 0; i < tbody.rows.length; i++) {
                const row = tbody.rows[i];
                // Sprawdzamy, czy to wiersz produktu (ma klasę bg-light-secondary)
                if (row.classList.contains("product-row")) {
                    const qtyCell = row.cells[7];
                    const netPriceCell = row.cells[8];
                    const grossPriceCell = row.cells[9];
                    if (qtyCell && netPriceCell && grossPriceCell) {
                        // Wyciągamy ilość (może być z jednostką, np. "5kg")
                        const qty = parseFloat(qtyCell.innerText) || 0;
                        const netPrice = parseFloat(netPriceCell.innerText) || 0;
                        const grossPrice = parseFloat(grossPriceCell.innerText) || 0;
                        netEstimatedValue += netPrice;
                        grossEstimatedValue += grossPrice;

                        if(qty > 0){
                            totalItems += 1;
                        }
                    }


                }
            }

            document.getElementById("total_items").innerText = totalItems;
            document.getElementById("estimated_value").innerText = `${grossEstimatedValue.toFixed(2)} (${netEstimatedValue.toFixed(2)})`;
        }


        function aggregateRequisitionData(data) {
            if (!Array.isArray(data)) return [];

            const categoriesMap = {};

            data.forEach(item => {
                const catId = item.id_category;
                if (!categoriesMap[catId]) {
                    categoriesMap[catId] = {
                        id_category: catId ?? '-1',
                        category_name: item.category_name ?? '-',
                        products: []
                    };
                }

                categoriesMap[catId].products.push({
                    id_material: item.id_material,
                    material_name: item.material_name,
                    usage_period: item.usage_period,
                    forecasted_usage: item.forecasted_usage,
                    in_stock_quantity: item.in_stock_quantity,
                    minimum_quantity: item.minimum_quantity,
                    qty_to_order: item.qty_to_order,
                    id_unit: item.id_unit,
                    unit_name: item.unit_name,
                    markup_qty: item.markup_qty,
                    base_unit_price_net: item.base_unit_price_net,
                    vat_rate: item.vat_rate,
                    base_unit_price_gross: item.base_unit_price_gross,
                    total_price_net: (item.base_unit_price_net * item.qty_to_order).toFixed(2),
                    total_price_gross: (item.base_unit_price_net * item.qty_to_order * (1 + item.vat_rate / 100)).toFixed(2),
                    in_order: item.in_order,
                    order_by_client: item.order_by_client
                });
            });




            return Object.values(categoriesMap);
        }

        function saveRequisition(){
            const tbody = document.querySelector("#requisition_table tbody");
            const requisitionItems = [];

            if( tbody.rows.length === 0) {
                alert("<?=$translations['no_items_in_requisition']?>");
                return;
            }

            if (!confirm("<?=$translations['confirm_save_requisition']?>")) {
                return;
            }




            for (let i = 0; i < tbody.rows.length; i++) {
                const row = tbody.rows[i];
                if (row.classList.contains("product-row")) {
                    const item = {
                        id_material: row.cells[0].querySelector('input[type="hidden"]').value,
                        minimum_quantity: parseFloat(row.cells[1].innerText),
                        usage_period: parseFloat(row.cells[2].innerText),
                        markup_qty: parseFloat(row.cells[3].innerText),
                        order_by_client: parseFloat(row.cells[4].innerText),
                        in_stock_quantity: parseFloat(row.cells[5].innerText),
                        qty_to_order: parseFloat(row.cells[6].innerText),
                        // Wartość brutto i netto z tekstu, np. "12.34 (10.00)"
                        base_unit_price_gross: parseFloat((row.cells[7].innerText.match(/([\d\.,]+)/) || [])[1]?.replace(',', '.')) || 0,
                        base_unit_price_net: parseFloat((row.cells[7].innerText.match(/\(([\d\.,]+)\)/) || [])[1]?.replace(',', '.')) || 0,
                        vat_rate: parseFloat(row.cells[7].querySelector('input[type="hidden"]').value),
                        total_value_gross: parseFloat(row.cells[9].innerText),
                        id_unit: row.cells[1].querySelector('input[type="hidden"]').value,
                    };
                    requisitionItems.push(item);
                }
            }

            const data = {
                requisition_items: requisitionItems,
                requisition_period_days: document.getElementById("requisition_period_days").value,
                beginning_of_period: document.getElementById("beginning_of_period").value,
                sales_forecast: document.getElementById("sales_forecast").value,
                type_of_requisition: document.getElementById("type_of_requisition").value
            }

            api("/ajax/materials/requisitions", {
                method: "POST",
                data
            })
                .then(result => {
                    if(!result.ok){
                        showSnack(false, "<?=$translations['error_saving_requisition']?>");
                        return
                    }

                    try {
                        downloadPdf(
                            `/ajax/materials/requisitions/${result.inserted_id}/document`,
                            {  },
                            `requisition.pdf`
                        );


                        showSnack(true);
                        setTimeout(() => {
                            location.href = `<?=ROOT?>/materials/requisitions`;
                        }, 1000);

                    } catch (err) {
                        console.error(err);
                        showSnack(false, err.message || 'Something went wrong.');
                        document.getElementById("id_accept_stocktaking_btn").disabled = false;

                    }

                    alert("<?=$translations['requisition_saved']?>");

                })
                .catch(error => console.error('Error:', error));
        }

    </script>

<?php $this->view("page_components/footer"); ?>