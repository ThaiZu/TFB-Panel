// Products of the online shop: this shop's own choices, one switch at a time (views/webshop-settings/products.twig).
// Used by the webshop settings page and by the shop dashboard. request() reads the list, request(id, values) saves one product;
// a list of null means that TF Buddy does not offer these settings yet.
window.WebshopProducts=(root,{t,request})=>{
 const KEYS={online:'webshop_active',collect:'click_and_collect',delivery:'office_delivery'},MODES=Object.keys(KEYS);
 const LABELS={online:t.ws_products_online,collect:t.ws_products_collect,delivery:t.ws_delivery};
 const find=name=>root.querySelector('[data-products'+(name?'-'+name:'')+']');
 const box=find(),search=find('search'),category=find('category'),rows=find('rows'),status=find('status'),failed=find('failed');
 const filters=[...root.querySelectorAll('[data-products-filter]')],order=new Intl.Collator(t.ws_locale||undefined,{numeric:true,sensitivity:'base'});
 const el=(tag,attrs={},...children)=>{const node=document.createElement(tag);Object.entries(attrs).forEach(([k,v])=>node.setAttribute(k,v));node.append(...children);return node;};
 const plain=text=>String(text||'').normalize('NFD').replace(/\p{M}/gu,'').toLowerCase().trim();
 const yes=value=>value===true||Number(value)===1;
 const each=read=>Object.fromEntries(MODES.map(mode=>[mode,read(mode)]));
 let products=[],filter='all';

 function product(row){
  const mandatory=yes(row.is_mandatory_assortment),image=row.webshop_image?.url??row.webshop_image,own=row.shop||{},network=row.network||{};
  const can=each(mode=>yes(network[KEYS[mode]]??true));
  const saved=each(mode=>can[mode]&&(mandatory&&mode==='online'||yes(own[KEYS[mode]]??true)));
  return {id:Number(row.id_product??row.id),name:String(row.name||''),category:String(row.category?.name??row.category??''),image:/^https:\/\//.test(image)?image:'',priced:Number(row.price_gross)>0,mandatory,can,saved,on:{...saved},waiting:0,queue:Promise.resolve()};
 }
 const KEEP={all:()=>true,mandatory:p=>p.mandatory,online:p=>p.on.online,offline:p=>!p.on.online,delivery:p=>p.on.online&&p.on.delivery};

 // A mandatory product keeps at least one way to reach the customer.
 const lastWay=(p,mode)=>p.mandatory&&mode!=='online'&&p.on[mode]&&!p.on[mode==='collect'?'delivery':'collect'];
 function paint(p){
  p.row.toggleAttribute('data-offline',!p.on.online);
  for(const [mode,button] of Object.entries(p.switches)){
   const last=lastWay(p,mode);button.setAttribute('aria-checked',String(p.on[mode]));button.disabled=last;
   if(last)button.title=t.ws_products_keep_one;else button.removeAttribute('title');
  }
 }
 function rowError(p,text){p.row.querySelector('[data-row-error]')?.remove();if(text)p.row.querySelector('.ws-product>div').append(el('small',{'data-row-error':'',role:'alert'},text));}
 function reason(error){return error.status===422?t.ws_products_refused:[401,403].includes(error.status)?t.ws_denied:t.ws_products_failed;}

 // The switch moves at once; the changes of one product leave one after the other, and the last word is TF Buddy's.
 function change(p,mode){
  const value=!p.on[mode];p.on[mode]=value;p.waiting++;status.textContent='';rowError(p,'');paint(p);
  p.queue=p.queue.then(async()=>{
   let error=null;
   try{const answer=(await request(p.id,{[KEYS[mode]]:value}))?.shop||{};p.saved[mode]=value;for(const m of MODES)if(p.switches[m]&&KEYS[m] in answer)p.saved[m]=yes(answer[KEYS[m]]);}
   catch(e){error=e;}
   if(!--p.waiting)p.on={...p.saved};
   paint(p);if(error)rowError(p,reason(error));else status.textContent=t.ws_products_saved;
  });
 }
 function build(p){
  const photo=p.image?el('img',{class:'ws-product-photo',src:p.image,alt:'',loading:'lazy',width:40,height:40}):el('span',{class:'ws-product-photo','aria-hidden':'true'},el('i',{class:'bi bi-image'}));
  const name=el('div',{},el('div',{},p.name),p.priced?el('small',{},p.category):el('small',{'data-no-price':''},t.ws_products_no_price));
  // On a phone the label keeps only its lock: the word goes under the name.
  if(p.mandatory)name.append(el('small',{class:'ws-product-word','aria-hidden':'true'},t.ws_products_mandatory));
  p.switches={};p.row=el('tr',{'data-product':p.id},el('th',{scope:'row'},el('div',{class:'ws-product'},photo,name)));
  for(const mode of MODES){
   const cell=el('td');p.row.append(cell);
   if(mode==='online'&&p.mandatory){cell.append(el('span',{class:'ws-product-mandatory'},el('i',{class:'bi bi-lock','aria-hidden':'true'}),el('span',{},t.ws_products_mandatory)));continue;}
   if(!p.can[mode])continue;
   const button=el('button',{type:'button',role:'switch',class:'ws-product-switch','data-switch':mode,'aria-label':LABELS[mode]+', '+p.name},el('span',{'aria-hidden':'true'}));
   button.onclick=()=>change(p,mode);p.switches[mode]=button;cell.append(button);
  }
  paint(p);return p.row;
 }
 // A row that no longer fits the filter after a change stays until the next filter, so that the change can be undone.
 function show(){
  const text=plain(search.value);let count=0;
  for(const p of products){const fits=KEEP[filter](p)&&(!category.value||p.category===category.value)&&(!text||plain(p.name).includes(text));p.row.hidden=!fits;if(fits)count++;}
  find('empty').hidden=count>0;find('list').scrollTop=0;
  find('count').textContent=t.ws_products_count.replace('{count}',count).replace('{total}',products.length);
 }
 function render(list){
  products=list.map(product).filter(p=>p.id>0&&p.can.online).sort((a,b)=>order.compare(a.category,b.category)||order.compare(a.name,b.name));
  rows.replaceChildren(...products.map(build));
  const chosen=category.value,names=[...new Set(products.map(p=>p.category).filter(Boolean))];
  category.replaceChildren(category.options[0],...names.map(name=>new Option(name,name)));category.value=names.includes(chosen)?chosen:'';
  show();
 }
 /** True when the shop can choose its products, or could but the list did not arrive (the reason and a retry are then shown). */
 async function load(){
  status.textContent='';
  try{const list=(await request())?.products??null;if(list===null)return false;render(list);box.hidden=false;failed.hidden=true;}
  catch(_){box.hidden=true;failed.hidden=false;}
  return true;
 }
 search.oninput=show;category.onchange=show;find('retry').onclick=load;
 filters.forEach(button=>button.onclick=()=>{filter=button.dataset.productsFilter;filters.forEach(b=>b.setAttribute('aria-pressed',String(b===button)));show();});
 return {load};
};
