<?php $this->view("page_components/header"); ?>


    <div class="page-heading">
        <h3><?=$translations['materials']?></h3>
    </div>
    <div class="page-content">

        <div class="section">

            <?php if($action == "new"): ?>

            <?php else: ?>

                <div class="card">
                    <div class="card-header">
                        <!--                                <h4 class="card-title">--><?//= (isset($pageElements['card_title_sales_stats']['translation'])) ? $pageElements['card_title_sales_stats']['translation'] : $pageElements['card_title_sales_stats']['default'] ?><!--</h4>-->
                        <!--                                <p class="text-subtitle text-muted"></p>-->
                    </div>
                    <div class="card-body">
                        <div class="row mx-4">
                            <div class="col-4"></div>
                            <div class="col-4">
                                <label for="id_select_supplier" class="form-label">
                                    <?= $translations['supplier'] ?>
                                </label>
                                <select class="form-select" name="supplier" id="id_select_supplier" onchange="supplierChange(this.value)">
                                    <option selected="selected" value="-1"><?= $translations['choose'] ?></option>
                                    <?php if(!empty($suppliers)): ?>
                                        <?php foreach ($suppliers as $supplier): ?>
                                            <option value="<?= $supplier->getId() ?>"><?= $supplier->getName() ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row text-center mt-5" id="id_loading_div" style="display: none">
                            <div class="d-flex justify-content-center">
                                <div class="spinner-border" role="status">
                                    <span class="sr-only"></span>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-5" id="id_datepicker_row" style="visibility: hidden">
                            <div class="col-4"></div>
                            <div class="col-4 text-center">
                                <label for="datepicker" class="form-label">
                                    <?= $translations['delivery_date'] ?>
                                </label><br/>
                                <input type="text" id="datepicker" onchange="setOrderCounting(this.value)" autocomplete="off">
                            </div>
                            <div class="row mt-5">
                                <div class="col-2"></div>
                                <div class="col-8">
                                    <p id="id_order_remaining" class="text-center" style="display: none"><?= $translations['time_for_order'] ?><br><span class="font-bold" style="font-size: 1.5rem" id="id_counting_to_order"></span></p>
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-12">
                                    <table class="table table-hover text-sm">
                                        <thead style="position: sticky;top: 0" class="table-info">

                                        <th style="width: 2%"></th>
                                        <th style="width: 30%"><?= $translations['product'] ?></th>
                                        <th style="width: 8%"><?= $translations['used_in_last_week'] ?></th>
                                        <th style="width: 5%"><?= $translations['stock_min'] ?></th>
                                        <th style="width: 8%"><?= $translations['in_stock'] ?></th>
                                        <th style="width: 8%"><?= $translations['proposition'] ?></th>
                                        <th style="width: 14%"><?= $translations['cartons'] ?></th>
                                        <th style="width: 5%"><?= $translations['weight'] ?></th>
                                        <th style="width: 5%"><?= $translations['unit'] ?></th>
                                        <th style="width: 5%"><?= $translations['unit_price'] ?></th>
                                        <th style="width: 5%"></th>
                                        <th style="width: 5%"></th>
                                        </thead>
                                        <tbody id="id_body_product_to_order">

                                        </tbody>
                                    </table>
                                </div>
                                <div class="row border-top border-dark" id="sticky">
                                    <div class="col-3">
                                        <div class="row mt-4">
                                            <h6><?= (isset($pageElements['total']['translation'])) ? $pageElements['total']['translation'] : $pageElements['total']['default'] ?>: <span id="id_total_summary">0</span><span>&#8364;</span></h6>
                                        </div>
                                        <div class="row mt-4">
                                            <button class="btn btn-success"
                                                    onclick="modalFunc()"
                                            ><?= (isset($pageElements['summary']['translation'])) ? $pageElements['summary']['translation'] : $pageElements['summary']['default'] ?></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-2">

                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal fade text-left w-100" id="default" tabindex="-1" role="dialog"
                     aria-labelledby="myModalLabel1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="myModalLabel1">Basic Modal</h5>
                                <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                        aria-label="Close">
                                    <i data-feather="x"></i>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="panel panel-default ">
                                        <div class="panel-body table-responsive" id="modal-product-table">
                                            <table class="table">
                                                <thead class=" bg-light-secondary">
                                                <tr>
                                                    <th><?= (isset($pageElements['product']['translation'])) ? $pageElements['product']['translation'] : $pageElements['product']['default'] ?></th>
                                                    <th><?= (isset($pageElements['quantity']['translation'])) ? $pageElements['quantity']['translation'] : $pageElements['quantity']['default'] ?></th>
                                                    <th><?= (isset($pageElements['unit_price']['translation'])) ? $pageElements['unit_price']['translation'] : $pageElements['unit_price']['default'] ?></th>
                                                    <th><?= (isset($pageElements['price']['translation'])) ? $pageElements['price']['translation'] : $pageElements['price']['default'] ?></th>
                                                </tr>
                                                </thead>
                                                <tbody id="id_modal_table_body">
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-5">
                                    <div class="col-4">

                                    </div>
                                    <div class="col-4"></div>
                                    <div class="col-4">
                                        <h6><?= (isset($pageElements['total']['translation'])) ? $pageElements['total']['translation'] : $pageElements['total']['default'] ?><br></h6>
                                        <h3><span id="totalPrice">0</span><span>&#8364;</span></h3>
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-8 text-sm">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" value="accept" id="id_confirm_order_chk">
                                            <label for="id_confirm_order_chk" class="form-check-label">
                                                <?= (isset($pageElements['accept_order_with_obligation']['translation'])) ? $pageElements['accept_order_with_obligation']['translation'] : $pageElements['accept_order_with_obligation']['default'] ?>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn" data-bs-dismiss="modal">
                                    <i class="bx bx-x d-block d-sm-none"></i>
                                    <span class="d-none d-sm-block"><?= (isset($pageElements['btn_close']['translation'])) ? $pageElements['btn_close']['translation'] : $pageElements['btn_close']['default'] ?></span>
                                </button>
                                <button type="button" class="btn btn-primary ml-1" onclick="acceptOrder()">
                                    <i class="bx bx-check d-block d-sm-none"></i>
                                    <span class="d-none d-sm-block"><?= (isset($pageElements['confirm']['translation'])) ? $pageElements['confirm']['translation'] : $pageElements['confirm']['default'] ?></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            <script type="text/javascript">

                function supplierChange(id_supplier){

                    loadDatepicker("2025-", res[0].next_deliv);


                    loadProductsBySupplier(id_supplier);
                }

                function loadProductsBySupplier(id_supplier){

                }

                function setOrderCounting(date){

                }

                function loadDatepicker(deliveryDayNum, nextDeliveryDate) {
                    document.getElementById('id_order_remaining').style.visibility = "visible";

                    $("#datepicker").datepicker("destroy");
                    $("#datepicker").datepicker({
                        dateFormat: 'yy-mm-dd',
                        changeMonth: true,
                        changeYear: true,
                        firstDay: 1,
                        minDate: nextDeliveryDate,
                        beforeShowDay: function (d) {
                            return [ d.getDay() == deliveryDayNum];
                        },
                    });
                }

            </script>

            <?php endif; ?>

        </div>

    </div>
<?php $this->view("page_components/footer"); ?>