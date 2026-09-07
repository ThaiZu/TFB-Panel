<?php $this->view('page_components/header'); ?>

<div class="page-heading">
    <h3><?= $translations['subrecipes'] ?></h3>
</div>

<div class="page-content">
    <div class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['list_of_created_subrecipes'] ?></h4>
            </div>
            <div class="card-content">
                <div class="card-body px-3 py-4-5">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert"><?= implode('<br>', $errors) ?></div>
                    <?php endif; ?>

                    <table class="table table-hover" id="subrecipes-table">
                        <thead>
                        <tr>
                            <th><?= $translations['name'] ?></th>
                            <th class="text-end"><?= $translations['actions'] ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($subrecipes as $subrecipe): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $subrecipe->getName()) ?></td>
                                <td class="text-end">
                                    <a
                                        class="btn btn-secondary"
                                        href="<?= ROOT ?>/subrecipes/<?= $subrecipe->getId() ?>/technical-sheet"
                                    ><?= $translations['product_card'] ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>
<script src="<?= ROOT ?>/assets/vendors/simple-datatables/simple-datatables.js"></script>
<script>
    new simpleDatatables.DataTable(document.querySelector('#subrecipes-table'), {
        perPage: 25,
        perPageSelect: false,
        searchable: true,
        sortable: true,
        labels: {
            placeholder: '<?= $translations['search_for_name'] ?>',
            noRows: '<?= $translations['no_data_found'] ?>',
            info: '<?= $translations['showing'] ?> {start} - {end} <?= $translations['of'] ?> {rows} <?= $translations['entries'] ?>',
        },
    });
</script>

<?php $this->view('page_components/footer'); ?>
