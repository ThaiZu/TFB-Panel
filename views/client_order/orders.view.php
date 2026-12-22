<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['client_orders']?></h3>
</div>
<div class="page-content">
    <div class="section">


        <?php if($action=="unpicked"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['unpicked_orders']?></h4>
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
                                            <div class="col-4">
                                                <label class="form-label" for="client">
                                                    <?=$translations['client']?>
                                                </label>
                                                <select class="form-select" id="client" onchange="filterTable(this, 'order_tbody', 0)">
                                                    <option value="-1"><?=$translations['select']?></option>
                                                    <?php if(!empty($unique_clients)): ?>
                                                        <?php foreach ($unique_clients as $client): ?>
                                                            <option value="<?=$client?>"><?=$client?></option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mt-4">
                                            <table class="table table-hover">
                                                <thead>
                                                <th><?=$translations['client']?></th>
                                                <th><?=$translations['paid']?></th>
                                                <th><?=$translations['pick_up_datetime']?></th>
                                                <th><?=$translations['order_value']?></th>
                                                <th></th>
                                                <th></th>
                                                <th></th>
                                                </thead>
                                                <tbody id="order_tbody">
                                                <?php if(!empty($unpicked_orders)): ?>
                                                    <?php foreach ($unpicked_orders as $order): ?>
                                                        <?php $paid_status_icon = ($order->isPaid()) ? '<i class="icon dripicons-checkmark text-success"></i>' : '<i class="icon dripicons-minus text-danger"></i>'; ?>
                                                        <tr id="unpicked_<?=$order->getId();?>">
                                                            <td><?=$order->getClientName();?></td>
                                                            <td><?=$paid_status_icon?></td>
                                                            <td><?=$order->GetPickUpDatetime();?></td>
                                                            <td><?=$order->getTotalOrderValue();?>€</td>
                                                            <td>
                                                                <button class="btn btn-info" onclick="showOrderDetails(<?=$order->getId();?>)"><?=$translations['details']?></button>
                                                            </td>
                                                            <td>
                                                                <?php if($order->isPaid()): ?>
                                                                    <button class="btn btn-outline-success" onclick="markAsPickedUp(this, <?=$order->getId();?>)"><?=$translations['picked']?></button>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><button class="btn btn-outline-danger" onclick="runMarkAsRejectedModal(<?=$order->getId();?>)"><?=$translations['rejected']?></button></td>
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
            </div>

            <div class="modal fade text-left w-100" id="reject_order_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal modal-dialog-centered modal-dialog-scrollable modal" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="id_order">
                            <div class="row">
                                <div class="col-12">
                                    <label class="form-label" for="non_collection_id_reason">
                                        <?=$translations['reject_reason']?>
                                    </label>
                                    <select class="form-select" id="non_collection_id_reason">
                                        <option value="-1"><?=$translations['select']?></option>
                                        <?php if(!empty($rejection_reasons)): ?>
                                            <?php foreach ($rejection_reasons as $rejection_reason): ?>
                                                <option value="<?=$rejection_reason->getId();?>"><?=$rejection_reason->getContent();?></option>
                                            <?php endforeach;; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-12 mt-5">
                                    <label class="form-label" for="non_collection_comment">
                                        <?=$translations['comment']?>
                                    </label>
                                    <textarea class="form-control" id="non_collection_comment"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success" onclick="markAsRejected()"><?=$translations['save']?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?=$translations['close']?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="order_details_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal modal-dialog-centered modal-dialog-scrollable modal" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                           <div class="row">
                               <div class="col-12">
                                   <table class="table">
                                       <thead>
                                            <th><?=$translations['product']?></th>
                                            <th><?=$translations['quantity']?></th>
                                            <th><?=$translations['total_price']?></th>
                                       </thead>
                                       <tbody id="order_details_tbody">
                                       </tbody>
                                   </table>
                               </div>
                           </div>
                        </div>
                        <div class="modal-footer">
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
                const reject_order_modal = new bootstrap.Modal(document.getElementById("reject_order_modal"), {});
                const order_deteails_modal = new bootstrap.Modal(document.getElementById("order_details_modal"), {});

                function showOrderDetails(id_order){
                    getJSON('ClientOrder', 'getById/' + id_order, {} , 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res.products.length > 0){
                                const tbody = document.getElementById('order_details_tbody');
                                tbody.innerHTML = "";

                                for(let i=0; i<res.products.length; i++){
                                    const row = tbody.insertRow(tbody.length);
                                    row.insertCell(0).innerHTML = res.products[i].product_name;
                                    row.insertCell(1).innerHTML = res.products[i].quantity;
                                    row.insertCell(2).innerHTML = res.products[i].total_gross_value_after_discount;
                                }
                            }

                            order_deteails_modal.show();
                        })
                        .catch();
                }

                function markAsPickedUp(btn, id_order){
                var userConfirmed = window.confirm("<?=$translations['are_you_sure_ask']?>");
                if(!userConfirmed) return;

                const data = {
                    id : id_order,
                    id_order_status : 3
                }

                getJSON('ClientOrder', 'update', data, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res){
                            btn.parentNode.parentNode.remove();
                        }
                        showSnack(res);
                    })
                    .catch();

            }

            function runMarkAsRejectedModal(id_order){
                document.getElementById('id_order').value = id_order;
                reject_order_modal.show();
            }

            function markAsRejected()
            {
                const data = {
                    id : document.getElementById('id_order').value,
                    id_order_status : 4,
                    non_collection_id_reason : document.getElementById('non_collection_id_reason').value,
                    non_collection_comment : document.getElementById('non_collection_comment').value
                }

                getJSON('ClientOrder', 'update', data, 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        if(res){
                            document.getElementById('unpicked_' + data.id).remove();
                        }
                        reject_order_modal.hide();
                        document.getElementById('id_order').value = "";
                        document.getElementById('non_collection_id_reason').selectedIndex = 0;
                        document.getElementById('non_collection_comment').value = "";

                        showSnack(res);
                    })
                    .catch();
            }

        </script>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['orders']?></h4>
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
                                            <div class="col-3">
                                                <label class="form-label" for="pick_up_date">
                                                    <?=$translations['pick_up_datetime']?>
                                                </label>
                                                <input type="date" class="form-control" id="pick_up_date" onchange="loadOrdersAndCustomers(this.value)">
                                            </div>
                                            <div class="col-4">
                                                <label class="form-label" for="clientSelect">
                                                    <?=$translations['client']?>
                                                </label>
                                                <select class="form-select" id="clientSelect" onchange="filterTable(this, 'order_tbody', 0)">
                                                    <option value="-1"><?=$translations['select']?></option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mt-4">
                                            <table class="table table-hover">
                                                <thead>
                                                    <th style="width: 15%;"><?=$translations['client']?></th>
                                                    <th style="width: 5%;"><?=$translations['paid']?></th>
                                                    <th style="width: 15%;"><?=$translations['pick_up_datetime']?></th>
                                                    <th style="width: 15%;"><?=$translations['order_value']?></th>
                                                    <th style="width: 15%;"><?=$translations['accepting_employee']?></th>
                                                    <th style="width: 15%;"><?=$translations['issuing_employee']?></th>
                                                    <th style="width: 15%;"></th>
                                                    <th style="width: 10%;"></th>
                                                </thead>
                                                <tbody id="order_tbody">
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="order_details_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal modal-dialog-centered modal-dialog-scrollable modal" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <table class="table">
                                        <thead>
                                        <th><?=$translations['product']?></th>
                                        <th><?=$translations['quantity']?></th>
                                        <th><?=$translations['total_price']?></th>
                                        </thead>
                                        <tbody id="order_details_tbody">
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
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

                function loadOrdersAndCustomers(pick_up_date){
                    const uniqueClients = new Set();
                    const clientSelect = document.getElementById('clientSelect');

                    getJSON('ClientOrder', 'getByPickUpDate/' + pick_up_date, {} , 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            const tbody = document.getElementById('order_tbody');
                            tbody.innerHTML = "";
                            for (var i = clientSelect.options.length - 1; i > 0; i--) {
                                clientSelect.remove(i);
                            }

                            for(let i=0; i<res.length; i++){
                                uniqueClients.add(res[i].client_name);

                                const row = tbody.insertRow(tbody.length);
                                row.insertCell(0).innerHTML = res[i].client_name;

                                let paid_icon = `<i class="icon dripicons-checkmark text-success"></i>`
                                if(res[i].id_transaction == null){
                                    paid_icon = `<i class="icon dripicons-minus text-danger"></i>`
                                }
                                row.insertCell(1).innerHTML = paid_icon
                                row.insertCell(2).innerHTML = res[i].pick_up_datetime;

                                if(res[i].total_order_value != null) {
                                    row.insertCell(3).innerHTML = res[i].total_order_value.toFixed(2);

                                } else {
                                    row.insertCell(3).innerHTML = "";
                                }
                                row.insertCell(4).innerHTML = res[i].accepting_employee_display_name;
                                row.insertCell(5).innerHTML = res[i].issuing_employee_display_name;
                                row.insertCell(6).innerHTML = `<button class="btn btn-info" onclick="showOrderDetails(${res[i].id})"><?=$translations['details']?></button>`
                                row.insertCell(7).innerHTML = `<a href="<?=ROOT?>/ClientOrder/manage/edit/${res[i].id}" role="button" class="btn btn-warning" aria-label="<?= $translations['edit'] ?>"><i class="icon dripicons-document-edit"></i></a>`
                            }

                            const sortedClients = Array.from(uniqueClients).sort((a, b) => a.localeCompare(b));
                            sortedClients.forEach(function(client) {
                                const option = document.createElement("option");
                                option.value = client;
                                option.text = client;
                                clientSelect.appendChild(option); // Zakładam, że masz `clientSelect` jako element select
                            });
                        })
                        .catch();

                }

                const order_deteails_modal = new bootstrap.Modal(document.getElementById("order_details_modal"), {});

                function showOrderDetails(id_order){
                    getJSON('ClientOrder', 'getById/' + id_order, {} , 'GET', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            if(res.products.length > 0){
                                const tbody = document.getElementById('order_details_tbody');
                                tbody.innerHTML = "";

                                for(let i=0; i<res.products.length; i++){
                                    const row = tbody.insertRow(tbody.length);
                                    row.insertCell(0).innerHTML = res.products[i].product_name;
                                    row.insertCell(1).innerHTML = formatNumber(Number(res.products[i].quantity));
                                    row.insertCell(2).innerHTML = res.products[i].total_gross_value_after_discount;
                                }
                            }

                            order_deteails_modal.show();
                        })
                        .catch();
                }

                function formatNumber(num) {
                    return parseFloat(num.toFixed(3));
                }
            </script>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
