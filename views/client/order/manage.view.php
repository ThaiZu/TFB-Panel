<?php $this->view("page_components/header", ['pageTitle' => $translations['client_order'] ?? "client_order"]); ?>

<div class="page-heading">
    <h3><?= $translations['client_order'] ?? "client_order" ?></h3>
    <p class="text-subtitle text-muted"><?=$translations['client_order_subtitle'] ?? "client_order_subtitle"?></p>
</div>
<div class="page-content">
    <div class="section">

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['pending_orders'] ?? "pending_orders" ?></h4>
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

                    <?php if (!empty($errors)): ?>
                        <div class="row">
                            <div class="col-4"></div>
                            <div class="col-4">
                                <div class="alert alert-danger text-center"
                                     role="alert"><?= implode("<br>", $errors) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($messages)): ?>
                        <div class="row">
                            <div class="col-4"></div>
                            <div class="col-4">
                                <div class="alert alert-success text-center"
                                     role="alert"><?= implode("<br>", $messages) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row mt-4">
                        <div class="col-12">
                            <table class="table table-hover">
                                <thead>
                                <th></th>
                                <th><?= $translations['supplier_name'] ?></th>
                                <th><?= $translations['order_date'] ?></th>
                                <th><?= $translations['expected_delivery_date'] ?></th>
                                <th><?= $translations['approximate_value'] ?></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                </thead>
                                <tbody>
                                <?php if (!empty($orders)): ?>
                                    <?php foreach ($orders as $order): ?>
                                        <?php
                                        $rowStyleColor = '';
                                        $icon = '';

                                        if (is_null($order->getSendingEmailDate())): ?>
                                            <?php
                                            $tooltipText = htmlspecialchars($translations['email_with_order_not_sent'] ?? 'email_with_order_not_sent', ENT_QUOTES);
                                            $icon = '<i class="icon dripicons-warning"
                                                     data-bs-toggle="tooltip"
                                                     data-bs-placement="top"
                                                     data-bs-original-title="' . $tooltipText . '"
                                                  ></i>';

                                            $rowStyleColor = 'bg-light-warning';
                                            ?>
                                        <?php endif; ?>

                                        <tr class="<?= $rowStyleColor ?? '' ?>">
                                            <td>
                                                <?= $icon ?? '' ?>
                                            </td>
                                            <td><?= $order->getSupplierName() ?></td>
                                            <td><?= date("d-m-Y", strtotime($order->getOrderDate())) ?></td>
                                            <td><?= $order->getExpectedDate() ?></td>
                                            <td><?= $order->getApproximateValueNet() . CURRENCY_SYMBOL ?></td>
                                            <td>
                                                <button class="btn btn-dark" type="button"
                                                        data-id-order="<?= $order->getId() ?>"
                                                        data-supplier-name="<?= $order->getSupplierName() ?>"
                                                        onclick="runContactModal(<?= $order->getIdSupplier() ?>, this)">
                                                    <?= $translations['email'] ?? "email" ?>
                                                </button>
                                            </td>
                                            <td>
                                                <button class="btn btn-outline-info" type="button"
                                                        onclick="getPDF(<?= $order->getId() ?>)">
                                                    <?= $translations['pdf'] ?? "pdf" ?>
                                                </button>
                                            </td>
                                            <td>
                                                <a href="<?= ROOT ?>/material-orders/<?= $order->getId() ?>/delivery"
                                                   class="btn btn-primary"><?= $translations['delivery'] ?></a></td>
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
