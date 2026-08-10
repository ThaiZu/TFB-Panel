<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?= $translations['statistics'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if ($action == "new"): ?>

        <?php else: ?>

        <style>
            .highlight {
                color: green;
                font-weight: bold;
            }
        </style>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-content">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <label for="date_from"><?= $translations['date'] ?></label>
                                    <input type="date" id="stats_date" class="form-control"
                                           value="<?= isset($_GET['date']) ? $_GET['date'] : date('Y-m-d') ?>">
                                    <button class="btn btn-primary mt-3" id="btn_search"
                                            onclick="showStats()"><?= $translations['show'] ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?= $translations['sales_statistics_for_categories'] ?></h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <table class="table table-hover text-sm">
                                        <thead>
                                        <th style="width: 5%"></th>
                                        <th style="width: 15%"><?= $translations['group'] ?></th>
                                        <th style="width: 15%"><?= $translations['category'] ?></th>
                                        <th style="width: 20%"><?= $translations['product'] ?></th>
                                        <th style="width: 10%"><?= $translations['sold_portions'] ?? $translations['sold_qty'] ?></th>
                                        <th style="width: 10%"><?= $translations['full_product_equivalent'] ?? 'Ekwiwalent pełnego produktu' ?></th>
                                        <th style="width: 10%"><?= $translations['amount'] ?></th>
                                        <th style="width: 10%"><?= $translations['cost'] ?></th>
                                        <th style="width: 5%"></th>
                                        </thead>
                                        <tbody id="sales_statistics_by_product_group_tbody">

                                        </tbody>
                                    </table>

                                    <div id="sales_statistics_by_product_group_div_error" class="text-center mt-5"
                                         style="display: none">
                                        <h4><?= $translations['data_not_found'] ?></h4>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12 text-center">
                                    <div class="spinner-border" style="width: 3rem; height: 3rem;"
                                         role="status" id="sales_statistics_by_product_group_loading_spinner">
                                        <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?= $translations['general_statistics'] ?></h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <table class="table table-bordered">
                                        <thead class="text-center">
                                        <th style="width: 40%"></th>
                                        <th style="width: 30%"><?= $translations['week_minus_1'] ?></th>
                                        <th style="width: 30%"><?= $translations['today'] ?></th>
                                        </thead>
                                        <tbody class="text-sm text-center"
                                               id="sales_statistics_daily_comparation_tbody">
                                        <tr>
                                            <td><?= $translations['date'] ?></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td><?= $translations['transaction_quantity'] ?></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td><?= $translations['avg_receipt_value'] ?></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td><?= $translations['avg_products_per_receipt'] ?></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        </tbody>
                                    </table>
                                    <div id="sales_statistics_daily_comparation_div_error" class="text-center mt-5"
                                         style="display: none">
                                        <h4><?= $translations['data_not_found'] ?></h4>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12 text-center">
                                    <div class="spinner-border" style="width: 3rem; height: 3rem;"
                                         role="status" id="sales_statistics_daily_comparation_loading_spinner">
                                        <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-7">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?= $translations['general_statistics'] ?></h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <table class="table table-bordered">
                                        <thead id="sales_statistics_daily_summary_thead" class="text-center">
                                        <th style="width: 30%"></th>
                                        <th style="width: 35%" colspan="2"></th>
                                        <th style="width: 35%" colspan="2"></th>
                                        </thead>
                                        <tbody class="text-sm text-center" id="sales_statistics_daily_summary_tbody">
                                        <tr>
                                            <td><?= $translations['income'] ?></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td><?= $translations['material_cost'] ?></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td><?= $translations['employee_cost'] ?></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td><?= $translations['avg_shop_cost'] ?></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr class="font-bold">
                                            <td><?= $translations['summary'] ?></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        </tbody>
                                    </table>
                                    <div id="sales_statistics_daily_summary_div_error" class="text-center mt-5"
                                         style="display: none">
                                        <h4><?= $translations['data_not_found'] ?></h4>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12 text-center">
                                    <div class="spinner-border" style="width: 3rem; height: 3rem;"
                                         role="status" id="sales_statistics_daily_summary_loading_spinner">
                                        <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?= $translations['service_statistics'] ?></h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <div class="row" id="sales_statistics_service_types_div_chart"
                                 style="visibility: hidden; position: absolute; left: -9999px;"
                            ">
                            <div class="col-7">
                                <canvas id="sales_statistics_service_types_canvas" style="max-height: 250px"></canvas>
                            </div>
                            <div class="col-5">
                                <table class="table">
                                    <thead>
                                    <th style="width: 10%"></th>
                                    <th style="width: 50%"></th>
                                    <th style="width: 40%"></th>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td style="background-color: rgba(153, 102, 255, 0.5)"></td>
                                        <td><?= $translations['eat_in'] ?></td>
                                        <td><span id="eat_in_span"></span></td>
                                    </tr>
                                    <tr>
                                        <td style="background-color: rgba(75, 192, 192, 0.5)"></td>
                                        <td><?= $translations['take_away'] ?></td>
                                        <td><span id="take_away_span"></span></td>
                                    </tr>
                                    <tr>
                                        <td style="background-color: rgba(255, 159, 64, 0.5)"></td>
                                        <td><?= $translations['delivery'] ?></td>
                                        <td><span id="delivery_span"></span></td>
                                    </tr>
                                    </tbody>
                                    <tbody>
                                    <tr>
                                        <td colspan="2"><?= $translations['total_serving'] ?></td>
                                        <td><span id="total_serving_span"></span></td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="row">
                            <div class="text-center mt-5" style="display: none"
                                 id="sales_statistics_service_types_div_error">
                                <h4><?= $translations['data_not_found'] ?></h4>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 text-center">
                                <div class="spinner-border" style="width: 3rem; height: 3rem;"
                                     role="status" id="sales_statistics_service_types_loading_spinner">
                                    <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['sales_performance'] ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12">
                                <table class="table table-bordered text-center">
                                    <thead>
                                    <th style="width: 30%"><?= $translations['name'] ?></th>
                                    <th style="width: 20%"><?= $translations['client_qty'] ?></th>
                                    <th style="width: 25%"><?= $translations['total_receipt_value'] ?></th>
                                    <th style="width: 25%"><?= $translations['avg_receipt_value'] ?></th>
                                    </thead>
                                    <tbody id="sales_statistics_employee_tbody">

                                    </tbody>
                                </table>
                                <div id="sales_statistics_employee_div_error" class="text-center mt-5"
                                     style="display: none"
                                ">
                                <h4><?= $translations['data_not_found'] ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 text-center">
                            <div class="spinner-border" style="width: 3rem; height: 3rem;"
                                 role="status" id="sales_statistics_employee_loading_spinner">
                                <span class="visually-hidden"><?= $translations['loading'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['customer_distribution_hour'] ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="row" id="sales_statistics_hourly_distribution_div_chart">
                            <div class="col-12">
                                <canvas id="sales_statistics_hourly_distribution_canvas"
                                        style="max-height: 400px"></canvas>
                            </div>
                        </div>
                        <div class="row">
                            <div class="text-center mt-5" style="display: none"
                                 id="sales_statistics_hourly_distribution_div_error">
                                <h4><?= $translations['data_not_found'] ?></h4>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 text-center">
                                <div class="spinner-border" style="width: 3rem; height: 3rem;"
                                     role="status" id="sales_statistics_hourly_distribution_loading_spinner">
                                    <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

    <script type="text/javascript">

        document.addEventListener('DOMContentLoaded', async () => {
            await loadInternalData();
            setTimeout(loadStatistics, 50); // odpala aplikację z dostępem do internal_data
        });

        function showStats() {
            const date = document.getElementById('stats_date').value;
            window.location.href = `?date=${date}`;
        }

        function loadStatistics() {
            // Ładowanie statystyk asynchronicznie dla każdej sekcji

            let params = new URLSearchParams(window.location.search);
            let searchedDate = params.get('date') // 'chrome-instant'
            let formattedDate = "";

            if (searchedDate) {
                searchedDate = searchedDate.split("T")[0];
                formattedDate = searchedDate.split("-").join("-");
            } else {
                const today = new Date();
                formattedDate = today.getFullYear() + '-' +
                    (today.getMonth() + 1).toString().padStart(2, '0') + '-' +
                    today.getDate().toString().padStart(2, '0');
            }

            loadProductGroupSalesStats(formattedDate);
            loadGeneralSalesStats(formattedDate);
            loadEmployeeSalesStats(formattedDate);
            loadHourlyDistribution(formattedDate);
            loadDailySummary(formattedDate);
        }

        function checkNull(value) {
            if (value === null) {
                return 0;
            }
            return value;
        }

        function loadDailySummary(date) {

            getJSON('Statistic', 'getDailySummaryComparation/' + date, {}, 'GET', {
                'Content-Type': 'application/json'
            })
                .then(function (res) {

                    if (res.length > 0) {
                        const thead = document.getElementById('sales_statistics_daily_summary_thead');
                        thead.rows[0].cells[1].innerText = res[0].date;
                        thead.rows[0].cells[2].innerText = res[1].date;


                        const tbody = document.getElementById('sales_statistics_daily_summary_tbody');

                        tbody.rows[0].cells[1].innerText = Number(checkNull(res[0].income)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[0].cells[3].innerText = Number(checkNull(res[1].income)).toFixed(2) + internal_data.currency_symbol;

                        tbody.rows[1].cells[1].innerText = Number(checkNull(res[0].material_cost)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[1].cells[2].innerText = Number(checkNull(res[0].material_cost_share)).toFixed(2) + "%";
                        tbody.rows[1].cells[3].innerText = Number(checkNull(res[1].material_cost)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[1].cells[4].innerText = Number(checkNull(res[1].material_cost_share)).toFixed(2) + "%";

                        tbody.rows[2].cells[1].innerText = Number(checkNull(res[0].employee_cost)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[2].cells[2].innerText = Number(checkNull(res[0].employee_cost_share)).toFixed(2) + "%";
                        tbody.rows[2].cells[3].innerText = Number(checkNull(res[1].employee_cost)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[2].cells[4].innerText = Number(checkNull(res[1].employee_cost_share)).toFixed(2) + "%";

                        tbody.rows[3].cells[1].innerText = Number(checkNull(res[0].shop_cost)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[3].cells[2].innerText = Number(checkNull(res[0].shop_cost_share)).toFixed(2) + "%";
                        tbody.rows[3].cells[3].innerText = Number(checkNull(res[1].shop_cost)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[3].cells[4].innerText = Number(checkNull(res[1].shop_cost_share)).toFixed(2) + "%";


                        let cell_profit_1 = tbody.rows[4].cells[1];
                        let cell_profit_2 = tbody.rows[4].cells[3];

                        if (Number(checkNull(res[0].profit)) < 0) {
                            cell_profit_1.style.color = "red";
                        } else {
                            cell_profit_1.style.color = "green";
                        }

                        if (Number(checkNull(res[1].profit)) < 0) {
                            cell_profit_2.style.color = "red";
                        } else {
                            cell_profit_2.style.color = "green";
                        }

                        cell_profit_1.innerText = Number(checkNull(res[0].profit)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[4].cells[2].innerText = Number(checkNull(res[0].profit_margin)).toFixed(2) + "%";
                        cell_profit_2.innerText = Number(checkNull(res[1].profit)).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[4].cells[4].innerText = Number(checkNull(res[1].profit_margin)).toFixed(2) + "%";

                    } else {
                        document.getElementById('sales_statistics_daily_summary_div_error').style.display = "block";
                    }
                    document.getElementById('sales_statistics_daily_summary_loading_spinner').style.display = "none";

                })
                .catch();
        }

        function loadProductGroupSalesStats(date) {

            getJSON('Statistic', 'getProductGroupSalesStats/' + date + '?grouping=portion', {}, 'GET', {
                'Content-Type': 'application/json'
            })
                .then(function (res) {

                    if (res.length > 0) {
                        const tbody = document.getElementById('sales_statistics_by_product_group_tbody');

                        for (let i = 0; i < res.length; i++) {
                            let group_row = tbody.insertRow(tbody.rows.length);
                            group_row.classList.add("bg-light-info");

                            group_row.insertCell(0).innerHTML = `<button class="btn btn-outline-success" onclick="showHideRow('group_row_${i}')">+</button>`;
                            group_row.insertCell(1).innerText = res[i].group_name;
                            group_row.insertCell(2).innerText = ``;
                            group_row.insertCell(3).innerText = ``;
                            group_row.insertCell(4).innerText = res[i].sold_qty;
                            group_row.insertCell(5).innerText = res[i].full_product_equivalent ?? res[i].sold_qty;
                            group_row.insertCell(6).innerText = Number(res[i].total_earning).toFixed(2) + internal_data.currency_symbol;
                            group_row.insertCell(7).innerText = Number(res[i].total_cost).toFixed(2) + internal_data.currency_symbol;
                            group_row.insertCell(8).innerText = ``;


                            for (let j = 0; j < res[i].elements.length; j++) {
                                let category_row = tbody.insertRow(tbody.rows.length);
                                category_row.classList.add("group_row_" + i);
                                category_row.classList.add("hideRow");
                                category_row.classList.add("bg-light-secondary");
                                category_row.insertCell(0).innerText = ``;
                                category_row.insertCell(1).innerText = ``;
                                category_row.insertCell(2).innerText = res[i].elements[j].category_name;
                                category_row.insertCell(3).innerText = ``;
                                category_row.insertCell(4).innerText = res[i].elements[j].sold_qty;
                                category_row.insertCell(5).innerText = res[i].elements[j].full_product_equivalent ?? res[i].elements[j].sold_qty;
                                category_row.insertCell(6).innerText = Number(res[i].elements[j].total_earning).toFixed(2) + internal_data.currency_symbol;
                                category_row.insertCell(7).innerText = Number(res[i].elements[j].total_cost).toFixed(2) + internal_data.currency_symbol;
                                category_row.insertCell(8).innerText = ``;

                                for (let k = 0; k < res[i].elements[j].elements.length; k++) {
                                    let product_row = tbody.insertRow(tbody.rows.length);
                                    product_row.classList.add("group_row_" + i);
                                    product_row.classList.add("hideRow");
                                    product_row.insertCell(0).innerText = ``;
                                    product_row.insertCell(1).innerText = ``;
                                    product_row.insertCell(2).innerText = ``;
                                    product_row.insertCell(3).innerText = res[i].elements[j].elements[k].product_name;
                                    product_row.insertCell(4).innerText = res[i].elements[j].elements[k].sold_portion_quantity ?? res[i].elements[j].elements[k].sold_qty;
                                    product_row.insertCell(5).innerText = res[i].elements[j].elements[k].full_product_equivalent ?? res[i].elements[j].elements[k].sold_qty;
                                    product_row.insertCell(6).innerText = Number(res[i].elements[j].elements[k].total_earning).toFixed(2) + internal_data.currency_symbol;
                                    product_row.insertCell(7).innerText = Number(res[i].elements[j].elements[k].total_cost).toFixed(2) + internal_data.currency_symbol;

                                    let cost_share = 0;
                                    if (res[i].elements[j].elements[k].total_earning != 0) {
                                        cost_share = ((Number(res[i].elements[j].elements[k].total_cost) / Number(res[i].elements[j].elements[k].total_earning)) * 100);
                                    }

                                    cost_share = cost_share.toFixed(0);
                                    let cost_share_row = product_row.insertCell(8);
                                    cost_share_row.innerText = `${cost_share}%`;
                                    if (cost_share > 100) {
                                        cost_share_row.style.color = "red";
                                    } else if (cost_share < 0) {
                                        cost_share_row.style.color = "red";
                                    } else {
                                        cost_share_row.style.color = "green";
                                    }


                                }

                            }

                        }


                    } else {
                        document.getElementById('sales_statistics_by_product_group_div_error').style.display = "block";
                    }

                    document.getElementById('sales_statistics_by_product_group_loading_spinner').style.display = "none";
                })
                .catch();
        }

        function loadGeneralSalesStats(date) {
            getJSON('Statistic', 'getGeneralSalesStats/' + date, {}, 'GET', {
                'Content-Type': 'application/json'
            })
                .then(function (res) {

                    if (res.length > 0) {
                        const tbody = document.getElementById('sales_statistics_daily_comparation_tbody');
                        const [date_minus_1, time_minus_1] = res[0].day_date.split(" ");
                        const [date, time] = res[1].day_date.split(" ");

                        tbody.rows[0].cells[1].innerText = `${date_minus_1}\n${time_minus_1}`;
                        tbody.rows[0].cells[2].innerText = `${date}\n${time}`;

                        tbody.rows[1].cells[1].innerText = res[0].transactions_qty;
                        tbody.rows[1].cells[2].innerText = res[1].transactions_qty;

                        tbody.rows[2].cells[1].innerText = Number(res[0].avg_receipt_value).toFixed(2) + internal_data.currency_symbol;
                        tbody.rows[2].cells[2].innerText = Number(res[1].avg_receipt_value).toFixed(2) + internal_data.currency_symbol;

                        tbody.rows[3].cells[1].innerText = res[0].avg_products_per_receipt;
                        tbody.rows[3].cells[2].innerText = res[1].avg_products_per_receipt;


                        for (let i = 1; i < tbody.rows.length; i++) {
                            const cells = tbody.rows[i].getElementsByTagName("td");

                            if (cells.length === 3) {
                                const value1 = parseFloat(cells[1].innerText.replace(internal_data.currency_symbol, '').replace(',', '.'));
                                const value2 = parseFloat(cells[2].innerText.replace(internal_data.currency_symbol, '').replace(',', '.'));

                                if (value1 > value2) {
                                    cells[1].classList.add("highlight");
                                } else if (value2 > value1) {
                                    cells[2].classList.add("highlight");
                                }
                            }
                        }
                    } else {
                        document.getElementById('sales_statistics_daily_comparation_div_error').style.display = "block";
                    }

                    document.getElementById('sales_statistics_daily_comparation_loading_spinner').style.display = "none";

                })
                .catch();
        }

        function loadEmployeeSalesStats(date) {

            getJSON('Statistic', 'getEmployeeSalesStats/' + date, {}, 'GET', {
                'Content-Type': 'application/json'
            })
                .then(function (res) {
                    if (res.length > 0) {
                        const tbody = document.getElementById('sales_statistics_employee_tbody');

                        for (let i = 0; i < res.length; i++) {
                            const row = tbody.insertRow(tbody.rows.length);
                            row.insertCell(0).innerText = res[i].display_name;
                            row.insertCell(1).innerText = res[i].transactions_qty;
                            row.insertCell(2).innerText = Number(res[i].total_receipt_value).toFixed(2) + internal_data.currency_symbol;
                            row.insertCell(3).innerText = Number(res[i].avg_recepit_value).toFixed(2) + internal_data.currency_symbol;
                        }


                        const columnsToCheck = [1, 2, 3];
                        const rows = tbody.getElementsByTagName("tr");

                        columnsToCheck.forEach(colIndex => {
                            let maxVal = -Infinity;
                            let maxCell = null;

                            // Przejdź przez wszystkie wiersze w tabeli, zaczynając od drugiego (i = 1)
                            for (let i = 0; i < rows.length; i++) {
                                const cell = rows[i].getElementsByTagName("td")[colIndex];
                                if (cell) {
                                    // Pobierz wartość, usuwając znak  i zamieniając przecinki na kropki
                                    const value = parseFloat(cell.innerText.replace(internal_data.currency_symbol, '').replace(',', '.'));
                                    if (value > maxVal) {
                                        maxVal = value;
                                        maxCell = cell;
                                    }
                                }
                            }
                            // Oznacz komórkę z maksymalną wartością
                            if (maxCell) {
                                maxCell.classList.add("highlight");
                            }

                        });

                    } else {
                        document.getElementById('sales_statistics_employee_div_error').style.display = "block";
                    }
                    document.getElementById('sales_statistics_employee_loading_spinner').style.display = "none";

                })
                .catch();
        }

        function formatHour(hour) {
            return hour.slice(0, 5); // Zwraca tylko "HH:mm"
        }

        function loadHourlyDistribution(date) {
            getJSON('Statistic', 'getHourlyDistribution/' + date, {}, 'GET', {
                'Content-Type': 'application/json'
            })
                .then(function (res) {

                    if (res.length > 0) {
                        const total_take_away_qty = res.reduce((sum, item) => sum + item.take_away_qty, 0);
                        const total_eat_in_qty = res.reduce((sum, item) => sum + item.eat_in_qty, 0);
                        const total_delivery_qty = res.reduce((sum, item) => sum + item.delivery_qty, 0);
                        if ((total_take_away_qty + total_eat_in_qty + total_delivery_qty) > 0) {
                            displayDonut(total_take_away_qty, total_eat_in_qty, total_delivery_qty);
                        }

                        document.getElementById('sales_statistics_hourly_distribution_div_error').style.display = "none";

                        const ctx = document.getElementById('sales_statistics_hourly_distribution_canvas').getContext('2d');

                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: res.map(item => `${formatHour(item.hour_from)}-${formatHour(item.hour_to)}`),
                                datasets: [
                                    {
                                        label: '<?=$translations['eat_in']?>',
                                        data: res.map(item => item.eat_in_qty),
                                        backgroundColor: 'rgba(153, 102, 255, 0.5)',
                                        datalabels: {display: false}
                                    },
                                    {
                                        label: '<?=$translations['take_away']?>',
                                        data: res.map(item => item.take_away_qty),
                                        backgroundColor: 'rgba(75, 192, 192, 0.5)',
                                        datalabels: {display: false} // ukrywamy labelki dla segmentu
                                    },
                                    {
                                        label: '<?=$translations['delivery']?>',
                                        data: res.map(item => item.delivery_qty),
                                        backgroundColor: 'rgba(255, 159, 64, 0.5)',
                                        datalabels: {
                                            color: function (context) {
                                                const index = context.dataIndex;
                                                const item = res[index];
                                                return item.total_margin < 0 ? 'red' : '#000';
                                            },
                                            anchor: 'end',
                                            align: 'top',
                                            offset: 4,
                                            font: {
                                                size: 15
                                            },
                                            formatter: function (value, context) {
                                                const index = context.dataIndex;
                                                const item = res[index];
                                                return `${Number(item.total_margin).toFixed(2) + internal_data.currency_symbol}`;
                                            }
                                        }
                                    }
                                ]
                            },
                            options: {
                                plugins: {
                                    legend: {
                                        display: true,
                                        position: 'bottom'
                                    },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.85)', // ciemne tło
                                        titleFont: {
                                            size: 16,
                                            weight: 'bold'
                                        },
                                        bodyFont: {
                                            size: 14, // ← powiększona czcionka dla danych
                                            weight: 'normal'
                                        },
                                        footerFont: {
                                            size: 12
                                        },
                                        padding: 12,         // odstęp wewnątrz tooltipa
                                        cornerRadius: 6,     // zaokrąglenie rogów
                                        boxPadding: 6,       // odstęp między kolorową kropką a tekstem (jeśli są)
                                        displayColors: false, // wyłączenie kropek
                                        callbacks: {
                                            label: function () {
                                                return null;
                                            },
                                            afterBody: function (context) {
                                                const index = context[0].dataIndex;
                                                const item = res[index];

                                                return [
                                                    `<?=$translations['take_away']?>: ${item.take_away_qty}`,
                                                    `<?=$translations['eat_in']?>: ${item.eat_in_qty}`,
                                                    `<?=$translations['delivery']?>: ${item.delivery_qty}`,
                                                    '----------------------',
                                                    `<?=$translations['total']?>: ${item.transactions_qty}`,
                                                    `<?=$translations['income']?>: ${Number(item.income).toFixed(2) + internal_data.currency_symbol}`,
                                                    `<?=$translations['material_cost']?>: ${Number(item.material_cost).toFixed(2) + internal_data.currency_symbol}`,
                                                    `<?=$translations['employee_cost']?>: ${Number(item.employee_cost).toFixed(2) + internal_data.currency_symbol}`,
                                                    '----------------------',
                                                    `<?=$translations['employee_productivity_ratio']?>: ${Number(item.employee_productivity_ratio).toFixed(2)}`,
                                                    `<?=$translations['total_margin']?>: ${Number(item.total_margin).toFixed(2) + internal_data.currency_symbol}`
                                                ];

                                            }
                                        }
                                    }
                                },
                                scales: {
                                    y: {
                                        stacked: true,
                                        beginAtZero: true
                                    },
                                    x: {
                                        stacked: true
                                    }
                                },
                                layout: {
                                    padding: {
                                        top: 30
                                    }
                                }
                            },
                            plugins: [ChartDataLabels] // <- to jest wymagane!
                        });


                    } else {
                        document.getElementById('sales_statistics_hourly_distribution_div_chart').style.display = "none";
                        document.getElementById('sales_statistics_hourly_distribution_div_error').style.display = "block";

                        document.getElementById('sales_statistics_service_types_div_chart').style.visibility = "hidden";
                        document.getElementById('sales_statistics_service_types_div_error').style.display = "block";
                    }

                    document.getElementById('sales_statistics_service_types_loading_spinner').style.display = "none";
                    document.getElementById('sales_statistics_hourly_distribution_loading_spinner').style.display = "none";

                })
                .catch();
        }


        function displayDonut(
            take_away_qty,
            eat_in_qty,
            delivery_qty
        ) {
            document.getElementById('sales_statistics_service_types_div_chart').style.visibility = "visible";
            document.getElementById('sales_statistics_service_types_div_chart').style.position = "relative";
            document.getElementById('sales_statistics_service_types_div_chart').style.left = "auto";
            document.getElementById('sales_statistics_service_types_div_error').style.display = "none";

            const ctx = document.getElementById('sales_statistics_service_types_canvas').getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['<?=$translations['take_away']?>', '<?=$translations['eat_in']?>', '<?=$translations['delivery']?>'],
                    datasets: [{
                        data: [take_away_qty, eat_in_qty, delivery_qty],
                        backgroundColor: [
                            'rgba(75, 192, 192, 0.5)',
                            'rgba(153, 102, 255, 0.5)',
                            'rgba(255, 159, 64, 0.5)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false // Ukrycie legendy
                        },
                        title: {
                            display: false,
                        }
                    }
                }
            });

            document.getElementById('take_away_span').innerText = take_away_qty;
            document.getElementById('eat_in_span').innerText = eat_in_qty;
            document.getElementById('delivery_span').innerText = delivery_qty;

            const total = take_away_qty + eat_in_qty + delivery_qty;
            document.getElementById('total_serving_span').innerText = total;

        }
    </script>

<?php endif; ?>

</div>
</div>

<?php $this->view("page_components/footer"); ?>
