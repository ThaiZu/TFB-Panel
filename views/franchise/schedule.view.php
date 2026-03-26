<?php $this->view("page_components/header", ['pageTitle' => $translations['schedule']]); ?>


<style>
    .fc-daygrid-event {
        max-width: 80%; /* np. 80%, możesz ustawić 70%, 60% itd. */
        margin: 0 auto;  /* żeby był wycentrowany */
        border-radius: 5px; /* opcjonalnie, dla lepszego wyglądu */
    }

</style>

<div class="page-heading">
    <h3><?=$translations['franchise']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

        <?php else: ?>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?=$translations['schedule']?></h4>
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
                                    <div id='calendar'></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-5">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?=$translations['employees']?></h4>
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
                                    <table class="table table-hover text-sm">
                                        <thead>
                                        <th style="width: 30%"><?=$translations['employee']?></th>
                                        <th style="width: 20%"><?=$translations['production_area']?></th>
                                        <th style="width: 25%"><?=$translations['number_of_hours']?></th>
                                        <th style="width: 25%"><?=$translations['receivable']?> [€]</th>
                                        </thead>
                                        <tbody id="employee_tbody">

                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

            <!-- MODAL INFO-->
            <div class="modal fade" id="modalInfo" tabindex="-1" aria-labelledby="ModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Info</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="id_company_info_body">
                            <div class="row">
                                <div class="col-12">
                                    <div id="dp"></div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?=$translations['close']?></button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END MODAL INFO-->


        <link href="<?=ROOT?>/assets/css/fullcalendar/5.11.3_main.min.css" rel="stylesheet">
        <script src="<?=ROOT?>/assets/js/daypilot-all.min.js"></script>
        <script src="<?=ROOT?>/assets/js/fullcalendar/5.11.3_main.min.js"></script>
        <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
        <script>

            var modalEl = document.getElementById('modalInfo');
            var infoModal = new bootstrap.Modal(modalEl, {});

            modalEl.addEventListener('hidden.bs.modal', function (event) {
                dpInstance.dispose();
            });

            let dpInstance = null;
            let employeeArr = [];
            let calendarInstance = null;
            let employeeCostArr = [];
            let monthlyScheduleArr = [];

            let currentStartdate = null;
            let currentEnddate = null;

            window.onload = async function() {

                try {
                    await loadSalespersons();        // Czeka na zakończenie processData
                    await renderCalendar(); // Czeka na zakończenie fetchData
                    // await loadEmployeesScheduleBetweenDates();            // Czeka na zakończenie displayData

                } catch (error) {
                    console.error('Wystąpił błąd podczas wykonywania funkcji:', error);
                }
            };

            function loadTerminal(date){

                dpInstance = new DayPilot.Scheduler("dp", {
                    locale: "fr-fr",
                    cellWidthSpec: "Auto",
                    crosshairType: "Full",
                    timeHeaders: [{"groupBy":"Day"},{"groupBy":"Hour"}, {"groupBy":"Cell"}],
                    scale: "CellDuration",
                    cellDuration: 30,
                    days: 1,
                    businessWeekends: true,
                    startDate: date,
                    allowEventOverlap: false,
                    businessBeginsHour: 0,
                    businessEndsHour: 24,
                    showNonBusiness: false,
                    timeRangeSelectedHandling: "Enabled",

                    onTimeRangeSelected: async (args) => {
                        const dp = args.control;
                        //const modal = await DayPilot.Modal.prompt("Comment", "Work1");
                        dp.clearSelection();

                        let start = args.start;
                        let end = args.end;

                        if (end.getHours() === 0 && end.getMinutes() === 0) {
                            end = end.addSeconds(-1);
                        }

                        const inserted_id = await newWorkDay(args.resource, start.toString("HH:mm:ss"), end.toString("HH:mm:ss"), date);

                        //if (modal.canceled) { return; }

                        dp.events.add({
                            start: args.start,
                            end: args.end,
                            id: inserted_id,
                            resource: args.resource,
                            text: "work"
                        });

                    },
                    eventMoveHandling: "Disabled",
                    eventResizeHandling: "Update",
                    onEventResized: (args) => {
                        let start = args.newStart;
                        let end = args.newEnd;

                        if (end.getHours() === 0 && end.getMinutes() === 0) {
                            end = end.addSeconds(-1);
                        }


                        updateWorkHours(start.toString("HH:mm:ss"), end.toString("HH:mm:ss"), args.e.data.id)
                    },
                    eventDeleteHandling: "Update",
                    onEventDeleted: (args) => {
                        const elem_data = args.e.data;
                        let iso_to_standard = "";


                        if (elem_data.start instanceof DayPilot.Date) {
                            iso_to_standard = elem_data.start.value.split("T");
                        } else if (typeof elem_data.start === 'string') {
                            iso_to_standard = elem_data.start.split("T");
                        }

                        const splitted = iso_to_standard[0].split("-");

                        if(deleteScheduleWork(elem_data.id)){
                            loadWorksForSelectedDay(splitted[0], splitted[1]);
                            // loadScheduleAndCalculationByYearMonth(splitted[0], splitted[1]);
                            loadEmployeesScheduleBetweenDates(splitted[0], splitted[1]);
                        }

                    },
                    eventClickHandling: "Disabled",
                    eventHoverHandling: "Disabled",
                });
                dpInstance.resources = employeeArr;
                dpInstance.events.list = [];

                const splitted_date = date.split("-");
                loadWorksForSelectedDay(date, date);

                dpInstance.init();
            }

            function runModal(date){
                infoModal.show();
                loadTerminal(date);
            }

            function newWorkDay(id_employee, start_hour, end_hour, work_date){
                const data = {
                    id_employee : id_employee,
                    start_hour : start_hour,
                    end_hour : end_hour,
                    work_date : work_date
                };

                return getJSON('Employee', 'insertSchedule', data , 'POST', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        showSnack(res.success);

                        if(res.success){
                            loadEmployeesScheduleBetweenDates(currentStartdate, currentEnddate)

                            return res.inserted_id;
                        }

                        return -1;
                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                        return -1;

                    });

            }

            function renderCalendar(){
                return new Promise((resolve, reject) => {
                    var calendarEl = document.getElementById('calendar');
                    calendarInstance = new FullCalendar.Calendar(calendarEl, {
                        initialView: 'dayGridWeek',
                        height: '400px',
                        firstDay: 1,
                        selectable: true,
                        displayEventEnd: true,
                        eventDisplay: "block",
                        eventTextColor: "#000000",
                        eventTimeFormat: {
                            hour: 'numeric',
                            minute: '2-digit',
                            meridiem: false,
                            hour12: false
                        },
                        eventContent: function(arg) {
                            let startTime = arg.event.start ? arg.event.start.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'}) : '';
                            let endTime = arg.event.end ? arg.event.end.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'}) : '';

                            return {
                                html: `
                        <div style="text-align: center; font-weight: bold; font-size: 13px;">
                            ${startTime} - ${endTime}
                        </div>
                        <div style="text-align: center; font-size: 12px;">
                            ${arg.event.title}
                        </div>
                    `
                            };
                        },
                        dateClick: function(info) {
                            runModal(info.dateStr);
                        },
                        eventDidMount: function(info) {
                            info.el.setAttribute('title', info.event.extendedProps.description);
                        },
                        datesSet: function(info) {
                            const firstVisibleDate = info.start; // Pierwszy dzień wyświetlany w kalendarzu
                            const lastVisibleDate = new Date(info.end); // Ostatni dzień WYŚWIETLANY + 1 dzień
                            lastVisibleDate.setDate(lastVisibleDate.getDate()); // Cofamy o jeden dzień
                            firstVisibleDate.setDate(firstVisibleDate.getDate() + 1); // Początkowa data o 1 dzien do przodu

                            // Wywołaj swoją funkcję z zakresem dat
                            loadEmployeesScheduleBetweenDates(firstVisibleDate.toISOString().split('T')[0], lastVisibleDate.toISOString().split('T')[0]);

                            currentStartdate = firstVisibleDate.toISOString().split('T')[0];
                            currentEnddate = lastVisibleDate.toISOString().split('T')[0];

                        }
                    });
                    calendarInstance.render();

                    resolve();
                });
            }

            function loadWorksForSelectedDay(start_date, end_date){

                getJSON('Employee', 'loadEmployeesScheduleBetweenDates/' + start_date + "/" + end_date, {} , 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        dpInstance.events.list = [];

                        for(var i=0; i<res.length; i++){
                            const splitted_start_hour = res[i].start_hour;
                            const start_hour = splitted_start_hour.split(":")[0];
                            if(start_hour < 0) res[i].start_hour = "00:00:00";

                            const splitted_end_hour = res[i].end_hour;
                            const end_hour = splitted_end_hour.split(":")[0];
                            if(end_hour > 24) res[i].end_hour = "24:00:00";


                                const parsed_start_date = res[i].work_date + "T" + res[i].start_hour;
                            const parsed_end_date = res[i].work_date + "T" + res[i].end_hour;


                            var e = new DayPilot.Event({
                                start: parsed_start_date,
                                end: parsed_end_date,
                                id: res[i].id_schedule,
                                text: "work",
                                resource: res[i].id_employee,
                                additionalId: res[i].id_schedule,
                                backColor: "#e8f4f8"
                            });
                            dpInstance.events.add(e);
                        }
                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                    });
            }

            function deleteScheduleWork(id_schedule){
                return getJSON('Employee', 'removeSchedule/' + id_schedule, {} , 'DELETE', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        showSnack(res.success);
                        if(res.success){
                            loadEmployeesScheduleBetweenDates(currentStartdate, currentEnddate);
                        }
                        return res.success
                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                        return false;
                    });
            }

            function updateWorkHours(startHour, endHour, id_schedule){
                const data = {
                    start_hour : startHour,
                    end_hour : endHour
                }

                getJSON('Employee', 'updateSchedule/' + id_schedule, data , 'PATCH', {
                    'Content-Type': 'application/json'
                })
                .then(function(res){

                    showSnack(res.success);

                    if(res.success){
                        loadEmployeesScheduleBetweenDates(currentStartdate, currentEnddate);
                    }
                })
                .catch(function(error) {
                    console.error('Wystąpił błąd:', error);
                });
            }

            function loadSalespersons(){
                return getJSON('Employee', 'getSalespersons', {} , 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res.length > 0){
                            for(var i=0; i<res.length; i++){
                                // Pomiń wyłączonych pracowników (soft_delete)
                                if(res[i].soft_delete == 1 || res[i].soft_delete === true) continue;

                                employeeArr.push({
                                    id: res[i].id,
                                    name: res[i].display_name,
                                    money_per_hour: res[i].money_per_hour,
                                    work_hours: 0,
                                    total_earning: 0,
                                    production_area: res[i].production_area_name
                                })
                            }
                        }
                        return true;
                    })
                    .catch();
            }

            // function loadScheduleAndCalculationByYearMonth(year = null, month = null){
            function loadEmployeesScheduleBetweenDates(start_date, end_date){


                return getJSON('Employee', 'loadEmployeesScheduleBetweenDates/' + start_date + "/" + end_date, {} , 'GET', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        calendarInstance.removeAllEvents();
                        for(var i=0; i<res.length; i++){
                            const parsed_start_date = res[i].work_date + "T" + res[i].start_hour;
                            const parsed_end_date = res[i].work_date + "T" + res[i].end_hour;
                            calendarInstance.addEvent({
                                    id: res[i].id_schedule,
                                    title: res[i].display_name,
                                    start: parsed_start_date,
                                    end: parsed_end_date,
                                    color: "#e8f4f8",
                                    description: "xxxxxxx",
                                    display: "block"
                            })
                        }

                        monthlyScheduleArr = res.map((x) => x);

                        const employee_hours = calculateTotalHoursWithEmployeeInfo(res, employeeArr);
                        loadCalculationToTable(employee_hours)

                        return true;
                    })
                    .catch(function(error) {
                        console.error('Wystąpił błąd:', error);
                    });
            }

            function loadCalculationToTable(calculation){
                const employee_tbody = document.getElementById('employee_tbody');

                let total_hours_sum = 0;
                let total_cost = 0;

                console.log(calculation)
                employee_tbody.innerHTML = "";

                Object.keys(calculation).forEach(empId => {

                    const emp = calculation[empId];

                    let employee_salary = (emp.total_hours * emp.money_per_hour).toFixed(2);

                    const row = employee_tbody.insertRow(employee_tbody.length);
                    row.insertCell(0).innerText = emp.display_name;
                    row.insertCell(1).innerText = emp.production_area;
                    row.insertCell(2).innerText = emp.total_hours;
                    row.insertCell(3).innerText = employee_salary;

                    total_hours_sum += emp.total_hours;
                    total_cost += Number(employee_salary);
                });

                const summary_row = employee_tbody.insertRow(employee_tbody.length);
                summary_row.style.borderTop = "3px solid black";
                summary_row.insertCell(0).innerText = ``;
                summary_row.insertCell(1).innerText = ``;
                summary_row.insertCell(2).innerText = total_hours_sum
                summary_row.insertCell(3).innerText = total_cost.toFixed(2)
            }

            // Funkcja do obliczania całkowitych godzin pracy wraz z informacjami o pracownikach
            function calculateTotalHoursWithEmployeeInfo(schedules, employees) {
                const employeeMap = {};

                // Inicjalizacja mapy pracowników z podstawowymi informacjami
                employees.forEach(emp => {
                    employeeMap[emp.id] = {
                        id_employee: emp.id,
                        display_name: emp.name,
                        production_area: emp.production_area,
                        money_per_hour: parseFloat(emp.money_per_hour),
                        total_hours: 0
                    };
                });

                // Funkcja pomocnicza do konwersji czasu na godziny w formacie dziesiętnym
                function timeToDecimal(timeStr) {
                    const [hours, minutes, seconds] = timeStr.split(':').map(Number);
                    return hours + minutes / 60 + seconds / 3600;
                }

                // Iteracja przez harmonogramy i sumowanie godzin
                schedules.forEach(entry => {
                    const { id_employee, start_hour, end_hour, work_date } = entry;

                    // Sprawdzenie, czy pracownik istnieje w mapie (dla bezpieczeństwa)
                    if (!employeeMap[id_employee]) {
                        console.warn(`Pracownik o ID ${id_employee} nie został znaleziony w danych pracowników.`);
                        return;
                    }

                    const startTime = timeToDecimal(start_hour);
                    const endTime = timeToDecimal(end_hour);
                    let hoursWorked = endTime - startTime;

                    // Obsługa przypadków, gdy end_time jest mniejsze niż start_time (np. praca nocna)
                    if (hoursWorked < 0) {
                        hoursWorked += 24;
                    }

                    // Dodanie przepracowanych godzin do sumy
                    employeeMap[id_employee].total_hours += hoursWorked;
                });

                // Zaokrąglenie godzin do dwóch miejsc po przecinku
                for (let empId in employeeMap) {
                    employeeMap[empId].total_hours = Math.round(employeeMap[empId].total_hours * 100) / 100;
                }

                return employeeMap;
            }


        </script>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
