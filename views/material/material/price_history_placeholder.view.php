<?php $this->view('page_components/header', ['pageTitle' => $translations['price_history']]); ?>
<div class="page-heading"><h3><?= $translations['price_history'] ?></h3></div>
<div class="page-content"><div class="card"><div class="card-body">
    <h5><?= !empty($material) ? htmlspecialchars($material->getName()) : $translations['materials'] ?></h5>
    <p class="text-muted mb-0"><?= $translations['price_history_unavailable'] ?></p>
</div></div></div>
<?php $this->view('page_components/footer'); ?>
