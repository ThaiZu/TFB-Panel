<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['product']?></h3>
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
                        <div class="col-12">
                            <table class="table table-hover">
                                <thead class="stickyHeader">
                                <th style="width: 20%"><?=$translations['product']?></th>
                                <th style="width: 10%"><?=$translations['raw_price']?></th>
                                <th style="width: 10%"><?=$translations['tax_value_perc_short']?></th>
                                <th style="width: 15%"><?=$translations['current_sale_price']?></th>
                                <th style="width: 20%"><?=$translations['max_sale_price']?></th>
                                <th style="width: 10%"><?=$translations['marge']?></th>
                                <th style="width: 15%"><?=$translations['in_stock']?></th>
                                </thead>
                                <tbody>
                                <?php if(!empty($products)): ?>
                                    <?php $last_id_category = ""; ?>
                                    <?php foreach ($products as $product): ?>
                                        <?php if($last_id_category != $product->getIdCategory()): ?>
                                            <tr class="border-bottom border-dark bg-light-info" onclick="showHideRow('cat<?=$product->getIdCategory()?>')">
                                                <td colspan="6"><?=$product->getCategoryName()?></td>
                                                <td><button class="btn float-end">+</button></td>
                                            </tr>
                                        <?php endif; ?>

                                        <tr class="cat<?=$product->getIdCategory()?> hideRow">
                                            <td><?=$product->getName()?></td>
                                            <td>0</td>
                                            <td><?=$product->getTaxValPerc()?></td>
                                            <td>
                                                <input type="number" class="form-control" name="portion_price" onblur="update(<?=$product->getId()?>, this)" style="max-width: 150px" value="<?=$product->getPortionPrice()?>">
                                            </td>
                                            <td>
                                                <?=$product->getMaxPortionPrice()?>
                                            </td>
                                            <td>0</td>
                                            <td>
                                                <input type="number" class="form-control" name="in_stock" onblur="updateStock(<?=$product->getId()?>, this)" style="max-width: 150px" value="<?=$product->getInStock()?>">
                                            </td>

                                        </tr>

                                        <?php $last_id_category = $product->getIdCategory(); ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <script type="text/javascript">

            function canUpdatePrice(max_price, new_price){
                console.log(`max price ${max_price}`);
                console.log(`new price ${new_price}`);

                return Number(max_price) > Number(new_price);
            }

            function update(id_product, control){
                const max_price = control.parentNode.parentNode.cells[4].innerText;

                if(!canUpdatePrice(max_price, control.value)){
                    control.value = max_price;
                }

                const data = {
                    id_product : id_product
                };
                data[control.name] = control.value;

                getJSON('Product', 'updateSalePrice', data , 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        showSnack(res.success);
                    })
                    .catch();
            }

            function updateStock(id_product, control){

                const data = {
                    id_product : id_product,
                    in_stock : control.value
                };

                getJSON('Product', 'updateSalesData', data , 'PATCH', {
                    'Content-Type': 'application/json'
                })
                    .then(function(res){
                        showSnack(res.success);
                    })
                    .catch();
            }

            function enableEdit(btn){
                const row = btn.parentNode.parentNode;

                row.cells[2].innerHTML = `<input type="number" class="form-control" value="${row.cells[2].innerText}">`;
                row.cells[4].innerHTML = `<input type="number" class="form-control" value="${row.cells[4].innerText}">`;
                row.cells[6].getElementsByTagName("input")[0].disabled = false;
                const buttons = row.cells[7].getElementsByTagName("button");

                buttons[0].style.display = "none";
                buttons[1].style.display = "block";
            }
            function disableEdit(btn){
                const row = btn.parentNode.parentNode;
                const inputs = row.getElementsByTagName("input");
                row.cells[2].innerHTML = row.cells[2].firstChild.value;
                row.cells[4].innerHTML = row.cells[4].firstChild.value;
                row.cells[6].getElementsByTagName("input")[0].disabled = true;
                const buttons = row.cells[7].getElementsByTagName("button");
                buttons[0].style.display = "block";
                buttons[1].style.display = "none";
            }

            function saveChanges(id_shop, id_product, btn){
                const row = btn.parentNode.parentNode;
                const inputs = row.getElementsByTagName("input");

                fillInputs(inputs);

                const data = {
                    id_shop : id_shop,
                    id_product : id_product,
                    max_portion_price : inputs[0].value,
                    portion_price : inputs[1].value,
                    possible_to_sale : (!inputs[2].checked) ? 0 : 1
                }


                const promise = getJSON("product_price", "update", "data="+JSON.stringify(data));
                promise.then(function (res){
                    showSnack(res.success);

                    if(res.success){
                        disableEdit(btn)
                        calcMarge(row);
                    }
                })
            }

            function calcMarge(row){
                const cells = row.cells;
                const max_portion_price_val = cells[2].innerText;
                const portion_price_val = cells[4].innerText;
                const production_price_val = cells[1].innerText;

                if(max_portion_price_val == 0){
                    cells[3].innerText = `0%`;
                } else {
                    const marge = ((max_portion_price_val - production_price_val)/max_portion_price_val * 100).toFixed(0);
                    cells[3].innerText = `${marge}%`;
                }

                if(portion_price_val == 0){
                    cells[5].innerText = `0%`;
                } else {
                    const marge = ((portion_price_val - production_price_val)/portion_price_val * 100).toFixed(0);
                    cells[5].innerText = `${marge}%`;
                }
            }
        </script>

        </div>
    </div>

<?php $this->view("page_components/footer"); ?>