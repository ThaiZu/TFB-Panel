<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['materials']?></h3>
    </div>
    <div class="page-content">

        <div class="section">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['manual_stocktaking']?></h4>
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
                                <div class="row px-2">

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>




        </div>
    </div>


<?php $this->view("page_components/footer"); ?>