<?php $this->view("page_components/header", ['pageTitle' => $translations['material_suppliers']]); ?>


<div class="page-heading">
    <h3><?= $translations['material_suppliers'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['list_of_suppliers'] ?></h4>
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
                    <div class="row mt-4">
                        <div class="col-12">
                            <table class="table table-hover">
                                <thead>
                                <th style="width: 5%"></th>
                                <th style="width: 65%"><?= $translations['name_of_supplier'] ?></th>
                                <th style="width: 30%"></th>
                                <th style="width: 10%"></th>
                                </thead>
                                <tbody>

                                <?php if (!empty($suppliers)): ?>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <tr class="<?= $rowColor ?>">
                                            <td>
                                                <?php if ($supplier->isIntegrated()): ?>
                                                    <i class="icon bi bi-check-circle-fill text-success"
                                                       data-bs-toggle="tooltip"
                                                       title="<?= $translations['integrated_supplier'] ?>"></i>
                                                <?php endif; ?>

                                            </td>
                                            <td><?= $supplier->getName() ?></td>
                                            <td>
                                                <button class="btn btn-outline-primary btn-sm" onclick="downloadPdf(`/ajax/material-suppliers/<?= $supplier->getId() ?>/price-lists/pdf`, '<?= $supplier->getName() ?>-<?= date("Y-m-d") ?>-<?= $translations['price_list'] ?>.pdf')">
                                                    <?= $translations['current_price_list_pdf'] ?>
                                                </button>
                                            </td>
                                            <td>
                                                <a href="<?= ROOT ?>/material-suppliers/<?= $supplier->getId() ?>/contacts"
                                                   class="btn btn-info"><?= $translations['contact'] ?></a>
                                            </td>
                                            <!--                                                <td>-->
                                            <!--                                                    <a href="-->
                                            <?php //=ROOT?><!--/material-suppliers/-->
                                            <?php //= $supplier->getId() ?><!--/price-list"-->
                                            <!--                                                       class="btn btn-primary">-->
                                            <?php //= $translations['price_list'] ?><!--</a>-->
                                            <!--                                                </td>-->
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


<?php $this->view("page_components/footer"); ?>