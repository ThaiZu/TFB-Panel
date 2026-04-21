<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['shop']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="cost"):?>

        <?php else: ?>

            <div class="row">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?=$translations['maintenance']?></h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <label class="form-label" for="period"><?=$translations['period']?></label>
                                    <input type="month" id="period" class="form-control" value="<?=date('Y-m')?>" onchange="loadCostData(this.value)">
                                </div>
                            </div>
                            <div class="row mt-5">
                                <div class="col-12">
                                    <button class="btn btn-outline-secondary float-end ms-2" id="copy_prev_month_btn" onclick="copyCostsFromPreviousMonth()"><?=$translations['copy_from_previous_month']?></button>
                                    <button class="btn btn-primary float-end" onclick="showNewCostModal()"><?=$translations['add']?></button>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th style="width: 30%"><?=$translations['name']?></th>
                                                <th style="width: 15%"><?=$translations['date']?></th>
                                                <th style="width: 15%"><?=$translations['amount']?></th>
                                                <th style="width: 30%"><?=$translations['description']?></th>
                                                <th style="width: 5%"></th>
                                                <th style="width: 5%"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="costs_table">
                                        </tbody>
                                        <tbody>
                                            <tr>
                                                <td></td>
                                                <td><span class="float-end"><?=$translations['total']?>:</span></td>
                                                <td><span id="total_cost">0</span> <?=GlobalRegistry::get('currency_symbol')?></td>
                                                <td></td>
                                                <td></td>
                                                <td></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="row text-center">
                                <div class="col-12">
                                    <div class="spinner-border" style="width: 3rem; height: 3rem; visibility: hidden" role="status" id="loading_spinner">
                                        <span class="visually-hidden"><?=$translations['loading']?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="modal fade text-left w-100" id="new_cost_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <input type="hidden" id="id_shop_cost" value="-1">
                                <div class="col-12">
                                    <label for="id_cost" class="form-label"><?=$translations['cost']?>*</label>
                                    <select class="form-select" id="id_cost">
                                        <option value=""><?=$translations['select_cost']?></option>
                                        <?php if(!empty($cost_types)): ?>
                                            <?php foreach ($cost_types as $cost_type):?>
                                                <option value="<?=$cost_type->getId()?>"><?=$cost_type->getName()?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-6">
                                    <label for="date" class="form-label"><?=$translations['date']?>*</label>
                                    <input type="date" class="form-control" id="date">
                                </div>
                                <div class="col-6">
                                    <label for="amount" class="form-label"><?=$translations['amount']?>* [<?=GlobalRegistry::get('currency_symbol')?>]</label>
                                    <input type="number" class="form-control" id="amount">
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-12">
                                    <label for="description" class="form-label"><?=$translations['description']?></label>
                                    <textarea class="form-control" id="description"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success float-start" onclick="addCost()" id="add_btn">
                                <?= $translations['save'] ?>
                            </button>
                            <button class="btn btn-warning float-start" onclick="editCost()" style="display: none" id="edit_btn">
                                <?= $translations['save'] ?>
                            </button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
            <script type="text/javascript">

            const cost_modal = new bootstrap.Modal(document.getElementById("new_cost_modal"), {});
            const loading_spinner = document.getElementById("loading_spinner");


            document.addEventListener('DOMContentLoaded', async () => {
                await loadInternalData();

                var date = new Date();
                var month = date.getMonth() + 1;
                var year = date.getFullYear();
                var month_year = year + "-" + month;
                loadCostData(month_year);
            });

            function addCost()
            {
                var id_cost = document.getElementById('id_cost').value;
                var date = document.getElementById('date').value;
                var amount = document.getElementById('amount').value;
                var description = document.getElementById('description').value;

                if(id_cost == "" || date == "" || amount == "")
                {
                    alert("<?=$translations['fill_required_fields']?>");
                    return;
                }

                var data = {
                    id_cost: id_cost,
                    date: date,
                    amount: amount,
                    description: description
                };

                getJSON('Shop', 'addCost', data , 'POST', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res.success)
                        {
                            showSnack(true, "<?=$translations['cost_added']?>");
                            cost_modal.hide();
                            loadCostData(date.substring(0, 7));
                            resetCostModal();
                        }
                        else
                        {
                            showSnack(false);
                        }
                    });
            }


            function resetCostModal()
            {
                document.getElementById('id_shop_cost').value = -1;
                document.getElementById('id_cost').value = "";
                document.getElementById('date').value = "";
                document.getElementById('amount').value = "";
                document.getElementById('description').value = "";
            }

            function showNewCostModal()
            {
                document.getElementById('date').value = document.getElementById('period').value + "-01";
                document.getElementById('add_btn').style.display = "block";
                document.getElementById('edit_btn').style.display = "none";
                cost_modal.show();
            }

            function showEditCostModal(id, btn)
            {
                var row = btn.parentNode.parentNode;
                var cells = row.getElementsByTagName("td");

                document.getElementById('id_shop_cost').value = id;
                document.getElementById('id_cost').value = cells[0].firstChild.value;
                document.getElementById('date').value = cells[1].innerHTML;
                document.getElementById('amount').value = cells[2].firstChild.innerHTML;
                document.getElementById('description').value = cells[3].innerHTML;

                document.getElementById('add_btn').style.display = "none";
                document.getElementById('edit_btn').style.display = "block";
                cost_modal.show();
            }


            function editCost(){

                var id = document.getElementById('id_shop_cost').value;
                var id_cost = document.getElementById('id_cost').value;
                var date = document.getElementById('date').value;
                var amount = document.getElementById('amount').value;
                var description = document.getElementById('description').value;

                if(id_cost == "" || date == "" || amount == "")
                {
                    alert("<?=$translations['fill_required_fields']?>");
                    return;
                }

                var data = {
                    id: id,
                    id_cost: id_cost,
                    date: date,
                    amount: amount,
                    description: description
                };

                getJSON('Shop', 'updateCost/' + id, data , 'POST', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res.success)
                        {
                            showSnack(true, "<?=$translations['cost_updated']?>");
                            cost_modal.hide();
                            loadCostData(date.substring(0, 7));
                            resetCostModal();
                        }
                        else
                        {
                            showSnack(false);
                        }
                    });
            }

            function deleteCost(id){

                if(confirm("<?=$translations['delete_cost_confirm']?>"))
                {
                    getJSON('Shop', 'deleteCost/' + id, {} , 'DELETE', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res.success)
                            {
                                showSnack(true, "<?=$translations['cost_deleted']?>");
                                loadCostData(document.getElementById('period').value);
                            }
                            else
                            {
                                showSnack(false);
                            }
                        });
                }

            }


            function loadCostData(month_year)
            {
                const table = document.getElementById('costs_table');
                table.innerHTML = "";

                let total_cost = 0;

                loading_spinner.style.visibility = "visible";

                getJSON('Shop', 'loadCostData/' + month_year, {} , 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){

                        loading_spinner.style.visibility = "hidden";

                        if(res.length > 0){
                            res.forEach(function(item){
                                var tr = table.insertRow();
                                tr.insertCell(0).innerHTML = `<input type="hidden" value="${item.id_cost}"> ${item.cost_name}`;
                                tr.insertCell(1).innerHTML = item.date;
                                tr.insertCell(2).innerHTML = `<span>${item.amount}</span> <span>${internal_data.currency_symbol}</span>`;
                                tr.insertCell(3).innerHTML = item.description;
                                tr.insertCell(4).innerHTML = `<button class="btn btn-warning" onclick="showEditCostModal(${item.id}, this)"><i class="icon dripicons-document-edit"></i></button>`;
                                tr.insertCell(5).innerHTML = `<button class="btn btn-danger" onclick="deleteCost(${item.id})">X</button>`;

                                total_cost += parseFloat(item.amount);
                            });
                        }

                        document.getElementById('total_cost').innerText = total_cost.toFixed(2);
                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                    });

            }

            function copyCostsFromPreviousMonth()
            {
                var period = document.getElementById('period').value;

                if (!period) {
                    showSnack(false, "<?=$translations['select_period_first']?>");
                    return;
                }

                if (!confirm("<?=$translations['copy_from_previous_month_confirm']?>")) {
                    return;
                }

                var btn = document.getElementById('copy_prev_month_btn');
                btn.disabled = true;

                getJSON('Shop', 'copyCosts', { target_period: period }, 'POST', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res) {
                        btn.disabled = false;
                        if (res && res.success) {
                            showSnack(true, "<?=$translations['costs_copied']?>");
                            loadCostData(period);
                        } else if (res && res.description && res.description.indexOf('NO_COSTS_IN_PREVIOUS_MONTH') !== -1) {
                            showSnack(false, "<?=$translations['no_costs_in_previous_month']?>");
                        } else {
                            showSnack(false);
                        }
                    })
                    .catch(function(error) {
                        btn.disabled = false;
                        console.error('Błąd kopiowania kosztów:', error);
                        showSnack(false);
                    });
            }

        </script>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
