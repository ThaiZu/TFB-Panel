

<div class="page-heading">
    <h3><?=$translations['b2c']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

            <div class="card fb-card">
                <div class="card-header fb-card-header">
                    <h4 class="card-title"><?=$translations['new_b2c_client']?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body fb-card-body ">
                        <?php if(!empty($errors)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if(!empty($messages)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-success text-center" role="alert"><?=implode("<br>", $messages)?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="row">

                                <div class="col-12">
                                    <div class="client-create-fields">
                                        <div class="row">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="name">
                                                    <?=$translations['name']?>
                                                </label>
                                                <input type="text" class="form-control" name="name" id="name" value="<?=old_value('name')?>" required>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="surname">
                                                    <?=$translations['surname']?>
                                                </label>
                                                <input type="text" class="form-control" name="surname" id="surname" value="<?=old_value('surname')?>" required>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="personal_discount_percent">
                                                    <?=$translations['personal_discount_perc']?>
                                                </label>
                                                <input type="text" class="form-control" name="personal_discount_percent" id="personal_discount_percent" value="<?=old_value('personal_discount_percent')?>" required>
                                            </div>

                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="phone">
                                                    <?=$translations['phone']?>
                                                </label>
                                                <textarea class="form-control" name="phone" id="phone"><?=old_value('phone')?></textarea>
                                            </div>
                                            <div class="col-12 col-md-6">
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
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="street">
                                                    <?=$translations['street']?>
                                                </label>
                                                <input type="text" class="form-control" name="street" id="street" value="<?=old_value('street')?>">
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="street_number">
                                                    <?=$translations['street_number']?>
                                                </label>
                                                <input type="text" class="form-control" name="street_number" id="street_number" value="<?=old_value('street_number')?>">
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="city">
                                                    <?=$translations['city']?>
                                                </label>
                                                <input type="text" class="form-control" name="city" id="city" value="<?=old_value('city')?>">
                                            </div>
                                            <div class="col-12 col-md-6">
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
                                                <a href="<?=ROOT?>/Client/b2c" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                            </div>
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
                    <h4 class="card-title"><?=$translations['b2c_clients']?> <a href="<?=ROOT?>/clients/b2c/new" class="btn btn-primary" role="button"><?=$translations['add']?></a> </h4>
                </div>
                <div class="card-content">
                    <div class="card-body fb-card-body ">
                        <?php if(!empty($errors)): ?>
                            <div class="row">

                                <div class="col-12 col-md-6">
                                    <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="table-responsive" tabindex="0"><table class="table table-hover mt-3" id="client_table">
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
                                                    <button class="btn btn-warning" onclick="runEditModal(this, <?=$client->getId()?>)" aria-label="<?= $translations['edit'] ?>"><i class="icon dripicons-document-edit"></i></button>
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger" onclick="deleteClient(this, <?=$client->getId()?>)" aria-label="<?= $translations['delete'] ?>">X</button>
                                                </td>
                                                <td>
                                                    <button class="btn btn-outline-info" onclick="transferToB2B(<?=$client->getId();?>, '<?=$client->getName();?>', '<?=$client->getSurname();?>')"><?=$translations['transfer']?></button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="transfer_to_b2b_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="transfer_modal_title"><?=$translations['transfer']?> - <span id="client_name_display"></span></h5>
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <table class="table text-sm client-form-table">
                                        <thead>
                                        <td style="width: 40%"></td>
                                        <td style="width: 60%"></td>
                                        </thead>
                                        <tbody id="client_tbody">
                                        <input type="hidden" name="id" id="id">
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
                                            <td><?=$translations['company_name']?></td>
                                            <td><input type="text" class="form-control" id="company_name" name="company_name"></td>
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
                                    <table class="table text-sm client-form-table">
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
                                                <td><?=$translations['personal_discount_perc']?></td>
                                                <td><input type="number" class="form-control" id="personal_discount_percent" name="personal_discount_percent"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success" onclick="saveB2C()"><?=$translations['save']?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>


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
                const transfer_b2b_modal = new bootstrap.Modal(document.getElementById("transfer_to_b2b_modal"), {});

                function transferToB2B(id, name, surname){
                    getJSON('Client', 'getClientById/' + id, {}, 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res === null){
                                showSnack(false, "<?=$translations['not_found']?>");
                            } else {
                                // Zapisz ID klienta
                                document.getElementById('id').value = res.id;

                                // Wyświetl nazwę klienta w nagłówku modala
                                const clientNameDisplay = document.getElementById('client_name_display');
                                const fullName = (res.name || '') + ' ' + (res.surname || '');
                                clientNameDisplay.textContent = fullName.trim();

                                // Wypełnij formularz danymi klienta
                                document.getElementById('tax_number').value = res.tax_number || '';
                                document.getElementById('company_name').value = res.company_name || '';
                                document.getElementById('street').value = res.street || '';
                                document.getElementById('street_number').value = res.street_number || '';
                                document.getElementById('city').value = res.city || '';
                                document.getElementById('zip').value = res.zip || '';
                                document.getElementById('comment').value = res.comment || '';
                                document.getElementById('phone').value = res.phone || '';
                                document.getElementById('email').value = res.email || '';
                                document.getElementById('payment_terms').value = res.payment_terms || '';
                                document.getElementById('personal_discount_percent').value = res.personal_discount_percent || '';
                                document.getElementById('peppol_identifier').value = res.peppol_identifier || '';

                                // Ustaw checkbox dla can_deferral
                                document.getElementById('can_deferral').checked = res.can_deferral === 1;

                                transfer_b2b_modal.show();
                            }
                        })
                        .catch();
                }

                function normalizeTaxNumber(taxNumber){
                    return taxNumber.replace(/[^A-Za-z0-9]/g, '');
                }

                function searchCustomerByTaxNumber(btn){
                    const taxNumberInput = document.getElementById('tax_number');
                    btn.disabled = true;

                    document.getElementById('search_icon').style.display = "none"
                    document.getElementById('loading_spinner').style.display = "block"

                    const taxNumber = taxNumberInput.value;
                    taxNumberInput.value = normalizeTaxNumber(taxNumber);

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

                    // Pobierz tylko pola input (odpowiedź na pytanie użytkownika)
                    let inputs = tbody.querySelectorAll('input[type="text"], input[type="number"], input[type="hidden"]');

                    for(let i=0; i<inputs.length; i++){
                        data[inputs[i].name] = inputs[i].value;
                    }

                    // Obsługa checkboxa
                    const canDeferralCheckbox = tbody.querySelector('input[name="can_deferral"]');
                    if(canDeferralCheckbox) {
                        data.can_deferral = canDeferralCheckbox.checked ? 1 : 0;
                    }

                    // Obsługa textarea
                    const commentTextarea = tbody.querySelector('textarea[name="comment"]');
                    if(commentTextarea) {
                        data.comment = commentTextarea.value;
                    }

                    // Ustaw is_b2b na 1 aby przekształcić klienta
                    data.is_b2b = 1;

                    data.name = null;
                    data.surname = null;
                    getJSON('Client', 'updateClient/' + data.id, data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res){
                                // Usuń klienta z tabeli B2C po przekształceniu do B2B
                                const client_row = document.getElementById("client_"+data.id)
                                if(client_row) {
                                    client_row.remove();
                                }
                            }
                            transfer_b2b_modal.hide();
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

                async function saveB2C() {
                    const modal = document.getElementById('edit_b2c_modal');
                    const data = {};
                    modal.querySelectorAll('input[name], textarea[name]').forEach(input => { data[input.name] = input.value; });
                    const button = modal.querySelector('[onclick="saveB2C()"]');
                    button.disabled = true;
                    try {
                        const response = await getJSON('Client', 'updateClient/' + data.id, data, 'PATCH', {'Content-Type': 'application/json'});
                        if (!response || response.success === false || response.status === 'error') {
                            showSnack(false, response?.description || '<?= $translations['data_not_found'] ?>');
                            return;
                        }
                        edit_b2c_modal.hide();
                        location.reload();
                    } catch (error) {
                        showSnack(false, '<?= $translations['data_not_found'] ?>');
                    } finally {
                        button.disabled = false;
                    }
                }

                function runEditModal(btn, id_client){
                    const field = name => document.querySelector('#edit_b2c_modal [name="' + name + '"]');
                    getJSON('Client', 'getClientById/' + id_client, {}, 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){

                            if(res === null){
                                showSnack(false, "<?=$translations['not_found']?>");
                            }  else {
                                field('id').value = id_client;
                                field('name').value = res.name;
                                field('surname').value = res.surname;
                                field('street').value = res.street;
                                field('street_number').value = res.street_number;
                                field('city').value = res.city;
                                field('zip').value = res.zip;
                                field('comment').value = res.comment;
                                field('phone').value = res.phone;
                                field('email').value = res.email;
                                field('personal_discount_percent').value = res.personal_discount_percent;

                                edit_b2c_modal.show();
                            }
                        })
                        .catch();
                }

            </script>

        <?php endif; ?>

    </div>
</div>
