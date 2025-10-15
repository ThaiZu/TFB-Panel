<?php $this->view("page_components/header"); ?>


<div class="page-heading">
    <h3><?=$translations['employee']?></h3>
</div>
<div class="page-content">

    <div class="section">

        <?php if($action == "new"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['new_employee']?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body px-3 py-4-5">
                        <?php if (!empty($warnings)): ?>
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-warning text-center"
                                         role="alert"><?= implode("<br>", $warnings) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>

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
                                    <form class="form form-horizontal">
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="form-body">
                                                    <div class="row">
                                                        <div class="col-4">
                                                            <label><?=$translations['first_name']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="first_name" class="form-control"
                                                                   name="name" placeholder="<?=$translations['first_name']?>" value="<?=old_value('name')?>" required onkeyup="generateUserDetails()">
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['surname']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="surname" class="form-control"
                                                                   name="surname" placeholder="<?=$translations['surname']?>" value="<?=old_value('surname')?>" required onkeyup="generateUserDetails()">
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['display_name']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="display_name" class="form-control"
                                                                   name="display_name" placeholder="<?=$translations['display_name']?>" value="<?=old_value('display_name')?>" required>
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?= $translations['role'] ?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <select class="form-select" name="id_role" id="id_role">
                                                                <option value="1" <?= old_select('role', '1') ?>><?= $translations['standard_account'] ?></option>
                                                            </select>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-1"></div>
                                            <div class="col-5">
                                                <div class="form-body">
                                                    <div class="row">
                                                        <div class="col-4">
                                                            <label><?=$translations['phone']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="phone" class="form-control"
                                                                   name="phone" placeholder="<?=$translations['phone']?>" value="<?=old_value('phone')?>" required>
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['language']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <select class="form-select" name="lang_code" id="lang_code">
                                                                <option value="fr" <?=old_select('lang_code', 'fr')?>>FR</option>
                                                                <option value="en" <?=old_select('lang_code', 'en')?>>ENG</option>
                                                                <option value="nl" <?=old_select('lang_code', 'nl')?>>NL</option>
                                                                <option value="pl" <?=old_select('lang_code', 'pl')?>>PL</option>
                                                            </select>
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['production_area']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <select class="form-select" name="id_production_area" id="id_production_area">
                                                                <?php if(!empty($production_areas)): ?>
                                                                    <?php foreach ($production_areas as $production_area): ?>
                                                                        <option value="<?=$production_area->getId()?>" <?=old_select('id_production_area', $production_area->getId())?>><?=$production_area->getName()?></option>
                                                                    <?php endforeach; ?>
                                                                <?php endif; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-5">
                                                <div class="row">
                                                    <div class="col-4">
                                                        <label><?=$translations['login']?></label>
                                                    </div>
                                                    <div class="col-8 form-group">
                                                        <input type="text" id="login" class="form-control"
                                                               name="login" placeholder="<?=$translations['login']?>" value="<?=old_value('login')?>" required>
                                                    </div>

                                                    <div class="col-4">
                                                        <label><?=$translations['password']?></label>
                                                    </div>
                                                    <div class="col-8 form-group">
                                                        <input type="text" id="password" class="form-control"
                                                               name="password" placeholder="<?=$translations['password']?>" value="<?=old_value('password')?>" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-2"></div>
                                            <div class="col-5">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <label class="form-label" for="workstations">
                                                            <?=$translations['workstation']?>
                                                        </label>
                                                        <div class="form-group">
                                                            <select class="choices form-select multiple-remove" id="workstations" name="workstations[]"
                                                                    multiple="multiple">
                                                                <?php if(!empty($workstations)): ?>
                                                                    <?php foreach ($workstations as $workstation): ?>
                                                                        <option value="<?=$workstation->getId()?>" <?= old_select("workstations", $workstation->getId()) ?>> <?=$workstation->getName()?> </option>
                                                                    <?php endforeach; ?>
                                                                <?php endif; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-6">
                                                <button class="btn btn-success"><?=$translations['add']?></button>
                                            </div>
                                            <div class="col-6">
                                                <a href="<?=ROOT?>/Employee/manage/list" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
                function generateUserDetails() {
                    const first_name = document.getElementById('first_name').value;
                    const surname = document.getElementById('surname').value;
                    const display_name_inp = document.getElementById('display_name');
                    const login_inp = document.getElementById('login');

                    if (!first_name || !surname) {
                        display_name_inp.value = "";
                        login_inp.value = "";
                        return;
                    }

                    // Format display name
                    const displayName = `${first_name} ${surname.charAt(0).toUpperCase()}.`;

                    // Format username
                    const formattedFirstName = first_name.toLowerCase().slice(0, 3);
                    const formattedLastName = surname.toLowerCase().slice(0, 3);
                    const username = `${formattedFirstName}_${formattedLastName}`;

                    display_name_inp.value = displayName
                    login_inp.value = username

                }

            </script>

        <?php elseif($action == "edit"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['edit_employee']?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body px-3 py-4-5">
                        <?php if (!empty($warnings)): ?>
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-warning text-center"
                                         role="alert"><?= implode("<br>", $warnings) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>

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
                                    <form class="form form-horizontal">
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="form-body">
                                                    <div class="row">
                                                        <div class="col-4">
                                                            <label><?=$translations['first_name']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="first_name" class="form-control"
                                                                   name="name" placeholder="<?=$translations['first_name']?>" value="<?=old_value('name', $row->getName())?>" onkeyup="generateUserDetails()">
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['surname']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="surname" class="form-control"
                                                                   name="surname" placeholder="<?=$translations['surname']?>" value="<?=old_value('surname', $row->getSurname())?>" onkeyup="generateUserDetails()">
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['display_name']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="display_name" class="form-control"
                                                                   name="display_name" placeholder="<?=$translations['display_name']?>" value="<?=old_value('display_name', $row->getDisplayName())?>">
                                                        </div>
                                                        <div class="col-4">
                                                            <label><?= $translations['role'] ?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <select class="form-select" name="id_role" id="id_role">
                                                                <option value="1" <?= old_select('role', '1') ?>><?= $translations['standard_account'] ?></option>
                                                            </select>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-1"></div>
                                            <div class="col-5">
                                                <div class="form-body">
                                                    <div class="row">
                                                        <div class="col-4">
                                                            <label><?=$translations['phone']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <input type="text" id="phone" class="form-control"
                                                                   name="phone" placeholder="<?=$translations['phone']?>" value="<?=old_value('phone', $row->getPhone())?>">
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['language']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <select class="form-select" name="lang_code" id="lang_code">
                                                                <option value="fr" <?=old_select('lang_code', 'fr', $row->getLangCode())?>>FR</option>
                                                                <option value="en" <?=old_select('lang_code', 'en', $row->getLangCode())?>>ENG</option>
                                                                <option value="nl" <?=old_select('lang_code', 'nl', $row->getLangCode())?>>NL</option>
                                                                <option value="pl" <?=old_select('lang_code', 'pl', $row->getLangCode())?>>PL</option>
                                                            </select>
                                                        </div>

                                                        <div class="col-4">
                                                            <label><?=$translations['production_area']?></label>
                                                        </div>
                                                        <div class="col-8 form-group">
                                                            <select class="form-select" name="id_production_area" id="id_production_area">
                                                                <?php if(!empty($production_areas)): ?>
                                                                    <?php foreach ($production_areas as $production_area): ?>
                                                                        <option value="<?=$production_area->getId()?>" <?=old_select('id_production_area', $production_area->getId(), $row->getIdProductionArea())?>><?=$production_area->getName()?></option>
                                                                    <?php endforeach; ?>
                                                                <?php endif; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-5">
                                                <div class="row">
                                                    <div class="col-4">
                                                        <label><?=$translations['login']?></label>
                                                    </div>
                                                    <div class="col-8 form-group">
                                                        <input type="text" id="login" class="form-control"
                                                               name="login" placeholder="<?=$translations['login']?>" value="<?=old_value('login', $row->getLogin())?>" required>
                                                    </div>

                                                    <div class="col-4">
                                                        <label><?=$translations['password']?></label>
                                                    </div>
                                                    <div class="col-8 form-group">
                                                        <input type="text" id="password" class="form-control"
                                                               name="password" placeholder="<?=$translations['password']?>" value="<?=old_value('password')?>">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-2"></div>
                                            <div class="col-5">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <label class="form-label" for="workstations">
                                                            <?=$translations['workstation']?>
                                                        </label>
                                                        <div class="form-group">
                                                            <select class="choices form-select multiple-remove" id="workstations" name="workstations[]"
                                                                    multiple="multiple">
                                                                <?php if(!empty($workstations)): ?>
                                                                    <?php foreach ($workstations as $workstation): ?>
                                                                        <?php
                                                                        if(isset($_POST['workstations'])){
                                                                            $selected = old_select("workstations", $workstation->getId());
                                                                        } else {
                                                                            $selected = $row->isWorkstationAssigned($workstation->getId()) ? "selected" : "";
                                                                        }
                                                                        ?>

                                                                        <option value="<?=$workstation->getId()?>" <?= $selected ?>> <?=$workstation->getName()?> </option>
                                                                    <?php endforeach; ?>
                                                                <?php endif; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-6">
                                                <button class="btn btn-warning"><?=$translations['save']?></button>
                                            </div>
                                            <div class="col-6">
                                                <a href="<?=ROOT?>/Employee/manage/profile/<?=$row->getId();?>" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
                function generateUserDetails() {
                    const first_name = document.getElementById('first_name').value;
                    const surname = document.getElementById('surname').value;
                    const display_name_inp = document.getElementById('display_name');
                    const login_inp = document.getElementById('login');

                    if (!first_name || !surname) {
                        display_name_inp.value = "";
                        login_inp.value = "";
                        return;
                    }

                    // Format display name
                    const displayName = `${first_name} ${surname.charAt(0).toUpperCase()}.`;

                    // Format username
                    const formattedFirstName = first_name.toLowerCase().slice(0, 3);
                    const formattedLastName = surname.toLowerCase().slice(0, 3);
                    const username = `${formattedFirstName}_${formattedLastName}`;

                    display_name_inp.value = displayName
                    login_inp.value = username

                }

            </script>

        <?php elseif($action == "delete"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['delete_employee']?></h4>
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
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="row">
                                        <div class="col-12">
                                            <label class="form-label" for="name">
                                                <?=$translations['display_name']?>
                                            </label>
                                            <input class="form-control" name="name" id="name" value="<?=$row->getName();?> <?=$row->getSurname()?>" required>
                                        </div>
                                    </div>
                                    <div class="row mt-4">
                                        <div class="col-6">
                                            <button class="btn btn-danger"><?=$translations['confirm']?></button>
                                        </div>
                                        <div class="col-6">
                                            <a href="<?=ROOT?>/Employee/manage/profile/<?=$row->getId()?>" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif($action == "list"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['employee']?>s <a href="<?=ROOT?>/Employee/manage/new" role="button" class="btn btn-primary"><?=$translations['add']?></a></h4>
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
                                <table class="table table-hover">
                                    <thead>
                                    <th style="width: 40%"><?=$translations['display_name']?></th>
                                    <th style="width: 30%"><?=$translations['production_area']?></th>
                                    <th style="width: 15%"></th>
                                    <th style="width: 15%"></th>
                                    </thead>
                                    <tbody>

                                    <?php if(!empty($employees)): ?>
                                        <?php foreach ($employees as $employee): ?>
                                            <tr>
                                                <td><?=$employee->getName()?> <?=$employee->getSurname()?></td>
                                                <td><?=$employee->getProductionAreaName()?></td>
                                                <td class="text-center">
                                                    <a href="<?=ROOT?>/Employee/manage/profile/<?=$employee->getId();?>" class="btn btn-info" role="button">
                                                        <?=$translations['details']?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <button class="btn btn-outline-info" onclick="runEarningsModal(<?=$employee->getId()?>)"><?=$translations['earnings']?></button>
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

            <div class="modal fade" id="earnings_modal" tabindex="-1" role="dialog"
                 aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"
                     role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><?=$translations['plan_course']?></h5>
                            <button type="button" class="close" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <table class="table">
                                        <thead>
                                            <th style="width: 50%"></th>
                                            <th style="width: 40%"></th>
                                            <th style="width: 10%"></th>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><?=$translations['money_per_hour']?>[€]</td>
                                                <td><input type="number" class="form-control" id="money_per_hour"></td>
                                                <td>
                                                    <button class="btn btn-warning" onclick="updateMoneyPerHour()" type="button"><?=$translations['save']?></button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary"
                                    data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
        <script type="text/javascript">

            const earnings_modal = new bootstrap.Modal(document.getElementById("earnings_modal"), {});
            function runEarningsModal(id_employee){

                getJSON('Employee', 'getEarnings/' + id_employee, {} , 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res == null){
                            showSnack(false);
                            return;
                        }

                        document.getElementById('money_per_hour').value = res.money_per_hour;
                        document.getElementById('money_per_hour').setAttribute("id_employee", res.id);
                        earnings_modal.show();


                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                    });
            }

            function updateMoneyPerHour(){
                const input = document.getElementById('money_per_hour');
                const id_employee = input.getAttribute("id_employee");
                const data = {
                    id : id_employee,
                    money_per_hour : input.value
                }

                getJSON('Employee', 'updateEmployeeData/' + id_employee, data, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        earnings_modal.hide();
                        showSnack(res.success);
                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                    });
            }

        </script>

        <?php elseif($action == "profile"): ?>

            <div class="row">
                <div class="col-5">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['employee_profile']?>
                                <a href="<?=ROOT?>/Employee/manage/delete/<?=$employee->getId();?>" role="button" class="btn btn-danger">
                                    X
                                </a>
                                <a href="<?=ROOT?>/Employee/manage/edit/<?=$employee->getId();?>" role="button" class="btn btn-warning float-end">
                                    <i class="icon dripicons-document-edit"></i>
                                </a>
                            </h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12">
                                        <table class="table">
                                            <thead>
                                            <th style="width: 60%;"></th>
                                            <th style="width: 40%;"></th>
                                            </thead>
                                            <tbody id="id_product_data">
                                            <tr>
                                                <td class="font-bold"><?=$translations['first_name']?></td>
                                                <td>
                                                    <?=$employee->getName()?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold"><?=$translations['surname']?></td>
                                                <td>
                                                    <?=$employee->getSurname();?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold"><?=$translations['display_name']?></td>
                                                <td>
                                                    <?=$employee->getDisplayName();?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold"><?=$translations['phone']?></td>
                                                <td>
                                                    <?=$employee->getPhone();?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold"><?=$translations['language']?></td>
                                                <td>
                                                    <?=$employee->getLangCode();?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold"><?=$translations['production_area']?></td>
                                                <td>
                                                    <?=$employee->getProductionAreaName();?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold"><?=$translations['workstation']?></td>
                                                <td>
                                                    <?=$employee->getWorkstationString();?>
                                                </td>
                                            </tr>

                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <form method="POST">
                                        <div class="col-12">
                                            <label class="form-label" for="employee_role">
                                                <?=$translations['role']?>
                                            </label>
                                            <div class="form-group">
                                                <select class="choices form-select multiple-remove" id="employee_role" name="employee_role[]"
                                                        multiple="multiple">
<!--                                                    --><?php //if(!empty($roles)): ?>
<!--                                                        --><?php //foreach ($roles as $role): ?>
<!--                                                            --><?php //$selected = (in_array($role['id'], $employee_data['employee_role'])) ? "selected" : "" ?>
<!--                                                            <option value="--><?//=$role['id']?><!--" --><?//=$selected?><!--> --><?//=$role['name']?><!-- </option>-->
<!--                                                        --><?php //endforeach; ?>
<!--                                                    --><?php //endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <button class="btn btn-success float-end"><?=$translations['save']?></button>
                                        </div>
                                    </form>
                                </div>
                                <div class="row mt-5">
                                    <div class="col-4">
                                        <a href="<?=ROOT?>/Employee/manage/list" role="button" class="btn btn-secondary"><?=$translations['back']?></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-7">
                    <div class="row">
                        <div class="col-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <?=$translations['finished_courses']?>
                                        <!--                                        <button class="btn btn-primary float-end" type="button" onclick="runNewCourseModal()">--><?//=$translations['plan_course']?><!--</button>-->
                                    </h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-12">
                                                <table class="table">
                                                    <thead>
                                                    <th style="width: 60%;"><?=$translations['first_name']?></th>
                                                    <th style="width: 40%;"><?=$translations['finished_date']?></th>
                                                    </thead>
                                                    <tbody>
                                                    <?php if(!empty($realised_courses)): ?>
                                                        <?php foreach ($realised_courses as $realised_course): ?>
                                                            <tr>
                                                                <td><?=$realised_course['name']?></td>
                                                                <td><?=$realised_course['end_date']?></td>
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
                        </div>

                        <div class="col-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <?=$translations['pending_courses']?>
                                        <!--                                        <button class="btn btn-primary float-end" type="button" onclick="runNewCourseModal()">--><?//=$translations['plan_course']?><!--</button>-->
                                    </h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-12">
                                                <table class="table">
                                                    <thead>
                                                    <th style="width: 60%;"><?=$translations['first_name']?></th>
                                                    <th style="width: 40%;"><?=$translations['starting_date']?></th>
                                                    </thead>
                                                    <tbody>
                                                    <?php if(!empty($pending_courses)): ?>
                                                        <?php foreach ($pending_courses as $pending_course): ?>
                                                            <tr>
                                                                <td><?=$pending_course['name']?></td>
                                                                <td><?=$pending_course['end_date']?></td>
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
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <?=$translations['available_skills']?>
                                    </h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-12">
                                                <table class="table">
                                                    <thead>
                                                    <th style="width: 70%;"></th>
                                                    <th style="width: 30%;"></th>
                                                    </thead>
                                                    <tbody>
                                                    <?php if(!empty($available_skills)): ?>
                                                        <?php foreach ($available_skills as $available_skill): ?>
                                                            <tr>
                                                                <td colspan="2"><?=$available_skill['name']?></td>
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
                        </div>
                        <div class="col-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <?=$translations['missing_skills']?>
                                    </h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-12">
                                                <table class="table">
                                                    <thead>
                                                    <th style="width: 60%;"><?=$translations['skills']?></th>
                                                    <th style="width: 40%;"><?=$translations['course']?></th>
                                                    </thead>
                                                    <tbody>
                                                    <?php if(!empty($missing_skills)): ?>
                                                        <?php foreach ($missing_skills as $missing_skill): ?>
                                                            <tr>
                                                                <td><?=$missing_skill['name']?></td>
                                                                <td>
                                                                    <?php if(isset($missing_skill['pending_course_date'])): ?>
                                                                        <?=$missing_skill['pending_course_date']?>
                                                                    <?php else: ?>
                                                                        <button class="btn btn-primary float-end" type="button" onclick="runNewCourseModal()"><?=$translations['plan_course']?></button>
                                                                    <?php endif; ?>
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
                        </div>
                    </div>
                </div>

            </div>


            <div class="modal fade" id="new_course_modal" tabindex="-1" role="dialog"
                 aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"
                     role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><?=$translations['plan_course']?></h5>
                            <button type="button" class="close" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <form method="POST" id="id_new_course_form">
                                        <div class="row">
                                            <div class="col-4">
                                                <label for="name" class="form-label">
                                                    <?=$translations['first_name']?>
                                                </label>
                                                <input type="text" class="form-control" name="name" id="name" value="">
                                            </div>
                                            <div class="col-5">
                                                <label for="name" class="form-label">
                                                    <?=$translations['description']?>
                                                </label>
                                                <textarea class="form-control" name="description" id="description"></textarea>
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="id_instructor">
                                                    <?=$translations['instructor']?>
                                                </label>
                                                <select class="form-select" name="id_instructor" id="id_instructor">
                                                    <?php if(!empty($instructors)): ?>
                                                        <?php foreach ($instructors as $instructor): ?>
                                                            <option value="<?=$instructor['id']?>"><?=$instructor['display_name']?></option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mt-4">
                                            <div class="col-4">
                                                <label class="form-label" for="start_date">
                                                    <?=$translations['starting_date']?>
                                                </label>
                                                <input type="date" class="form-control" name="start_date" value="" id="start_date">
                                            </div>
                                            <div class="col-4">
                                                <label class="form-label" for="end_date">
                                                    <?=$translations['ending_date']?>
                                                </label>
                                                <input type="date" class="form-control" name="end_date" value="" id="end_date">
                                            </div>
                                        </div>

                                        <div class="divider mt-5">
                                            <div class="divider-text"><?=$translations['employee']?></div>
                                        </div>

                                        <div class="row mt-3">
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <div class="checkbox">
                                                        <input type="checkbox" class="form-check-input" id="emp<?=$employee->getId();?>" value="<?=$employee->getId();?>" name="employees[]" checked disabled>
                                                        <label for="emp<?=$employee->getId();?>"><?=$employee->getDisplayName();?></label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="divider mt-5">
                                            <div class="divider-text"><?=$translations['list_of_skills']?></div>
                                        </div>

                                        <div class="row mt-3" id="id_employee_skills">
                                            <?php if(!empty($skills)): ?>
                                                <?php foreach ($skills as $skill): ?>

                                                    <div class="col-4 mt-3">
                                                        <div class="form-check">
                                                            <div class="checkbox">
                                                                <input type="checkbox" class="form-check-input" id="skill<?=$skill['id']?>" value="<?=$skill['id']?>" name="skills[]">
                                                                <label for="skill<?=$skill['id']?>"><?=$skill['name']?></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>

                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success" type="button" onclick="newCourseAjax()"><?=$translations['save']?></button>

                            <button type="button" class="btn btn-light-secondary"
                                    data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>


        <?php else: ?>


        <?php endif; ?>

    </div>

</div>
<?php $this->view("page_components/footer"); ?>


<!--<script type="text/javascript">-->
<!--    const newCourseModal = new bootstrap.Modal(document.getElementById("new_course_modal"), {});-->
<!---->
<!--    function runNewCourseModal(){-->
<!--        newCourseModal.show();-->
<!--    }-->
<!---->
<!--    function newCourseAjax(){-->
<!--        // Initialize an empty array to store form data-->
<!--        var formData = {};-->
<!---->
<!--        const name = document.getElementById('name');-->
<!--        const description = document.getElementById('description');-->
<!--        const id_instructor = document.getElementById('id_instructor');-->
<!--        const start_date = document.getElementById('start_date');-->
<!--        const end_date = document.getElementById('end_date');-->
<!---->
<!--        formData.name = name.value;-->
<!--        formData.description = description.value;-->
<!--        formData.id_instructor = id_instructor.value;-->
<!--        formData.start_date = start_date.value;-->
<!--        formData.end_date = end_date.value;-->
<!--        formData.id_shop = document.getElementById('id_shop').value;-->
<!---->
<!--        name.value = "";-->
<!--        description.value = "";-->
<!--        id_instructor.value = "";-->
<!--        start_date.value = "";-->
<!--        end_date.value = "";-->
<!---->
<!---->
<!--        var selectedEmployees = [];-->
<!--        var employeeCheckboxes = document.querySelectorAll('[name="employees[]"]:checked');-->
<!--        employeeCheckboxes.forEach(function(checkbox) {-->
<!--            selectedEmployees.push(checkbox.value);-->
<!--        });-->
<!---->
<!--        formData.employees = selectedEmployees-->
<!---->
<!--        var selectedSkills = [];-->
<!--        var skillCheckboxes = document.querySelectorAll('[name="skills[]"]:checked');-->
<!--        skillCheckboxes.forEach(function(checkbox) {-->
<!--            selectedSkills.push(checkbox.value);-->
<!--        });-->
<!---->
<!--        for(let i=0; i<skillCheckboxes.length; i++){-->
<!--            skillCheckboxes[i].checked = false;-->
<!--        }-->
<!---->
<!--        formData.skills = selectedSkills-->
<!---->
<!--        const promise = getJSON("course", "create", "data="+JSON.stringify(formData));-->
<!--        promise.then(function(res){-->
<!--            showSnack(res)-->
<!--            if(res){-->
<!--                newCourseModal.hide();-->
<!--                location.reload();-->
<!--            }-->
<!---->
<!--        })-->
<!---->
<!--    }-->
<!---->
<!---->
<!---->
<!--</script>-->
