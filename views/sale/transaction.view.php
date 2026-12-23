
<?php // TEMP: sales_corrections.create check disabled for testing. ?>
<?php // $canCreateSalesCorrection = in_array("sales_corrections.create", $permissions ?? [], true); ?>
<?php $canCreateSalesCorrection = true; ?>

<div class="page-heading">
    <h3><?= $translations['transactions'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <div class="card fb-card">
            <div class="card-header fb-card-header">
                <h4 class="card-title"><?= $translations['transactions_list'] ?></h4>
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

                    <div class="row">
                        <div class="col-12">
                            <div class="card fb-card">
                                <div class="card-header fb-card-header">
                                    <h4 class="card-title"></h4>
                                    <p class="text-subtitle text-muted"></p>
                                </div>
                                <div class="card-body fb-card-body">
                                    <div class="row">

                                        <div class="col-12 col-md-6 text-center">
                                            <input type="date" class="form-control"
                                                   onchange="loadKeytickets(this.value)">
                                        </div>
                                    </div>
                                    <div class="row mt-3 g-3 align-items-center">
                                        <div class="col-auto">
                                            <label><input type="checkbox" class="form-check-input me-1 filter-chck"
                                                          name="can_deferal" value="deferral"
                                                          onchange="filterKeyticketTable()"><?= $translations['deferral'] ?>
                                            </label>
                                        </div>
                                        <div class="col-auto">
                                            <label><input type="checkbox" class="form-check-input me-1 filter-chck"
                                                          name="can_deferal" value="b2b"
                                                          onchange="filterKeyticketTable()"><i
                                                        class="icon dripicons-briefcase"></i></label>
                                        </div>
                                        <div class="col-auto">
                                            <label><input type="checkbox" class="form-check-input me-1 filter-chck"
                                                          name="can_deferal" value="b2c"
                                                          onchange="filterKeyticketTable()"><i
                                                        class="icon dripicons-user"></i></label>
                                        </div>
                                        <div class="col-12 mt-4" style="overflow-y:auto; max-height:800px;">
                                            <div class="table-responsive" tabindex="0"><table class="table table-hover text-sm border-top border-1">
                                                <thead>
                                                <th style="width: 10%"></th>
                                                <th style="width: 10%"><?= $translations['paid'] ?></th>
                                                <th style="width: 15%"><?= $translations['ticket_key'] ?></th>
                                                <th style="width: 10%"><?= $translations['amount'] ?></th>
                                                <th style="width: 15%"><?= $translations['sales_time'] ?></th>
                                                <th style="width: 8%"><?= $translations['type'] ?></th>
                                                <th style="width: 15%"><?= $translations['client'] ?></th>
                                                <th style="width: 5%"></th>
                                                <th style="width: 8%"></th>
                                                <th style="width: 9%"></th>
                                                <th style="width: 9%"></th>
                                                <th style="width: 9%"></th>
                                                </thead>
                                                <tbody id="tickets_by_day"></tbody>
                                            </table></div>
                                        </div>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-12">
                                            <div class="spinner-border"
                                                 style="width: 3rem; height: 3rem; visibility: hidden" role="status"
                                                 id="id_loading_keytickets_spinner">
                                                <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade text-left w-100" id="assign_client_modal" tabindex="-1" role="dialog"
             aria-labelledby="myModalLabel1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-auto"></div>
                            <div class="col-10">
                                <input type="hidden" id="id_selected_transaction">
                                <div class="table-responsive" tabindex="0"><table class="table">
                                    <thead>
                                    <td style="width: 40%"></td>
                                    <td style="width: 60%"></td>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="client_type"
                                                       id="b2b_client" value="b2b" onclick="toggleItems(this)" checked>
                                                <label class="form-check-label" for="b2b_client">
                                                    <?= $translations['b2b_client'] ?>
                                                </label>
                                            </div>
                                        </td>
                                        <td>
                                            <select class="form-select" id="select_b2b_client">
                                                <?php if (!empty($b2b_clients)): ?>
                                                    <?php foreach ($b2b_clients as $client): ?>
                                                        <option value="<?= $client->getId(); ?>"><?= $client->getCompanyName(); ?></option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="client_type"
                                                       id="b2c_client" value="b2c" onclick="toggleItems(this)">
                                                <label class="form-check-label" for="b2c_client" disabled>
                                                    <?= $translations['b2c_client'] ?>
                                                </label>
                                            </div>
                                        </td>
                                        <td>
                                            <select class="form-select" id="select_b2c_client">
                                                <?php if (!empty($b2c_clients)): ?>
                                                    <?php foreach ($b2c_clients as $client): ?>
                                                        <option value="<?= $client->getId(); ?>"><?= $client->getName(); ?> <?= $client->getSurname(); ?></option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-success"
                                onclick="assignTicket()"><?= $translations['assign_ticket'] ?></button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bx bx-x d-block d-sm-none"></i>
                            <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade text-left w-100" id="details_modal" tabindex="-1" role="dialog"
             aria-labelledby="myModalLabel1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-auto"></div>
                            <div class="col-10">
                                <div class="table-responsive" tabindex="0"><table class="table table-striped">
                                    <thead>
                                    <th><?= $translations['product'] ?></th>
                                    <th><?= $translations['unit_price'] ?></th>
                                    <th><?= $translations['quantity'] ?></th>
                                    <th><?= $translations['discount'] ?></th>
                                    <th><?= $translations['amount'] ?></th>
                                    </thead>
                                    <tbody id="transaction_product_tbody"></tbody>
                                </table></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bx bx-x d-block d-sm-none"></i>
                            <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade text-left w-100" id="transaction_remark_modal" tabindex="-1" role="dialog"
             aria-labelledby="myModalLabel1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <input type="hidden" id="id_transaction">
                            <div class="col-auto"></div>
                            <div class="col-10">
                                <label class="form-label" for="transaction_remark">
                                    <?= $translations['transaction_remark'] ?>
                                </label>
                                <textarea class="form-control" id="transaction_remark"></textarea>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-auto"></div>
                            <div class="col-10">
                                <button class="btn btn-success float-end mt-3"
                                        onclick="saveTransactionRemark()"><?= $translations['save'] ?></button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bx bx-x d-block d-sm-none"></i>
                            <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>



        <script type="text/javascript">
            const assign_customer_modal = new bootstrap.Modal(document.getElementById("assign_client_modal"), {});
            const transaction_product_modal = new bootstrap.Modal(document.getElementById("details_modal"), {});
            const transaction_remark_modal = new bootstrap.Modal(document.getElementById("transaction_remark_modal"), {});

            const productDetails = {};
            const canCreateSalesCorrection = <?= $canCreateSalesCorrection ? 'true' : 'false' ?>;
            const correctionActionLabels = {
                create: <?= json_encode($translations['create_sales_correction'] ?? 'Korekta') ?>,
                fullyCorrected: <?= json_encode($translations['transaction_fully_corrected_short'] ?? 'Skorygowano') ?>,
                unavailable: <?= json_encode($translations['correction_unavailable'] ?? 'Niedostępne') ?>
            };

            function toggleItems(radio) {
                // Get all radio buttons
                const radios = document.querySelectorAll('input[name="client_type"]');
                // Loop through each radio button
                radios.forEach(r => {
                    // Get the corresponding select element
                    const selectId = r.value === 'b2b' ? 'select_b2b_client' : 'select_b2c_client';
                    const select = document.getElementById(selectId);

                    // Enable or disable select based on the selected radio button
                    if (r.checked) {
                        select.disabled = false;
                    } else {
                        select.disabled = true;
                    }
                });
            }

            // Initialize the select states on page load
            document.addEventListener('DOMContentLoaded', () => {
                toggleItems(document.querySelector('input[name="client_type"]:checked'));
            });

            function filterKeyticketTable() {
                const checkboxes = document.querySelectorAll('.filter-chck');
                const checkedValues = Array.from(checkboxes)
                    .filter(checkbox => checkbox.checked)
                    .map(checkbox => checkbox.value);

                const tbody = document.getElementById('tickets_by_day');
                const rows = Array.from(tbody.querySelectorAll('tr'));

                rows.forEach(row => {
                    if (checkedValues.length === 0) {
                        // Jeśli żaden checkbox nie jest zaznaczony, pokaż wszystkie wiersze
                        row.style.display = '';
                    } else {
                        // Sprawdź, czy wiersz ma którąkolwiek z zaznaczonych klas
                        const rowHasClass = checkedValues.some(val => row.classList.contains(val));

                        // Jeśli wiersz nie ma żadnej z klas, ukryj go; w przeciwnym razie pokaż
                        if (rowHasClass) {
                            row.style.display = ''; // Pokaż wiersz
                        } else {
                            row.style.display = 'none'; // Ukryj wiersz
                        }
                    }
                });

            }

            function getSelectedValue() {
                // Get the checked radio button
                const selectedRadio = document.querySelector('input[name="client_type"]:checked');
                if (selectedRadio) {
                    // Determine the id of the corresponding select element
                    const selectId = selectedRadio.value === 'b2b' ? 'select_b2b_client' : 'select_b2c_client';
                    const select = document.getElementById(selectId);

                    if (select) {
                        // Get the selected value from the select element
                        return select.value;
                    }
                }
            }

            async function assignTicket() {
                const selectedRadio = document.querySelector('input[name="client_type"]:checked');
                let is_b2b = false;
                if (selectedRadio) {

                    const id_transaction = document.getElementById('id_selected_transaction').value;
                    let select = '';

                    let data = {};
                    if (selectedRadio.value === 'b2b') {
                        is_b2b = true;
                        select = document.getElementById("select_b2b_client")
                    } else {
                        select = document.getElementById("select_b2c_client")
                    }

                    data = {
                        id_client: select.value
                    }

                    const result = await api(`/ajax/transactions/${id_transaction}`, { method: 'PATCH', data: data });

                    if (!result.ok) {
                        showSnack(false, result.description);
                        return;
                    }

                    showSnack(true);

                    const row = document.getElementById("transaction_" + id_transaction);
                    row.cells[0].querySelector('input[type=checkbox]').disabled = false;

                    if (is_b2b) {
                        row.classList.add("b2b")
                        row.cells[5].innerHTML = `<i class="icon dripicons-briefcase"></i>`;
                        row.cells[6].innerHTML = select.options[select.selectedIndex].text;
                    } else {
                        row.classList.add("b2c")
                        row.cells[5].innerHTML = `<i class="icon dripicons-user"></i>`;
                        row.cells[6].innerHTML = select.options[select.selectedIndex].text;
                    }
                    row.cells[7].innerHTML = `<button class="btn btn-outline-edit" aria-label="<?= $translations['edit'] ?>" onclick="runAssignTicket(${id_transaction})"><i class="icon dripicons-document-edit"></i></button>`;

                    assign_customer_modal.hide();
                }
            }

            async function setInvoicingStatus(id_transaction, chck) {

                let data = {
                    id: id_transaction,
                    will_be_invoiced: 0
                };

                if (chck.checked) {
                    data = {
                        id: id_transaction,
                        will_be_invoiced: 1
                    };
                }

                const result = await api(`/ajax/transactions/${id_transaction}`, { method: 'PATCH', data: data });
                if (!result.ok) {
                    showSnack(false, result.description);
                    return;
                }
                showSnack(true);
            }

            function loadKeytickets(date) {
                document.getElementById('id_loading_keytickets_spinner').style.visibility = "visible";
                const tbody = document.getElementById('tickets_by_day');
                tbody.innerHTML = "";


                api(`/ajax/transactions?date=${date}`, { method: 'GET' })
                    .then(result => {
                        if (!result.data || !result.data.length) {
                            showSnack(false, "<?=$translations['items_not_found']?>");
                            return;
                        }

                        const transactions = result.data;


                        for (let i = 0; i < transactions.length; i++) {
                            const row = tbody.insertRow(tbody.rows.length);
                            row.id = "transaction_" + transactions[i].id;

                            let checked = (transactions[i].will_be_invoiced == 1) ? "checked" : "";
                            let disabled = (transactions[i].id_client == null) ? "disabled" : "";


                            if (transactions[i].deferral_payment === 1) {
                                row.classList.add("deferral");
                                row.classList.add("bg-light-warning");
                                row.insertCell(0).innerText = "<?=$translations['deferral']?>"
                            } else {
                                row.insertCell(0).innerHTML = `
                                                            <div class="form-check form-switch">
                                                              <input class="form-check-input" type="checkbox" role="switch" id="invoice_${transactions[i].id}" onchange="setInvoicingStatus(${transactions[i].id}, this)" ${checked} ${disabled}>
                                                              <label class="form-check-label" for="invoice_${transactions[i].id}"><?=$translations['invoice']?></label>
                                                            </div>`;
                            }

                            let is_paid_checkmark = `<i class="icon dripicons-checkmark text-success"></i>`;

                            if (transactions[i].id_payment_type == 0) {
                                is_paid_checkmark = `<i class="icon dripicons-minus text-danger"></i>`;
                            }

                            const cell1 = row.insertCell(1);
                            cell1.innerHTML = is_paid_checkmark
                            cell1.classList.add('text-center');

                            row.insertCell(2).innerText = transactions[i].ticket_key;
                            row.insertCell(3).innerText = transactions[i].total_gross_amount_after_discount + '<?=APP_CURRENCY_SYMBOL?>';
                            row.insertCell(4).innerText = transactions[i].insert_time;


                            let customer_type = "-";

                            if (transactions[i].id_client != null) {
                                if (transactions[i].is_client_b2b == 1) {
                                    row.classList.add('b2b');
                                    customer_type = `<i class="icon dripicons-briefcase"></i>`;
                                } else {
                                    row.classList.add('b2c');
                                    customer_type = `<i class="icon dripicons-user"></i>`;
                                }
                            }


                            row.insertCell(5).innerHTML = customer_type


                            let assign_client = `<button class="btn btn-warning" onclick="runAssignTicket(${transactions[i].id})"><?=$translations['assign_ticket']?></button>`;
                            let edit_client = ``;
                            if (transactions[i].id_client != null) {
                                assign_client = transactions[i].client_name;

                                if (transactions[i].id_invoice == null) {
                                    edit_client = `<button class="btn btn-outline-edit" aria-label="<?= $translations['edit'] ?>" onclick="runAssignTicket(${transactions[i].id})"><i class="icon dripicons-document-edit"></i></button>`;
                                }
                            }
                            row.insertCell(6).innerHTML = assign_client;
                            row.insertCell(7).innerHTML = edit_client;


                            const button = document.createElement('button');
                            button.className = 'btn btn-info';
                            button.type = 'button';
                            button.innerText = '<?=$translations['details']?>';
                            button.onclick = function () {
                                showDetails(transactions[i].id);
                            };

                            row.insertCell(8).appendChild(button);

                            if (transactions[i].id_invoice != null) {
                                row.insertCell(9).innerHTML = `<button class="btn btn-outline-success" onclick="getInvoice(${transactions[i].id_invoice})"><?=$translations['pdf']?></button>`;

                            } else if (transactions[i].deferral_payment !== 1) {
                                row.insertCell(9).innerHTML = `<button class="btn btn-outline-secondary" onclick="getReceipt(${transactions[i].id})"><?=$translations['receipt_pdf']?></button>`;
                            } else {
                                row.insertCell(9).innerHTML = "";
                            }

                            const button_remark = document.createElement('button');
                            button_remark.className = 'btn btn-outline-secondary';
                            button_remark.type = 'button';
                            button_remark.innerText = '<?=$translations['remark']?>';
                            button_remark.onclick = function () {
                                showRemarkDialog(transactions[i].id);
                            };
                            row.insertCell(10).appendChild(button_remark);

                            const correctionCell = row.insertCell(11);
                            if (canCreateSalesCorrection) {
                                const correctionFlags = transactions[i].correction_flags || {};
                                if (correctionFlags.is_fully_corrected) {
                                    correctionCell.innerHTML = `<button class="btn btn-outline-secondary" type="button" disabled>${correctionActionLabels.fullyCorrected}</button>`;
                                } else {
                                    correctionCell.innerHTML = `<button class="btn btn-outline-primary" type="button" onclick="goToCorrectionCreator(${transactions[i].id}, this)">${correctionActionLabels.create}</button>`;
                                }
                            }


                        }
                        document.getElementById('id_loading_keytickets_spinner').style.visibility = "hidden";

                    });
            }

            async function getCorrectionState(idTransaction) {
                return api(`/ajax/transactions/${idTransaction}/correction-state`, { method: 'GET' });
            }

            async function goToCorrectionCreator(idTransaction, button) {
                button.disabled = true;
                const result = await getCorrectionState(idTransaction);
                if (!result.ok || !result.data) {
                    button.disabled = false;
                    showSnack(false, result.description || correctionActionLabels.unavailable);
                    return;
                }
                if (result.data.flags && result.data.flags.is_fully_corrected) {
                    button.innerText = correctionActionLabels.fullyCorrected;
                    return;
                }
                window.location.href = `<?= ROOT ?>/transactions/${idTransaction}/corrections/new`;
            }

            async function showRemarkDialog(id_transaction) {

                const res = await api(`/ajax/transactions/${id_transaction}`, { method: 'GET' })

                if (res != null) {

                    document.getElementById('transaction_remark').value = res.remark;
                    document.getElementById('id_transaction').value = res.id;
                    transaction_remark_modal.show();
                }
            }

            async function saveTransactionRemark() {
                const id_transaction = document.getElementById('id_transaction').value;
                const transaction_remark = document.getElementById('transaction_remark').value;
                const data = {
                    id: id_transaction,
                    remark: transaction_remark
                }

                const result = await api(`/ajax/transactions/${id_transaction}`, { method: 'PATCH', data: data });

                if (!result.ok) {
                    showSnack(false, result.description);
                    return;
                }

                transaction_remark_modal.hide();
                showSnack(result.ok);
            }


            function transactionProductDisplayName(product) {
                const name = product.product_name || '';
                const label = product.product_portion_label || '';
                return label && !name.includes(label) ? `${name} - ${label}` : name;
            }

            async function showDetails(id_transaction) {
                const tbody = document.getElementById('transaction_product_tbody');
                tbody.innerHTML = "";

                const result = await api(`/ajax/transactions/${id_transaction}?include=products`, { method: 'GET' })
                if (!result.ok) {
                    showSnack(false, result.description);
                    return;
                }
                const products = result.data.products;

                for (let i = 0; i < products.length; i++) {
                    const row = tbody.insertRow(tbody.rows.length);
                    row.insertCell(0).innerText = transactionProductDisplayName(products[i]);
                    row.insertCell(1).innerText = products[i].unit_gross_price + '<?=APP_CURRENCY_SYMBOL?>';
                    row.insertCell(2).innerText = products[i].quantity;
                    row.insertCell(3).innerText = products[i].item_discount_value + '<?=APP_CURRENCY_SYMBOL?>';
                    row.insertCell(4).innerText = products[i].total_gross_value_after_discount + '<?=APP_CURRENCY_SYMBOL?>';

                }
                transaction_product_modal.show();
            }

            function runAssignTicket(id_transaction) {
                document.getElementById('id_selected_transaction').value = id_transaction;
                document.getElementById('select_b2b_client').selectedIndex = 0;
                assign_customer_modal.show();
            }

            async function getInvoice(idInvoice){
                try {
                    await downloadPdf(`/ajax/invoices/${idInvoice}/pdf`, {}, `invoice_${idInvoice}.pdf`);
                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || <?= json_encode($translations['error_generic'] ?? 'Une erreur est survenue.', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                }
            }

            // The receipt is a page to print, or the PDF of TF Buddy. The tab opens at the click: later, the browser blocks it.
            async function openReceipt(idTransaction){
                const path = `/ajax/transactions/${idTransaction}/receipt`;
                const tab = window.open('', '_blank');
                try {
                    const response = await fetch(`/panel${path}`, { credentials: 'same-origin' });
                    if (tab && response.ok && (response.headers.get('Content-Type') || '').includes('text/html')) {
                        tab.opener = null;
                        tab.location = response.url;
                        return;
                    }
                } catch (err) { tab?.close(); throw err; }
                tab?.close();
                await downloadPdf(path, {}, `receipt_${idTransaction}.pdf`);
            }

            async function getReceipt(idTransaction){
                try {
                    await openReceipt(idTransaction);
                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || <?= json_encode($translations['error_generic'] ?? 'Une erreur est survenue.', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                }
            }

        </script>

    </div>
</div>
