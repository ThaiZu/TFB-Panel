<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['b2c']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['new_b2c_client']?></h4>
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
                                                <label class="form-label" for="name">
                                                    <?=$translations['name']?>
                                                </label>
                                                <input type="text" class="form-control" name="name" id="name" value="<?=old_value('name')?>" required>
                                            </div>
                                            <div class="col-4">
                                                <label class="form-label" for="surname">
                                                    <?=$translations['surname']?>
                                                </label>
                                                <input type="text" class="form-control" name="surname" id="surname" value="<?=old_value('surname')?>" required>
                                            </div>
                                            <div class="col-4">
                                                <label class="form-label" for="personal_discount_percent">
                                                    <?=$translations['personal_discount_perc']?>
                                                </label>
                                                <input type="text" class="form-control" name="personal_discount_percent" id="personal_discount_percent" value="<?=old_value('personal_discount_percent')?>" required>
                                            </div>

                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-4">
                                                <label class="form-label" for="phone">
                                                    <?=$translations['phone']?>
                                                </label>
                                                <textarea class="form-control" name="phone" id="phone"><?=old_value('phone')?></textarea>
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="email">
                                                    <?=$translations['email']?>
                                                </label>
                                                <input type="text" class="form-control" name="email" id="email" value="<?=old_value('email')?>" required>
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
                                                <a href="<?=ROOT?>/B2C/clients" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['b2c_clients']?> <a href="<?=ROOT?>/Client/b2c/new" class="btn btn-primary" role="button"><?=$translations['add']?></a> </h4>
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

                        <div class="row mt-3">
                            <div class="col-12">
                                <table class="table table-hover mt-3" id="client_table">
                                    <thead>
                                    <th style="width: 5%"></th>
                                    <th style="width: 25%"><?=$translations['name']?></th>
                                    <th style="width: 30%"><?=$translations['surname']?></th>
                                    <th style="width: 20%"><?=$translations['phone']?></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 10%"></th>
                                    </thead>
                                    <tbody id="tbody_client">
                                    <?php if(!empty($clients)): ?>
                                        <?php foreach ($clients as $client): ?>
                                            <tr id="client_<?=$client->getId();?>">
                                                <td><i class="icon dripicons-user"></i></td>
                                                <td><?=$client->getName()?></td>
                                                <td><?=$client->getSurname()?></td>
                                                <td><?=$client->getPhone()?></td>
                                                <td>
                                                    <a href="<?=ROOT?>/Offer/manage/new/<?=$client->getId()?>" class="btn btn-info"><?=$translations['prepare_offer']?></a>
                                                </td>
                                                <td>
                                                    <button class="btn btn-warning" onclick="runEditModal(this, <?=$client->getId()?>)"><i class="icon dripicons-document-edit"></i></button>
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger" onclick="deleteClient(this, <?=$client->getId()?>)">X</button>
                                                </td>
                                                <td>
                                                    <button class="btn btn-outline-info" onclick="transferToB2B(<?=$client->getId();?>, '<?=$client->getName();?>', '<?=$client->getSurname();?>')"><?=$translations['transfer']?></button>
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

            <div class="modal fade text-left w-100" id="transfer_b2b" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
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
                                    <input type="hidden" id="id_transferred_client">
                                    <table class="table">
                                        <thead>
                                            <th style="width: 33%"></th>
                                            <th style="width: 66%"></th>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><?=$translations['company_name']?></td>
                                                <td><input type="text" class="form-control" id="company_name"></td>
                                            </tr>
                                        <tr>
                                            <td><?=$translations['tax_number']?></td>
                                            <td><input type="text" class="form-control" id="tax_number"></td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success" onclick="saveTransferToB2B()"><?=$translations['save']?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="edit_b2c_modal" tabindex="-1" role="dialog"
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
                                    <input type="hidden" id="id_selected_transaction">
                                    <table class="table text-sm">
                                        <thead>
                                        <td style="width: 40%"></td>
                                        <td style="width: 60%"></td>
                                        </thead>
                                        <tbody id="client_tbody">
                                            <input type="hidden" name="id" id="id">
                                            <tr>
                                                <td><?=$translations['name']?></td>
                                                <td><input type="text" class="form-control" id="name" name="name"></td>
                                            </tr>
                                            <tr>
                                                <td><?=$translations['surname']?></td>
                                                <td><input type="text" class="form-control" id="surname" name="surname"></td>
                                            </tr>
                                            <tr>
                                                <td><?=$translations['street']?></td>
                                                <td><input type="text" class="form-control" id="street" name="street"></td>
                                            </tr>
                                            <tr>
                                                <td><?=$translations['street_number']?>>/td>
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
                                                <td><?=$translations['personal_discount_perc']?></td>
                                                <td><input type="number" class="form-control" id="personal_discount_percent" name="personal_discount_percent"></td>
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

                const edit_b2c_modal = new bootstrap.Modal(document.getElementById("edit_b2c_modal"), {});
                const transfer_b2b_modal = new bootstrap.Modal(document.getElementById("transfer_b2b"), {});

                function transferToB2B(id, name, surname){
                    const fullName = name ? `${name} ${surname}` : surname;

                    document.getElementById('company_name').value = fullName
                    document.getElementById('id_transferred_client').value = id;

                    transfer_b2b_modal.show();
                }

                function saveTransferToB2B(){
                    const data = {
                        id : document.getElementById('id_transferred_client').value,
                        company_name : document.getElementById('company_name').value,
                        tax_number : document.getElementById('tax_number').value,
                        name : null,
                        surname : null,
                        is_b2b : 1
                    }

                    getJSON('Client', 'updateClient/' + data.id, data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res){
                                const client_row = document.getElementById("client_"+data.id)
                                client_row.remove();
                            }
                            transfer_b2b_modal.hide();
                            showSnack(res);
                        })
                        .catch();
                }

                function saveB2B(){
                    let data = {};
                    let tbody = document.getElementById('client_tbody');
                    let inputs = tbody.querySelectorAll("input");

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
                                client_row.cells[1].innerText = data.name;
                                client_row.cells[2].innerText = data.surname;
                                client_row.cells[3].innerText = data.phone;
                            }
                            edit_b2c_modal.hide();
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
                                document.getElementById('name').value = res.name;
                                document.getElementById('surname').value = res.surname;
                                document.getElementById('street').value = res.street;
                                document.getElementById('street_number').value = res.street_number;
                                document.getElementById('city').value = res.city;
                                document.getElementById('zip').value = res.zip;
                                document.getElementById('comment').value = res.comment;
                                document.getElementById('phone').value = res.phone;
                                document.getElementById('email').value = res.email;
                                document.getElementById('personal_discount_percent').value = res.personal_discount_percent;

                                edit_b2c_modal.show();
                            }
                        })
                        .catch();
                }

            </script>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
