// Isolated Chromium regression: real closing form, synthetic data, no API writes.
const {chromium}=require('playwright');
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
const root=path.resolve(__dirname,'../..');
const translations=JSON.parse(fs.readFileSync(path.join(root,'public/resources/lang/page/pl/shop-production.json')));
const source=fs.readFileSync(process.argv[2] || path.join(root,'public/assets/js/shop-production-workspace.js'),'utf8');
// Run the real closing renderer without booting unrelated page sections.
const script=source.replace("    const readiness=document.querySelector('[data-readiness]');","    closingView(); return;\n    const readiness=document.querySelector('[data-readiness]');");
(async()=>{
    const executablePath=process.env.CHROMIUM_PATH || (fs.existsSync('/usr/bin/chromium')?'/usr/bin/chromium':undefined);
    const browser=await chromium.launch({executablePath,headless:true,args:['--no-sandbox']});
    try {
        for (const closed of [false,true]) {
            const context=await browser.newContext(),page=await context.newPage(),errors=[];
            page.on('pageerror',error=>errors.push(error.message));
            const line=(id,allow)=>({id_product:id,id_category:10,name:'Product '+id,current_stock:'5.0000',calculated_remaining:'5.0000',initialized:true,expected_last_movement_id:'1',allow_carryover:allow,counted_quantity:'5.0000',keep_quantity:allow?'5.0000':'0.0000',new_waste_quantity:allow?'0.0000':'5.0000',later_count_boundary:null});
            const seed={root:'/panel',page:'closing',draftScope:'bulk-test',translations,workspace:{date:'2026-10-20',settings:{shop_id:7,catalog:{categories:[{id_category:10,name:'Category'}],products:[{id_product:101,shelf_life_category:'MSL'},{id_product:102,shelf_life_category:'SSL'}]}},readiness:{state:'ACTIVE'},closing:{today:'2026-10-20',timezone:'Europe/Warsaw',id_closing:closed?'9':null,day_status:closed?'closed':'open',closing_revision:closed?1:0,day_revision:1,lines:[line(101,true),line(102,false)],execution_gaps:[],unallocated_receipts:[]},events:{events:[{id:'11',id_product:101,quantity:'1.0000',occurred_at:'2026-10-20T10:00:00Z',state:'RECONCILIATION_REQUIRED'}]}}};
            await page.route('https://closing.test/**',route=>route.fulfill({contentType:'text/html; charset=utf-8',body:'<div data-closing></div><div data-storage-warning hidden></div><script type="application/json" id="sp-workspace-bootstrap">'+JSON.stringify(seed)+'</script>'}));
            await page.goto('https://closing.test/production?page=closing');await page.addScriptTag({content:script});
            assert.deepEqual(errors,[],'Closing renderer must initialize');
            const form=page.locator('[data-command]'),row=form.locator('[data-closing-line="101"]');
            const count=closed?'corrected_counted_quantity':'counted_quantity',keep=closed?'corrected_keep_quantity':'keep_quantity',waste=closed?'corrected_new_waste_quantity':'new_waste_quantity';
            const blockedKeep=form.locator(`[data-closing-line="102"] [data-input=${keep}]`);
            assert(await blockedKeep.isDisabled(),'Products without carryover must not accept a keep quantity');
            assert.equal(await blockedKeep.inputValue(),'0');
            assert.equal(await blockedKeep.getAttribute('title'),translations.closing_carryover_not_allowed);
            assert.equal(await blockedKeep.getAttribute('aria-description'),translations.closing_carryover_not_allowed);
            assert(await row.locator(`[data-input=${keep}]`).isEditable(),'Allowed products retain editable keep quantities');
            await row.locator(`[data-input=${count}]`).fill('4');
            await form.locator('.sp-closing-notes').evaluate(node=>{node.open=true;});
            await form.locator('[data-input=count_included_event]').selectOption('false');
            await form.locator(`[data-input=${closed?'reason':'comment'}]`).fill('Operator evidence');
            const filter=form.locator('[data-closing-shelf-filter=MSL]');await filter.check();
            const hero=form.locator('[data-closing-hero]'),notes=form.locator('.sp-closing-notes');
            await form.getByRole('button',{name:translations.closing_all_discard,exact:true}).click();
            assert.equal(await row.locator(`[data-input=${keep}]`).inputValue(),'0');
            assert.equal(await row.locator(`[data-input=${waste}]`).inputValue(),'4');
            assert.equal(await hero.count(),1,'Bulk actions must preserve and update the summary');
            await form.getByRole('button',{name:translations.closing_all_keep,exact:true}).click();
            assert.equal(await row.locator(`[data-input=${keep}]`).inputValue(),'4');
            assert.equal(await row.locator(`[data-input=${waste}]`).inputValue(),'0');
            assert.equal(await hero.locator('strong').nth(2).textContent(),'4');
            assert.equal(await notes.count(),1,'Reconciliation controls must remain attached');
            assert.equal(await notes.locator('[data-input=count_included_event]').inputValue(),'false');
            assert.equal(await form.locator(`[data-input=${closed?'reason':'comment'}]`).inputValue(),'Operator evidence');
            assert(await filter.isChecked(),'Bulk actions must preserve filters');
            const forbidden=form.locator('[data-closing-line="102"]');
            assert.equal(await forbidden.locator(`[data-input=${keep}]`).inputValue(),'0');
            assert(await blockedKeep.isDisabled(),'Bulk actions must preserve the carryover field lock');
            assert.equal(await forbidden.locator(`[data-input=${waste}]`).inputValue(),'5');
            const draft=await page.evaluate(()=>JSON.parse(sessionStorage.getItem(Object.keys(sessionStorage)[0])));
            assert.equal(draft.body.lines[0][keep],'4.0000');assert.equal(draft.body.lines[0][waste],'0.0000');
            assert.deepEqual(errors,[]);await context.close();
        }
        console.log('PASS: closing and correction bulk actions update fields, summary and draft; preserve reconciliation, comments, filters and carryover restrictions');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
