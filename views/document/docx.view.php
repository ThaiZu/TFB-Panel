<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['doc_x']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action == "generate"): ?>

        <div class="row">
            <div class="col-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?=$translations['daily_doc_x']?></h4>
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

                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h4 class="card-title"></h4>
                                            <p class="text-subtitle text-muted"></p>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-4"></div>
                                                <div class="col-4">
                                                    <label class="form-label" for="doc_date">
                                                        <?=$translations['date']?>
                                                    </label>
                                                    <input type="date" class="form-control" id="doc_date" name="date">
                                                </div>
                                            </div>
                                            <div class="row mt-4 text-center">
                                                <div class="col-4"></div>
                                                <div class="col-4">
                                                    <button class="btn btn-success" onclick="getDailyDocx()"><?=$translations['generate']?></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?=$translations['monthly_doc_x']?></h4>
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

                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h4 class="card-title"></h4>
                                            <p class="text-subtitle text-muted"></p>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-4"></div>
                                                <div class="col-4">
                                                    <label class="form-label" for="doc_month_year">
                                                        <?=$translations['month_year']?>
                                                    </label>
                                                    <input type="month" class="form-control" id="doc_month_year" name="month_year">
                                                </div>
                                            </div>
                                            <div class="row mt-4 text-center">
                                                <div class="col-4"></div>
                                                <div class="col-4">
                                                    <button class="btn btn-success" onclick="getMonthYearDocx()"><?=$translations['generate']?></button>
                                                </div>
                                            </div>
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

            function getDailyDocx(){
                const date = document.getElementById('doc_date').value;
                location.href = `daily/${date}`;
            }

            function getMonthYearDocx(){
                const month_year = document.getElementById('doc_month_year').value;
                location.href = `monthly/${month_year}`;
            }

        </script>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['transactions']?></h4>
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

                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title"></h4>
                                        <p class="text-subtitle text-muted"></p>
                                    </div>
                                    <div class="card-body">

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
