<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['shift']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

        <?php else: ?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['overview']?></h4>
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
                                    <div class="col-4"></div>
                                    <div class="col-4 text-center">
                                        <label class="form-label" for="mvt_date">
                                            <?=$translations['date']?>
                                        </label>
                                        <input type="date" class="form-control" id="mvt_date" onchange="loadMovement(this.value)"/>
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <table class="table">
                                            <thead id="table-header">
                                            <tr>
                                                <th></th>
                                            </tr>
                                            </thead>
                                            <tbody id="table-body">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <h3 id="no_data_info" style="visibility: hidden"><?=$translations['no_data_found']?></h3>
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

            function loadMovement(date){
                document.getElementById('id_loading_spinner').style.visibility = "visible";
                document.getElementById('table-body').innerHTML = "";
                document.getElementById('no_data_info').style.visibility = "hidden";

                getJSON('Franchise', 'getShopMvt/' + date, {}, 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){

                        if(res.length == 0){
                            document.getElementById('no_data_info').style.visibility = "visible";
                        } else{
                            document.getElementById('no_data_info').style.visibility = "hidden";
                            generateTable(res);
                        }

                        document.getElementById('id_loading_spinner').style.visibility = "hidden";

                    })
                    .catch(error => {
                        document.getElementById('no_data_info').style.visibility = "visible";
                        document.getElementById('id_loading_spinner').style.visibility = "hidden";
                    });
            }

            function generateTable(data) {
                const header = document.getElementById('table-header');
                const body = document.getElementById('table-body');

                // Wyczyszczenie istniejących danych
                header.innerHTML = '<tr><th style="width: 15%"></th></tr>';
                body.innerHTML = '';

                // Dodanie kolumn do nagłówka (dla urządzenia i pracownika)
                data.forEach(dayData => {
                    const thDevice = document.createElement('th');
                    thDevice.textContent = dayData.device_name; // Nazwa urządzenia w nagłówku
                    thDevice.classList.add("text-center")
                    header.querySelector('tr').appendChild(thDevice);

                    const thEmployee = document.createElement('th');
                    thEmployee.textContent = "<?=$translations['employee']?>"; // Nagłówek dla pracownika
                    header.querySelector('tr').appendChild(thEmployee);
                });

                // Struktura wierszy (opisy)
                const rows = [
                    '<?=$translations['previous_day_cash']?>',
                    '<?=$translations['initial_cash']?>',
                    '<?=$translations['difference']?>',
                    '<?=$translations['total_income']?>',
                    '<?=$translations['total_withdrawals']?>',
                    '<?=$translations['expected_amount']?>',
                    '<?=$translations['real_amount']?>',
                    '<?=$translations['difference']?>',
                    '<?=$translations['funds_for_next_day']?>'
                ];

                // Tworzenie wierszy dla każdego opisu
                rows.forEach((description, index) => {
                    const row = document.createElement('tr');
                    const descriptionCell = document.createElement('td');
                    descriptionCell.style.width = "20%";
                    descriptionCell.textContent = description;

                    if(index === 2 || index === 7){
                        descriptionCell.style.backgroundColor = "#E5E4E2"
                    }

                    row.appendChild(descriptionCell);

                    // Wypełnianie komórek danymi dla każdego dnia
                    data.forEach(dayData => {
                        // Komórka z wartością związaną z urządzeniem
                        const cell = document.createElement('td');
                        cell.classList.add("text-center")
                        cell.style.width = "200px"
                        cell.style.borderLeft = "1px solid black";

                        let value = '-';

                        switch (index) {
                            case 0:
                                value = dayData.previous_day_cash + ' €'; // Etat fond de caisse J-1
                                break;
                            case 1:
                                value = dayData.initial_cash + ' €'; // Comptage fond de caisse
                                break;
                            case 2:
                                value = (dayData.previous_day_cash - dayData.initial_cash).toFixed(2) + ' €'; // Difference
                                cell.style.backgroundColor = "#E5E4E2"

                                break;
                            case 3:
                                value = dayData.total_cash_income.toFixed(2) + ' €'; // income
                                break;
                            case 4:
                                value = dayData.total_withdrawals + ' €'; // withdrawals
                                break;
                            case 5:
                                value = (dayData.total_cash_income - dayData.total_withdrawals).toFixed(2) + ' €'; // in pos
                                break;
                            case 6:
                                value = dayData.end_of_day_funds + ' €'; // end of day funds
                                break;
                            case 7:
                                let in_pos = (dayData.total_cash_income - dayData.total_withdrawals);
                                value = (in_pos - dayData.end_of_day_funds).toFixed(2) + ' €'; // Difference

                                cell.style.backgroundColor = "#E5E4E2"

                                break;
                            case 8:
                                value = dayData.funds_for_next_day + ' €'; // Nove Kase do Jutra
                                break;
                            default:
                                value = '-';
                        }

                        cell.textContent = value;
                        row.appendChild(cell);

                        // Komórka z danymi o pracowniku
                        const employeeCell = document.createElement('td');
                        let employeeValue = '-';

                        // Przykładowe przypisanie wartości (otwarcie i zamknięcie dnia)
                        if (index === 0) {
                            employeeValue = dayData.previous_closing_day_employee_display_name || '-'; // Pracownik otwierający dzień
                        } else if(index === 1){
                            employeeValue = dayData.opening_day_employee_display_name || '-'; // Pracownik otwierający dzień
                        } else if (index === 6) {
                            employeeValue = dayData.closing_day_employee_display_name || '-'; // Pracownik zamykający dzień
                        }
                        employeeCell.textContent = employeeValue;
                        row.appendChild(employeeCell);
                    });

                    body.appendChild(row);
                });
            }

        </script>


        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
