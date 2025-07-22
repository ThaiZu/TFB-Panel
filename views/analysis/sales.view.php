<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['analytics']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="effectiveness"):?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <?=$translations['effectiveness']?>
                        </div>
                        <div class="card-content">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-4"></div>
                                    <div class="col-2">
                                        <label for="start_date"><?=$translations['start_date']?></label>
                                        <input type="month" id="start_date" class="form-control" name="start_date">
                                    </div>
                                    <div class="col-2">
                                        <label for="end_date"><?=$translations['end_date']?></label>
                                        <input type="month" id="end_date" class="form-control" name="end_date">
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-4"></div>
                                    <div class="col-4 text-center">
                                        <button class="btn btn-info" onclick="loadEffectivness()"><?=$translations['show']?></button>
                                    </div>
                                </div>
                                <div class="row mt-5">
                                    <div class="col-12">
                                        <table class="table table-bordered text-center text-sm">
                                            <thead style="font-size: 0.9rem">
                                                <th style="width: 6%"><?=$translations['period']?></th>
                                                <th style="width: 8%"><?=$translations['clients_count']?></th>
                                                <th style="width: 8%"><?=$translations['avg']?></th>
                                                <th style="width: 4%"><></th>
                                                <th style="width: 6%"><?=$translations['peak']?></th>
                                                <th style="width: 4%"><></th>
                                                <th style="width: 7%"><?=$translations['avg_cart']?></th>
                                                <th style="width: 4%"><></th>
                                                <th style="width: 8%"><?=$translations['avg_unique_products_per_ticket']?></th>
                                                <th style="width: 4%"><></th>
                                                <th style="width: 7%"><?=$translations['income']?></th>
                                                <th style="width: 4%"><></th>
                                                <th style="width: 7%"><?=$translations['material_cost']?></th>
                                                <th style="width: 7%"><?=$translations['shop_cost']?></th>
                                                <th style="width: 8%"><?=$translations['employee']?></th>
                                                <th style="width: 8%"><?=$translations['net_income']?></th>
                                            </thead>
                                            <tbody id="effectiveness_table" style="font-size: 0.8rem">
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-12  text-center">
                                        <div class="spinner-border" style="width: 3rem; height: 3rem; visibility: hidden" role="status" id="id_loading_spinner">
                                            <span class="visually-hidden"><?=$translations['loading']?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <script type="text/javascript">


            document.addEventListener('DOMContentLoaded', async () => {
                await loadInternalData();
            });


            function validateDateRange(date_from, date_to)
            {
                const startDate = new Date(date_from);
                const endDate = new Date(date_to);

                if (startDate > endDate) {
                    alert("<?= $translations['invalid_date_range'] ?>");
                    return false;
                }
                return true;
            }

            function loadEffectivness(){
                const table = document.getElementById("effectiveness_table");
                const spinner = document.getElementById("id_loading_spinner");

                const date_from = document.getElementById("start_date").value;
                const date_to = document.getElementById("end_date").value;

                if(!date_from || !date_to){
                    alert("<?= $translations['select_date_range'] ?>");
                    return;
                }

                if (!validateDateRange(date_from, date_to)) {
                    return;
                }

                table.innerHTML = "";
                spinner.style.visibility = "visible";

                const data = {
                    date_from: date_from,
                    date_to: date_to
                };
                console.log(data)

                getJSON('Analysis', 'getEffectivnessAnalyse', data, 'POST', {
                        'Content-Type': 'application/json'
                })
                    .then(function(res){

                        if(res.length == 0){
                            alert("<?= $translations['no_data_found'] ?>");
                            spinner.style.visibility = "hidden";
                            return;
                        }

                        res.forEach(function (item) {
                            const row = table.insertRow();

                            if(item.total_sales == null){
                                row.insertCell(0).innerHTML = item.period;
                                row.insertCell(1).innerHTML = "-";
                                row.insertCell(2).innerHTML = "-";
                                row.insertCell(3).innerHTML = "-";
                                row.insertCell(4).innerHTML = "-";
                                row.insertCell(5).innerHTML = "-";
                                row.insertCell(6).innerHTML = "-";
                                row.insertCell(7).innerHTML = "-";
                                row.insertCell(8).innerHTML = "-";
                                row.insertCell(9).innerHTML = "-";
                                row.insertCell(10).innerHTML ="-";
                                row.insertCell(11).innerHTML ="-";
                                row.insertCell(12).innerHTML ="-";
                                row.insertCell(13).innerHTML ="-";
                                row.insertCell(14).innerHTML ="-";
                                row.insertCell(15).innerHTML ="-";
                            } else {
                                row.insertCell(0).innerHTML = item.period;
                                row.insertCell(1).innerHTML = item.transactions_count;
                                row.insertCell(2).innerHTML = Number(item.avg_transactions_count).toFixed(0);
                                row.insertCell(3).innerHTML = ``;
                                row.insertCell(4).innerHTML = item.peak_clients;
                                row.insertCell(5).innerHTML = ``;
                                row.insertCell(6).innerHTML = Number(item.avg_ticket_value).toFixed(2) + internal_data.currency_symbol;
                                row.insertCell(7).innerHTML = ``;
                                row.insertCell(8).innerHTML = Number(item.avg_products_per_transaction).toFixed(2);
                                row.insertCell(9).innerHTML = ``;


                                let cell_income = row.insertCell(10);
                                cell_income.innerHTML = Number(item.total_sales).toFixed(2) + internal_data.currency_symbol;
                                // cell_income.style.backgroundColor = "#e0f7dc"
                                cell_income.style.fontWeight = "bold";

                                row.insertCell(11).innerHTML = ``;
                                let cell_material_cost = row.insertCell(12)
                                cell_material_cost.innerHTML = `<b>${Number(item.material_cost).toFixed(2)}${internal_data.currency_symbol}</b><br>(${Math.round(Number(item.material_cost_share),0)}%)`;
                                // cell_material_cost.style.backgroundColor = "#f7dcdc"
                                // cell_material_cost.style.fontWeight = "bold";

                                let cell_shop_cost = row.insertCell(13);
                                cell_shop_cost.innerHTML = `<b>${Number(item.shop_cost).toFixed(2)}${internal_data.currency_symbol}</b><br>(${Math.round(Number(item.shop_cost_share,0))}%)`;
                                // cell_shop_cost.style.backgroundColor = "#f7dcdc"
                                // cell_shop_cost.style.fontWeight = "bold";

                                let cell_employee_cost = row.insertCell(14);
                                cell_employee_cost.innerHTML = `<b>${Number(item.employee_cost).toFixed(2)}${internal_data.currency_symbol}</b><br>(${Math.round(Number(item.employee_cost_share,0))}%)`;
                                // cell_employee_cost.style.backgroundColor = "#f7dcdc"
                                // cell_employee_cost.style.fontWeight = "bold";


                                let cell_net_income = row.insertCell(15);
                                cell_net_income.innerHTML = `<b>${Number(item.net_income).toFixed(2)}${internal_data.currency_symbol}</b><br>(${Math.round(Number(item.profit_margin,0))}%)`;
                                if(Number(item.net_income) < 0){
                                    cell_net_income.style.color = "#b04a4a"
                                } else {
                                    cell_net_income.style.color = "#56b04a"
                                }
                                cell_net_income.style.fontWeight = "bold";
                            }
                        })


                        spinner.style.visibility = "hidden";

                    })
                    .catch(error => {
                        spinner.style.visibility = "hidden";
                    });
            }

        </script>

        <?php elseif($action == "xx"): ?>



        <?php else: ?>


        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
