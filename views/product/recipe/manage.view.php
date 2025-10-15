<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['recipe']?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['pricing'] ?></h4>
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
                            <div class="col-8"></div>
                            <div class="col-4">
                                <button class="btn btn-dark" type="button" onclick="recalculateRecipesCost(this)">
                                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" style="display:none;" id="recalcSpinner"></span>
                                    <?=$translations['recalculate_recipes_cost']?>
                                </button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <table class="table table-hover mt-3" id="table">
                                    <thead>
                                    <th style="width: 50%"><?=$translations['name']?></th>
                                    <th style="width: 25%"><?=$translations['net_cost']?> / <?=$translations['gross_cost']?></th>
                                    <th style="width: 10%"></th>
                                    </thead>
                                    <tbody id="tbody_client">
                                    <?php if(!empty($recipes)): ?>
                                        <?php foreach ($recipes as $recipe): ?>
                                            <tr>
                                                <td><?=$recipe->getName()?></td>
                                                <td><?=$recipe->getCostNet() . APP_CURRENCY_SYMBOL?> / <?=$recipe->getCostGross() . APP_CURRENCY_SYMBOL?></td>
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

    <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
    <script src="<?=ROOT?>/assets/vendors/simple-datatables/simple-datatables.js"></script>

    <script type="text/javascript">
        let table = document.querySelector('#table');
        let dataTable = new simpleDatatables.DataTable(table, {
            perPage: 25,
            perPageSelect: false,
            searchable: true,
            sortable: true,
            labels: {
                placeholder: "<?=$translations['search_for_name']?>",
                noRows: "<?=$translations['no_data_found']?>",
                info: "<?=$translations['showing']?> {start} - {end} <?=$translations['of']?> {rows} <?=$translations['entries']?>",
            },
        });

        function recalculateRecipesCost(btn){
            if(confirm("<?=$translations['recalculate_recipes_cost_confirm']?>")){
                btn.disabled = true;
                const spinner = document.getElementById('recalcSpinner');
                if (spinner) spinner.style.display = 'inline-block';

                api("/ajax/recipes/recalculate", {
                    method : "POST"
                })
                .then(data => {
                    if (spinner) spinner.style.display = 'none';
                    btn.disabled = false;
                    if(data.ok){
                        alert("<?=$translations['recalculate_recipes_cost_success']?>");
                        location.reload();
                    } else {
                        alert("<?=$translations['recalculate_recipes_cost_error']?>");
                    }
                })
                .catch(error => {
                    if (spinner) spinner.style.display = 'none';
                    btn.disabled = false;
                    console.error('Error:', error);
                    alert("<?=$translations['recalculate_recipes_cost_error']?>");
                });
            }
        }
    </script>

<?php $this->view("page_components/footer"); ?>