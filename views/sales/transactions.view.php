<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['transactions']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['transactions_list']?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body px-3 py-4-5">
                        <?php if(!empty($errors)): ?>
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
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
                                        <div class="row">
                                            <div class="col-5"></div>
                                            <div class="col-2 text-center">
                                                <input type="date" class="form-control" onchange="loadKeytickets(this.value)">
                                            </div>
                                        </div>
                                        <div class="row mt-5">
                                            <div class="col-2">
                                                <label><input type="checkbox" class="form-check-input me-1 filter-chck" name="can_deferal" value="deferral" onchange="filterKeyticketTable()"><?=$translations['deferral']?></label>
                                            </div>
                                            <div class="col-1">
                                                <label><input type="checkbox" class="form-check-input me-1 filter-chck" name="can_deferal" value="b2b" onchange="filterKeyticketTable()"><i class="icon dripicons-briefcase"></i></label>
                                            </div>
                                            <div class="col-1">
                                                <label><input type="checkbox" class="form-check-input me-1 filter-chck" name="can_deferal" value="b2c" onchange="filterKeyticketTable()"><i class="icon dripicons-user"></i></label>
                                            </div>
                                            <div class="col-12 mt-4"  style="overflow-y:auto; max-height:800px;">
                                                <table class="table table-hover text-sm border-top border-1">
                                                    <thead>
                                                    <th style="width: 10%"></th>
                                                    <th style="width: 10%"><?=$translations['paid']?></th>
                                                    <th style="width: 15%"><?=$translations['ticket_key']?></th>
                                                    <th style="width: 10%"><?=$translations['amount']?></th>
                                                    <th style="width: 15%"><?=$translations['sales_time']?></th>
                                                    <th style="width: 8%"><?=$translations['type']?></th>
                                                    <th style="width: 15%"><?=$translations['client']?></th>
                                                    <th style="width: 5%"></th>
                                                    <th style="width: 8%"></th>
                                                    <th style="width: 9%"></th>
                                                    </thead>
                                                    <tbody id="tickets_by_day" ></tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="row text-center">
                                            <div class="col-12">
                                                <div class="spinner-border" style="width: 3rem; height: 3rem; visibility: hidden" role="status" id="id_loading_keytickets_spinner">
                                                    <span class="visually-hidden"><?=$translations['loading']?></span>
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
                                <div class="col-1"></div>
                                <div class="col-10">
                                    <input type="hidden" id="id_selected_transaction">
                                    <table class="table">
                                        <thead>
                                            <td style="width: 40%"></td>
                                            <td style="width: 60%"></td>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="client_type" id="b2b_client" value="b2b" onclick="toggleItems(this)" checked>
                                                        <label class="form-check-label" for="b2b_client">
                                                            <?=$translations['b2b_client']?>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <select class="form-select" id="select_b2b_client">
                                                       <?php if(!empty($b2b_clients)): ?>
                                                            <?php foreach ($b2b_clients as $client): ?>
                                                                <option value="<?=$client->getId();?>"><?=$client->getCompanyName();?></option>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </select>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="client_type" id="b2c_client" value="b2c" onclick="toggleItems(this)">
                                                        <label class="form-check-label" for="b2c_client" disabled>
                                                            <?=$translations['b2c_client']?>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <select class="form-select" id="select_b2c_client">
                                                        <?php if(!empty($b2c_clients)): ?>
                                                            <?php foreach ($b2c_clients as $client): ?>
                                                                <option value="<?=$client->getId();?>"><?=$client->getName();?> <?=$client->getSurname();?></option>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </select>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success" onclick="assignTicket()"><?=$translations['assign_ticket']?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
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
                                <div class="col-1"></div>
                                <div class="col-10">
                                    <table class="table table-striped">
                                        <thead>
                                            <th><?=$translations['product']?></th>
                                            <th><?=$translations['unit_price']?></th>
                                            <th><?=$translations['quantity']?></th>
                                            <th><?=$translations['discount']?></th>
                                            <th><?=$translations['amount']?></th>
                                        </thead>
                                        <tbody id="transaction_product_tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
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
                                        <?=$translations['transaction_remark']?>
                                    </label>
                                   <textarea class="form-control" id="transaction_remark"></textarea>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-1"></div>
                                <div class="col-10">
                                    <button class="btn btn-success float-end mt-3" onclick="saveTransactionRemark()"><?=$translations['save']?></button>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>

        <script type="text/javascript">
            const assign_customer_modal = new bootstrap.Modal(document.getElementById("assign_client_modal"), {});
            const transaction_product_modal = new bootstrap.Modal(document.getElementById("details_modal"), {});
            const transaction_remark_modal = new bootstrap.Modal(document.getElementById("transaction_remark_modal"), {});

            const productDetails = {};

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

            function filterKeyticketTable(){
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

            function assignTicket(){
                const selectedRadio = document.querySelector('input[name="client_type"]:checked');
                let is_b2b = false;
                if (selectedRadio) {

                    const id_transaction = document.getElementById('id_selected_transaction').value;
                    let select = '';

                    let data = {};
                    if(selectedRadio.value === 'b2b'){
                        is_b2b = true;
                        select = document.getElementById("select_b2b_client")
                    } else {
                        select = document.getElementById("select_b2c_client")
                    }

                    data = {
                        id_client : select.value,
                        id : id_transaction
                    }

                    getJSON('Sales', 'assignTransaction', data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){

                            if(res){
                                showSnack(true);

                                const row = document.getElementById("transaction_" + id_transaction);
                                row.cells[0].querySelector('input[type=checkbox]').disabled = false;

                                if(is_b2b){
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
                        })
                        .catch();
                }
            }

            function setInvoicingStatus(id, chck) {

                let data = {
                    id : id,
                    will_be_invoiced : 0
                };

                if(chck.checked){
                    data = {
                        id : id,
                        will_be_invoiced : 1
                    };
                }

                getJSON('Sales', 'changeTransactionInvoicingStatus', data, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        showSnack(res)
                    })
                    .catch();

            }

            function loadKeytickets(date){
                document.getElementById('id_loading_keytickets_spinner').style.visibility  = "visible";
                const tbody = document.getElementById('tickets_by_day');
                tbody.innerHTML = "";

                getJSON('Sales', 'getTransactionsByDate/' + date, {}, 'GET', {
                })
                    .then(function(res){




                        for(let i=0; i<res.length; i++){
                            const row = tbody.insertRow(tbody.rows.length);
                            row.id = "transaction_" + res[i].id;

                            let checked = (res[i].will_be_invoiced == 1) ? "checked" : "";
                            let disabled = (res[i].id_client == null) ? "disabled" : "";


                            if(res[i].deferral_payment === 1){
                                row.classList.add("deferral");
                                row.classList.add("bg-light-warning");
                                row.insertCell(0).innerText = "<?=$translations['deferral']?>"
                            } else {
                                row.insertCell(0).innerHTML = `
                                                            <div class="form-check form-switch">
                                                              <input class="form-check-input" type="checkbox" role="switch" id="invoice_${res[i].id}" onchange="setInvoicingStatus(${res[i].id}, this)" ${checked} ${disabled}>
                                                              <label class="form-check-label" for="invoice_${res[i].id}"><?=$translations['invoice']?></label>
                                                            </div>`;
                            }

                            let is_paid_checkmark = `<i class="icon dripicons-checkmark text-success"></i>`;

                            if(res[i].id_payment_type == 0){
                                is_paid_checkmark = `<i class="icon dripicons-minus text-danger"></i>`;
                            }

                            const cell1 = row.insertCell(1);
                            cell1.innerHTML = is_paid_checkmark
                            cell1.classList.add('text-center');

                            row.insertCell(2).innerText = res[i].ticket_key;
                            row.insertCell(3).innerText = res[i].total_gross_amount_after_discount;
                            row.insertCell(4).innerText = res[i].insert_time;



                            let customer_type = "-";

                            if(res[i].id_client != null){
                                if(res[i].is_client_b2b == 1){
                                    row.classList.add('b2b');
                                    customer_type = `<i class="icon dripicons-briefcase"></i>`;
                                }
                                else{
                                    row.classList.add('b2c');
                                    customer_type = `<i class="icon dripicons-user"></i>`;
                                }
                            }


                            row.insertCell(5).innerHTML = customer_type


                            let assign_client = `<button class="btn btn-warning" onclick="runAssignTicket(${res[i].id})"><?=$translations['assign_ticket']?></button>`;
                            let edit_client = ``;
                            if(res[i].id_client != null){
                                assign_client = res[i].client_name;

                                if(res[i].id_invoice == null){
                                    edit_client = `<button class="btn btn-outline-edit" aria-label="<?= $translations['edit'] ?>" onclick="runAssignTicket(${res[i].id})"><i class="icon dripicons-document-edit"></i></button>`;
                                }
                            }
                            row.insertCell(6).innerHTML = assign_client;
                            row.insertCell(7).innerHTML = edit_client;


                            productDetails[res[i].ticket_key] = res[i].products;
                            const button = document.createElement('button');
                            button.className = 'btn btn-info';
                            button.type = 'button';
                            button.innerText = '<?=$translations['details']?>';
                            button.onclick = function() {
                                const products = productDetails[res[i].ticket_key];
                                showDetails(products);
                            };

                            row.insertCell(8).appendChild(button);

                            if(res[i].id_invoice != null){
                                if(res[i].deferral_payment == 1){

                                } else {
                                    row.insertCell(9).innerHTML = `<a href="<?=ROOT?>/Document/invoices/pdf/${res[i].id_invoice}" class="btn btn-outline-success" role="button"><?=$translations['pdf']?></a>`
                                }
                                row.insertCell(9).innerHTML = `<a href="<?=ROOT?>/Document/deferrals/pdf/${res[i].id_invoice}" class="btn btn-outline-success" role="button"><?=$translations['pdf']?></a>`

                            } else {
                                row.insertCell(9).innerHTML = "";
                            }

                            const button_remark = document.createElement('button');
                            button_remark.className = 'btn btn-outline-secondary';
                            button_remark.type = 'button';
                            button_remark.innerText = '<?=$translations['remark']?>';
                            button_remark.onclick = function() {
                                showRemarkDialog(res[i].id);
                            };
                            row.insertCell(10).appendChild(button_remark);


                        }
                        document.getElementById('id_loading_keytickets_spinner').style.visibility = "hidden";

                    })
                    .catch();
            }

            function showRemarkDialog(id_transaction){
                getJSON('Sales', 'getTransactionData/' + id_transaction, {}, 'GET', {
                })
                    .then(function(res){

                        if(res != null){

                            document.getElementById('transaction_remark').value = res.remark;
                            document.getElementById('id_transaction').value = res.id;
                            transaction_remark_modal.show();
                        }
                    })
                    .catch();
            }

            function saveTransactionRemark(){
                const id_transaction = document.getElementById('id_transaction').value;
                const transaction_remark = document.getElementById('transaction_remark').value;
                const data = {
                    id : id_transaction,
                    remark : transaction_remark
                }
                console.log(data)

                getJSON('Sales', 'updateTransaction', data, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){

                        if(res){
                            transaction_remark_modal.hide();
                        }
                        showSnack(res);
                    })
                    .catch();
            }
            
            function transactionProductDisplayName(product) {
                const name = product.product_name || '';
                const label = product.product_portion_label || '';
                return label && !name.includes(label) ? `${name} - ${label}` : name;
            }

            function showDetails(products){
                const tbody = document.getElementById('transaction_product_tbody');
                tbody.innerHTML = "";
                for(let i=0; i<products.length; i++){
                    const row = tbody.insertRow(tbody.rows.length);
                    row.insertCell(0).innerText = transactionProductDisplayName(products[i]);
                    row.insertCell(1).innerText = products[i].unit_gross_price;
                    row.insertCell(2).innerText = products[i].quantity;
                    row.insertCell(3).innerText = products[i].item_discount_value;
                    row.insertCell(4).innerText = products[i].total_gross_value_after_discount;

                    }
                transaction_product_modal.show();
            }

            function runAssignTicket(id_transaction){
                document.getElementById('id_selected_transaction').value = id_transaction;
                document.getElementById('select_b2b_client').selectedIndex = 0;
                assign_customer_modal.show();
            }

        </script>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
