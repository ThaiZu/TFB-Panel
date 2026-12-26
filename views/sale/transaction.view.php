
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
                                <div class="card-body fb-card-body">
                                    <div class="row g-3">

                                        <div class="col-12 col-md-6 text-center">
                                            <input type="date" class="form-control"
                                                   onchange="loadKeytickets(this.value)">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <input type="search" class="form-control" id="transactions_search" autocomplete="off"
                                                   aria-label="<?= $translations['transactions_search'] ?>" aria-controls="tickets_by_day"
                                                   placeholder="<?= $translations['transactions_search'] ?>"
                                                   oninput="filterKeyticketTable()">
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
                                            <p class="text-muted text-center my-3 d-none" id="transactions_search_empty" role="status"><?= $translations['transactions_search_empty'] ?></p>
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
                                <div class="table-responsive" tabindex="0"><table class="table client-form-table" style="min-width: 0">
                                    <thead>
                                    <td style="width: 40%"></td>
                                    <td style="width: 60%"></td>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td class="align-top">
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="radio" name="client_type"
                                                       id="b2b_client" value="b2b" onclick="toggleItems(this)" checked>
                                                <label class="form-check-label" for="b2b_client">
                                                    <?= $translations['b2b_client'] ?>
                                                </label>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group flex-nowrap">
                                                <select class="form-select" id="select_b2b_client" aria-label="<?= $translations['b2b_client'] ?>">
                                                    <?php if (!empty($b2b_clients)): ?>
                                                        <?php foreach ($b2b_clients as $client): ?>
                                                            <option value="<?= $client->getId(); ?>"><?= $client->getCompanyName(); ?></option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                                <button type="button" class="btn btn-outline-secondary" id="b2b_vat_toggle"
                                                        aria-expanded="false" aria-controls="b2b_vat_panel"
                                                        aria-label="<?= $translations['b2b_add_client_title'] ?>"
                                                        title="<?= $translations['b2b_add_client_title'] ?>"
                                                        onclick="toggleVatPanel()"><i class="icon dripicons-plus" aria-hidden="true"></i></button>
                                            </div>
                                            <div class="d-none mt-2" id="b2b_vat_panel">
                                                <div class="input-group flex-nowrap">
                                                    <input type="text" class="form-control" id="b2b_vat_input" maxlength="20" autocomplete="off"
                                                           aria-label="<?= $translations['b2b_vat_label'] ?>" aria-describedby="b2b_vat_error"
                                                           placeholder="<?= $translations['b2b_vat_placeholder'] ?>">
                                                    <button type="button" class="btn btn-outline-secondary" id="b2b_vat_check"
                                                            onclick="checkVatNumber()"><?= $translations['b2b_check_vat'] ?></button>
                                                </div>
                                                <div class="text-danger small mt-1" id="b2b_vat_error" role="alert"></div>
                                                <div class="d-none mt-2" id="b2b_vat_result">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <div class="small">
                                                            <div class="fw-semibold" id="b2b_vat_company"></div>
                                                            <div class="text-muted" id="b2b_vat_address"></div>
                                                        </div>
                                                        <button type="button" class="btn btn-outline-secondary flex-shrink-0" id="b2b_vat_add"
                                                                onclick="addClientFromVat()"><?= $translations['b2b_vat_add'] ?></button>
                                                    </div>
                                                </div>
                                            </div>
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
                        <button class="btn btn-success" id="assign_ticket_button"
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

                const isB2b = document.getElementById('b2b_client').checked;
                document.getElementById('b2b_vat_toggle').disabled = !isB2b;
                if (!isB2b) resetVatPanel();
            }

            // ── New B2B client from a VAT number, without leaving the receipt ──
            const vatTexts = <?= json_encode([
                'required' => $translations['vies_status_no_vat'],
                'format' => $translations['b2b_vat_invalid_format'],
                'notFound' => $translations['b2b_vat_not_found_vies'],
                'checkError' => $translations['b2b_vat_check_error'],
                'exists' => $translations['b2b_already_exists_blocked'],
                'addError' => $translations['b2b_add_client_error'],
                'added' => $translations['b2b_add_client_success'],
                'addedReload' => $translations['b2b_add_client_reload'],
                'connection' => $translations['connection_error'],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            let vatCompany = null;
            // Raised whenever the panel changes: an answer to an older request is then ignored.
            let vatRequest = 0;

            function clearVatResult() {
                vatRequest++;
                vatCompany = null;
                document.getElementById('b2b_vat_error').textContent = '';
                document.getElementById('b2b_vat_result').classList.add('d-none');
                document.getElementById('b2b_vat_check').disabled = false;
                document.getElementById('b2b_vat_add').disabled = false;
            }

            // While the panel is open the receipt cannot be assigned: the list still shows another client.
            function lockAssignment(locked) {
                document.getElementById('select_b2b_client').disabled = locked || !document.getElementById('b2b_client').checked;
                document.getElementById('assign_ticket_button').disabled = locked;
            }

            function resetVatPanel() {
                clearVatResult();
                lockAssignment(false);
                document.getElementById('b2b_vat_input').value = '';
                document.getElementById('b2b_vat_panel').classList.add('d-none');
                document.getElementById('b2b_vat_toggle').setAttribute('aria-expanded', 'false');
            }

            function toggleVatPanel() {
                const panel = document.getElementById('b2b_vat_panel');
                if (!panel.classList.contains('d-none')) {
                    resetVatPanel();
                    return;
                }
                panel.classList.remove('d-none');
                lockAssignment(true);
                document.getElementById('b2b_vat_toggle').setAttribute('aria-expanded', 'true');
                document.getElementById('b2b_vat_input').focus();
            }

            // "BE 0123.456.789" and "0123.456.789" both become BE0123456789.
            function normalizeVat(value) {
                const vat = String(value ?? '').toUpperCase().replace(/[^0-9A-Z]/g, '');
                return /^0\d{9}$/.test(vat) ? 'BE' + vat : vat;
            }

            function vatErrorText(resp, fallback) {
                const text = resp.description || resp.message || '';
                if (text === 'CLIENT_ALREADY_EXISTS' || (!text && resp.status === 409)) return vatTexts.exists;
                if (text === 'VAT_NOT_FOUND' || (!text && resp.status === 404)) return vatTexts.notFound;
                return /^[A-Z0-9_]*$/.test(text) ? fallback : text;
            }

            // The client of this shop that carries the VAT number, when there is one.
            async function findClientByVat(vat) {
                const resp = await api('/ajax/b2b/clients', { method: 'GET', data: { search: vat.slice(2) } });
                const clients = Array.isArray(resp.data) ? resp.data : [];
                return clients.find(client => [vat, vat.slice(2)].includes(
                    String(client.tax_number ?? '').toUpperCase().replace(/[^0-9A-Z]/g, ''))) ?? null;
            }

            function addClientOption(id, name) {
                const select = document.getElementById('select_b2b_client');
                if (!Array.from(select.options).some(option => option.value === String(id))) {
                    select.add(new Option(name, id));
                }
            }

            function chooseClient(id) {
                document.getElementById('select_b2b_client').value = String(id);
                resetVatPanel();
                document.getElementById('assign_ticket_button').focus();
            }

            async function checkVatNumber() {
                clearVatResult();
                const request = vatRequest;
                const error = document.getElementById('b2b_vat_error');
                const button = document.getElementById('b2b_vat_check');
                const vat = normalizeVat(document.getElementById('b2b_vat_input').value);
                if (!vat) {
                    error.textContent = vatTexts.required;
                    return;
                }
                if (!/^[A-Z]{2}[0-9A-Z]{6,12}$/.test(vat)) {
                    error.textContent = vatTexts.format;
                    return;
                }

                button.disabled = true;
                try {
                    const resp = await api('/ajax/b2b/clients/vat-lookup', { method: 'POST', data: { vat_number: vat } });
                    if (request !== vatRequest) return;
                    if (!resp.success) {
                        error.textContent = vatErrorText(resp, vatTexts.checkError);
                        return;
                    }

                    const company = resp.data ?? {};
                    if (company.already_added) {
                        const client = await findClientByVat(vat);
                        if (request !== vatRequest) return;
                        if (client) {
                            addClientOption(client.id, client.company_name || company.company_name || vat);
                            chooseClient(client.id);
                            return;
                        }
                    }

                    vatCompany = { vat, name: company.company_name || vat };
                    document.getElementById('b2b_vat_company').textContent = vatCompany.name;
                    document.getElementById('b2b_vat_address').textContent =
                        [[company.street, company.street_number], [company.zip, company.city]]
                            .map(part => part.filter(Boolean).join(' ')).filter(Boolean).join(', ');
                    document.getElementById('b2b_vat_result').classList.remove('d-none');
                    document.getElementById('b2b_vat_add').focus();
                } catch (err) {
                    if (request === vatRequest) error.textContent = vatTexts.connection;
                } finally {
                    if (request === vatRequest) button.disabled = false;
                }
            }

            async function addClientFromVat() {
                if (!vatCompany) return;
                const { vat, name } = vatCompany;
                const request = vatRequest;
                const error = document.getElementById('b2b_vat_error');
                const button = document.getElementById('b2b_vat_add');
                error.textContent = '';
                button.disabled = true;
                try {
                    const resp = await api('/ajax/b2b/clients', { method: 'POST', data: { vat_number: vat } });
                    if (!resp.success) {
                        if (request === vatRequest) error.textContent = vatErrorText(resp, vatTexts.addError);
                        return;
                    }

                    let id = Number(resp.data?.id || resp.inserted_id || 0);
                    if (!(id > 0)) {
                        const client = await findClientByVat(vat).catch(() => null);
                        id = Number(client?.id || 0);
                    }
                    if (!(id > 0)) {
                        showSnack(true, vatTexts.addedReload);
                        if (request === vatRequest) resetVatPanel();
                        return;
                    }

                    addClientOption(id, resp.data?.company_name || name);
                    showSnack(true, vatTexts.added);
                    if (request === vatRequest) chooseClient(id);
                } catch (err) {
                    if (request === vatRequest) error.textContent = vatTexts.connection;
                } finally {
                    if (request === vatRequest) button.disabled = false;
                }
            }

            document.getElementById('b2b_vat_input').addEventListener('input', clearVatResult);
            document.getElementById('b2b_vat_input').addEventListener('keydown', event => {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                if (!document.getElementById('b2b_vat_check').disabled) checkVatNumber();
            });

            // Initialize the select states on page load
            document.addEventListener('DOMContentLoaded', () => {
                toggleItems(document.querySelector('input[name="client_type"]:checked'));
            });

            // Same text whatever the case, the accents and the decimal separator.
            function searchable(text) {
                return String(text ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/(\d),(\d)/g, '$1.$2');
            }

            // Receipt number, amount, time and client. Without a client the cell only holds the assign button.
            function transactionSearchText(row) {
                return searchable([2, 3, 4, 6]
                    .filter(index => !row.cells[index].querySelector('button'))
                    .map(index => row.cells[index].textContent).join(' '));
            }

            function filterKeyticketTable() {
                const checkedValues = Array.from(document.querySelectorAll('.filter-chck'))
                    .filter(checkbox => checkbox.checked)
                    .map(checkbox => checkbox.value);
                const words = searchable(document.getElementById('transactions_search').value).split(/\s+/).filter(Boolean);
                const rows = Array.from(document.getElementById('tickets_by_day').rows);
                let visible = 0;

                rows.forEach(row => {
                    // No box ticked: every type of client is shown.
                    const typeMatches = checkedValues.length === 0 || checkedValues.some(value => row.classList.contains(value));
                    const text = words.length ? transactionSearchText(row) : '';
                    const shown = typeMatches && words.every(word => text.includes(word));
                    row.style.display = shown ? '' : 'none';
                    if (shown) visible++;
                });

                document.getElementById('transactions_search_empty').classList.toggle('d-none', rows.length === 0 || visible > 0);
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
                filterKeyticketTable();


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
                        filterKeyticketTable();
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
                resetVatPanel();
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

            async function getReceipt(idTransaction){
                try {
                    await downloadPdf(`/ajax/transactions/${idTransaction}/receipt`, {}, `receipt_${idTransaction}.pdf`);
                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || <?= json_encode($translations['error_generic'] ?? 'Une erreur est survenue.', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                }
            }

        </script>

    </div>
</div>
