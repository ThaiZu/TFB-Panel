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

                </div>
            </div>
        </div>


    </div>
</div>


<?php $this->view("page_components/footer"); ?>
