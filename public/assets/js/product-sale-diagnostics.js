(()=>{
'use strict';const root=document.getElementById('sale-diagnostics');if(!root)return;
const labels=JSON.parse(document.getElementById('sale-diagnostic-labels').textContent),text=k=>labels['sd_'+k]||k,rows=[...root.querySelectorAll('[data-sd-row]')],search=root.querySelector('[data-sd-search]'),status=root.querySelector('[data-sd-filter]');
const modalElement=document.getElementById('sale-diagnostic-modal'),modal=bootstrap.Modal.getInstance(modalElement)||new bootstrap.Modal(modalElement),detail=modalElement.querySelector('[data-sd-detail]');let selected=null,request=null,generation=0;
function node(tag,content,className=''){const el=document.createElement(tag);el.textContent=content;el.className=className;return el;}
function filter(){if(!search||!status)return;const q=search.value.trim().toLocaleLowerCase();rows.forEach(row=>row.hidden=!row.dataset.name.includes(q)||(status.value&&row.dataset.available!==status.value));root.querySelector('[data-sd-empty]').hidden=rows.some(row=>!row.hidden);}
search?.addEventListener('input',filter);status?.addEventListener('change',filter);
function table(headers,body){const wrap=node('div','','table-responsive'),t=node('table','','table table-sm align-middle'),head=t.createTHead().insertRow();headers.forEach(h=>head.append(node('th',h)));const tbody=t.createTBody();body.forEach(cells=>{const row=tbody.insertRow();cells.forEach(value=>{const cell=row.insertCell();if(value instanceof Node)cell.append(value);else cell.textContent=value??'—';});});wrap.append(t);return wrap;}
function renderDiagnostic(data,row){const product=data.products?.[0];if(!product||Number(product.id)!==Number(row.dataset.id)||!Array.isArray(product.checks))throw new Error();
 modalElement.querySelector('[data-sd-modal-name]').textContent=product.name;
 detail.replaceChildren(node('p',(product.available?text('available'):text('unavailable')),'alert '+(product.available?'alert-success':'alert-warning')),node('p',data.shop.name+' · '+data.date+' · '+data.timezone+' · '+data.generated_at,'small text-muted'),node('p',text('limitations'),'alert alert-info'));
 detail.append(node('h3',text('checks'),'h6'));detail.append(table([text('check'),text('result'),text('owner')],product.checks.map(check=>{const info=node('div',text('check_'+check.code));if(!check.passed)info.append(node('small',text('action_'+check.code),'d-block text-muted'));return [info,node('span',check.passed?text('passed'):text('blocked'),'badge '+(check.passed?'bg-success':'bg-warning text-dark')),text(check.owner==='shop'?'owner_shop':'owner_central')];})));
 detail.append(node('p',text('stock')+': '+(product.inventory.initialized?product.inventory.in_stock:'—')));
 const portions={ONE_HALF:'1/2',ONE_QUARTER:'1/4',ONE_EIGHTH:'1/8',THREE_QUARTERS:'3/4',ONE_THIRD:'1/3',TWO_THIRDS:'2/3',ONE_SIXTH:'1/6'};
 detail.append(node('h3',text('variants'),'h6'),table([text('variant'),text('price'),text('result')],product.variants.map(v=>[v.portion_type==='WHOLE'?text('whole'):v.portion_type==='WEIGHT'?text('weight'):portions[v.portion_type]||v.portion_type,v.price===null?'—':v.price,v.ready?text('configured'):text('not_configured')])));
 renderPeriods(product.periods);
 if (!root.hasAttribute('data-hide-diagnostic-shortcuts')) {
  const actions=node('div','','d-flex flex-wrap gap-2 mt-3');for(const [path,label] of [['/products/stock','stock_link'],['/products/price-list','price_link']]){const link=node('a',text(label),'btn btn-outline-secondary');link.href=root.dataset.root+path;actions.append(link);}detail.append(actions);
 }
 if (!row.matches('[data-sd-row]')) return;
 row.dataset.available=product.available?'available':'unavailable';row.querySelector('[data-sd-state]').textContent=product.available?text('available'):text('unavailable');row.querySelector('[data-sd-state]').className='badge '+(product.available?'bg-success':'bg-warning text-dark');row.querySelector('[data-sd-count]').textContent=text('blockers')+': '+product.reasons.length;filter();
}
function renderPeriods(periods) {
 const product = {periods};
 detail.append(node('h3',text('periods'),'h6'));
 if(product.periods.length)detail.append(table([text('period'),text('range'),text('today')],product.periods.map(p=>{const md=v=>{const n=String(v).padStart(4,'0');return n.slice(0,2)+'-'+n.slice(2);};return [p.name,Number(p.is_recurring)?text('recurring')+' '+md(p.from_md)+' – '+md(p.to_md):(p.start_date||'').slice(0,10)+' – '+(p.end_date||'').slice(0,10),p.matches_today?text('yes'):text('no')];})));else detail.append(node('p',text('no_periods'),'text-muted'));

}
function renderRecipe(recipe, target = detail) {
 if (!recipe || !Array.isArray(recipe.elements) || !recipe.elements.length) {
  target.append(node('p', labels.no_recipe, 'text-muted'));
  return;
 }
 const rows = [];
 function addElements(elements, depth = 0) {
  for (const element of elements) {
   const subrecipe = element.type === 'sub-recipe';
   const name = node(subrecipe ? 'strong' : 'span', element.name || '—');
   name.style.marginInlineStart = Math.min(depth, 5) + 'rem';
   rows.push([name, subrecipe ? '—' : [element.required_quantity ?? element.quantity_cost, element.unit_name == null ? null : (window.panelUnit ? window.panelUnit(element.unit_name) : element.unit_name)].filter(value => value != null).join(' ') || '—']);
   if (subrecipe && Array.isArray(element.elements)) addElements(element.elements, depth + 1);
  }
 }
 addElements(recipe.elements);
 target.append(node('h3', labels.recipe, 'h6'), table([labels.material, labels.quantity], rows));
}
async function load(){if(!selected)return;request?.abort();request=new AbortController();const current=++generation,row=selected, mode=row.dataset.catalogModal;detail.replaceChildren(node('p',text('loading'),'text-muted'));try{const response=await fetch(root.dataset.root+'/ajax/products/'+encodeURIComponent(row.dataset.id)+(mode==='recipe'?'/cost-breakdown':'/sale-diagnostics'),{credentials:'same-origin',signal:request.signal}),result=await response.json();if(current!==generation)return;if(!response.ok||!result.success)throw new Error(response.status===401||response.status===403?'denied':'error');if (mode === 'recipe') {
 detail.replaceChildren();
 detail.append(row.parentElement.querySelector('[data-catalog-product-facts]').content.cloneNode(true));
 renderRecipe((result.data?.data ?? result.data)?.recipe);
} else if (mode === 'periods') {
 const product = result.data?.products?.[0];
 if (String(product?.id) !== row.dataset.id || !Array.isArray(product.periods)) throw new Error();
 detail.replaceChildren();
 renderPeriods(product.periods);
 const manage = node('a', labels.availability_periods || text('periods'), 'btn btn-outline-secondary mt-3');
 manage.href = root.dataset.root + '/product-availability-periods';
 detail.append(manage);
} else renderDiagnostic(result.data,row);}catch(e){if(current!==generation||e.name==='AbortError')return;detail.replaceChildren(node('p',text(e.message==='denied'?'denied':'detail_error'),'alert alert-danger'));}}
function open(trigger, row, name, title) {
 selected = row;
 modalElement.querySelector('[data-sd-retry]').hidden = row.dataset.hasRecipe === '0';
 modalElement.querySelector('#sale-diagnostic-title').textContent = title;
 modalElement.querySelector('[data-sd-modal-name]').textContent = name;
 modalElement.addEventListener('hidden.bs.modal', () => trigger.focus(), {once:true});
 modal.show();
 if (row.dataset.catalogModal === 'recipe' && row.dataset.hasRecipe === '0') {
  detail.replaceChildren(row.parentElement.querySelector('[data-catalog-product-facts]').content.cloneNode(true));
  renderRecipe(null);
 } else {
  load();
 }
}
rows.forEach(row => {
 const trigger = row.querySelector('[data-sd-inspect]');
 trigger.addEventListener('click', () => open(trigger, row, row.cells[0].textContent.trim(), text('inspect')));
});
root.addEventListener('toggle', async event => {
 const section = event.target;
 if (!section.matches('[data-catalog-recipe]') || !section.open || section.dataset.loaded || section.dataset.loading) return;
 const target = section.querySelector('[data-catalog-recipe-result]');
 if (section.dataset.hasRecipe === '0') {
  renderRecipe(null, target);
  section.dataset.loaded = '1';
  return;
 }
 section.dataset.loading = '1';
 target.replaceChildren(node('p', text('loading'), 'text-muted'));
 try {
  const response = await fetch(root.dataset.root + '/ajax/products/' + encodeURIComponent(section.dataset.id) + '/cost-breakdown', {credentials:'same-origin'});
  const result = await response.json();
  if (!response.ok || !result.success) throw new Error();
  target.replaceChildren();
  renderRecipe((result.data?.data ?? result.data)?.recipe, target);
  section.dataset.loaded = '1';
 } catch (_) {
  target.replaceChildren(node('p', text('detail_error'), 'alert alert-danger'));
 } finally {
  delete section.dataset.loading;
 }
}, true);
root.addEventListener('click', event => {
 const trigger = event.target.closest('[data-catalog-modal]');
 if (!trigger || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
 event.preventDefault();
 open(trigger, trigger, trigger.dataset.name, trigger.textContent.trim());
});modalElement.querySelector('[data-sd-retry]').addEventListener('click',()=>{if(selected?.dataset.hasRecipe!=='0')load();});modalElement.addEventListener('hidden.bs.modal',()=>{++generation;request?.abort();selected=null;});filter();
const requestedProduct = new URLSearchParams(window.location.search).get('product');
rows.find(row => row.dataset.id === requestedProduct)?.querySelector('[data-sd-inspect]').click();
})();
