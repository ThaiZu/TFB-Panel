

<div class="page-heading">
    <h3><?= $translations['invoice'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if ($action == "pending"): ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="icon dripicons-warning me-2"></i><?= implode("<br>", $errors) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($messages)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="icon dripicons-checkmark me-2"></i><?= implode("<br>", $messages) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Główna karta -->
            <div class="card fb-card border-0">
                <div class="card-header fb-card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="icon dripicons-document-new text-primary" style="font-size:1.3rem"></i>
                        <h5 class="mb-0 fw-semibold"><?= $translations['not_generated_invoices'] ?></h5>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= ROOT ?>/Document/invoice/generated" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                            <i class="icon dripicons-list"></i>
                            <?= $translations['generated_invoices'] ?? 'Przegląd faktur' ?>
                        </a>
                    </div>
                </div>
                <div class="card-body fb-card-body p-4">

                    <!-- Taby B2B / B2C -->
                    <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link active" id="home-tab" data-bs-toggle="tab" href="#b2b"
                               role="tab" aria-controls="b2b" aria-selected="true">
                                <i class="icon dripicons-user me-1"></i><?= $translations['b2b_client'] ?>
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content" id="myTabContent">

                        <!-- TAB B2B -->
                        <div class="tab-pane fade show active" id="b2b" role="tabpanel" aria-labelledby="home-tab">

                            <div class="row g-4 mb-4">
                                <div class="col-lg-6">
                                    <label class="form-label fw-semibold text-uppercase small text-muted" for="b2b_client">
                                        <i class="icon dripicons-user me-1"></i><?= $translations['client'] ?>
                                    </label>
                                    <select class="form-select form-select-lg" id="b2b_client"
                                            onchange="loadKeyticketsB2B(this.value)">
                                        <option value="-1"><?= $translations['select'] ?></option>
                                        <?php if (!empty($b2b_clients)): ?>
                                            <?php foreach ($b2b_clients as $client): ?>
                                                <option value="<?= $client['id'] ?>"><?= $client['name'] ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-lg-4">
                                    <label class="form-label fw-semibold text-uppercase small text-muted" for="established_date_b2b">
                                        <i class="icon dripicons-calendar me-1"></i><?= $translations['established_date'] ?>
                                    </label>
                                    <input type="date" class="form-control form-control-lg" name="date"
                                           id="established_date_b2b" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-lg-2 d-flex align-items-end">
                                    <button class="btn btn-success btn-lg w-100 d-flex align-items-center justify-content-center gap-2"
                                            type="button"
                                            id="generate_invoice_b2b_btn"
                                            onclick="genInvoice(this, 'not_generated_ticket_invoice_b2b', 'b2b_client', 'established_date_b2b')">
                                        <i class="icon dripicons-document-new"></i>
                                        <span><?= $translations['generate'] ?></span>
                                    </button>
                                </div>
                            </div>

                            <div id="invoice_month_warning_b2b" class="alert alert-warning d-none" role="alert">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="icon dripicons-warning mt-1"></i>
                                    <div class="w-100">
                                        <div class="fw-semibold mb-1">Wybrano transakcje spoza bieżącego miesiąca.</div>
                                        <div class="small mb-3">
                                            Próbujesz wystawić fakturę dla niewłaściwego miesiąca. Zaznaczone transakcje mają datę z innego miesiąca niż bieżący. Czy na pewno chcesz kontynuować?
                                        </div>
                                        <div id="invoice_month_warning_details_b2b" class="small mb-3"></div>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="confirm_invoice_month_warning_b2b"
                                                   onchange="toggleInvoiceMonthConfirmButton()">
                                            <label class="form-check-label" for="confirm_invoice_month_warning_b2b">
                                                Potwierdzam, że chcę wystawić fakturę dla zaznaczonych transakcji.
                                            </label>
                                        </div>
                                        <button class="btn btn-warning" type="button" id="confirm_generate_invoice_b2b_btn"
                                                disabled onclick="confirmPendingInvoiceGeneration()">
                                            Potwierdzam i wygeneruj
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="mb-0 fw-semibold text-muted text-uppercase small">
                                    <i class="icon dripicons-list me-1"></i><?= $translations['ticket_key'] ?? 'Transakcje' ?>
                                </h6>
                            </div>
                            <div class="table-responsive">
                                <div class="table-responsive" tabindex="0"><table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                    <tr>
                                        <th style="width:40px">
                                            <input type="checkbox" class="form-check-input" id="selectAllB2B"
                                                   onclick="toggleSelectAll(this, 'not_generated_ticket_invoice_b2b')">
                                        </th>
                                        <th><?= $translations['ticket_key'] ?></th>
                                        <th><?= $translations['total'] ?></th>
                                        <th><?= $translations['transaction_date'] ?></th>
                                    </tr>
                                    </thead>
                                    <tbody id="not_generated_ticket_invoice_b2b"></tbody>
                                </table></div>
                            </div>

                            <div id="empty_state_b2b" class="text-center py-5">
                                <i class="icon dripicons-user text-muted" style="font-size:3rem;opacity:.3"></i>
                                <p class="text-muted mt-3"><?= $translations['select'] ?? 'Wybierz klienta B2B, aby wyświetlić transakcje' ?></p>
                            </div>

                        </div>
                    </div>

                </div>
            </div>



            <script type="text/javascript">

                const pendingInvoiceClientSelect = document.getElementById('b2b_client');
                const clientNameOrder = new Intl.Collator(document.documentElement.lang || undefined, {
                    sensitivity: 'base'
                });
                const clientOptions = Array.from(pendingInvoiceClientSelect.options).slice(1);
                clientOptions.sort((left, right) => clientNameOrder.compare(left.text.trim(), right.text.trim()));
                pendingInvoiceClientSelect.append(...clientOptions);

                function toggleSelectAll(chck, tbody_id) {
                    const rows = document.getElementById(tbody_id).rows;
                    hideInvoiceMonthWarning();

                    for (let i = 0; i < rows.length; i++) {
                        let input_checkbox = rows[i].cells[0].querySelector('input[type=checkbox]');
                        input_checkbox.checked = chck.checked && input_checkbox.dataset.webshopInvoice !== "1";
                    }
                }

                function uncheckSelectAll(chck, main_chck_id) {
                    const selectAllChck = document.getElementById(main_chck_id);
                    hideInvoiceMonthWarning();
                    if (!chck.checked) {
                        selectAllChck.checked = false;
                    }
                }

                let pendingInvoiceGeneration = null;

                function genInvoice(btn, tbody_name, select_name, date_input) {
                    hideInvoiceMonthWarning();

                    const selectedClient = document.getElementById(select_name).value;
                    const checked = document.getElementById(tbody_name).querySelectorAll('input[type="checkbox"]:checked');
                    let elements = [];
                    for (let i = 0; i < checked.length; i++) {
                        elements.push(checked[i].value);
                    }

                    if (selectedClient === "-1") {
                        alert("<?=$translations['select_client']?>");
                        return;
                    }

                    if (elements.length == 0) {
                        alert("<?=$translations['select_ticket_keys']?>");
                        btn.disabled = false;
                        return;
                    }

                    if (checked.length > 1 && [...checked].some(ticket => ticket.dataset.webshopInvoice === "1")) {
                        alert(<?=json_encode($translations['webshop_invoice_separate'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>);
                        return;
                    }

                    const data = {
                        id_client: selectedClient,
                        transactions: elements,
                        invoiced_date: document.getElementById(date_input).value
                    }

                    const invalidMonthTransactions = getTransactionsOutsideInvoiceMonth(checked, date_input);
                    if (invalidMonthTransactions.length > 0) {
                        pendingInvoiceGeneration = {
                            btn: btn,
                            data: data
                        };
                        showInvoiceMonthWarning(invalidMonthTransactions);
                        return;
                    }

                    sendInvoiceGenerationRequest(btn, data);
                }

                function confirmPendingInvoiceGeneration() {
                    const confirmationCheckbox = document.getElementById('confirm_invoice_month_warning_b2b');
                    if (!pendingInvoiceGeneration || !confirmationCheckbox.checked) {
                        return;
                    }

                    const generation = pendingInvoiceGeneration;
                    pendingInvoiceGeneration = null;
                    hideInvoiceMonthWarning();
                    sendInvoiceGenerationRequest(generation.btn, generation.data);
                }

                function sendInvoiceGenerationRequest(btn, data) {
                    btn.disabled = true;

                    getJSON('Document', 'generateInvoiceFromTicket', data, 'POST', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            if (res.success) {
                                showSnack(res.success)
                                setTimeout(() => location.reload(), 1000);

                                // location.reload();
                            }

                            // if(res.success){
                            //     location.href = `download/${res.inserted_id}`;
                            // }
                            // btn.disabled = false;
                        })
                        .catch();
                }

                function getTransactionsOutsideInvoiceMonth(checked, invoiceDateInputId) {
                    const invoiceYearMonth = getTransactionYearMonth(document.getElementById(invoiceDateInputId).value);
                    const invalidTransactions = [];

                    if (!invoiceYearMonth) {
                        return invalidTransactions;
                    }

                    for (let i = 0; i < checked.length; i++) {
                        const checkbox = checked[i];
                        const transactionYearMonth = getTransactionYearMonth(checkbox.dataset.transactionDate);

                        if (transactionYearMonth && transactionYearMonth !== invoiceYearMonth) {
                            const row = checkbox.closest('tr');
                            invalidTransactions.push({
                                ticketKey: row ? row.cells[1].innerText : checkbox.value,
                                date: checkbox.dataset.transactionDate,
                                yearMonth: transactionYearMonth,
                                invoiceYearMonth: invoiceYearMonth
                            });
                        }
                    }

                    return invalidTransactions;
                }

                function getTransactionYearMonth(transactionDate) {
                    const match = (transactionDate || '').match(/^(\d{4})-(\d{2})/);
                    return match ? `${match[1]}-${match[2]}` : null;
                }

                function showInvoiceMonthWarning(invalidTransactions) {
                    const warning = document.getElementById('invoice_month_warning_b2b');
                    const details = document.getElementById('invoice_month_warning_details_b2b');
                    const confirmationCheckbox = document.getElementById('confirm_invoice_month_warning_b2b');

                    confirmationCheckbox.checked = false;
                    toggleInvoiceMonthConfirmButton();

                    const uniqueMonths = [...new Set(invalidTransactions.map(transaction => transaction.yearMonth))].join(', ');
                    const invoiceYearMonth = invalidTransactions[0].invoiceYearMonth;
                    details.innerHTML = `Miesiąc daty wystawienia: <strong>${invoiceYearMonth}</strong>. Miesiące w zaznaczonych transakcjach spoza tego okresu: <strong>${uniqueMonths}</strong>.`;
                    warning.classList.remove('d-none');
                    warning.scrollIntoView({behavior: 'smooth', block: 'center'});
                }

                function hideInvoiceMonthWarning() {
                    const warning = document.getElementById('invoice_month_warning_b2b');
                    const confirmationCheckbox = document.getElementById('confirm_invoice_month_warning_b2b');

                    pendingInvoiceGeneration = null;
                    if (warning) {
                        warning.classList.add('d-none');
                    }
                    if (confirmationCheckbox) {
                        confirmationCheckbox.checked = false;
                    }
                    toggleInvoiceMonthConfirmButton();
                }

                function toggleInvoiceMonthConfirmButton() {
                    const confirmationCheckbox = document.getElementById('confirm_invoice_month_warning_b2b');
                    const confirmButton = document.getElementById('confirm_generate_invoice_b2b_btn');

                    if (confirmButton) {
                        confirmButton.disabled = !confirmationCheckbox || !confirmationCheckbox.checked;
                    }
                }

                function loadKeyticketsB2B(client_id) {
                    const tbody = document.getElementById('not_generated_ticket_invoice_b2b');
                    const inputDate = document.getElementById('established_date_b2b');
                    hideInvoiceMonthWarning();

                    let url = "getNonGeneratedInvoiceTicketByClient/" + client_id;

                    getJSON('Document', url, {}, 'GET', {})
                        .then(function (res) {

                            tbody.innerHTML = "";
                            let maxDate = null;

                            for (let i = 0; i < res.length; i++) {
                                const row = tbody.insertRow(tbody.rows.length);
                                row.insertCell(0).innerHTML = `<input type="checkbox" class="form-check" value="${res[i].id}" data-transaction-date="${res[i].insert_timestamp}" data-webshop-invoice="${res[i].webshop_invoice_request ? 1 : 0}" onclick="uncheckSelectAll(this, 'selectAllB2B')">`;
                                row.insertCell(1).innerText = res[i].ticket_key + (res[i].webshop_invoice_request ? " · Webshop" : "");
                                row.insertCell(2).innerText = res[i].total_gross_amount_after_discount;
                                row.insertCell(3).innerText = res[i].insert_timestamp;

                                const currentDate = new Date(res[i].insert_timestamp);
                                if (!maxDate || currentDate > maxDate) {
                                    maxDate = currentDate;
                                }
                            }

                            if (maxDate) {
                                // Format to yyyy-mm-dd
                                const formattedDate = maxDate.toISOString().split('T')[0];
                                inputDate.value = formattedDate;
                            } else {
                                inputDate.value = "";
                            }
                        })
                        .catch();
                }

            </script>

        <?php elseif ($action == "download"): ?>

            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="card fb-card border-0 text-center">
                        <div class="card-body fb-card-body py-5 px-4">
                            <div class="mb-4">
                                <div class="rounded-circle bg-light-success d-inline-flex align-items-center justify-content-center mb-3"
                                     style="width:80px;height:80px">
                                    <i class="icon dripicons-document text-success" style="font-size:2.2rem"></i>
                                </div>
                                <h5 class="fw-semibold mb-1"><?= $translations['generated_invoices'] ?></h5>
                                <p class="text-muted small mb-0"><?= $translations['invoice_ready'] ?? 'Faktura jest gotowa do pobrania' ?></p>
                            </div>

                            <a href="<?= ROOT ?>/Document/invoice/pdf/<?= $id_invoice ?>"
                               class="btn btn-success btn-lg w-100 d-flex align-items-center justify-content-center gap-2 mb-3"
                               role="button" target="_blank">
                                <i class="icon dripicons-download"></i>
                                <?= $translations['download'] ?>
                            </a>

                            <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
                                <a href="<?= ROOT ?>/Document/invoice/pending" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                                    <i class="icon dripicons-document-new"></i>
                                    <?= $translations['generate_next'] ?? 'Generuj kolejną' ?>
                                </a>
                                <a href="<?= ROOT ?>/Document/invoice/generated" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
                                    <i class="icon dripicons-list"></i>
                                    <?= $translations['generated_invoices'] ?? 'Wygenerowane faktury' ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($action == "edit"): ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?= $translations['edit_invoice'] ?></h4>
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

                        <div class="row">
                            <div class="col-2"></div>
                            <div class="col-8">

                                <form method="POST">

                                    <div class="row">
                                        <div class="col-6">
                                            <label class="form-label" for="document_number">
                                                <?= $translations['document_number'] ?>
                                            </label>
                                            <div class="form-control" id="document_number"
                                                 readonly><?= $invoice_data['document_number'] ?></div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label" for="document_number">
                                                <?= $translations['invoice_number'] ?>
                                            </label>
                                            <div class="form-control" id="document_number"
                                                 readonly><?= $invoice_data['invoice_number'] ?></div>
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-6">
                                            <label class="form-label" for="reference_comment">
                                                <?= $translations['reference'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="reference_comment"
                                                   name="reference_comment"
                                                   value="<?= $invoice_data['reference_comment'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-5">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="consignor_name">
                                                <?= $translations['consignor_name'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignor_name"
                                                   name="consignor_name" value="<?= $invoice_data['consignor_name'] ?>">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="consignor_phone">
                                                <?= $translations['phone'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignor_phone"
                                                   name="consignor_phone"
                                                   value="<?= $invoice_data['consignor_phone'] ?>">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="consignor_tax_number">
                                                <?= $translations['tax_number'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignor_tax_number"
                                                   name="consignor_tax_number"
                                                   value="<?= $invoice_data['consignor_tax_number'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="consignor_address_1">
                                                <?= $translations['address_1'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignor_address_1"
                                                   name="consignor_address_1"
                                                   value="<?= $invoice_data['consignor_address_1'] ?>">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="consignor_address_2">
                                                <?= $translations['address_2'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignor_address_2"
                                                   name="consignor_address_2"
                                                   value="<?= $invoice_data['consignor_address_2'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-8">
                                            <label class="form-label" for="consignor_bank">
                                                <?= $translations['bank_number'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignor_bank"
                                                   name="consignor_bank" value="<?= $invoice_data['consignor_bank'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-5">
                                        <div class="col-6">
                                            <label class="form-label" id="consignee_name">
                                                <?= $translations['consignee_name'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignee_name"
                                                   name="consignee_name" value="<?= $invoice_data['consignee_name'] ?>">
                                        </div>
                                        <div class="col-3">
                                            <label class="form-label" id="consignee_tax_number">
                                                <?= $translations['tax_number'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignee_tax_number"
                                                   name="consignee_tax_number"
                                                   value="<?= $invoice_data['consignee_tax_number'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-5">
                                        <div class="col-6">
                                            <label class="form-label" id="consignee_address_1">
                                                <?= $translations['address_1'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignee_address_1"
                                                   name="consignee_address_1"
                                                   value="<?= $invoice_data['consignee_address_1'] ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label" id="consignee_address_2">
                                                <?= $translations['address_2'] ?>
                                            </label>
                                            <input type="text" class="form-control" id="consignee_address_2"
                                                   name="consignee_address_2"
                                                   value="<?= $invoice_data['consignee_address_2'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-12 col-md-6">
                                            <button class="btn btn-warning"><?= $translations['edit'] ?></button>
                                        </div>
                                    </div>

                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($action == "generated"): ?>

            <style>
                td.dataTables-empty {
                    text-align: center;
                }
            </style>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?= $translations['invoices'] ?></h4>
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

                        <div class="row">
                            <div class="col-12">
                                <div class="row">
                                    <div class="col-12">
                                        <ul class="nav nav-tabs" id="myTab" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <a class="nav-link active" id="home-tab" data-bs-toggle="tab"
                                                   href="#b2b"
                                                   role="tab" aria-controls="home" aria-selected="true"><i
                                                            class="icon dripicons-briefcase mx-3"></i> <?= $translations['b2b_client'] ?>
                                                </a>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <a class="nav-link" id="profile-tab" data-bs-toggle="tab" href="#all"
                                                   role="tab" aria-controls="profile" aria-selected="false"><i
                                                            class="icon dripicons-user-group mx-3"></i><?= $translations['all'] ?>
                                                </a>
                                            </li>
                                        </ul>


                                        <div class="tab-content" id="myTabContent">
                                            <div class="tab-pane fade show active" id="b2b" role="tabpanel"
                                                 aria-labelledby="home-tab">

                                                <div class="row">
                                                    <div class="col-6">
                                                        <div class="row mt-5">
                                                            <div class="col-7">
                                                                <label class="form-label" for="b2b_client">
                                                                    <?= $translations['client'] ?>
                                                                </label>
                                                                <select class="form-select choices" id="b2b_client"
                                                                        onchange="loadInvoices(this.value, 'b2b_invoices', 'b2b_invoice_dates')">
                                                                    <option value="-1"><?= $translations['select'] ?></option>
                                                                    <?php if (!empty($unique_b2b_clients)): ?>
                                                                        <?php foreach ($unique_b2b_clients as $client): ?>
                                                                            <option value="<?= $client->getId(); ?>"><?= $client->getCompanyName(); ?></option>
                                                                        <?php endforeach; ?>
                                                                    <?php endif; ?>
                                                                </select>
                                                            </div>
                                                            <div class="col-5">
                                                                <label class="form-label" for="b2b_invoice_dates">
                                                                    <?= $translations['date'] ?>
                                                                </label>
                                                                <select class="form-select"
                                                                        id="b2b_invoice_dates"
                                                                        onchange="filterTable(this, 'b2b_invoices', 3, true)">
                                                                    <option value="-1"><?= $translations['select'] ?></option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-5">
                                                    <div class="col-11">
                                                        <span class="float-end">
                                                             <input type="checkbox" class="form-check-input"
                                                                    id="showPaid_b2b"
                                                                    onchange="loadInvoices(document.getElementById('b2b_client').value,'b2b_invoices','b2b_invoice_dates')">
                                                            <label class="form-check-label"
                                                                   for="showPaid_b2b"><?= $translations['show_paid'] ?></label>
                                                        </span>
                                                    </div>
                                                    <div class="col-12">
                                                        <div class="table-responsive" tabindex="0"><table class="table table-hover text-sm" id="b2b_invoices_table">
                                                            <thead>
                                                            <th style="width: 3%"><input type="checkbox"
                                                                                         class="form-check"
                                                                                         id="selectAll"
                                                                                         onclick="toggleSelectAll(this, 'b2b_invoices')">
                                                            </th>
                                                            <th style="width: 3%"></th>
                                                            <th style="width: 15%"><?= $translations['number'] ?></th>
                                                            <th style="width: 20%"><?= $translations['established_date'] ?></th>
                                                            <th style="width: 10%"><?= $translations['payment_date'] ?></th>
                                                            <th style="width: 10%"><?= $translations['amount'] ?></th>
                                                            <th style="width: 5%"></th>
                                                            <th style="width: 5%"></th>
                                                            <th style="width: 5%"></th>
                                                            <th style="width: 5%"></th>
                                                            <th style="width: 5%"><?=$translations['peppol_status']?></th>
                                                            </thead>
                                                            <tbody id="b2b_invoices">
                                                            </tbody>
                                                        </table></div>
                                                    </div>
                                                </div>

                                                <div class="row mt-3">
                                                    <div class="col-12">
                                                        <button class="btn btn-outline-dark"
                                                                onclick="GetGroupedInvoices('b2b_invoices', this)"><?= $translations['get_grouped_invoices'] ?></button>
                                                    </div>
                                                </div>

                                            </div>

                                            <!-- all -->
                                            <div class="tab-pane fade" id="all" role="tabpanel"
                                                 aria-labelledby="profile-tab">

                                                <div class="row mt-5">
                                                    <div class="col-3">
                                                        <label class="form-label" for="invoice_datepicker">
                                                            <?= $translations['day'] ?>
                                                        </label>
                                                        <select class="form-select choices" id="invoice_date"
                                                                onchange="loadInvoicesByDate(this)">
                                                            <option value="-1"><?= $translations['select'] ?></option>
                                                            <?php if (!empty($invoice_dates)): ?>
                                                                <?php foreach ($invoice_dates as $invoice_date): ?>
                                                                    <option value="<?= $invoice_date ?>"><?= $invoice_date ?></option>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-3">
                                                        <label class="form-label" for="invoice_month">
                                                            <?= $translations['year_month'] ?>
                                                        </label>
                                                        <select class="form-select choices" id="invoice_month"
                                                                onchange="loadInvoicesByDate(this)">
                                                            <option value="-1"><?= $translations['select'] ?></option>
                                                            <?php if (!empty($invoice_year_months)): ?>
                                                                <?php foreach ($invoice_year_months as $invoice_year_month): ?>
                                                                    <option value="<?= $invoice_year_month ?>"><?= $invoice_year_month ?></option>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-3">
                                                        <label class="form-label" for="invoice_year">
                                                            <?= $translations['year'] ?>
                                                        </label>
                                                        <select class="form-select choices" id="invoice_year"
                                                                onchange="loadInvoicesByDate(this)">
                                                            <option value="-1"><?= $translations['select'] ?></option>
                                                            <?php if (!empty($invoice_years)): ?>
                                                                <?php foreach ($invoice_years as $invoice_year): ?>
                                                                    <option value="<?= $invoice_year ?>"><?= $invoice_year ?></option>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="row mt-5">
                                                    <div class="col-12">
                                                        <span class="float-end">
                                                            <input type="checkbox" class="form-check-input"
                                                                   id="showPaid_all"
                                                                   onchange="loadInvoicesByDateAndPaidStatus()">
                                                            <label class="form-check-label"
                                                                   for="showPaid_all"><?= $translations['show_paid'] ?></label>
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="row mt-5">
                                                    <div class="col-12">
                                                        <div class="table-responsive" tabindex="0"><table class="table table-hover text-sm" id="invoices_table">
                                                            <colgroup>
                                                                <col style="width: 3%">
                                                                <col style="width: 3%">
                                                                <col style="width: 19%">
                                                                <col style="width: 15%">
                                                                <col style="width: 10%">
                                                                <col style="width: 10%">
                                                                <col style="width: 10%">
                                                                <col style="width: 5%">
                                                                <col style="width: 5%">
                                                                <col style="width: 5%">
                                                                <col style="width: 5%">
                                                                <col style="width: 10%">
                                                                <col style="width: 10%">
                                                            </colgroup>
                                                            <thead>
                                                            <tr>
                                                                <th><input type="checkbox" class="form-check"
                                                                           id="selectAll"
                                                                           onclick="toggleSelectAll(this, 'invoices')">
                                                                </th>
                                                                <th></th>
                                                                <th><?= $translations['client'] ?></th>
                                                                <th><?= $translations['number'] ?></th>
                                                                <th><?= $translations['established_date'] ?></th>
                                                                <th><?= $translations['payment_date'] ?></th>
                                                                <th><?= $translations['amount'] ?></th>
                                                                <th></th>
                                                                <th></th>
                                                                <th></th>
                                                                <th></th>
                                                                <th></th>
                                                                <th><?=$translations['peppol_status']?></th>
                                                            </tr>
                                                            </thead>
                                                            <tbody id="invoices">
                                                            </tbody>
                                                        </table></div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-12">
                                                        <button class="btn btn-outline-dark"
                                                                onclick="GetGroupedInvoices('invoices', this)"><?= $translations['get_grouped_invoices'] ?></button>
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



            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <link href="<?= ROOT ?>/assets/css/datatables/jquery.dataTables.min.css" rel="stylesheet" />
            <script src="<?= ROOT ?>/assets/js/datatables/jquery.dataTables.min.js"></script>

            <script type="text/javascript">
                const payment_modal = new bootstrap.Modal(document.getElementById("payment_modal"), {});

                //let b2b_invoices = document.querySelector('#b2b_invoices_table');
                //let dataTableB2B = new simpleDatatables.DataTable(b2b_invoices, {
                //    perPage: 25,
                //    perPageSelect: false,
                //    searchable: true,
                //    sortable: true,
                //    labels: {
                //        placeholder: "<?php //=$translations['search_for_name']?>//",
                //        noRows: "<?php //=$translations['no_data_found']?>//",
                //        info: "<?php //=$translations['showing']?>// {start} - {end} <?php //=$translations['of']?>// {rows} <?php //=$translations['entries']?>//",
                //    },
                //});

                $(document).ready(function () {
                    const dtOptions = {
                        paging: true,
                        pageLength: 25,
                        searching: true,
                        info: true,
                        ordering: true,
                        language: {
                            search: "<?= $translations['search_for_name'] ?>:",
                            lengthMenu: "<?= $translations['showing'] ?> _MENU_",
                            info: "<?= $translations['showing'] ?> _START_–_END_ <?= $translations['of'] ?> _TOTAL_ <?= $translations['entries'] ?>",
                            infoEmpty: "<?= $translations['no_data_found'] ?>",
                            zeroRecords: "<?= $translations['no_data_found'] ?>"
                        }
                    };

                    window.dataTableB2B = $('#b2b_invoices_table').DataTable(dtOptions);
                    window.dataTableInv = $('#invoices_table').DataTable(dtOptions);
                });



                //let b2c_invoices = document.querySelector('#b2c_invoices_table');
                //let dataTableB2C = new simpleDatatables.DataTable(b2c_invoices, {
                //    perPage: 25,
                //    perPageSelect: false,
                //    searchable: true,
                //    sortable: true,
                //    labels: {
                //        placeholder: "<?php //=$translations['search_for_name']?>//",
                //        noRows: "<?php //=$translations['no_data_found']?>//",
                //        info: "<?php //=$translations['showing']?>// {start} - {end} <?php //=$translations['of']?>// {rows} <?php //=$translations['entries']?>//",
                //    },
                //});
                //
                //let invoices = document.querySelector('#invoices_table');
                //let dataTableInv = new simpleDatatables.DataTable(invoices, {
                //    perPage: 25,
                //    perPageSelect: false,
                //    searchable: true,
                //    sortable: true,
                //    labels: {
                //        placeholder: "<?php //=$translations['search_for_name']?>//",
                //        noRows: "<?php //=$translations['no_data_found']?>//",
                //        info: "<?php //=$translations['showing']?>// {start} - {end} <?php //=$translations['of']?>// {rows} <?php //=$translations['entries']?>//",
                //    },
                //});


                $('#selectAll').on('change', function () {
                    var checked = $(this).prop('checked');
                    window.dataTableB2B.cells(null, 0).every(function () {
                        var cell = this.node();
                        $(cell).find('input[type="checkbox"]').prop('checked', checked);
                    });
                });

                // function getCheckedIdInvoices(tbody_id) {
                //     const tbodyElement = document.getElementById(tbody_id);
                //     if (!tbodyElement) {
                //         return [];
                //     }
                //     const checkedCheckboxes = tbodyElement.querySelectorAll('input[type="checkbox"]:checked');
                //     return Array.from(checkedCheckboxes).map(checkbox => checkbox.value);
                // }

                // function getCheckedIdInvoices() {
                //     var data = window.dataTableB2B
                //         .rows(function (idx, data, node) {
                //             return $(node).find('input[type="checkbox"]').prop('checked');
                //         })
                //         .data()
                //         .toArray();
                //
                //     // jeśli checkbox ma `value="${inv.id}"`, można wyciągnąć:
                //     return data.map(row => $(row[0]).val());
                // }

                function getCheckedIdInvoices(tbody_id) {
                    const tableMap = {
                        'b2b_invoices': dataTableB2B,
                        'invoices': dataTableInv
                    };
                    const dt = tableMap[tbody_id];
                    if (!dt) return [];

                    const data = dt
                        .rows((idx, data, node) => $(node).find('input[type="checkbox"]').prop('checked'))
                        .data()
                        .toArray();

                    return data.map(row => {
                        const el = document.createElement('div');
                        el.innerHTML = row[0];
                        return el.querySelector('input')?.value ?? null;
                    }).filter(Boolean);
                }

                function GetGroupedInvoices(tbody_id, btn) {
                    const ids = getCheckedIdInvoices(tbody_id)

                    btn.innerHTML = `<div class="col-12">
                                                <div class="spinner-border" role="status" id="id_loading_keytickets_spinner">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                                </div>
                                            </div>`;
                    btn.disabled = true;

                    getPDF('Document', "getGroupedInvoices", ids, 'POST', {
                        'Content-Type': 'application/json'
                    })
                        .then(blob => {
                            const url = window.URL.createObjectURL(blob);
                            const link = document.createElement('a');
                            link.href = url;
                            link.setAttribute('download', 'invoices.zip');
                            document.body.appendChild(link);
                            link.click();
                            link.parentNode.removeChild(link);

                            btn.innerHTML = "<?=$translations['get_grouped_invoices']?>";
                            btn.disabled = false;

                        })
                        .catch(error => {
                            console.error('Błąd podczas pobierania pliku PDF:', error)
                            btn.innerHTML = "<?=$translations['get_grouped_invoices']?>";
                            btn.disabled = false;

                        });

                }

                // function toggleSelectAll(chck, tbody_id) {
                //     const rows = document.getElementById(tbody_id).rows;
                //
                //     for (let i = 0; i < rows.length; i++) {
                //         let input_checkbox = rows[i].cells[0].querySelector('input[type=checkbox]');
                //         input_checkbox.checked = chck.checked;
                //     }
                // }

                function toggleSelectAll(chck, tbody_id) {
                    const tableMap = {
                        'b2b_invoices': dataTableB2B,
                        'invoices': dataTableInv
                    };

                    const dt = tableMap[tbody_id];
                    if (!dt) return;

                    const checked = chck.checked;
                    dt.cells(null, 0).every(function () {
                        const cell = this.node();
                        $(cell).find('input[type="checkbox"]').prop('checked', checked);
                    });
                }

                // function uncheckSelectAll(chck, main_chck_id) {
                //     document.getElementById('selectAll').checked = false;
                //
                //     const selectAllChck = document.getElementById(main_chck_id);
                //     if (!chck.checked) {
                //         selectAllChck.checked = false;
                //     }
                // }

                function uncheckSelectAll(chck, main_chck_id) {
                    if (!chck.checked) {
                        const selectAll = document.getElementById(main_chck_id);
                        if (selectAll) selectAll.checked = false;
                    }
                }

                function loadInvoices(client_id, tbody_id, date_select_id) {
                    if (client_id === "-1") {
                        return;
                    }

                    const showPaidEl = document.getElementById('showPaid_' + tbody_id.split('_')[0]);
                    const showPaid = showPaidEl ? showPaidEl.checked : false;
                    const tbody = document.getElementById(tbody_id);
                    tbody.innerHTML = '';
                    const dateSelect = document.getElementById(date_select_id);

                    const uniqueDates = new Set();

                    getJSON('Document', "getClientInvoices/" + client_id, {}, 'GET', {})
                        .then(function (res) {
                            // filter unpaid invoices unless showPaid is true
                            const list = res.filter(inv => showPaid || inv.was_paid === 0);
                            // Wyczyść daty
                            for (var i = dateSelect.options.length - 1; i > 0; i--) {
                                dateSelect.remove(i);
                            }


                            const data = list.map(inv => {
                                const dateWithoutTime = inv.invoiced_date.split(' ')[0];
                                uniqueDates.add(dateWithoutTime);

                                let invoice_type_icon = `<i class="icon dripicons-wallet"></i>`;
                                if (inv.deferral_invoice === 1) {
                                    invoice_type_icon = `<i class="icon dripicons-time-reverse"></i>`;
                                }


                                return [
                                    `<input type="checkbox" class="form-check rowCheckbox" value="${inv.id}" onclick="uncheckSelectAll(this, 'selectAll')">`,
                                    invoice_type_icon,
                                    inv.invoice_number,
                                    dateWithoutTime,
                                    inv.due_date == null ? "-" : inv.due_date,
                                    inv.invoice_value_after_corrections + " €",
                                    `<a href="<?=ROOT?>/Document/invoice/pdf/${inv.id}" class="btn btn-info btn-sm"><?=$translations['pdf']?></a>`,
                                    `<a href="<?=ROOT?>/Document/invoice/edit/${inv.id}" class="btn btn-secondary btn-sm"><?=$translations['edit']?></a>`,
                                    inv.was_paid === 1
                                        ? "<?=$translations['paid']?>"
                                        : `<button class="btn btn-outline-success btn-sm" onclick="RunPaidDeferralModal(${inv.id})"><?=$translations['payment']?></button>`,
                                    `<a href="<?=ROOT?>/invoices/${inv.id}/credit-note" class="btn btn-info btn-sm"><?=$translations['credit_note']?></a>`,
                                    inv.was_sent_peppol === 1
                                        ? "<?=$translations['sent']?>"
                                        : `<button class="btn btn-outline-dark btn-sm" onclick="SendByPeppol(${inv.id})"><?=$translations['send_by_peppol']?></button>`
                                ];
                            });

                            const dt = tbody_id === 'b2b_invoices' ? dataTableB2B : dataTableB2C;
                            dt.clear();
                            if (data.length) dt.rows.add(data);
                            dt.draw();

                            // Dodaj daty do selecta
                            const sortedDates = Array.from(uniqueDates).sort((a, b) => new Date(b) - new Date(a));
                            sortedDates.forEach(date => {
                                const option = document.createElement("option");
                                option.value = date;
                                option.text = date;
                                dateSelect.appendChild(option);
                            });
                        })
                        .catch();
                }

                function sendInvoiceByEmail(id_invoice, btn) {
                    const data = {
                        id_invoice: id_invoice
                    };

                    btn.disabled = true;
                    btn.innerHTML = `
                    <div class="spinner-border" style="width: 1rem; height: 1rem;" role="status">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                                </div>`;

                    getJSON('Document', 'sendInvoiceByEmail', data, 'POST', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            showSnack(res);
                            btn.disabled = false;
                            btn.innerHTML = `<?=$translations['email']?>`;

                            if (res) {
                                btn.parentNode.nextSibling.nextSibling.innerText = "<?=$translations['sent']?>";
                            }
                        })
                        .catch();
                }

                function resetDatesSelects(id_not_cleanable) {
                    let selects_id = ['invoice_date',
                        'invoice_month',
                        'invoice_year']
                    selects_id = selects_id.filter(item => item !== id_not_cleanable);

                    for (let i = 0; i < selects_id.length; i++) {
                        document.getElementById(selects_id[i]).selectedIndex = 0;
                    }
                }

                function clearDataTable(dt) {
                    // Ile wierszy trzyma instancja:
                    const rowCount = dt.data.length;
                    if (rowCount === 0) return;

                    // Usuń wszystkie wiersze przez przekazanie listy indeksów
                    const allIdx = Array.from({ length: rowCount }, (_, i) => i);
                    dt.rows().remove(allIdx);
                    dt.refresh(); // odśwież render
                }

                function loadInvoicesByDateAndPaidStatus() {
                    if (document.getElementById('invoice_date').value !== "-1") {
                        loadInvoicesByDate(document.getElementById('invoice_date'));
                    } else if (document.getElementById('invoice_month').value !== "-1") {
                        loadInvoicesByDate(document.getElementById('invoice_month'));
                    } else if (document.getElementById('invoice_year').value !== "-1") {
                        loadInvoicesByDate(document.getElementById('invoice_year'));
                    }
                }

                function loadInvoicesByDate(select) {
                    if (select.id == "invoice_date") {
                        document.getElementById('invoice_month').choices.setChoiceByValue("-1");
                        document.getElementById('invoice_year').choices.setChoiceByValue("-1");
                    } else if (select.id == "invoice_month") {
                        document.getElementById('invoice_date').choices.setChoiceByValue("-1");
                        document.getElementById('invoice_year').choices.setChoiceByValue("-1");
                    } else if (select.id == "invoice_year") {
                        document.getElementById('invoice_date').choices.setChoiceByValue("-1");
                        document.getElementById('invoice_month').choices.setChoiceByValue("-1");
                    }

                    clearDataTable(dataTableInv);

                    const showPaid = document.getElementById('showPaid_all').checked;
                    const dt = dataTableInv;
                    dt.clear().draw();
                    resetDatesSelects(select.id);

                    getJSON('Document', "getInvoicesByDate/" + select.value, {}, 'GET', {})
                        .then(function (res) {
                            const filteredRes = res.filter(inv => showPaid || inv.was_paid === 0);

                            const data = filteredRes.map(inv => {
                                let invoice_type_icon = `<i class="icon dripicons-wallet"></i>`;
                                if (inv.deferral_invoice === 1) {
                                    invoice_type_icon = `<i class="icon dripicons-time-reverse"></i>`;
                                }

                                return [
                                    `<input type="checkbox" class="form-check rowCheckbox" value="${inv.id}" onclick="uncheckSelectAll(this, 'selectAll_invoices')">`,
                                    invoice_type_icon,
                                    inv.consignee_name,
                                    inv.invoice_number,
                                    inv.invoiced_date.split(' ')[0],
                                    inv.due_date == null ? "-" : inv.due_date,
                                    inv.invoice_value_after_corrections + " €",
                                    `<a href=\"<?=ROOT?>/Document/invoice/pdf/${inv.id}\" class=\"btn btn-info btn-sm\"><?= $translations['pdf'] ?></a>`,
                                    `<a href=\"<?=ROOT?>/Document/invoice/edit/${inv.id}\" class=\"btn btn-secondary btn-sm\"><?= $translations['edit'] ?></a>`,
                                    inv.was_paid === 1
                                        ? "<?= $translations['paid'] ?>"
                                        : `<button class=\"btn btn-outline-success btn-sm\" onclick=\"RunPaidDeferralModal(${inv.id})\"><?= $translations['payment'] ?></button>`,
                                    `<button class=\"btn btn-outline-warning btn-sm\" onclick=\"sendInvoiceByEmail(${inv.id}, this)\"><?= $translations['email'] ?></button>`,
                                    `<a href=\"<?=ROOT?>/invoices/${inv.id}/credit-note\" class=\"btn btn-info btn-sm\"><?= $translations['credit_note'] ?></a>`,
                                    inv.was_sent_peppol === 1
                                        ? "<?=$translations['sent']?>"
                                        : `<button class="btn btn-outline-dark btn-sm" onclick="SendByPeppol(${inv.id})"><?=$translations['send_by_peppol']?></button>`
                                ];
                            });

                            if (data.length) dt.rows.add(data);
                            dt.draw();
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


                    const id_invoice = id_invoice_input.value;
                    const data = {
                        id: id_invoice,
                        date_of_payment: payment_date_input.value
                    }

                    api(`/ajax/invoices/${id_invoice}`, {
                        method: "PATCH",
                        data
                    })
                        .then(function (res) {
                            showSnack(res.ok);
                            payment_modal.hide();

                            if (res.ok) {
                                // Próbuj znaleźć wiersz w różnych tabelach/sekcjach
                                let row = null;

                                // Sprawdź sekcję "unpaid" (tradycyjne wiersze DOM)
                                row = document.getElementById('invoice_' + id_invoice);

                                // Jeśli nie znaleziono, sprawdź sekcję "all" (tradycyjne wiersze DOM)
                                if (!row) {
                                    row = document.getElementById('all_invoices_' + id_invoice);
                                }

                                // Jeśli nadal nie znaleziono, sprawdź po klasie (sekcja "generated")
                                if (!row) {
                                    row = document.getElementsByClassName('invoice_' + id_invoice)[0];
                                }

                                // Jeśli nadal nie znaleziono, sprawdź w DataTable po checkboxie
                                if (!row) {
                                    // Sprawdź wszystkie checkboxy w tabelach
                                    const checkboxes = document.querySelectorAll('input[type="checkbox"][value="' + id_invoice + '"]');
                                    for (let checkbox of checkboxes) {
                                        const parentRow = checkbox.closest('tr');
                                        if (parentRow) {
                                            row = parentRow;
                                            break;
                                        }
                                    }
                                }

                                if (row) {
                                    row.classList.remove("bg-light-danger");

                                    // Znajdź odpowiednią kolumnę dla statusu płatności
                                    // W sekcji "all" (DataTable) kolumna płatności to indeks 9
                                    // W innych sekcjach może być 4
                                    let paymentCellIndex = -1;
                                    for (let i = 0; i < row.cells.length; i++) {
                                        const cellContent = row.cells[i].innerHTML;
                                        if (cellContent.includes('RunPaidDeferralModal') || cellContent.includes('<?=$translations['paid']?>')) {
                                            paymentCellIndex = i;
                                            break;
                                        }
                                    }

                                    if (paymentCellIndex !== -1) {
                                        row.cells[paymentCellIndex].innerHTML = `<?=$translations['paid']?>`;
                                    }
                                }
                            }
                        })
                        .catch();
                }

            </script>

        <?php elseif ($action == "unpaid"): ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?= $translations['unpaid_invoices'] ?></h4>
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

                        <div class="row">
                            <div class="col-12">
                                <div class="row">
                                    <div class="col-12">
                                        <ul class="nav nav-tabs" id="myTab" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <a class="nav-link active" id="home-tab" data-bs-toggle="tab"
                                                   href="#b2b"
                                                   role="tab" aria-controls="home" aria-selected="true"><i
                                                            class="icon dripicons-briefcase mx-3"></i> <?= $translations['b2b_client'] ?>
                                                </a>
                                            </li>
                                        </ul>


                                        <div class="tab-content" id="myTabContent">
                                            <div class="tab-pane fade show active" id="b2b" role="tabpanel"
                                                 aria-labelledby="home-tab">

                                                <div class="row">
                                                    <div class="col-6">
                                                        <div class="row mt-5">
                                                            <div class="col-7">
                                                                <label class="form-label" for="b2b_client">
                                                                    <?= $translations['client'] ?>
                                                                </label>
                                                                <select class="form-select" id="b2b_client"
                                                                        onchange="loadUnpaidInvoices(this.value, 'b2b_invoices', 'b2b_invoice_dates')">
                                                                    <option value="-1"><?= $translations['select'] ?></option>
                                                                    <?php if (!empty($unique_b2b_clients)): ?>
                                                                        <?php foreach ($unique_b2b_clients as $client): ?>
                                                                            <option value="<?= $client->getId(); ?>"><?= $client->getCompanyName(); ?></option>
                                                                        <?php endforeach; ?>
                                                                    <?php endif; ?>
                                                                </select>
                                                            </div>
                                                            <div class="col-5">
                                                                <label class="form-label" for="b2b_invoice_dates">
                                                                    <?= $translations['date'] ?>
                                                                </label>
                                                                <select class="form-select" id="b2b_invoice_dates"
                                                                        onchange="filterTable(this, 'b2b_invoices', 3, true)">
                                                                    <option value="-1"><?= $translations['select'] ?></option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-5">
                                                    <div class="col-12">
                                                        <div class="table-responsive" tabindex="0"><table class="table table-hover">
                                                            <thead>
                                                            <th style="width: 5%"><input type="checkbox"
                                                                                         class="form-check"
                                                                                         id="selectAll"
                                                                                         onclick="toggleSelectAll(this, 'b2b_invoices')">
                                                            </th>
                                                            <th style="width: 5%"></th>
                                                            <th style="width: 20%"><?= $translations['number'] ?></th>
                                                            <th style="width: 20%"><?= $translations['established_date'] ?></th>
                                                            <th style="width: 10%"><?= $translations['payment_date'] ?></th>
                                                            <th style="width: 10%"><?= $translations['amount'] ?></th>
                                                            <th style="width: 10%"></th>
                                                            </thead>
                                                            <tbody id="b2b_invoices">
                                                            </tbody>
                                                        </table></div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-3">
                                                        <button class="btn btn-outline-success"
                                                                onclick="SendSoftReminder('b2b_invoices', 'b2b_client', this)"><?= $translations['send_soft_reminder'] ?></button>
                                                    </div>
                                                    <div class="col-3">
                                                        <button class="btn btn-outline-danger"
                                                                onclick="SendHardReminder('b2b_invoices', 'b2b_client', this)"><?= $translations['send_hard_reminder'] ?></button>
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
            </div>


            <script type="text/javascript">

                function getCheckedIdInvoices(tbody_id) {
                    const tbodyElement = document.getElementById(tbody_id);
                    if (!tbodyElement) {
                        return [];
                    }
                    const checkedCheckboxes = tbodyElement.querySelectorAll('input[type="checkbox"]:checked');
                    return Array.from(checkedCheckboxes).map(checkbox => {
                        const val = parseInt(checkbox.value, 10);
                        return isNaN(val) ? null : val;
                    }).filter(val => val !== null);
                }

                function SendSoftReminder(tbody_id, client_select_id, btn) {
                    const ids = getCheckedIdInvoices(tbody_id)

                    if (ids.length == 0) {
                        showSnack(false, '<?=$translations['select_invoices']?>');
                        btn.disabled = false;
                        btn.innerHTML = "<?=$translations['send_soft_reminder']?>";
                        return;
                    }

                    btn.innerHTML = `<div class="col-12">
                                                <div class="spinner-border" role="status" id="id_loading_keytickets_spinner">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                                </div>
                                            </div>`;
                    btn.disabled = true;

                    const idClient = document.getElementById(client_select_id).value;

                    const data = {
                        id_client: idClient,
                        invoice_ids: ids
                    }

                    api(`/ajax/client/${idClient}/invoices/reminders/soft`, {
                        method: 'POST',
                        data
                    })
                        .then(function (res) {
                            showSnack(res.success);

                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        })
                        .catch(error => {
                            btn.disabled = false;
                            btn.innerHTML = "<?=$translations['send_soft_reminder']?>";
                        });
                }

                function SendHardReminder(tbody_id, client_select_id, btn) {
                    const ids = getCheckedIdInvoices(tbody_id)

                    if (ids.length == 0) {
                        showSnack(false, '<?=$translations['select_invoices']?>');
                        btn.disabled = false;
                        btn.innerHTML = "<?=$translations['send_hard_reminder']?>";
                        return;
                    }

                    btn.innerHTML = `<div class="col-12">
                                                <div class="spinner-border" role="status" id="id_loading_keytickets_spinner">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                                </div>
                                            </div>`;
                    btn.disabled = true;

                    const idClient = document.getElementById(client_select_id).value;

                    const data = {
                        id_client: idClient,
                        invoice_ids: ids
                    }

                    api(`/ajax/client/${idClient}/invoices/reminders/hard`, {
                        method: 'POST',
                        data
                    })
                        .then(function (res) {
                            showSnack(res.success);

                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        })
                        .catch(error => {
                            btn.disabled = false;
                            btn.innerHTML = "<?=$translations['send_hard_reminder']?>";
                        });
                }


                function toggleSelectAll(chck, tbody_id) {
                    const rows = document.getElementById(tbody_id).rows;

                    for (let i = 0; i < rows.length; i++) {
                        let input_checkbox = rows[i].cells[0].querySelector('input[type=checkbox]');
                        input_checkbox.checked = chck.checked;
                    }
                }

                function uncheckSelectAll(chck, main_chck_id) {
                    document.getElementById('selectAll').checked = false;

                    const selectAllChck = document.getElementById(main_chck_id);
                    if (!chck.checked) {
                        selectAllChck.checked = false;
                    }
                }

                function loadUnpaidInvoices(client_id, tbody_id, date_select_id) {
                    const tbody = document.getElementById(tbody_id);
                    const dateSelect = document.getElementById(date_select_id);

                    const uniqueDates = new Set();

                    getJSON('Document', "getClientUnpaidInvoices/" + client_id, {}, 'GET', {})
                        .then(function (res) {

                            tbody.innerHTML = "";
                            for (var i = dateSelect.options.length - 1; i > 0; i--) {
                                dateSelect.remove(i);
                            }

                            for (let i = 0; i < res.length; i++) {

                                const dateWithoutTime = res[i].invoiced_date.split(' ')[0];
                                uniqueDates.add(dateWithoutTime);

                                const row = tbody.insertRow(tbody.rows.length);
                                row.id = `invoice_${res[i].id}`;

                                if (res[i].was_paid === 0) {
                                    row.classList.add('bg-light-danger');
                                }

                                let invoice_type_icon = `<i class="icon dripicons-wallet"></i>`;
                                if (res[i].deferral_invoice === 1) {
                                    invoice_type_icon = `<i class="icon dripicons-time-reverse"></i>`;
                                }

                                row.insertCell(0).innerHTML = `<input type="checkbox" class="form-check rowCheckbox" value="${res[i].id}"  onclick="uncheckSelectAll(this, 'selectAll')">`;
                                row.insertCell(1).innerHTML = invoice_type_icon;
                                row.insertCell(2).innerText = res[i].invoice_number;
                                row.insertCell(3).innerText = res[i].invoiced_date.split(' ')[0];
                                row.insertCell(4).innerText = (res[i].due_date == null) ? "-" : res[i].due_date;
                                row.insertCell(5).innerText = res[i].invoice_value + " €";

                                row.insertCell(6).innerHTML = `<a href="<?=ROOT?>/Document/invoice/pdf/${res[i].id}" class="btn btn-info" role="button"><?=$translations['pdf']?></a>`;

                            }

                            const sortedDates = Array.from(uniqueDates).sort((a, b) => new Date(b) - new Date(a));
                            sortedDates.forEach(function (date) {
                                const option = document.createElement("option");
                                option.value = date;
                                option.text = date;
                                dateSelect.appendChild(option);
                            });
                        })
                        .catch();
                }

                function sendInvoiceByEmail(id_invoice, btn) {
                    const data = {
                        id_invoice: id_invoice
                    };

                    btn.disabled = true;
                    btn.innerHTML = `
                    <div class="spinner-border" style="width: 1rem; height: 1rem;" role="status">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                                </div>`;

                    getJSON('Document', 'sendInvoiceByEmail', data, 'POST', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            showSnack(res);
                            btn.disabled = false;
                            btn.innerHTML = `<?=$translations['email']?>`;

                            if (res) {
                                btn.parentNode.nextSibling.nextSibling.innerText = "<?=$translations['sent']?>";
                            }
                        })
                        .catch();
                }

                function resetDatesSelects(id_not_cleanable) {
                    let selects_id = ['invoice_date',
                        'invoice_month',
                        'invoice_year']
                    selects_id = selects_id.filter(item => item !== id_not_cleanable);

                    for (let i = 0; i < selects_id.length; i++) {
                        document.getElementById(selects_id[i]).selectedIndex = 0;
                    }
                }

                function loadInvoicesByDate(select) {
                    const tbody = document.getElementById('invoices');
                    const showPaid = document.getElementById('showPaid_all').checked;

                    resetDatesSelects(select.id);
                    clearDataTable(dataTableInv);

                    getJSON('Document', "getInvoicesByDate/" + select.value, {}, 'GET', {})
                        .then(function (res) {
                            const filteredRes = res.filter(inv => showPaid || inv.was_paid === 0);

                            const data = filteredRes.map(inv => {
                                let invoice_type_icon = `<i class="icon dripicons-wallet"></i>`;
                                if (inv.deferral_invoice === 1) {
                                    invoice_type_icon = `<i class="icon dripicons-time-reverse"></i>`;
                                }

                                return [
                                    `<input type="checkbox" class="form-check rowCheckbox" value="${inv.id}" onclick="uncheckSelectAll(this, 'selectAll_invoices')">`,
                                    invoice_type_icon,
                                    inv.consignee_name,
                                    inv.invoice_number,
                                    inv.invoiced_date.split(' ')[0],
                                    inv.due_date == null ? "-" : inv.due_date,
                                    inv.invoice_value + " €",
                                    `<a href=\"<?=ROOT?>/Document/invoice/pdf/${inv.id}\" class=\"btn btn-info\"><?= $translations['pdf'] ?></a>`,
                                    `<a href=\"<?=ROOT?>/Document/invoice/edit/${inv.id}\" class=\"btn btn-secondary\"><?= $translations['edit'] ?></a>`,
                                    inv.was_paid === 1
                                        ? "<?= $translations['paid'] ?>"
                                        : `<button class=\"btn btn-outline-success\" onclick=\"RunPaidDeferralModal(${inv.id})\"><?= $translations['payment'] ?></button>`,
                                    `<button class=\"btn btn-outline-warning\" onclick=\"sendInvoiceByEmail(${inv.id}, this)\"><?= $translations['email'] ?></button>`,
                                    inv.date_last_emailed == null ? "" : inv.date_last_emailed
                                ];
                            });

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


                    const id_invoice = id_invoice_input.value;
                    const data = {
                        id: id_invoice,
                        date_of_payment: payment_date_input.value
                    }

                    api(`/ajax/invoices/${id_invoice}`, {
                        method: "PATCH",
                        data
                    })
                        .then(function (res) {
                            showSnack(res.ok);
                            payment_modal.hide();

                            if (res.ok) {
                                // Próbuj znaleźć wiersz w różnych tabelach/sekcjach
                                let row = null;

                                // Sprawdź sekcję "unpaid" (tradycyjne wiersze DOM)
                                row = document.getElementById('invoice_' + id_invoice);

                                // Jeśli nie znaleziono, sprawdź sekcję "all" (tradycyjne wiersze DOM)
                                if (!row) {
                                    row = document.getElementById('all_invoices_' + id_invoice);
                                }

                                // Jeśli nadal nie znaleziono, sprawdź po klasie (sekcja "generated")
                                if (!row) {
                                    row = document.getElementsByClassName('invoice_' + id_invoice)[0];
                                }

                                // Jeśli nadal nie znaleziono, sprawdź w DataTable po checkboxie
                                if (!row) {
                                    // Sprawdź wszystkie checkboxy w tabelach
                                    const checkboxes = document.querySelectorAll('input[type="checkbox"][value="' + id_invoice + '"]');
                                    for (let checkbox of checkboxes) {
                                        const parentRow = checkbox.closest('tr');
                                        if (parentRow) {
                                            row = parentRow;
                                            break;
                                        }
                                    }
                                }

                                if (row) {
                                    row.classList.remove("bg-light-danger");

                                    // Znajdź odpowiednią kolumnę dla statusu płatności
                                    // W sekcji "all" (DataTable) kolumna płatności to indeks 9
                                    // W innych sekcjach może być 4
                                    let paymentCellIndex = -1;
                                    for (let i = 0; i < row.cells.length; i++) {
                                        const cellContent = row.cells[i].innerHTML;
                                        if (cellContent.includes('RunPaidDeferralModal') || cellContent.includes('<?=$translations['paid']?>')) {
                                            paymentCellIndex = i;
                                            break;
                                        }
                                    }

                                    if (paymentCellIndex !== -1) {
                                        row.cells[paymentCellIndex].innerHTML = `<?=$translations['paid']?>`;
                                    }
                                }
                            }
                        })
                        .catch();
                }

            </script>

        <?php elseif ($action == "overview"): ?>

            <div class="row">
                <div class="col-12 col-md-6">
                    <div class="card fb-card">
                        <div class="card-header fb-card-header">
                            <h4 class="card-title"><?= $translations['invoices'] ?></h4>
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

                                <div class="row">
                                    <div class="col-1"></div>
                                    <div class="col-10">
                                        <label class="form-label" for="doc_month_year">
                                            <?= $translations['month_year'] ?>
                                        </label>
                                        <input type="month" class="form-control" id="doc_month_year" name="month_year">
                                    </div>
                                </div>
                                <div class="row mt-4 text-center">

                                    <div class="col-12 col-md-6">
                                        <button class="btn btn-success"
                                                onclick="getMonthYearInvoiceOverview()"><?= $translations['generate'] ?></button>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script type="text/javascript">
                function getMonthYearInvoiceOverview() {
                    const month_year = document.getElementById('doc_month_year').value;
                    location.href = `monthly/${month_year}`;
                }
            </script>

        <?php else: ?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?= $translations['transactions'] ?></h4>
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
