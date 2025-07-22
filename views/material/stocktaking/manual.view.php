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
                                    <div class="col-12">
                                        <label class="form-label" for="requisition_period">
                                            <?=$translations['requisition_period']?>
                                        </label>
                                        <select class="form-select" id="requisition_period">
                                            <option value="week"><?=$translations['weekly']?></option>
                                        </select>
                                    </div>

                                    <div class="col-12 mt-5">
                                        <label class="form-label" for="beginning_of_period">
                                            <?=$translations['beginning_of_period']?>
                                        </label>
                                        <input type="date" class="form-control" id="beginning_of_period" min="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>"/>
                                    </div>

                                    <div class="col-12 mt-5">
                                        <label class="form-label">
                                            <?=$translations['product_category']?>
                                        </label>
                                        <div class="form-check form-switch">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                role="switch"
                                                id="materials" name="materials" value="1" checked disabled>
                                            <label class="form-check-label" for="materials"><?= $translations['materials'] ?></label>
                                        </div>
                                    </div>

                                    <div class="col-12 mt-5">
                                        <label class="form-label" for="sales_forecast">
                                            <?=$translations['planning_sales_perc_av']?>
                                        </label>
                                        <input type="range" class="form-range" id="sales_forecast" min="70" max="150" value="100" oninput="updateSalesValue(this.value)">
                                        <div style="text-align: center; margin-top: 5px; font-weight: bold;">
                                            <span id="salesValue">100%</span>
                                        </div>
                                    </div>

                                    <div class="col-12 mt-5">
                                        <label class="form-label" for="type_of_requisition">
                                            <?=$translations['type_of_requisition']?>
                                        </label>
                                        <select class="form-select" id="type_of_requisition">
                                            <option value="minimum"><?=$translations['fill_stock_minimum']?></option>
                                            <option value="standard" selected><?=$translations['standard_requisition']?></option>
                                        </select>
                                    </div>

                                    <div class="col-12 mt-5">
                                        <button class="btn btn-primary w-100" style="height: 4rem" id="generate_requisition" onclick="getRequisitionData()"><?=$translations['generate_requisition_list']?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


<?php $this->view("page_components/footer"); ?>