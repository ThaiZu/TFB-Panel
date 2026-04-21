<?php $this->view("page_components/header"); ?>


    <div class="page-heading">
        <h3><?= $translations['order'] ?></h3>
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
                                    <th style="width: 80%"><?= $translations['supplier_name'] ?></th>
                                    <th style="width: 20%"></th>
                                    </thead>
                                    <tbody>

                                    <?php if (!empty($suppliers)): ?>
                                        <?php foreach ($suppliers as $supplier): ?>
                                            <tr>
                                                <td><?= $supplier->getName() ?></td>
                                                <td>
                                                    <a href="<?=ROOT?>/materials/suppliers/<?= $supplier->getId() ?>/orders"
                                                       class="btn btn-primary"><?= $translations['make_order'] ?></a>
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
<?php $this->view("page_components/footer"); ?>