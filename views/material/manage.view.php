<?php $this->view("page_components/header"); ?>


<div class="page-heading">
    <h3><?=$translations['materials']?></h3>
</div>
<div class="page-content">

    <div class="section">

        <?php if($action == "new"): ?>

        <?php else: ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['list_of_materials']?></h4>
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
                        <div class="row mt-4">
                            <div class="col-12">
                                <table class="table table-hover">
                                    <thead>
                                    <th style="width: 40%"><?=$translations['name']?></th>
                                    </thead>
                                    <tbody>

                                    <?php if(!empty($materials)): ?>
                                        <?php foreach ($materials as $material): ?>
                                            <tr>
                                                <td><?=$material->getName()?></td>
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

        <?php endif; ?>

    </div>

</div>
<?php $this->view("page_components/footer"); ?>