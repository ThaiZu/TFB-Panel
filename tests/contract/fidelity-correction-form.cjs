const assert=require('node:assert/strict');
const vm=require('node:vm');
const {execFileSync}=require('node:child_process');
const path=require('node:path');
const html=execFileSync('php',[path.join(__dirname,'PanelFidelityCorrectionTest.php'),'--html'],{encoding:'utf8'});
const script=html.match(/<script>([\s\S]*?)<\/script>/)[1];
function setup(paidValue,giftValue,allocated=true){
 const calls=[];const input=(value,max)=>({value:String(value),checkValidity(){return Number.isInteger(Number(this.value))&&Number(this.value)>=0&&Number(this.value)<=max;}});
 const fields={'.item-enabled':{checked:true},'.item-qty':input(1,3),'.item-preview':{innerText:''},'.item-paid':input(paidValue,2),'.item-gift':input(giftValue,1)};
 if(!allocated){delete fields['.item-paid'];delete fields['.item-gift'];}
 const row={dataset:{itemId:'7',available:'3',grossAvailable:'10',...(allocated?{paidAvailable:'2'}:{})},querySelector:key=>fields[key]||null};
 const ids={'correction_reason':{value:'Return'},'submit-correction':{innerHTML:'Save'},'idempotency_key':{value:''},'refund_payment_type':{value:'1'},'disposition':{value:'WASTE'}};
 for(const id of ['summary-gross','summary-count'])ids[id]={innerText:''};
 const context={document:{querySelectorAll:sel=>sel.includes('tbody')?[row]:[],getElementById:id=>ids[id]},crypto:{randomUUID:()=> 'stable-key'},showSnack:()=>{},window:{location:{}},
  api:async(url,options)=>{calls.push(options.data);return {success:true,header:{id:1}};}};
 vm.createContext(context);vm.runInContext(script,context);return {context,fields,ids,calls};
}
(async()=>{
 for(const [paid,gift,expected] of [[0,1,'0.00'],[1,0,'5.00'],[2,1,'10.00']]){
  const h=setup(paid,gift);assert.equal(h.ids['summary-gross'].innerText,expected);assert.equal(Number(h.fields['.item-qty'].value),paid+gift);
  await h.context.submitCorrection();assert.equal(h.calls.length,1);assert.equal(h.calls[0].items[0].return_allocation.paid,String(paid));assert.equal(h.calls[0].items[0].return_allocation.gift,String(gift));
 }
 const invalid=setup(3,0);await invalid.context.submitCorrection();assert.equal(invalid.calls.length,0);
 const ordinary=setup(0,0,false);assert.equal(ordinary.ids['summary-gross'].innerText,'3.33');await ordinary.context.submitCorrection();assert.equal(ordinary.calls[0].items[0].return_allocation,undefined);
 console.log('PASS: rendered form executes gift/paid/mixed preview and submission; excess rejected, ordinary line unchanged');
})().catch(error=>{console.error(error);process.exitCode=1;});
