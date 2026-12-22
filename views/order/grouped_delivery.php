<?php
$delivery = $grouped['delivery'];
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$label = static fn($id) => $id === 'loose' ? $translations['unassigned_pallet'] : $translations['pallet'].' '.$id;
$linesByPallet = [];
foreach ($grouped['lines'] as $line) {
    $linesByPallet[$line['pallet_id']][] = $line;
}
$priceShown = isset($grouped['lines'][0]['pack_price_net']);
$decimalSeparator = str_starts_with($lang_code ?? 'pl', 'en') ? '.' : ',';
$formatPrice = static function ($value) use ($decimalSeparator) {
    $parts = explode('.', (string)$value, 2);
    return $parts[0].$decimalSeparator.str_pad(rtrim($parts[1] ?? '', '0'), 2, '0').' '.APP_CURRENCY_SYMBOL;
};
$messages = array_intersect_key($translations, array_flip([
    'receipt_missing', 'receipt_missing_confirm', 'receipt_found', 'receipt_found_confirm',
    'receipt_receive', 'receipt_receive_one', 'receipt_claims', 'receipt_damaged', 'receipt_updated',
    'receipt_unmapped', 'receipt_unlisted', 'receipt_declared', 'receipt_actual', 'delivery_saved',
    'something_went_wrong', 'costs_recalculated_error', 'cancel', 'manual_open_delivery_confirm_save'
]));
?>
<form id="grouped-receipt" data-order="<?= (int)$order->getId() ?>" data-revision="<?= (int)$grouped['shipment_revision'] ?>"
      data-messages="<?= $escape(json_encode($messages, JSON_THROW_ON_ERROR)) ?>">
    <div class="card fb-card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2><?= $escape($delivery['label']) ?></h2>
                <span class="fb-badge"><?= $escape($translations['receipt_'.$delivery['status']]) ?>
                    · <?= (int)$delivery['received'] ?>/<?= (int)$delivery['total'] ?></span>
            </div>
            <p><?= $escape($order->getSupplierName()) ?> · <?= $escape(implode(', ', $delivery['order_keys'])) ?></p>
            <label for="receipt-scope"><?= $escape($translations['pallet']) ?></label>
            <select class="form-select" id="receipt-scope">
                <?php if ($grouped['can_receive'] && count($delivery['pallets']) > 1): ?>
                    <option value="all"><?= $escape($translations['receipt_remaining']) ?></option>
                <?php endif; ?>
                <?php foreach ($delivery['pallets'] as $pallet): ?>
                    <option value="<?= $escape($pallet['pallet_id']) ?>">
                        <?= $escape($label($pallet['pallet_id']).' · '.$translations['receipt_'.$pallet['status']]) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <?php foreach ($delivery['pallets'] as $pallet):
        $id = $pallet['pallet_id'];
        $pending = $pallet['status'] === 'PENDING' && $grouped['can_receive'];
        $editable = $pending || $pallet['can_recover'];
        $received = $pallet['status'] === 'RECEIVED';
    ?>
        <section class="card fb-card" data-pallet="<?= $escape($id) ?>" data-label="<?= $escape($label($id)) ?>"
                 data-action="<?= $pending ? 'receive' : ($pallet['can_recover'] ? 'found' : '') ?>">
            <div class="card-header">
                <h4><?= $escape($label($id).' · '.$translations['receipt_'.$pallet['status']]) ?></h4>
                <?php if ($pallet['received_at']): ?>
                    <div><?= $escape($pallet['employee'].' · '.$pallet['received_at']) ?></div>
                    <?php if (trim((string)$pallet['note']) !== ''): ?><p><?= $escape($pallet['note']) ?></p><?php endif; ?>
                <?php endif; ?>
                <?php if ($pallet['can_recover']): ?>
                    <div class="alert alert-warning"><?= $escape($translations['receipt_found_confirm']) ?></div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive" tabindex="0">
                    <table class="table align-middle">
                        <thead><tr>
                            <th><?= $escape($translations['product']) ?></th>
                            <?php if ($priceShown): ?><th><?= $escape($translations['pack_price_net']) ?></th><?php endif; ?>
                            <th><?= $escape($translations['receipt_declared']) ?></th>
                            <th><?= $escape($translations['receipt_actual']) ?></th>
                            <th><?= $escape($translations['receipt_damaged']) ?></th>
                            <th><?= $escape($translations['difference']) ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($linesByPallet[$id] as $line):
                            $name = $line['name'].' ('.$line['sku'].')'; ?>
                            <tr data-key="<?= $escape($line['key']) ?>" data-name="<?= $escape($name) ?>"
                                data-declared="<?= (int)$line['declared'] ?>">
                                <td><?= $escape($line['name']) ?>
                                    <div class="text-muted"><?= $escape($line['sku'].' · '.$line['pack_size'].' '.$line['unit']) ?></div>
                                    <?php if (!$line['mapped']): ?><small class="text-warning"><?= $escape($translations['receipt_excluded']) ?></small><?php endif; ?>
                                    <?php if ($line['complaint_key']): ?><div><?= $escape($line['complaint_key']) ?></div><?php endif; ?>
                                </td>
                                <?php if ($priceShown): ?><td><?= $escape($formatPrice($line['pack_price_net'])) ?></td><?php endif; ?>
                                <td><?= (int)$line['declared'] ?></td>
                                <?php if ($editable): ?>
                                    <td><div class="d-flex align-items-center gap-1">
                                        <button class="btn btn-outline-secondary btn-sm" type="button" data-step="-1" aria-label="− <?= $escape($name) ?>">−</button>
                                        <input data-qty class="form-control text-center" type="number" step="1" min="0" max="99999999" required
                                               value="<?= (int)$line['quantity'] ?>" aria-label="<?= $escape($translations['receipt_actual'].' · '.$name) ?>">
                                        <button class="btn btn-outline-secondary btn-sm" type="button" data-step="1" aria-label="+ <?= $escape($name) ?>">+</button>
                                    </div></td>
                                    <td><input data-damage class="form-control text-center" type="number" step="1" min="0" required
                                               value="<?= (int)$line['damaged'] ?>" aria-label="<?= $escape($translations['receipt_damaged'].' · '.$name) ?>"></td>
                                    <td><output data-diff></output></td>
                                <?php else: ?>
                                    <td><?= $received ? (int)$line['quantity'] : '—' ?></td>
                                    <td><?= $received ? (int)$line['damaged'] : '—' ?></td>
                                    <td><?= $received ? (int)$line['quantity'] - (int)$line['declared'] : '—' ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php foreach ($pallet['extras'] as $extra): ?>
                    <p class="mt-2"><?= $escape($translations['receipt_unlisted'].' · '.$extra['name'].' × '.$extra['quantity']) ?></p>
                <?php endforeach; ?>
                <?php if ($editable): ?>
                    <div data-extras></div>
                    <button class="btn btn-outline-primary btn-sm mt-3" type="button" data-add>+ <?= $escape($translations['receipt_extra']) ?></button>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <div class="card fb-card" id="receipt-actions" hidden>
        <div class="card-body">
            <label for="receipt-note"><?= $escape($translations['manual_open_delivery_notes']) ?></label>
            <textarea class="form-control" id="receipt-note" maxlength="1000"></textarea>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button class="btn btn-primary" type="submit" data-review></button>
                <button class="btn btn-outline-danger" type="button" data-missing><?= $escape($translations['receipt_missing']) ?></button>
            </div>
        </div>
    </div>
    <template id="receipt-extra">
        <div class="d-flex flex-wrap align-items-end gap-2 mt-3" data-extra>
            <label><?= $escape($translations['receipt_unlisted']) ?>
                <input class="form-control" data-name required maxlength="200" pattern=".*\S.*">
            </label>
            <label><?= $escape($translations['qty_packs']) ?>
                <input class="form-control" data-qty type="number" min="1" max="99999999" required value="1">
            </label>
            <button type="button" class="btn btn-outline-danger" data-remove><?= $escape($translations['receipt_remove']) ?></button>
            <small class="text-muted"><?= $escape($translations['receipt_excluded']) ?></small>
        </div>
    </template>
    <dialog aria-labelledby="receipt-title">
        <h2 id="receipt-title"></h2>
        <div data-summary></div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button class="btn btn-secondary" type="button" data-cancel><?= $escape($translations['cancel']) ?></button>
            <button class="btn btn-primary" type="button" data-confirm><?= $escape($translations['manual_open_delivery_confirm_save']) ?></button>
        </div>
    </dialog>
</form>
<script src="<?= ROOT ?>/assets/js/grouped-receipt.js?v=<?= substr(hash_file('sha256', __DIR__.'/../../public/assets/js/grouped-receipt.js'), 0, 12) ?>"></script>
