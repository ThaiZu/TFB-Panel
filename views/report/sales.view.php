<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['reports']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="daily"):?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['daily_sale']?></h4>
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

                                <?php if(!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if(!empty($messages)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-success text-center" role="alert"><?=implode("<br>", $messages)?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-4"></div>
                                    <div class="col-4">
                                        <label class="form-label" for="doc_date">
                                            <?=$translations['date']?>
                                        </label>
                                        <input type="date" class="form-control" id="doc_date" name="date" value="<?=date('Y-m-d')?>">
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

            <script type="text/javascript">

                function getDailyDocx(){
                    const date = document.getElementById('doc_date').value;
                    window.location.href = `?date=${date}`;
                }

            </script>

        <?php elseif($action=="marge"):?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['margin_in_selected_data_range']?></h4>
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

                                <?php if(!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if(!empty($messages)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-success text-center" role="alert"><?=implode("<br>", $messages)?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-3"></div>
                                    <div class="col-3">
                                        <label class="form-label" for="date_from">
                                            <?=$translations['date_from']?>
                                        </label>
                                        <input type="date" class="form-control" id="date_from" name="date" value="<?=date('Y-m-d')?>">
                                    </div>
                                    <div class="col-3">
                                        <label class="form-label" for="date_to">
                                            <?=$translations['date_to']?>
                                        </label>
                                        <input type="date" class="form-control" id="date_to" name="date" value="<?=date('Y-m-d')?>">
                                    </div>
                                </div>
                                <div class="row mt-4 text-center">
                                    <div class="col-4"></div>
                                    <div class="col-4">
                                        <button class="btn btn-success" onclick="validateAndGen()"><?=$translations['generate']?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script type="text/javascript">

                function validateAndGen(){
                    const date_from = document.getElementById('date_from').value;
                    const date_to = document.getElementById('date_to').value;

                    //validate and check if date_from < date_to
                    if(date_from == "" || date_to == ""){
                        alert("<?=$translations['select_date']?>");
                        return;
                    }
                    if(date_from > date_to){
                        alert("<?=$translations['date_from_must_be_less_than_date_to']?>");
                        return;
                    }

                    window.location.href = `?date_from=${date_from}&date_to=${date_to}`;
                }

            </script>

        <?php else: ?>



        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
