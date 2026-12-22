<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?= $translations['material_requisition'] ?? 'material_requisition' ?></h3>
    </div>
    <div class="page-content">

        <div class="section">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['generated_requisition_lists'] ?></h4>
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
                                <!--                                <div class="row">-->
                                <!--                                    <div class="col-4">-->
                                <!--                                        <label class="form-label" for="requisition_status">-->
                                <!--                                            --><?php //= $translations['requisition_status'] ?>
                                <!--                                        </label>-->
                                <!--                                        <select class="form-select" id="requisition_status">-->
                                <!--                                            <option value="PENDING">-->
                                <?php //= $translations['pending'] ?><!--</option>-->
                                <!--                                            <option value="REALISED">-->
                                <?php //= $translations['realised'] ?><!--</option>-->
                                <!--                                            <option value="REJECTED">-->
                                <?php //= $translations['rejected'] ?><!--</option>-->
                                <!--                                        </select>-->
                                <!--                                    </div>-->
                                <!--                                </div>-->
                                <div class="row mt-5">
                                    <div class="col-12">
                                        <div class="table-responsive"><table class="table table-hover text-sm">
                                            <thead>
                                            <tr>
                                                <th style="width: 5%"></th>
                                                <th style="width: 10%"><?= $translations['date'] ?></th>
                                                <th style="width: 10%"><?= $translations['employee'] ?></th>
                                                <th style="width: 10%"><?= $translations['beginning_of_period'] ?></th>
                                                <th style="width: 10%"><?= $translations['requisition_period_days'] ?></th>
                                                <th style="width: 10%"><?= $translations['type_of_requisition'] ?></th>
                                                <th style="width: 10%"><?= $translations['sales_forecast'] ?></th>
                                                <th style="width: 5%"><?= $translations['status'] ?></th>
                                                <th style="width: 10%"><?= $translations['estimated_value'] ?></th>
                                                <th style="width: 5%"></th>
                                                <th style="width: 5%"></th>
                                            </tr>
                                            </thead>
                                            <tbody id="requisition_tbody">
                                            <?php if (!empty($pending_requisitions)): ?>
                                                <?php foreach ($pending_requisitions as $requisition): ?>
                                                    <tr>
                                                        <td>
                                                            <button class="btn btn-outline-success"
                                                                    onclick="showHideRow('req_<?= $requisition->getId() ?>_suppliers')">
                                                                +
                                                            </button>
                                                        </td>
                                                        <td><?= $requisition->getCreatedDate() ?></td>
                                                        <td><?= $requisition->getEmployee()->getDisplayName() ?></td>
                                                        <td><?= $requisition->getBeginningOfPeriod() ?></td>
                                                        <td><?= $requisition->getRequisitionPeriodDays() ?></td>
                                                        <td><?= $requisition->getTypeOfRequisition() ?></td>
                                                        <td><?= $requisition->getSalesForecast() ?></td>
                                                        <td><?= $translations[$requisition->getStatus()] ?? $requisition->getStatus() ?></td>
                                                        <td><?= $requisition->getEstimatedValue() ?></td>
                                                        <td>
                                                            <button class="btn btn-primary" type="button"
                                                                    onclick="getDocument(<?= $requisition->getId() ?>)">
                                                                <?= $translations['pdf'] ?>
                                                            </button>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-warning" type="button"
                                                                    onclick="markAsRealised(<?= $requisition->getId() ?>)">
                                                                <?= $translations['realised'] ?? 'realised' ?>
                                                            </button>
                                                        </td>
                                                    </tr>

                                                    <?php if (!empty($requisition->getAvailableSuppliers())): ?>
                                                        <?php foreach ($requisition->getAvailableSuppliers() as $supplier): ?>
                                                            <tr class="req_<?= $requisition->getId() ?>_suppliers hideRow bg-light-secondary">
                                                                <td colspan="4"><?= $supplier->getName() ?></td>
                                                                <td colspan="3">
                                                                    <a href="<?= ROOT ?>/materials/requisitions/<?= $requisition->getId() ?>/suppliers/<?= $supplier->getId() ?>"
                                                                    class="btn btn-outline-primary" role="button">
                                                                        <?= $translations['order'] ?? 'order' ?>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            </tbody>
                                        </table></div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script type="text/javascript">

        function markAsRealised(idRequisition, btn){
            api(`/ajax/materials/requisitions/${idRequisition}`, {
                method: 'PATCH',
                data: {status : 'REALISED'}
            })
                .then(data => {
                if (data.ok) {
                    showSnack(true)
                    window.location.href = '<?= ROOT ?>/materials/requisitions'
                } else {
                    showSnack(false)
                }
            })

        }

        function getDocument(idRequisition) {
            try {
                downloadPdf(
                    `/ajax/materials/requisitions/${idRequisition}/document`,
                    {},
                    `requisition.pdf`
                );

                showSnack(true);
                setTimeout(() => {
                    location.reload();
                }, 1000);

            } catch (err) {
                console.error(err);
                showSnack(false, err.message || 'Something went wrong.');
                document.getElementById("id_accept_stocktaking_btn").disabled = false;

            }
        }

    </script>

<?php $this->view("page_components/footer"); ?>