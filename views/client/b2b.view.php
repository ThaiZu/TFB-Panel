<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['b2b']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['new_b2b_client']?></h4>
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
                        <?php if(!empty($messages)): ?>
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-success text-center" role="alert"><?=implode("<br>", $messages)?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="row">
                                <div class="col-1"></div>
                                <div class="col-10">
                                    <form class="form">
                                        <div class="row">
                                            <div class="col-4">
                                                <label class="form-label" for="tax_number">
                                                    <?=$translations['tax_number']?>
                                                </label>
                                                <div class="d-flex">
                                                    <input type="text" class="form-control" name="tax_number" id="tax_number" value="<?=old_value('tax_number')?>" required>
                                                    <button class="btn btn-outline-info ms-3" onclick="searchCustomerByTaxId(this)" type="button">
                                                        <i class="icon dripicons-search" id="search_icon"></i>

                                                        <div class="spinner-border" style="display: none"
                                                             role="status" id="loading_spinner">
                                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                                        </div>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-4">
                                            <div class="col-7">
                                                <label class="form-label" for="company_name">
                                                    <?=$translations['company_name']?>
                                                </label>
                                                <input type="text" class="form-control" name="company_name" id="company_name" value="<?=old_value('company_name')?>" required>
                                            </div>
                                            <div class="col-5">
                                                <label class="form-label" for="comment">
                                                    <?=$translations['comment']?>
                                                </label>
                                                <textarea class="form-control" name="comment" id="comment"><?=old_value('comment')?></textarea>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-3">
                                                <label class="form-label" for="payment_terms">
                                                    <?=$translations['payment_terms']?>
                                                </label>
                                                <input type="number" class="form-control" name="payment_terms" id="payment_terms" value="<?=old_value('payment_terms')?>" required>
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="payment_terms">
                                                    <?=$translations['personal_discount_perc']?>
                                                </label>
                                                <input type="text" class="form-control" name="personal_discount_percent" id="personal_discount_percent" value="<?=old_value('personal_discount_percent')?>" required>
                                            </div>
                                            <div class="col-3 mt-4">
                                                <label><input type="checkbox" class="form-check-input me-1 type-chck" name="can_deferal" <?= old_checkbox('can_deferal', 1) ?> id="is_prospect" value="1"><?=$translations['deferral']?></label>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-4">
                                                <label class="form-label" for="phone">
                                                    <?=$translations['phone']?>
                                                </label>
                                                <input class="form-control" type="text" name="phone" id="phone" value="<?=old_value('phone')?>">
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="email">
                                                    <?=$translations['email']?>
                                                </label>
                                                <input type="email" class="form-control" name="email" id="email" value="<?=old_value('email')?>" required>
                                            </div>
                                        </div>


                                        <div class="divider mt-5">
                                            <div class="divider-text">
                                                <h5><?=$translations['address']?></h5>
                                            </div>
                                        </div>

                                        <div class="row mt-5">
                                            <div class="col-3">
                                                <label class="form-label" for="street">
                                                    <?=$translations['street']?>
                                                </label>
                                                <input type="text" class="form-control" name="street" id="street" value="<?=old_value('street')?>">
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="street_number">
                                                    <?=$translations['street_number']?>
                                                </label>
                                                <input type="text" class="form-control" name="street_number" id="street_number" value="<?=old_value('street_number')?>">
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="city">
                                                    <?=$translations['city']?>
                                                </label>
                                                <input type="text" class="form-control" name="city" id="city" value="<?=old_value('city')?>">
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="zip">
                                                    <?=$translations['zip']?>
                                                </label>
                                                <input type="text" class="form-control" name="zip" id="zip" value="<?=old_value('zip')?>">
                                            </div>
                                        </div>


                                        <div class="row mt-5">
                                            <div class="col-6">
                                                <button class="btn btn-success"><?=$translations['add']?></button>
                                            </div>
                                            <div class="col-6">
                                                <a href="<?=ROOT?>/Client/b2b" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script type="text/javascript">

                function searchCustomerByTaxId(btn){
                    const taxNumberInput = document.getElementById('tax_number');
                    btn.disabled = true;

                    document.getElementById('search_icon').style.display = "none"
                    document.getElementById('loading_spinner').style.display = "block"



                    getJSON('Client', 'getClientByVatId/' + taxNumberInput.value, {}, 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res){

                                if(res.already_added == 1){
                                    alert("<?=$translations['client_already_added']?>");
                                }
                                else{
                                    document.getElementById('company_name').value = res.company_name
                                    document.getElementById('street').value = res.street
                                    document.getElementById('street_number').value = res.street_number
                                    document.getElementById('city').value = res.city
                                    document.getElementById('zip').value = res.zip
                                }
                            } else if(res === null){
                                alert("<?=$translations['data_not_found']?>")
                            }
                            btn.disabled = false;

                            document.getElementById('search_icon').style.display = "block"
                            document.getElementById('loading_spinner').style.display = "none"
                        })
                        .catch();
                }

            </script>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['b2b_clients']?><a href="<?=ROOT?>/Client/b2b/new" class="btn btn-primary" role="button"><?=$translations['add']?></a> </h4>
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

                        <div class="row mt-4">
                            <div class="col-12">
                                <table class="table table-hover mt-3" id="client_table">
                                    <thead>
                                    <th style="width: 5%"></th>
                                    <th style="width: 25%"><?=$translations['company_name']?></th>
                                    <th style="width: 20%"><?=$translations['tax_number']?></th>
                                    <th style="width: 10%"><?=$translations['deferral']?></th>
                                    <th style="width: 10%"><?=$translations['payment_terms']?></th>
                                    <th style="width: 20%"><?=$translations['phone']?></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 5%"></th>
                                    </thead>
                                    <tbody id="tbody_client">
                                    <?php if(!empty($clients)): ?>
                                        <?php foreach ($clients as $client): ?>
                                            <tr id="client_<?=$client->getId();?>">
                                                <td><i class="icon dripicons-briefcase"></i></td>
                                                <td><?=$client->getCompanyName()?></td>
                                                <td><?=$client->getTaxNumber()?></td>
                                                <td>
                                                    <?php if($client->getCanDeferral()): ?>
                                                        <i class="icon dripicons-checkmark text-success"></i>
                                                    <?php else: ?>
                                                        <i class="icon dripicons-minus text-danger"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?=$client->getPaymentTerms()?></td>
                                                <td><?=$client->getPhone()?></td>
                                                <td>
                                                    <a href="<?=ROOT?>/Offer/manage/new/<?=$client->getId()?>" class="btn btn-info"><?=$translations['prepare_offer']?></a>
                                                </td>
                                                <td>
                                                    <button class="btn btn-warning" onclick="runEditModal(this, <?=$client->getId()?>)" aria-label="<?= $translations['edit'] ?>"><i class="icon dripicons-document-edit"></i></button>
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger" onclick="deleteClient(this, <?=$client->getId()?>)" aria-label="<?= $translations['delete'] ?>">X</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="edit_b2b_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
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
                                    <table class="table text-sm">
                                        <thead>
                                        <td style="width: 40%"></td>
                                        <td style="width: 60%"></td>
                                        </thead>
                                        <tbody id="client_tbody">
                                        <input type="hidden" name="id" id="id">
                                        <tr>
                                            <td><?=$translations['company_name']?></td>
                                            <td><input type="text" class="form-control" id="company_name" name="company_name"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['tax_number']?></td>
                                            <td>
                                                <div class="d-flex">
                                                    <input type="text" class="form-control" id="tax_number" name="tax_number">
                                                    <button class="btn btn-outline-info ms-3" onclick="searchCustomerByTaxNumber(this)" type="button">
                                                        <i class="icon dripicons-search" id="search_icon"></i>
                                                        <div class="spinner-border" style="display: none"
                                                             role="status" id="loading_spinner">
                                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                                        </div>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['deferral']?></td>
                                            <td>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="can_deferral" name="can_deferral" value="1">
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['street']?></td>
                                            <td><input type="text" class="form-control" id="street" name="street"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['street_number']?></td>
                                            <td><input type="text" class="form-control" id="street_number" name="street_number"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['city']?></td>
                                            <td><input type="text" class="form-control" id="city" name="city"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['zip']?></td>
                                            <td><input type="text" class="form-control" id="zip" name="zip"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['comment']?></td>
                                            <td>
                                                <textarea class="form-control" id="comment" name="comment"></textarea>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['phone']?></td>
                                            <td><input type="text" class="form-control" id="phone" name="phone"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['email']?></td>
                                            <td><input type="text" class="form-control" id="email" name="email"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['payment_terms']?></td>
                                            <td><input type="text" class="form-control" id="payment_terms" name="payment_terms"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['personal_discount_perc']?></td>
                                            <td><input type="number" class="form-control" id="personal_discount_percent" name="personal_discount_percent"></td>
                                        </tr>
                                        <tr>
                                            <td><?=$translations['peppol_identifier']?></td>
                                            <td><input type="text" class="form-control" id="peppol_identifier" name="peppol_identifier"></td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success" onclick="saveB2B()"><?=$translations['save']?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
            <script src="<?=ROOT?>/assets/vendors/simple-datatables/simple-datatables.js"></script>

            <script type="text/javascript">

                let client_table = document.querySelector('#client_table');
                let dataTable = new simpleDatatables.DataTable(client_table, {
                    perPage: 25,
                    perPageSelect: false,
                    searchable: true,
                    sortable: true,
                    labels: {
                        placeholder: "<?=$translations['search_for_name']?>",
                        noRows: "<?=$translations['no_data_found']?>",
                        info: "<?=$translations['showing']?> {start} - {end} <?=$translations['of']?> {rows} <?=$translations['entries']?>",
                    },


                });

                const edit_b2b_modal = new bootstrap.Modal(document.getElementById("edit_b2b_modal"), {});

                function searchCustomerByTaxNumber(btn){
                    const taxNumberInput = document.getElementById('tax_number');
                    btn.disabled = true;

                    document.getElementById('search_icon').style.display = "none"
                    document.getElementById('loading_spinner').style.display = "block"

                    getJSON('Client', 'getClientByVatId/' + taxNumberInput.value, {}, 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res){
                                document.getElementById('company_name').value = res.company_name
                                document.getElementById('street').value = res.street
                                document.getElementById('street_number').value = res.street_number
                                document.getElementById('city').value = res.city
                                document.getElementById('zip').value = res.zip
                            } else if(res === null){
                                alert("<?=$translations['data_not_found']?>")
                            }
                            btn.disabled = false;

                            document.getElementById('search_icon').style.display = "block"
                            document.getElementById('loading_spinner').style.display = "none"
                        })
                        .catch();
                }

                function saveB2B(){
                    let data = {};
                    let tbody = document.getElementById('client_tbody');
                    let inputs = tbody.querySelectorAll("input, textarea");

                    for(let i=0; i<inputs.length; i++){
                        if(inputs[i].name === "can_deferral") {
                            if(inputs[i].checked)
                                data.can_deferral = 1
                            else
                                data.can_deferral = 0;
                        } else {
                            data[inputs[i].name] = inputs[i].value
                        }
                    }

                    getJSON('Client', 'updateClient/' + data.id, data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res){
                                const client_row = document.getElementById("client_"+data.id)

                                client_row.cells[1].innerText = data.company_name;
                                client_row.cells[2].innerText = data.tax_number;

                                if(data.can_deferral === 1){
                                    client_row.cells[3].innerHTML = `<i class="icon dripicons-checkmark text-success"></i>`;
                                } else {
                                    client_row.cells[3].innerHTML = `<i class="icon dripicons-minus text-danger"></i>`;
                                }
                                client_row.cells[4].innerText = data.payment_terms;
                                client_row.cells[5].innerText = data.phone;
                            }
                            edit_b2b_modal.hide();
                            showSnack(res);
                        })
                        .catch();
                }

                function deleteClient(btn, id_client){

                    var userConfirmed = window.confirm("<?=$translations['are_you_sure']?>");

                    if (!userConfirmed) {
                        return;
                    }

                    getJSON('Client', 'deleteClient/' + id_client, {}, 'DELETE', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res.success){
                                btn.parentNode.parentNode.remove();
                                showSnack(res.success);
                            } else {
                                showSnack(res.success, res.message);
                            }
                        })
                        .catch();
                }

                function runEditModal(btn, id_client){
                    getJSON('Client', 'getClientById/' + id_client, {}, 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){

                            if(res === null){
                                showSnack(false, "<?=$translations['not_found']?>");
                            }  else {
                                document.getElementById('id').value = id_client;
                                document.getElementById('company_name').value = res.company_name;
                                document.getElementById('tax_number').value = res.tax_number;
                                if(res.can_deferral === 1){
                                    document.getElementById('can_deferral').checked = true;
                                } else {
                                    document.getElementById('can_deferral').checked = false;
                                }
                                document.getElementById('street').value = res.street;
                                document.getElementById('street_number').value = res.street_number;
                                document.getElementById('city').value = res.city;
                                document.getElementById('zip').value = res.zip;
                                document.getElementById('comment').value = res.comment;
                                document.getElementById('phone').value = res.phone;
                                document.getElementById('email').value = res.email;
                                document.getElementById('payment_terms').value = res.payment_terms;
                                document.getElementById('personal_discount_percent').value = res.personal_discount_percent;
                                document.getElementById('peppol_identifier').value = res.peppol_identifier;

                                edit_b2b_modal.show();
                            }
                        })
                        .catch();
                }

            </script>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
