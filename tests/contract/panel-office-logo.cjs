const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const context={window:{},clearTimeout};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../../public/assets/js/offices-edit.js'),'utf8'),context);
function setup(office){
 const nodes=new Map(),writes=[];let save;
 const fields={querySelector(selector){if(!nodes.has(selector))nodes.set(selector,{value:selector.includes('billing_mode')?'person':'',hidden:false,innerHTML:''});return nodes.get(selector);},querySelectorAll(){return [];}};
 const handlers=context.window.OfficeEdit({
  t:new Proxy({},{get:(_,key)=>key}),esc:String,field:()=>'',detail:{office},options:{routes:[]},fields,
  dialog:{classList:{add(){}}},openSettings(){},
  openModal(title,html,callback){save=callback;},
  values:()=>({name:'Office A',tax_number:'BE0123456789',contact_name:'Contact',contact_email:'test@example.invalid',contact_phone:'',country:'BE',address:'',postal_code:'',city:''}),
  request:async(path,method,body)=>writes.push(body),
 });
 return {fields,handlers,writes,save};
}
(async()=>{
 const state=setup({id:18,name:'Office A',logo_url:'https://images.example.test/logo.webp',logo_data_url:'data:image/png;base64,AAAA'});
 assert.equal(state.fields.querySelector('[data-edit-logo-preview]').src,'https://images.example.test/logo.webp');
 await state.save();assert.equal('logo_data_url' in state.writes[0].office,false,'unchanged URL is not sent as uploaded image');
 await state.handlers.click({target:{closest:selector=>selector==='[data-edit-logo-remove]'?{}:null}});
 assert.equal(state.fields.querySelector('[data-edit-logo-preview]').hidden,true);
 await state.save();assert.equal(state.writes[1].office.logo_data_url,null);
 const legacy=setup({id:18,logo_data_url:'data:image/png;base64,AAAA'});
 assert.equal(legacy.fields.querySelector('[data-edit-logo-preview]').src,'data:image/png;base64,AAAA');
 console.log('PASS: R2 preview, unchanged logo preserved, explicit removal, legacy preview');
})().catch(error=>{console.error(error);process.exitCode=1;});
