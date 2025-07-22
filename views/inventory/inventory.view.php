<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?= $translations['inventory'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if ($action == "new"): ?>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['current_stock_levels'] ?></h4>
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
                                <button class="btn btn-dark float-end"
                                        onclick="eraseStock()"><?= $translations['erase_stock'] ?? "erase_stock" ?></button>
                            </div>

                            <div class="col-12 mt-5">
                                <table class="table table-hover border-top border-1">
                                    <thead class="stickyHeader">
                                    <th style="width: 40%"><?= $translations['product'] ?></th>
                                    <th style="width: 20%"><?= $translations['current_quantity'] ?></th>
                                    <th style="width: 30%"><?= $translations['minimum_quantity_day'] ?></th>
                                    <th style="width: 10%"></th>
                                    </thead>
                                    <tbody>
                                    <?php if (!empty($rows)): ?>
                                        <?php foreach ($rows as $category): ?>
                                            <tr class="border-bottom border-dark bg-light-info"
                                                onclick="showHideRow('cat<?= $category['id_category'] ?>')">
                                                <td colspan="3"><?= $category['category_name'] ?></td>
                                                <td>
                                                    <button class="btn float-end">+</button>
                                                </td>
                                            </tr>

                                            <?php foreach ($category['materials'] as $material): ?>
                                                <tr class="cat<?= $material->getIdCategory() ?> hideRow">
                                                    <td><?= $material->getMaterialName() ?></td>
                                                    <td><?= $material->getCurrentQuantity() ?>
                                                        <span><?= $material->getUnitName() ?></span></td>
                                                    <td><?= $material->getMinimumQuantityPerDay() ?><?= $material->getUnitName() ?></td>
                                                    <td>
                                                        <button class="btn btn-warning float-end"
                                                                onclick="enableEdit(this)">
                                                            <i class="icon dripicons-document-edit"></i>
                                                        </button>
                                                        <button class="btn btn-success float-end" style="display: none"
                                                                onclick="saveChanges(<?= $material->getIdMaterial() ?>, <?= $material->getIdUnit() ?>, this)"><?= $translations['save'] ?></button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>

                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="row text-center">
                            <div class="col-12">
                                <div class="spinner-border" style="width: 3rem; height: 3rem; visibility: hidden"
                                     role="status" id="id_loading_keytickets_spinner">
                                    <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script type="text/javascript">

                const product_units = <?= json_encode($units) ?>;


                function eraseStock() {
                    if (confirm("<?=$translations['erase_stock_confirm'] ?? "erase_stock_confirm" ?>")) {

                        api(`/ajax/materials/inventory/erase`, {
                            method: "PATCH"
                        })
                            .then(function (res) {
                                if (res.ok) {
                                    showSnack(true, "<?=$translations['stock_erased'] ?? "stock_erased"?>");
                                    location.reload();
                                } else {
                                    showSnack(false. res.message, "error");
                                }
                            })
                            .catch(function (err) {
                                console.error(err);
                                showSnack(false, "<?=$translations['error_occurred'] ?? "error_occurred"?>", "error");
                            });
                    }
                }

                function enableEdit(btn) {
                    const row = btn.parentNode.parentNode;

                    const minimum_quantity_cell = row.cells[2];
                    let minimum_quantity_content = minimum_quantity_cell.innerText;
                    const minimum_quantity_value = minimum_quantity_content.match(/\d+(\.\d+)?/)[0];


                    minimum_quantity_cell.innerHTML = `<input type="number" class="form-control d-inline-block" style="width: 60%;" name="minimum_quantity_cell" onfocus="this.select()" step="any" value="${minimum_quantity_value}"> <select class="form-select d-inline-block" style="width: 35%;" name="minimum_quantity_days">${[...Array(14)].map((_, i) => `<option value="${i + 1}">${i + 1} <?=$translations['days']?></option>`).join('')}</select>`;


                    const buttons = btn.parentNode.getElementsByTagName("button");
                    buttons[0].style.display = "none";
                    buttons[1].style.display = "block";
                }

                function saveChanges(id_material, idUnit, button) {
                    const minimum_quantity = button.parentNode.parentNode.cells[2].getElementsByTagName("input")[0].value;
                    const days = button.parentNode.parentNode.cells[2].getElementsByTagName("select")[0].value;

                    let minimum_quantity_per_day = parseFloat(minimum_quantity) / parseInt(days);

                    if (idUnit != 5) {
                        minimum_quantity_per_day = Math.ceil(minimum_quantity_per_day);
                    }


                    const data = {
                        id_material: id_material,
                        minimum_quantity_per_day: minimum_quantity_per_day
                    }


                    getJSON('Inventory', 'updateMaterialStockMinimum', data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            if (res.success) {
                                disableEdit(button, minimum_quantity_per_day)
                            }
                            showSnack(res.success);
                        })
                        .catch();
                }

                function disableEdit(btn, newValue) {
                    const row = btn.parentNode.parentNode;
                    const unit = row.cells[1].getElementsByTagName("span")[0].innerText;
                    const minimum_quantity_cell = row.cells[2];
                    minimum_quantity_cell.innerText = newValue + unit;

                    const buttons = btn.parentNode.getElementsByTagName("button");
                    buttons[0].style.display = "block";
                    buttons[1].style.display = "none";
                }

            </script>

        <?php endif; ?>

    </div>
</div>


<?php $this->view("page_components/footer"); ?>
