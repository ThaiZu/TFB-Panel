<div class="page-heading"><h3><?= $translations['manual_open_delivery_heading'] ?></h3></div>
<div class="page-content"><div class="section">
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?= implode('<br>', $errors) ?></div><?php endif; ?>
    <div class="card fb-card mb-3"><div class="card-body">
        <p class="mb-0"><?= $translations['manual_open_delivery_description'] ?><br><span class="small"><?= $translations['op_panel_hint'] ?></span></p>
    </div></div>
    <div class="card fb-card"><div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6"><div class="form-check form-switch"><input id="globalSupplierEnabled" class="form-check-input" type="checkbox"><label class="form-check-label" for="globalSupplierEnabled"><?= $translations['manual_open_delivery_global_supplier'] ?></label></div>
                <div id="globalSupplierField" class="supplier-select-actions mt-2 d-none"><select id="globalSupplier" class="form-select"><option value=""><?= $translations['manual_open_delivery_choose_supplier'] ?></option><?php foreach ($suppliers as $supplier): ?><option value="<?= $supplier->getId() ?>"><?= htmlspecialchars($supplier->getName()) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary" type="button" data-add-supplier="global" title="<?= $translations['add'] ?>" aria-label="<?= $translations['add'] ?>"><i class="bi bi-plus"></i></button></div></div>
            <div class="col-md-6"><div class="form-check form-switch"><input id="globalDateEnabled" class="form-check-input" type="checkbox"><label class="form-check-label" for="globalDateEnabled"><?= $translations['manual_open_delivery_global_date'] ?></label></div>
                <input id="globalDate" class="form-control mt-2 d-none" type="date" value="<?= date('Y-m-d') ?>"></div>
        </div>
<div class="manual-delivery-table-wrapper mt-4"><table class="table align-middle manual-delivery-table"><colgroup><col class="manual-col-material"><col class="manual-col-supplier"><col class="manual-col-package"><col class="manual-col-price"><col class="manual-col-date"><col class="manual-col-actions"></colgroup><thead><tr><th><?= $translations['manual_open_delivery_material'] ?></th><th><?= $translations['manual_open_delivery_supplier'] ?></th><th><?= $translations['manual_open_delivery_packages_size'] ?></th><th><?= $translations['manual_open_delivery_price_per_package_unit_price'] ?></th><th><?= $translations['manual_open_delivery_date_comment'] ?></th><th></th></tr></thead>
            <tbody id="items"><tr><td colspan="6" class="text-center text-muted"><?= $translations['manual_open_delivery_no_items'] ?></td></tr></tbody>
            <tfoot id="itemForm" class="table-light"><tr>
                <td><label class="visually-hidden" for="material"><?= $translations['manual_open_delivery_choose_material'] ?></label><select id="material" class="form-select choices" aria-label="<?= $translations['manual_open_delivery_choose_material'] ?>"><option value=""><?= $translations['manual_open_delivery_choose_material'] ?></option><?php foreach ($materials as $material): ?><option value="<?= $material->getId() ?>" data-unit-id="<?= $material->getIdUnit() ?>" data-central-price="<?= htmlspecialchars((string)($material->getSuggestedBaseUnitPriceNet() ?? ''), ENT_QUOTES) ?>"><?= htmlspecialchars($material->getName()) ?></option><?php endforeach; ?></select></td>
                <td id="supplierField"><label class="visually-hidden" for="supplier"><?= $translations['manual_open_delivery_supplier'] ?></label><div id="supplierSelectActions" class="supplier-select-actions"><select id="supplier" class="form-select" aria-label="<?= $translations['manual_open_delivery_supplier'] ?>"><option value=""><?= $translations['manual_open_delivery_choose_supplier'] ?></option><?php foreach ($suppliers as $supplier): ?><option value="<?= $supplier->getId() ?>"><?= htmlspecialchars($supplier->getName()) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary" type="button" data-add-supplier="row" title="<?= $translations['manual_open_delivery_add_supplier'] ?>" aria-label="<?= $translations['manual_open_delivery_add_supplier'] ?>"><i class="bi bi-plus"></i></button></div><span id="globalSupplierDisplay" class="form-control-plaintext d-none text-truncate" title=""></span></td>
                <td><label class="visually-hidden" for="packageCount"><?= $translations['manual_open_delivery_quantity'] ?></label><input id="packageCount" class="form-control mb-1" type="number" min="1" step="1" placeholder="<?= $translations['manual_open_delivery_quantity'] ?>" aria-label="<?= $translations['manual_open_delivery_quantity'] ?>"><label class="visually-hidden" for="packageSize"><?= $translations['manual_open_delivery_size'] ?></label><div class="input-group package-size-fields"><input id="packageSize" class="form-control" type="number" min="0.000001" step="0.001" placeholder="<?= $translations['manual_open_delivery_size'] ?>" aria-label="<?= $translations['manual_open_delivery_size'] ?>"><select id="unit" class="form-select" aria-label="<?= $translations['manual_open_delivery_unit'] ?>"><option value=""><?= $translations['manual_open_delivery_unit'] ?></option><?php foreach ($units as $unit): ?><option value="<?= $unit->getId() ?>" data-name="<?= htmlspecialchars($unit->getName()) ?>"><?= htmlspecialchars(\App\User\Core\UnitLabel::of($unit->getName(), $unitLabels ?? [])) ?></option><?php endforeach; ?></select></div></td>
                <td><label class="visually-hidden" for="sourcePrice"><?= $translations['manual_open_delivery_package_price_net'] ?></label><input id="sourcePrice" class="form-control mb-1" type="number" min="0" step="0.0001" placeholder="<?= $translations['manual_open_delivery_package_price_net'] ?>" aria-label="<?= $translations['manual_open_delivery_package_price_net'] ?>"><label class="visually-hidden" for="unitPrice"><?= $translations['manual_open_delivery_unit_price_auto'] ?></label><input id="unitPrice" class="form-control" placeholder="<?= $translations['manual_open_delivery_unit_price_auto'] ?>" disabled></td>
                <td><label class="visually-hidden" for="deliveryDate"><?= $translations['delivery_date'] ?></label><input id="deliveryDate" class="form-control mb-1" type="date" value="<?= date('Y-m-d') ?>"><label class="visually-hidden" for="comment"><?= $translations['manual_open_delivery_comment'] ?></label><input id="comment" class="form-control" maxlength="500" placeholder="<?= $translations['manual_open_delivery_comment'] ?>"></td>
                <td><button id="addItem" class="btn btn-primary w-100" type="button"><?= $translations['add'] ?></button><button id="cancelEdit" class="btn btn-sm btn-link w-100 d-none mt-1" type="button"><?= $translations['manual_open_delivery_cancel_edit'] ?></button></td>
            </tr></tfoot>
        </table></div>
        <button id="save" type="button" class="btn btn-success float-end" disabled><?= $translations['manual_open_delivery_save_all'] ?></button>
    </div></div>
</div></div>
<div class="modal fade" id="manualDeliveryConfirmModal" tabindex="-1" aria-labelledby="manualDeliveryConfirmModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="manualDeliveryConfirmModalTitle"><?= $translations['manual_open_delivery_confirm_title'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $translations['close'] ?>"></button></div>
    <div class="modal-body"><p class="mb-3"><?= $translations['manual_open_delivery_confirm_description'] ?></p><div id="manualDeliveryConfirmSummary"></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $translations['manual_open_delivery_back_to_editing'] ?></button><button id="confirmManualDeliverySave" type="button" class="btn btn-success"><span id="manualDeliverySaveSpinner" class="spinner-border spinner-border-sm d-none me-1" role="status" aria-hidden="true"></span><span id="manualDeliverySaveLabel"><?= $translations['manual_open_delivery_confirm_save'] ?></span></button></div>
</div></div></div>
<style>
    .manual-delivery-table-wrapper {
        position: relative;
        overflow: visible;
    }

    .supplier-select-actions { display: flex; align-items: center; flex-wrap: nowrap; gap: .25rem; min-width: 0; }
    .supplier-select-actions .choices { flex: 1 1 auto; min-width: 0; margin-bottom: 0; }
    .supplier-select-actions .choices__inner { min-height: 31px; padding: 4px 8px; }
    .supplier-select-actions .choices__list--dropdown { min-width: 340px; width: max-content; }
    .manual-delivery-table .choices { position: relative; }
    .manual-delivery-table .choices.is-open { z-index: 30; }
    .manual-delivery-table .choices__list--dropdown { top: 100%; bottom: auto; z-index: 31; }
    .supplier-select-actions .btn { flex: 0 0 auto; width: 31px; height: 31px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
    #globalSupplierDisplay { min-height: 31px; line-height: 31px; }
    .manual-delivery-table { min-width: 1080px; table-layout: fixed; }
    .manual-col-material { width: 20%; }
    .manual-col-supplier { width: 28%; }
    .manual-col-package { width: 12%; }
    .manual-col-price { width: 15%; }
    .manual-col-date { width: 18%; }
    .manual-col-actions { width: 7%; }
    .package-size-fields #unit { flex: 0 0 68px; max-width: 68px; }
</style>
<div class="modal fade" id="supplierModal" tabindex="-1" aria-labelledby="supplierModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="supplierModalTitle"><?= $translations['manual_open_delivery_add_any_supplier'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $translations['close'] ?>"></button></div>
    <div class="modal-body"><div class="input-group mb-3"><input id="supplierVatLookup" class="form-control" placeholder="<?= $translations['manual_open_delivery_vat_placeholder'] ?>" aria-label="<?= $translations['manual_open_delivery_vat_placeholder'] ?>" maxlength="14"><button id="lookupSupplierVies" class="btn btn-primary" type="button"><?= $translations['manual_open_delivery_lookup_vies'] ?></button></div>
        <div id="supplierViesStatus" class="small text-muted mb-3"></div>
        <div id="supplierDetails" class="row g-3 d-none">
            <div class="col-md-8"><label class="form-label" for="supplierName"><?= $translations['name'] ?></label><input id="supplierName" class="form-control"></div><div class="col-md-4"><label class="form-label" for="supplierTaxNumber">VAT</label><input id="supplierTaxNumber" class="form-control"></div>
            <div class="col-md-8"><label class="form-label" for="supplierStreet"><?= $translations['manual_open_delivery_street'] ?></label><input id="supplierStreet" class="form-control"></div><div class="col-md-4"><label class="form-label" for="supplierStreetNumber"><?= $translations['manual_open_delivery_number'] ?></label><input id="supplierStreetNumber" class="form-control"></div>
            <div class="col-md-4"><label class="form-label" for="supplierZip"><?= $translations['manual_open_delivery_postal_code'] ?></label><input id="supplierZip" class="form-control"></div><div class="col-md-5"><label class="form-label" for="supplierCity"><?= $translations['manual_open_delivery_city'] ?></label><input id="supplierCity" class="form-control"></div><div class="col-md-3"><label class="form-label" for="supplierCountryCode"><?= $translations['manual_open_delivery_country'] ?></label><input id="supplierCountryCode" class="form-control" maxlength="2"></div>
            <div class="col-md-6"><label class="form-label" for="supplierPhone"><?= $translations['phone'] ?></label><input id="supplierPhone" class="form-control"></div><div class="col-md-6"><label class="form-label" for="supplierEmail"><?= $translations['email'] ?></label><input id="supplierEmail" class="form-control" type="email"></div>
            <div class="col-md-6"><label class="form-label" for="supplierIban">IBAN</label><input id="supplierIban" class="form-control"></div><div class="col-md-6"><label class="form-label" for="supplierWebsite"><?= $translations['manual_open_delivery_website'] ?></label><input id="supplierWebsite" class="form-control"></div>
            <div class="col-md-6"><label class="form-label" for="supplierLaborTime"><?= $translations['manual_open_delivery_default_labor_time'] ?></label><input id="supplierLaborTime" class="form-control" type="number" min="0" step="0.01"></div><div class="col-md-6"><label class="form-label" for="supplierLaborRate"><?= $translations['manual_open_delivery_default_labor_rate'] ?></label><input id="supplierLaborRate" class="form-control" type="number" min="0" step="0.01"></div>
            <div class="col-12"><label class="form-label" for="supplierNotes"><?= $translations['manual_open_delivery_notes'] ?></label><textarea id="supplierNotes" class="form-control"></textarea></div>
        </div>
    </div><div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal"><?= $translations['cancel'] ?></button><button id="saveSupplier" class="btn btn-success" type="button" disabled><?= $translations['manual_open_delivery_save_supplier'] ?></button></div>
</div></div></div>


<script>
(() => {
 const manualDeliveryTranslations = <?= json_encode([
   'saving' => $translations['manual_open_delivery_saving'],
   'confirmSave' => $translations['manual_open_delivery_confirm_save'],
   'summary' => $translations['manual_open_delivery_summary'],
   'edit' => $translations['manual_open_delivery_edit'],
   'remove' => $translations['manual_open_delivery_remove'],
   'saveChanges' => $translations['manual_open_delivery_save_changes'],
   'fieldsRequired' => $translations['manual_open_delivery_fields_required'],
   'duplicate' => $translations['manual_open_delivery_duplicate'],
   'vatRequired' => $translations['manual_open_delivery_vat_required'],
   'viesLoading' => $translations['manual_open_delivery_vies_loading'],
   'viesNotFound' => $translations['manual_open_delivery_vies_not_found'],
   'viesEmpty' => $translations['manual_open_delivery_vies_empty'],
   'viesDone' => $translations['manual_open_delivery_vies_done'],
   'viesDown' => $translations['manual_open_delivery_vies_down'],
   'supplierRequired' => $translations['manual_open_delivery_supplier_required'],
   'supplierFailed' => $translations['manual_open_delivery_supplier_failed'],
   'supplierAdded' => $translations['manual_open_delivery_supplier_added'],
   'failed' => $translations['manual_open_delivery_failed'],
   'unitMismatch' => $translations['manual_open_delivery_unit_mismatch'],
   'saved' => $translations['manual_open_delivery_saved'],
   'add' => $translations['add'],
   'empty' => $translations['manual_open_delivery_no_items'],
   'chooseSupplier' => $translations['manual_open_delivery_supplier_required_hint'],
   'material' => $translations['manual_open_delivery_material'],
   'supplier' => $translations['manual_open_delivery_supplier'],
   'quantity' => $translations['manual_open_delivery_quantity'],
   'price' => $translations['manual_open_delivery_package_price_net'],
   'date' => $translations['delivery_date'],
 ], JSON_HEX_TAG) ?>;
 const els = Object.fromEntries(['material','supplier','packageCount','packageSize','unit','sourcePrice','unitPrice','deliveryDate','comment','globalSupplier','globalDate','globalSupplierEnabled','globalDateEnabled','supplierField','items','save'].map(id => [id, document.getElementById(id)]));
 const today = '<?= date('Y-m-d') ?>'; let rows = [], editingIndex = null, lastGlobalDate = today;
 const text = id => document.querySelector(`#${id} option:checked`)?.textContent || '';
 const uuid = () => crypto?.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g,c => {const r=Math.random()*16|0; return (c==='x'?r:(r&3|8)).toString(16)});
 let batchUuid = uuid();
 const supplierChoices = {};
 const initSupplierChoices = () => ['supplier', 'globalSupplier'].forEach(id => {
   if (supplierChoices[id]) supplierChoices[id].destroy();
   supplierChoices[id] = new Choices(els[id], {searchEnabled:true, shouldSort:false, allowHTML:false, itemSelectText:'', position:'bottom'});
 });
 initSupplierChoices();
 const materialChoices = new Choices(els.material, {searchEnabled:true, shouldSort:false, allowHTML:false, itemSelectText:'', position:'bottom'});
 const supplierModal = new bootstrap.Modal(document.getElementById('supplierModal'));
 const confirmModal = new bootstrap.Modal(document.getElementById('manualDeliveryConfirmModal'));
 const confirmSummary = document.getElementById('manualDeliveryConfirmSummary');
 const confirmSaveButton = document.getElementById('confirmManualDeliverySave');
 const confirmSaveSpinner = document.getElementById('manualDeliverySaveSpinner');
 const confirmSaveLabel = document.getElementById('manualDeliverySaveLabel');
 let saveInProgress = false;
 let supplierTarget = 'row';
 const supplierFields = {name:'supplierName',tax_number:'supplierTaxNumber',street:'supplierStreet',street_number:'supplierStreetNumber',zip:'supplierZip',city:'supplierCity',country_code:'supplierCountryCode',phone:'supplierPhone',email:'supplierEmail',iban:'supplierIban',website_url:'supplierWebsite',notes:'supplierNotes',labor_time_default:'supplierLaborTime',labor_rate_default:'supplierLaborRate'};
 const setSupplierDetails = data => Object.entries(supplierFields).forEach(([key,id]) => document.getElementById(id).value = data[key] ?? '');
 const getSupplierDetails = () => Object.fromEntries(Object.entries(supplierFields).map(([key,id]) => [key, document.getElementById(id).value.trim()]));
 const refreshSupplierChoices = (id, name, target) => {
   ['supplier','globalSupplier'].forEach(selectId => {
     const select = els[selectId];
     if (!Array.from(select.options).some(option => option.value === String(id))) {
       supplierChoices[selectId].setChoices([{value:String(id), label:name}], 'value', 'label', false);
     }
   });
   const selected = target === 'global' ? 'globalSupplier' : 'supplier';
   supplierChoices[selected].setChoiceByValue(String(id));
   if (target === 'global' && els.globalSupplierEnabled.checked) {
     rows.forEach(row => { row.id_supplier = +id; row.supplier_name = name; }); updateGlobalSupplierDisplay(); render();
   }
 };
 const selectedSupplier = () => els.globalSupplierEnabled.checked ? els.globalSupplier.value : els.supplier.value;
 function price(){
   const material=els.material.selectedOptions[0],raw=material?.dataset.centralPrice;
   const managed=raw!==undefined&&raw!=='';
   const unit=String(els.unit.selectedOptions[0]?.dataset.name||'').trim().toLowerCase();
   const factor=['kg','kilogram','kilograms','kilogramy','l','lt','liter','litre','litr','litry'].includes(unit)?1000:1;
   const size=Number(els.packageSize.value)*factor;
   els.sourcePrice.readOnly=managed;els.sourcePrice.required=!managed;
   if(managed)els.sourcePrice.value=size>0?(Number(raw)*size).toFixed(8):'';
   const value=els.sourcePrice.value;
   els.unitPrice.value=size>0&&value!==''&&Number.isFinite(Number(value))?(Number(value)/size).toFixed(8):'';
 }

 const unitCategory = name => {
   const normalized = String(name || '').trim().toLowerCase();
   if (['kg','kilogram','kilograms','kilogramy','g','gram','grams','gramy'].includes(normalized)) return 'mass';
   if (['l','lt','liter','litre','litr','litry','ml','milliliter','millilitre','mililitr','mililitry'].includes(normalized)) return 'volume';
   if (['szt.','szt','pcs','pc','piece','pieces','sztuka','sztuki','sztuk'].includes(normalized)) return 'piece';
   return null;
 };
 const updateAvailableUnits = () => {
   const materialOption = els.material.options[els.material.selectedIndex];
   const materialUnit = Array.from(els.unit.options).find(option => option.value === materialOption?.dataset.unitId);
   const category = unitCategory(materialUnit?.dataset.name);
   Array.from(els.unit.options).forEach(option => {
     if (option.value) option.disabled = Boolean(category) && unitCategory(option.dataset.name) !== category;
   });
   if (els.unit.selectedOptions[0]?.disabled) els.unit.value = '';
 };
 const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[character]));
 const renderConfirmationSummary = () => {
   const orders = new Set(rows.map(row => `${row.id_supplier}|${row.delivery_date}`));
   confirmSummary.innerHTML = `<p class="text-muted small">${manualDeliveryTranslations.summary.replace('{rows}', rows.length).replace('{orders}', orders.size)}</p><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>${manualDeliveryTranslations.material}</th><th>${manualDeliveryTranslations.supplier}</th><th>${manualDeliveryTranslations.quantity}</th><th>${manualDeliveryTranslations.price}</th><th>${manualDeliveryTranslations.date}</th></tr></thead><tbody>${rows.map(row => `<tr><td>${escapeHtml(row.material_name)}</td><td>${escapeHtml(row.supplier_name)}</td><td>${escapeHtml(row.package_count)} × ${escapeHtml(row.package_size)} ${escapeHtml(panelUnit(row.unit_name))}</td><td>${Number(row.source_price).toFixed(2)}</td><td>${escapeHtml(row.delivery_date)}</td></tr>`).join('')}</tbody></table></div>`;
 };
 function render(){ els.items.innerHTML = rows.length ? rows.map((r,i)=>`<tr><td>${r.material_name}</td><td>${r.supplier_name}</td><td>${r.package_count}<br><span class="text-muted">${r.package_size} ${escapeHtml(panelUnit(r.unit_name))}</span></td><td>${Number(r.source_price).toFixed(2)}<br><span class="text-muted">${(r.source_price/r.package_size).toFixed(6)}</span></td><td>${r.delivery_date}</td><td><button class="btn btn-sm btn-outline-primary" data-edit="${i}">${manualDeliveryTranslations.edit}</button> <button class="btn btn-sm btn-outline-danger" data-remove="${i}">${manualDeliveryTranslations.remove}</button></td></tr>`).join('') : `<tr><td colspan="6" class="text-center text-muted">${manualDeliveryTranslations.empty}</td></tr>`;
   els.save.disabled=!rows.length; document.querySelectorAll('[data-remove]').forEach(b=>b.onclick=()=>{const index=+b.dataset.remove; rows.splice(index,1); if(editingIndex===index)reset(); else if(editingIndex!==null&&editingIndex>index)editingIndex--; render()}); document.querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>load(+b.dataset.edit)); }
 function load(i){ const r=rows[i]; editingIndex=i; document.getElementById('addItem').textContent=manualDeliveryTranslations.saveChanges; document.getElementById('cancelEdit').classList.remove('d-none'); els.material.value=r.id_material; materialChoices.setChoiceByValue(String(r.id_material)); updateAvailableUnits(); if(!els.globalSupplierEnabled.checked){els.supplier.value=r.id_supplier; supplierChoices.supplier.setChoiceByValue(String(r.id_supplier));} els.packageCount.value=r.package_count; els.packageSize.value=r.package_size; els.unit.value=r.id_unit; els.sourcePrice.value=r.source_price; els.deliveryDate.value=r.delivery_date; els.comment.value=r.comment ?? ''; price(); document.getElementById('itemForm').scrollIntoView({block:'center',behavior:'smooth'}); }
 function reset(){ editingIndex=null; document.getElementById('addItem').textContent=manualDeliveryTranslations.add; document.getElementById('cancelEdit').classList.add('d-none'); els.material.value=''; materialChoices.removeActiveItems(); if(!els.globalSupplierEnabled.checked){els.supplier.value=''; supplierChoices.supplier.removeActiveItems();} els.packageCount.value='';els.packageSize.value='';els.unit.value='';els.sourcePrice.value='';els.unitPrice.value='';els.comment.value='';els.deliveryDate.value=els.globalDateEnabled.checked?els.globalDate.value:today; }
 document.getElementById('addItem').onclick=()=>{ const count=els.packageCount.value, size=els.packageSize.value, supplier=selectedSupplier(); if(!els.material.value||!supplier||!Number.isInteger(Number(count))||Number(count)<1||!(Number(size)>0)||!els.unit.value||els.sourcePrice.value===''||!(Number(els.sourcePrice.value)>=0)||!els.deliveryDate.value){showSnack(false,manualDeliveryTranslations.fieldsRequired);return;}
   const r={id_material:+els.material.value,material_name:text('material'),id_supplier:+supplier,supplier_name:els.globalSupplierEnabled.checked?text('globalSupplier'):text('supplier'),package_count:+count,package_size:size,id_unit:+els.unit.value,unit_name:els.unit.selectedOptions[0]?.dataset.name||'',source_price:els.sourcePrice.value,comment:els.comment.value,delivery_date:els.deliveryDate.value};
   const updateIndex=editingIndex; const duplicate=rows.some((x,n)=>n!==updateIndex&&x.id_material===r.id_material&&x.id_supplier===r.id_supplier&&x.package_size===r.package_size&&x.id_unit===r.id_unit&&x.source_price===r.source_price&&x.delivery_date===r.delivery_date); if(duplicate){showSnack(false,manualDeliveryTranslations.duplicate);return;} if(updateIndex===null)rows.push(r);else rows[updateIndex]=r; reset();render(); };
 document.getElementById('cancelEdit').onclick=reset;
 els.material.onchange=()=>{els.sourcePrice.value='';updateAvailableUnits();price();};
 els.unit.addEventListener('change',price);
 [els.packageSize,els.sourcePrice].forEach(e=>e.oninput=price);
 const updateGlobalSupplierDisplay = () => {
   const enabled = els.globalSupplierEnabled.checked;
   const name = els.globalSupplier.value ? text('globalSupplier') : manualDeliveryTranslations.chooseSupplier;
   const display = document.getElementById('globalSupplierDisplay');
   document.getElementById('supplierSelectActions').classList.toggle('d-none', enabled);
   display.classList.toggle('d-none', !enabled); display.textContent = name; display.title = name;
 };
 els.globalSupplierEnabled.onchange=()=>{document.getElementById('globalSupplierField').classList.toggle('d-none',!els.globalSupplierEnabled.checked);updateGlobalSupplierDisplay();if(els.globalSupplierEnabled.checked&&els.globalSupplier.value)rows.forEach(r=>{r.id_supplier=+els.globalSupplier.value;r.supplier_name=text('globalSupplier')});render();};
 els.globalSupplier.onchange=()=>{updateGlobalSupplierDisplay();if(els.globalSupplierEnabled.checked){rows.forEach(r=>{r.id_supplier=+els.globalSupplier.value;r.supplier_name=text('globalSupplier')});render();}};
 els.globalDateEnabled.onchange=()=>{els.globalDate.classList.toggle('d-none',!els.globalDateEnabled.checked);if(els.globalDateEnabled.checked){lastGlobalDate=els.globalDate.value;els.deliveryDate.value=lastGlobalDate;}};
 els.globalDate.onchange=()=>{const next=els.globalDate.value;rows.forEach(r=>{if(r.delivery_date===lastGlobalDate)r.delivery_date=next});if(els.deliveryDate.value===lastGlobalDate)els.deliveryDate.value=next;lastGlobalDate=next;render();};
 document.querySelectorAll('[data-add-supplier]').forEach(button => button.onclick = () => { supplierTarget = button.dataset.addSupplier; document.getElementById('supplierVatLookup').value = ''; document.getElementById('supplierViesStatus').textContent = ''; document.getElementById('supplierDetails').classList.add('d-none'); document.getElementById('saveSupplier').disabled = true; supplierModal.show(); });
 document.getElementById('lookupSupplierVies').onclick = async () => {
   const vatNumber = document.getElementById('supplierVatLookup').value.trim(); const status = document.getElementById('supplierViesStatus');
   if (!vatNumber) { status.textContent = manualDeliveryTranslations.vatRequired; return; }
   status.textContent = manualDeliveryTranslations.viesLoading;
   try { const result = await api('/ajax/material-orders/manual-open-suppliers/vies', {method:'POST', data:{vat_number:vatNumber}});
     if (!result.ok && !result.success) { status.textContent = result.description || result.message || manualDeliveryTranslations.viesNotFound; return; }
     const data = result.data?.data || result.data; if (!data?.tax_number) { status.textContent = manualDeliveryTranslations.viesEmpty; return; }
     setSupplierDetails(data); document.getElementById('supplierDetails').classList.remove('d-none'); document.getElementById('saveSupplier').disabled = false; status.textContent = manualDeliveryTranslations.viesDone;
   } catch (error) { status.textContent = manualDeliveryTranslations.viesDown; }
 };
 document.getElementById('saveSupplier').onclick = async () => {
   const data = getSupplierDetails(); if (!data.name || !data.tax_number) { showSnack(false, manualDeliveryTranslations.supplierRequired); return; }
   const button = document.getElementById('saveSupplier'); button.disabled = true;
   try { const result = await api('/ajax/material-orders/manual-open-suppliers', {method:'POST', data});
     if (!result.ok && !result.success) { showSnack(false, result.description || result.message || manualDeliveryTranslations.supplierFailed); button.disabled = false; return; }
     const id = result.data?.id ?? result.id; if (!id) { showSnack(false, manualDeliveryTranslations.supplierFailed); button.disabled = false; return; }
     refreshSupplierChoices(id, data.name, supplierTarget); supplierModal.hide(); showSnack(true, manualDeliveryTranslations.supplierAdded);
   } catch (error) { showSnack(false, manualDeliveryTranslations.supplierFailed); button.disabled = false; }
 };
 const submitManualOpenDelivery = async () => {
   if (saveInProgress) return;
   saveInProgress = true; confirmSaveButton.disabled = true; confirmSaveSpinner.classList.remove('d-none'); confirmSaveLabel.textContent = manualDeliveryTranslations.saving;
   try {
     const result = await api('/ajax/material-orders/manual-open-delivery', {method:'POST', data:{creation_batch_uuid:batchUuid,items:rows}});
     if (!result.ok && !result.success) {
       const message = result.description || result.message || manualDeliveryTranslations.failed;
       showSnack(false, message === 'MANUAL_DELIVERY_UNIT_NOT_SUPPORTED' ? manualDeliveryTranslations.unitMismatch : message);
       return;
     }
     confirmModal.hide(); showSnack(true, manualDeliveryTranslations.saved.replace('{rows}', rows.length).replace('{orders}', result.data?.orders_created||'?'));
     rows=[]; batchUuid=uuid(); reset(); render();
   } catch (e) { showSnack(false,manualDeliveryTranslations.failed); }
   finally { saveInProgress = false; confirmSaveButton.disabled = false; confirmSaveSpinner.classList.add('d-none'); confirmSaveLabel.textContent = manualDeliveryTranslations.confirmSave; els.save.disabled = !rows.length; }
 };
 els.save.onclick = () => { if (!rows.length || saveInProgress) return; renderConfirmationSummary(); confirmModal.show(); };
 confirmSaveButton.onclick = submitManualOpenDelivery;
 window.addEventListener('beforeunload',e=>{if(rows.length){e.preventDefault();e.returnValue='';}}); render();
})();
</script>
