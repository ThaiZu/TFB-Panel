<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?= $translations['deferrals'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if ($action == "pending"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['deferral_payments'] ?></h4>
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
                        <?php if (!empty($messages)): ?>
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-success text-center"
                                         role="alert"><?= implode("<br>", $messages) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-1"></div>
                            <div class="col-10">
                                <div class="row mt-5">
                                    <div class="col-12">
                                        <label class="form-label" for="b2b_client">
                                            <?= $translations['b2b_client'] ?>
                                        </label>
                                        <select class="form-select" id="b2b_client"
                                                onchange="onClientChange(this)">
                                            <option value="-1"><?= $translations['select'] ?></option>
                                            <?php if (!empty($clients)): ?>
                                                <?php foreach ($clients as $client): ?>
                                                    <option value="<?= $client->getId() ?>"
                                                            data-personal-discount="<?= $client->getPersonalDiscountPercent() ?>"><?= $client->getAbsoluteName() ?></option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <table class="table table-hover">
                                            <thead>
                                            <th><input type="checkbox" class="form-check" id="selectAll"
                                                       onclick="toggleSelectAll(this, 'deferral_ticket_invoice_b2b')">
                                            </th>
                                            <th><?= $translations['ticket_key'] ?></th>
                                            <th><?= $translations['total_amount_without_discount'] ?></th>
                                            <th><?= $translations['transaction_date'] ?></th>
                                            <th></th>
                                            <th></th>
                                            <th></th>
                                            </thead>
                                            <tbody id="deferral_ticket_invoice_b2b"></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="row text-center">
                                    <div class="col-12">
                                        <div class="spinner-border"
                                             style="width: 3rem; height: 3rem; visibility: hidden" role="status"
                                             id="loading_spinner">
                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <label class="form-label" for="established_date">
                                            <?= $translations['established_date'] ?>
                                        </label>
                                        <input type="date" class="form-control" name="date" id="established_date"
                                               value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-6"></div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-8">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input me-1 type-chck"
                                                       name="include_personal_discount" id="include_personal_discount"
                                                       checked
                                                       value="1">
                                                <label for="include_personal_discount"><?= $translations['include_personal_discount_ask'] ?></label>
                                            </div>
                                            <input type="text" class="form-control" id="personal_discount_display"
                                                   readonly style="max-width: 80px" value="0%">
                                            <i class="icon dripicons-information"
                                               data-bs-toggle="tooltip"
                                               data-bs-placement="top"
                                               title="<?= $translations['personal_discount_information'] ?>"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-6">
                                        <label class="form-label" for="term_payment">
                                            <?= $translations['payment_term'] ?>
                                        </label>
                                        <input type="text" class="form-control" id="term_payment" value="14">
                                    </div>

                                    <div class="col-12 mt-4">
                                        <button class="btn btn-success" type="button"
                                                onclick="genInvoice(this)"><?= $translations['generate'] ?></button>
                                    </div>
                                </div>


                            </div>
                        </div>


                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="grant_discount_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-lg"
                     role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <input type="hidden" id="id_selected_transaction">
                                    <table class="table text-sm">
                                        <thead>
                                        <td style="width: 15%"><?= $translations['product'] ?></td>
                                        <td style="width: 15%"><?= $translations['single_price'] ?></td>
                                        <td style="width: 15%"><?= $translations['quantity'] ?></td>
                                        <td style="width: 15%"><?= $translations['total'] ?></td>
                                        <td style="width: 10%"><?= $translations['personal_discount'] ?></td>
                                        <td style="width: 10%"><?= $translations['personalized_discount'] ?></td>
                                        <td style="width: 15%"><?= $translations['after_discount'] ?></td>
                                        <td style="width: 15%"></td>
                                        </thead>
                                        <tbody id="ticket_product_tbody">
                                        </tbody>
                                    </table>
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
                                <div class="col-1"></div>
                                <div class="col-10">
                                    <label class="form-label" for="transaction_remark">
                                        <?= $translations['remark'] ?>
                                    </label>
                                    <textarea class="form-control" id="transaction_remark"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success float-end"
                                    onclick="saveTransactionRemark()"><?= $translations['save'] ?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>

            <script type="text/javascript">

                const transaction_remark_modal = new bootstrap.Modal(document.getElementById("transaction_remark_modal"), {});

                const grant_discount_modal = new bootstrap.Modal(document.getElementById("grant_discount_modal"), {});
                const productDetails = {};

                function toggleSelectAll(chck, tbody_id) {

                    const rows = document.getElementById(tbody_id).rows;

                    for (let i = 0; i < rows.length; i++) {
                        let input_checkbox = rows[i].cells[0].querySelector('input[type=checkbox]');
                        input_checkbox.checked = chck.checked;
                    }
                }

                function onClientChange(select) {
                    const clientId = select.value;
                    const selectedOption = select.options[select.selectedIndex];
                    const discount = selectedOption.getAttribute('data-personal-discount') || 0;

                    document.getElementById('personal_discount_display').value = discount + "%";

                    // Załaduj bilety dla wybranego klienta
                    loadKeytickets(clientId);
                }

                async function showRemarkDialog(id_transaction) {

                    const res = await api(`/ajax/transactions/${id_transaction}`, {method: 'GET'})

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

                    const result = await api(`/ajax/transactions/${id_transaction}`, {method: 'PATCH', data: data});

                    if (!result.ok) {
                        showSnack(false, result.description);
                        return;
                    }

                    transaction_remark_modal.hide();
                    showSnack(result.ok);
                }

                function uncheckSelectAll(chck, main_chck_id) {

                    const selectAllChck = document.getElementById(main_chck_id);
                    if (!chck.checked) {
                        selectAllChck.checked = false;
                    }
                }


                async function genInvoice(btn) {

                    try {


                        const checked = document.getElementById("deferral_ticket_invoice_b2b").querySelectorAll('input[type="checkbox"]:checked');
                        const date_input = document.getElementById('established_date');
                        const include_personal_discount = document.getElementById('include_personal_discount').checked ? 1 : 0;


                        let elements = [];
                        for (let i = 0; i < checked.length; i++) {
                            elements.push(checked[i].value);
                        }

                        if (document.getElementById('b2b_client').value === -1) alert("<?=$translations['select_b2b_client']?>");
                        if (document.getElementById('term_payment').value === "") alert("<?=$translations['insert_term_payment']?>");
                        if (elements.length == 0) alert("<?=$translations['select_ticket_keys']?>");

                        const data = {
                            id_client: document.getElementById('b2b_client').value,
                            term_payment: document.getElementById('term_payment').value,
                            transactions: elements,
                            invoiced_date: date_input.value,
                            include_personal_discount: include_personal_discount
                        }

                        btn.disabled = true;

                        const result = await api(`/ajax/invoices/deferrals`, {
                            method: 'POST',
                            data: data
                        });

                        // const result = getJSON('Document', 'generateInvoiceFromDeferral', data, 'POST', {
                        //     'Content-Type': 'application/json'
                        // });

                        if (!result.ok) {
                            showSnack(false, result.description);
                            return;
                        }
                        //
                        // .then(function (res) {
                        //             console.log(res);
                        //             if (res.success) {
                        //                 location.href = `download/${res.inserted_id}`;
                        //             }
                        //             btn.disabled = false;
                        //         })
                        //         .catch();

                        const id_invoice = result.inserted_id;

                        await downloadPdf(`/ajax/invoices/${id_invoice}/pdf`, {}, `invoice_${id_invoice}`)

                        // 5) Odśwież stronę po krótkim opóźnieniu, żeby download się odpalił
                        setTimeout(() => {
                            window.location.reload();
                        }, 500);


                    } catch (err) {
                        console.error(err);
                        showSnack(false, err.message || 'Coś poszło nie tak');
                    }
                }


                function updateDiscount(id_transaction, id_product, btn) {

                    const data = [{
                        id_product: id_product,
                        item_discount_value: btn.parentNode.parentNode.querySelector('input[type="number"]').value
                    }]

                    getJSON('Sales', 'updateTransactionProducts/' + id_transaction, data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            let checkmark = `<i class="icon dripicons-minus text-danger"></i>`;
                            if (res) {
                                loadKeytickets(document.getElementById('b2b_client').value)
                                checkmark = `<i class="icon dripicons-checkmark text-success"></i>`;
                            }

                            btn.style.display = 'none';
                            btn.parentNode.innerHTML += checkmark;
                        })
                        .catch();
                }

                function showDiscountModal(id_transaciton, products) {
                    const tbody = document.getElementById('ticket_product_tbody');
                    tbody.innerHTML = "";

                    const includePersonalDiscount = document.getElementById('include_personal_discount').checked;

                    for (let i = 0; i < products.length; i++) {
                        const row = tbody.insertRow(tbody.rows.length);

                        const unitPrice = Number(products[i].unit_gross_price);
                        const quantity = Number(products[i].quantity);
                        const itemDiscount = Number(products[i].item_discount_value);
                        const personalDiscount = Number(products[i].personal_discount_value);

                        const total_before_discount = unitPrice * quantity;

                        const afterDiscount = includePersonalDiscount && personalDiscount > itemDiscount
                            ? total_before_discount - personalDiscount
                            : total_before_discount - itemDiscount;

                        row.insertCell(0).innerText = products[i].product_name;
                        row.insertCell(1).innerText = unitPrice.toFixed(2) + "€";
                        row.insertCell(2).innerText = quantity;
                        row.insertCell(3).innerText = total_before_discount.toFixed(2) + "€";
                        row.insertCell(4).innerText = personalDiscount.toFixed(2) + "€";
                        row.insertCell(5).innerHTML = `
                                                        <input type="number"
                                                               class="form-control"
                                                               value="${itemDiscount.toFixed(2)}"
                                                               data-personal-discount="${personalDiscount}"
                                                               data-total="${total_before_discount}"
                                                               onkeyup="compareDiscountWithTotal(this)">
                                                    `;
                        row.insertCell(6).innerText = afterDiscount.toFixed(2) + "€";
                        row.insertCell(7).innerHTML = `<button class="btn btn-success" onclick="updateDiscount(${id_transaciton}, ${products[i].id_product}, this)"><?=$translations['save']?></button>`;
                    }

                    grant_discount_modal.show();
                }

                function compareDiscountWithTotal(input) {
                    const itemDiscount = Number(input.value);
                    const personalDiscount = Number(input.dataset.personalDiscount);
                    const total = Number(input.dataset.total);
                    const includePersonalDiscount = document.getElementById('include_personal_discount').checked;

                    let appliedDiscount = itemDiscount;
                    if (includePersonalDiscount && personalDiscount > itemDiscount) {
                        appliedDiscount = personalDiscount;
                    }

                    // Ograniczenie zniżki do wartości całkowitej
                    if (appliedDiscount > total) {
                        appliedDiscount = total;
                        input.value = itemDiscount.toFixed(2); // nie nadpisuj inputa personalnym
                    }

                    const afterDiscount = total - appliedDiscount;

                    const row = input.closest("tr");
                    row.children[6].innerText = afterDiscount.toFixed(2) + "€";

                    const td = row.children[7];
                    const nonButtonElements = td.querySelectorAll(':not(button)');
                    nonButtonElements.forEach(element => element.remove());
                    td.querySelector('button').style.display = "block";
                }

                function loadKeytickets(client_id) {
                    const tbody = document.getElementById("deferral_ticket_invoice_b2b");
                    document.getElementById('loading_spinner').style.visibility = 'visible';

                    let url = "getDeferralForB2BClient/" + client_id;

                    getJSON('Document', url, {}, 'GET', {})
                        .then(function (res) {
                            tbody.innerHTML = "";

                            for (let i = 0; i < res.length; i++) {
                                const row = tbody.insertRow(tbody.rows.length);

                                const products = res[i].products || [];
                                const hasDiscount = products.some(p => Number(p.item_discount_value) > 0);

                                row.insertCell(0).innerHTML = `<input type="checkbox" class="form-check rowCheckbox" value="${res[i].id}"  onclick="uncheckSelectAll(this, 'selectAll')">`;
                                row.insertCell(1).innerText = res[i].ticket_key;
                                row.insertCell(2).innerText = res[i].total_gross_amount_after_discount + "€";
                                row.insertCell(3).innerText = res[i].insert_timestamp;

                                const discountCell = row.insertCell(4);
                                if (hasDiscount) {
                                    const discount_trans = `<?=$translations['personalized_discount']?>`;
                                    discountCell.innerHTML = `<i class="icon dripicons-tag text-success" data-bs-toggle="tooltip" title="${discount_trans}"></i>`;
                                } else {
                                    discountCell.innerHTML = ""; // lub np. `&nbsp;`
                                }

                                productDetails[res[i].ticket_key] = res[i].products;
                                const button = document.createElement('button');
                                button.className = 'btn btn-info';
                                button.type = 'button';
                                button.innerText = '<?=$translations['grant_discount']?>';
                                button.onclick = function () {
                                    const products = productDetails[res[i].ticket_key];
                                    showDiscountModal(res[i].id, products);
                                };
                                row.insertCell(5).appendChild(button);

                                const button_remark = document.createElement('button');
                                button_remark.className = 'btn btn-outline-secondary';
                                button_remark.type = 'button';
                                button_remark.innerText = '<?=$translations['remark']?>';
                                button_remark.onclick = function () {
                                    showRemarkDialog(res[i].id);
                                };
                                row.insertCell(6).appendChild(button_remark);

                            }
                            document.getElementById('loading_spinner').style.visibility = 'hidden';

                            const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
                            tooltips.forEach(t => new bootstrap.Tooltip(t));
                        })
                        .catch();
                }

            </script>

        <?php elseif ($action == "download"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['download_deferral_invoice'] ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body px-3 py-4-5">

                        <div class="row">
                            <div class="col-3"></div>
                            <div class="col-6">
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <a href="<?= ROOT ?>/Document/deferrals/pdf/<?= $id_invoice ?>"
                                           class="btn btn-success" role="button" target="_blank">
                                            <?= $translations['download'] ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($action == "generated"): ?>

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['generated_invoices'] ?></h4>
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
                    <?php if (!empty($messages)): ?>
                        <div class="row">
                            <div class="col-4"></div>
                            <div class="col-4">
                                <div class="alert alert-success text-center"
                                     role="alert"><?= implode("<br>", $messages) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-12">
                            <div class="row mt-5">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <label class="form-label" for="b2b_client">
                                        <?= $translations['b2b_client'] ?>
                                    </label>
                                    <select class="form-select" id="b2b_client" onchange="loadDeferrals(this.value)">
                                        <option value="-1"><?= $translations['select'] ?></option>
                                        <?php if (!empty($unique_b2b_clients)): ?>
                                            <?php foreach ($unique_b2b_clients as $client): ?>
                                                <option value="<?= $client['id'] ?>"><?= $client['name'] ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-5">
                            <table class="table table-hover">
                                <thead>
                                <th><?= $translations['number'] ?></th>
                                <th><?= $translations['established_date'] ?></th>
                                <th><?= $translations['due_date'] ?></th>
                                <th><?= $translations['days_left'] ?></th>
                                <th><?= $translations['value'] ?></th>
                                <th></th>
                                <th></th>
                                </thead>
                                <tbody id="deferrals_b2b"></tbody>
                            </table>
                        </div>

                    </div>
                </div>


            </div>
        </div>
    </div>

    <div class="modal fade text-left w-100" id="payment_modal" tabindex="-1" role="dialog"
         aria-labelledby="myModalLabel1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                            aria-label="Close">
                        <i data-feather="x"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <input type="hidden" id="id_invoice">
                            <label class="form-label" for="payment_date">
                                <?= $translations['payment_date'] ?>
                            </label>
                            <input type="date" class="form-control" id="payment_date">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success"
                            onclick="ChangeInvoiceStatus()"><?= $translations['save'] ?></button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bx bx-x d-block d-sm-none"></i>
                        <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>

    <script type="text/javascript">
        const payment_modal = new bootstrap.Modal(document.getElementById("payment_modal"), {});
        let selected_id_client = -1;


        function loadDeferrals(client_id) {
            const tbody = document.getElementById("deferrals_b2b");
            selected_id_client = client_id;

            getJSON('Document', "getDeferralsByB2BClient/" + client_id, {}, 'GET', {})
                .then(function (res) {

                    console.log(res)

                    tbody.innerHTML = "";

                    for (let i = 0; i < res.length; i++) {
                        const row = tbody.insertRow(tbody.rows.length);
                        if (res[i].was_paid === 0) {
                            row.classList.add('bg-light-danger');
                        }
                        row.insertCell(0).innerText = res[i].document_number;
                        row.insertCell(1).innerText = res[i].invoiced_date;
                        row.insertCell(2).innerText = res[i].due_date;
                        row.insertCell(3).innerText = res[i].days_left_to_pay;
                        row.insertCell(4).innerText = res[i].invoice_value;
                        row.insertCell(5).innerHTML = `<a href="<?=ROOT?>/Document/deferrals/pdf/${res[i].id}" class="btn btn-info" role="button"><?=$translations['pdf']?></a>`;

                        if (res[i].was_paid == 1) {
                            row.insertCell(6).innerText = "<?=$translations['paid']?>";
                        } else {
                            row.insertCell(6).innerHTML = `<button class="btn btn-outline-success" onclick="RunPaidDeferralModal(${res[i].id})"><?=$translations['payment']?></button>`;
                        }

                    }

                })
                .catch();
        }

        function RunPaidDeferralModal(id_invoice) {
            document.getElementById('id_invoice').value = id_invoice;
            payment_modal.show();
        }

        function ChangeInvoiceStatus() {
            const payment_date_input = document.getElementById('payment_date');
            const id_invoice_input = document.getElementById('id_invoice');


            if (id_invoice_input && id_invoice_input.value !== "") {
                const value = id_invoice_input.value;
                if (isNaN(value)) {
                    alert("<?=$translations['invalid_value']?>");
                    return
                }
            }

            if (payment_date_input && payment_date_input.value !== "") {
                const value = payment_date_input.value;
                const date = new Date(value);

                // Sprawdzenie, czy obiekt Date jest prawidłowy
                if (!date instanceof Date && isNaN(date)) {
                    alert("<?=$translations['invalid_date']?>");
                    return
                }
            } else {
                alert("<?=$translations['select_date']?>");
                return
            }


            const data = {
                id: id_invoice_input.value,
                date_of_payment: payment_date_input.value
            }

            getJSON('Document', 'paidDeferral', data, 'PATCH', {
                'Content-Type': 'application/json'
            })
                .then(function (res) {
                    showSnack(true);
                    payment_modal.hide();

                    if (res) {
                        loadDeferrals(selected_id_client)
                    }
                })
                .catch();
        }

    </script>

    <?php else: ?>

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['transactions'] ?></h4>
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

                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title"></h4>
                                    <p class="text-subtitle text-muted"></p>
                                </div>
                                <div class="card-body">

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>
</div>


<?php $this->view("page_components/footer"); ?>
