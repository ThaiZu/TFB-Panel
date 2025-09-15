<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['inventory']?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['sales_products'] ?></h4>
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
                                    <th style="width: 50%"><?=$translations['product']?></th>
                                    <th style="width: 40%"><?=$translations['in_stock']?></th>
                                    <th style="width: 5%"></th>
                                    </thead>
                                    <tbody>
                                    <?php if(!empty($products)): ?>
                                        <?php $last_id_category = ""; ?>
                                        <?php foreach ($products as $product): ?>
                                            <?php if($last_id_category != $product->getIdCategory()): ?>
                                                <tr class="border-bottom border-dark bg-light-info" onclick="showHideRow('cat<?=$product->getIdCategory()?>')">
                                                    <td colspan="2"><?=$product->getCategoryName()?></td>
                                                    <td><button class="btn float-end">+</button></td>
                                                </tr>
                                            <?php endif; ?>

                                            <tr class="cat<?=$product->getIdCategory()?> hideRow">
                                                <td><?=$product->getName()?></td>
                                                <td>
                                                    <input type="number" class="form-control" name="in_stock" onblur="update(<?=$product->getId()?>, this)" style="max-width: 150px" value="<?=$product->getInStock()?>">
                                                </td>
                                                <td></td>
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
        </div>
    </div>

    <script>
        function update(id_product, control){
            let quantity = control.value;

            if(quantity < 0){
                quantity = 0;
                control.value = quantity;
            }

            const data = {
                id_product: id_product,
                in_stock: control.value
            };

            api(`/ajax/products/${idProduct}/inventory`, {
                method: 'PATCH',
                data
            })
                .then(function (res) {
                    showSnack(res.success);
                })
                .catch(function () {
                });
        }
    </script>

<?php $this->view("page_components/footer"); ?>