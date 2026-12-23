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

        <?php elseif($action == "list"): ?>

            <?php
                // --- statystyki obliczane po stronie PHP ---
                $stat_total    = count($employees ?? []);
                $stat_active   = 0;
                $stat_inactive = 0;
                $stat_wage_sum = 0;
                $stat_wage_count = 0;
                $areas_count   = [];
                $areas_wage    = [];
                foreach (($employees ?? []) as $emp) {
                    if ($emp->isSoftDelete()) {
                        $stat_inactive++;
                    } else {
                        $stat_active++;
                        if ($emp->getMoneyPerHour() > 0) {
                            $stat_wage_sum   += $emp->getMoneyPerHour();
                            $stat_wage_count++;
                        }
                    }
                    $area = $emp->getProductionAreaName() ?: '—';
                    $areas_count[$area] = ($areas_count[$area] ?? 0) + 1;
                    if (!$emp->isSoftDelete() && $emp->getMoneyPerHour() > 0) {
                        $areas_wage[$area] = ($areas_wage[$area] ?? 0) + $emp->getMoneyPerHour();
                    }
                }
                $stat_wage_avg  = $stat_wage_count > 0 ? round($stat_wage_sum / $stat_wage_count, 2) : 0;
                $stat_wage_total_monthly = round($stat_wage_sum * 160, 2); // szacunek 160h/mies.
                arsort($areas_count);
                $top_area = !empty($areas_count) ? array_key_first($areas_count) : '—';
            ?>

            <!-- ===== KARTY STATYSTYK ===== -->
            <div class="row mb-3">
                <div class="col-6 col-md-3 mb-3">
                    <div class="card stat-card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="stat-icon bg-primary bg-opacity-10 rounded-3 p-3">
                                <i data-feather="users" class="text-muted" style="width:28px;height:28px"></i>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold text-dark" id="stat-total"><?=$stat_total?></div>
                                <div class="text-muted small"><?= htmlspecialchars($translations['em_all_employees'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="card stat-card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="stat-icon bg-success bg-opacity-10 rounded-3 p-3">
                                <i data-feather="user-check" class="text-muted" style="width:28px;height:28px"></i>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold text-dark" id="stat-active"><?=$stat_active?></div>
                                <div class="text-muted small"><?= htmlspecialchars($translations['em_active'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="card stat-card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="stat-icon bg-warning bg-opacity-10 rounded-3 p-3">
                                <i data-feather="dollar-sign" class="text-muted" style="width:28px;height:28px"></i>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold text-dark"><?=$stat_wage_avg?> €/h</div>
                                <div class="text-muted small"><?= htmlspecialchars($translations['em_avg_wage'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="card stat-card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="stat-icon bg-danger bg-opacity-10 rounded-3 p-3">
                                <i data-feather="user-x" class="text-muted" style="width:28px;height:28px"></i>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold text-dark" id="stat-inactive"><?=$stat_inactive?></div>
                                <div class="text-muted small"><?= htmlspecialchars($translations['em_inactive'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="card stat-card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="stat-icon bg-info bg-opacity-10 rounded-3 p-3">
                                <i data-feather="trending-up" class="text-muted" style="width:28px;height:28px"></i>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold text-dark"><?=number_format($stat_wage_total_monthly, 0, ',', ' ')?> €</div>
                                <div class="text-muted small"><?= htmlspecialchars($translations['em_monthly_cost'] ?? '') ?> <small class="d-block"><?= htmlspecialchars($translations['em_monthly_cost_hint'] ?? '') ?></small></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===== DODATKOWE STATYSTYKI — pasek postępu działów ===== -->
            <?php if (!empty($areas_count)): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($translations['em_by_area'] ?? '') ?></span>
                        <small class="text-muted"><?= htmlspecialchars($translations['em_active_plus_inactive'] ?? '') ?></small>
                    </div>
                    <div class="row g-2">
                    <?php foreach ($areas_count as $areaName => $areaCount): ?>
                        <div class="col-12 col-md-6">
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?=htmlspecialchars($areaName)?></span>
                                <span class="fw-semibold"><?=$areaCount?> <?= htmlspecialchars($translations['em_people_short'] ?? '') ?></span>
                            </div>
                            <div class="progress" style="height:8px">
                                <div class="progress-bar bg-primary" role="progressbar"
                                     style="width: <?=$stat_total > 0 ? round($areaCount/$stat_total*100) : 0?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ===== FILTROWANIE / SORTOWANIE ===== -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body py-3">
                    <div class="row g-2 align-items-end">
                        <!-- szukaj -->
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-muted mb-1"><?= htmlspecialchars($translations['em_search'] ?? '') ?></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i data-feather="search" style="width:14px;height:14px"></i></span>
                                <input type="text" id="emp-search" class="form-control" placeholder="<?= htmlspecialchars($translations['em_search_placeholder'] ?? '') ?>" oninput="applyFilters()">
                            </div>
                        </div>
                        <!-- filtr działu -->
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1"><?= htmlspecialchars($translations['em_area'] ?? '') ?></label>
                            <select id="emp-area-filter" class="form-select form-select-sm" onchange="applyFilters()">
                                <option value=""><?= htmlspecialchars($translations['em_all_areas'] ?? '') ?></option>
                                <?php foreach (array_keys($areas_count) as $areaName): ?>
                                    <option value="<?=htmlspecialchars($areaName)?>"><?=htmlspecialchars($areaName)?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- filtr statusu -->
                        <div class="col-6 col-md-2">
                            <label class="form-label small text-muted mb-1"><?= htmlspecialchars($translations['em_status'] ?? '') ?></label>
                            <select id="emp-status-filter" class="form-select form-select-sm" onchange="applyFilters()">
                                <option value="active"><?= htmlspecialchars($translations['em_active'] ?? '') ?></option>
                                <option value="inactive"><?= htmlspecialchars($translations['em_disabled'] ?? '') ?></option>
                                <option value="all"><?= htmlspecialchars($translations['em_everyone'] ?? '') ?></option>
                            </select>
                        </div>
                        <!-- sortowanie -->
                        <div class="col-6 col-md-2">
                            <label class="form-label small text-muted mb-1"><?= htmlspecialchars($translations['em_sort_by'] ?? '') ?></label>
                            <select id="emp-sort" class="form-select form-select-sm" onchange="applyFilters()">
                                <option value="name-asc"><?= htmlspecialchars($translations['em_sort_name_asc'] ?? '') ?></option>
                                <option value="name-desc"><?= htmlspecialchars($translations['em_sort_name_desc'] ?? '') ?></option>
                                <option value="area-asc"><?= htmlspecialchars($translations['em_sort_area_asc'] ?? '') ?></option>
                                <option value="wage-desc"><?= htmlspecialchars($translations['em_sort_wage_desc'] ?? '') ?></option>
                                <option value="wage-asc"><?= htmlspecialchars($translations['em_sort_wage_asc'] ?? '') ?></option>
                            </select>
                        </div>
                        <!-- licznik wyników -->
                        <div class="col-6 col-md-1 text-end">
                            <small class="text-muted"><?= htmlspecialchars($translations['em_results'] ?? '') ?> <strong id="emp-count">0</strong></small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===== TABELA PRACOWNIKÓW ===== -->
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0"><?=$translations['employee']?></h4>
                    <a href="<?=ROOT?>/Employee/manage/new" role="button" class="btn btn-primary btn-sm">
                        <i data-feather="user-plus" style="width:14px;height:14px"></i> <?=$translations['add']?>
                    </a>
                </div>
                <div class="card-content">
                    <div class="card-body px-3 py-4-5">
                        <?php if(!empty($errors)): ?>
                            <div class="row"><div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="row mt-2">
                            <div class="col-12">
                                <table class="table table-hover" id="employees-table">
                                    <thead>
                                        <tr>
                                            <th style="width:30%" class="sortable-col" data-col="name" onclick="sortByCol('name')">
                                                <?=$translations['display_name']?>
                                                <i data-feather="chevrons-up-down" class="sort-icon" style="width:12px;height:12px;opacity:.4"></i>
                                            </th>
                                            <th style="width:22%" class="sortable-col" data-col="area" onclick="sortByCol('area')">
                                                <?=$translations['production_area']?>
                                                <i data-feather="chevrons-up-down" class="sort-icon" style="width:12px;height:12px;opacity:.4"></i>
                                            </th>
                                            <th style="width:14%" class="sortable-col text-end pe-3" data-col="wage" onclick="sortByCol('wage')">
                                                <?= htmlspecialchars($translations['em_wage_col'] ?? '') ?>
                                                <i data-feather="chevrons-up-down" class="sort-icon" style="width:12px;height:12px;opacity:.4"></i>
                                            </th>
                                            <th style="width:12%" class="text-center"><?=$translations['active'] ?? 'Aktywny'?></th>
                                            <th style="width:11%"></th>
                                            <th style="width:11%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="employees-tbody">
                                    <?php if(!empty($employees)): ?>
                                        <?php foreach ($employees as $employee): ?>
                                            <tr id="employee-row-<?=$employee->getId()?>"
                                                class="emp-row <?=$employee->isSoftDelete() ? 'table-secondary text-muted emp-inactive' : 'emp-active'?>"
                                                data-name="<?=htmlspecialchars(strtolower($employee->getName().' '.$employee->getSurname()))?>"
                                                data-area="<?=htmlspecialchars($employee->getProductionAreaName() ?: '—')?>"
                                                data-wage="<?=(float)$employee->getMoneyPerHour()?>"
                                                data-status="<?=$employee->isSoftDelete() ? 'inactive' : 'active'?>">
                                                <td><?=htmlspecialchars($employee->getName())?> <?=htmlspecialchars($employee->getSurname())?></td>
                                                <td><?=htmlspecialchars($employee->getProductionAreaName())?></td>
                                                <td class="text-end pe-3">
                                                    <?= $employee->getMoneyPerHour() > 0 ? number_format($employee->getMoneyPerHour(), 2).' €' : '<span class="text-muted">—</span>' ?>
                                                </td>
                                                <td class="text-center">
                                                    <div class="form-check form-switch d-flex justify-content-center">
                                                        <input class="form-check-input"
                                                               type="checkbox"
                                                               role="switch"
                                                               id="soft-delete-toggle-<?=$employee->getId()?>"
                                                               <?=$employee->isSoftDelete() ? '' : 'checked'?>
                                                               onchange="toggleSoftDelete(<?=$employee->getId()?>, this)">
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <a href="<?=ROOT?>/Employee/manage/profile/<?=$employee->getId();?>" class="btn btn-info btn-sm" role="button">
                                                        <?=$translations['details']?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <button class="btn btn-outline-info btn-sm" onclick="runEarningsModal(<?=$employee->getId()?>)"><?=$translations['earnings']?></button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                                <div id="emp-empty" class="text-center text-muted py-4 d-none">
                                    <i data-feather="inbox" style="width:32px;height:32px;opacity:.3"></i>
                                    <p class="mt-2"><?= htmlspecialchars($translations['em_none'] ?? '') ?></p>
                                </div>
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

            /* ---- modal zarobków ---- */
            const earnings_modal = new bootstrap.Modal(document.getElementById("earnings_modal"), {});

            function runEarningsModal(id_employee){
                getJSON('Employee', 'getEarnings/' + id_employee, {} , 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res == null){ showSnack(false); return; }
                        document.getElementById('money_per_hour').value = res.money_per_hour;
                        document.getElementById('money_per_hour').setAttribute("id_employee", res.id);
                        earnings_modal.show();
                    })
                    .catch(function(error){ console.error('Błąd:', error); });
            }

            function updateMoneyPerHour(){
                const input      = document.getElementById('money_per_hour');
                const id_employee = input.getAttribute("id_employee");
                const data = { id: id_employee, money_per_hour: input.value };

                getJSON('Employee', 'updateEmployeeData/' + id_employee, data, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        earnings_modal.hide();
                        showSnack(res.success);
                        // odśwież komórkę stawki w tabeli
                        const row = document.querySelector('#employees-tbody tr[id="employee-row-' + id_employee + '"]');
                        if (row) {
                            const wageCell = row.cells[2];
                            const v = parseFloat(input.value);
                            wageCell.innerHTML = v > 0 ? v.toFixed(2) + ' €' : '<span class="text-muted">—</span>';
                            row.dataset.wage = v;
                        }
                    })
                    .catch(function(error){ console.error('Błąd:', error); });
            }

            /* ---- soft delete toggle ---- */
            function toggleSoftDelete(id_employee, checkbox) {
                const softDelete = checkbox.checked ? 0 : 1;

                getJSON('Employee', 'toggleSoftDelete/' + id_employee, { soft_delete: softDelete }, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res) {
                        if (res && res.success) {
                            const row = document.getElementById('employee-row-' + id_employee);
                            if (softDelete === 1) {
                                row.classList.add('table-secondary', 'text-muted', 'emp-inactive');
                                row.classList.remove('emp-active');
                                row.dataset.status = 'inactive';
                            } else {
                                row.classList.remove('table-secondary', 'text-muted', 'emp-inactive');
                                row.classList.add('emp-active');
                                row.dataset.status = 'active';
                            }
                            showSnack(true);
                            applyFilters(); // odśwież licznik i widoczność
                        } else {
                            checkbox.checked = !checkbox.checked;
                            showSnack(false);
                        }
                    })
                    .catch(function(error) {
                        console.error('Błąd:', error);
                        checkbox.checked = !checkbox.checked;
                        showSnack(false);
                    });
            }

            /* ================================================================
               FILTROWANIE + SORTOWANIE
            ================================================================ */
            let currentSortCol = 'name';
            let currentSortDir = 'asc';

            function applyFilters() {
                const search     = document.getElementById('emp-search').value.toLowerCase().trim();
                const areaFilter = document.getElementById('emp-area-filter').value;
                const status     = document.getElementById('emp-status-filter').value;
                const sortVal    = document.getElementById('emp-sort').value;

                const [col, dir] = sortVal.split('-');
                currentSortCol = col;
                currentSortDir = dir;

                const tbody = document.getElementById('employees-tbody');
                const rows  = Array.from(tbody.querySelectorAll('tr.emp-row'));

                /* --- filtruj --- */
                let visible = rows.filter(row => {
                    const nameMatch   = !search   || row.dataset.name.includes(search);
                    const areaMatch   = !areaFilter || row.dataset.area === areaFilter;
                    const statusMatch = status === 'all'
                                      || (status === 'active'   && row.dataset.status === 'active')
                                      || (status === 'inactive' && row.dataset.status === 'inactive');
                    return nameMatch && areaMatch && statusMatch;
                });

                /* --- sortuj widoczne --- */
                visible.sort((a, b) => {
                    let va, vb;
                    if (currentSortCol === 'name') {
                        va = a.dataset.name; vb = b.dataset.name;
                        return currentSortDir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
                    } else if (currentSortCol === 'area') {
                        va = a.dataset.area; vb = b.dataset.area;
                        return currentSortDir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
                    } else if (currentSortCol === 'wage') {
                        va = parseFloat(a.dataset.wage) || 0;
                        vb = parseFloat(b.dataset.wage) || 0;
                        return currentSortDir === 'asc' ? va - vb : vb - va;
                    }
                    return 0;
                });

                /* --- ukryj wszystkie, pokaż pasujące w nowej kolejności --- */
                rows.forEach(r => r.style.display = 'none');
                visible.forEach(r => {
                    r.style.display = '';
                    tbody.appendChild(r); // reorder DOM
                });

                /* --- licznik i komunikat "brak" --- */
                document.getElementById('emp-count').textContent = visible.length;
                const emptyMsg = document.getElementById('emp-empty');
                if (visible.length === 0) {
                    emptyMsg.classList.remove('d-none');
                } else {
                    emptyMsg.classList.add('d-none');
                }

                /* --- aktualizuj ikonki nagłówka --- */
                document.querySelectorAll('.sortable-col').forEach(th => {
                    const icon = th.querySelector('.sort-icon');
                    if (!icon) return;
                    if (th.dataset.col === currentSortCol) {
                        icon.style.opacity = '1';
                        icon.setAttribute('data-feather', currentSortDir === 'asc' ? 'chevron-up' : 'chevron-down');
                    } else {
                        icon.style.opacity = '0.3';
                        icon.setAttribute('data-feather', 'chevrons-up-down');
                    }
                });
                if (typeof feather !== 'undefined') feather.replace();
            }

            function sortByCol(col) {
                const sortSel = document.getElementById('emp-sort');
                const current = sortSel.value;
                const [curCol, curDir] = current.split('-');
                let newDir = 'asc';
                if (curCol === col && curDir === 'asc') newDir = 'desc';

                // mapowanie kolumna → option value
                const mapping = { name: 'name', area: 'area', wage: 'wage' };
                sortSel.value = mapping[col] + '-' + newDir;
                applyFilters();
            }

            /* --- inicjalizacja po załadowaniu strony --- */
            document.addEventListener('DOMContentLoaded', function() {
                applyFilters(); // domyślnie pokaż tylko aktywnych
                if (typeof feather !== 'undefined') feather.replace();
            });

        </script>

        <?php elseif($action == "profile"): ?>

            <div class="row">
                <div class="col-5">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['employee_profile']?>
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
