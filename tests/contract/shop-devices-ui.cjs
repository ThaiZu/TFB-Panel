const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

(async () => {
  let view;
  if (process.env.PANEL_PRINT_HTML) {
    view = fs.readFileSync(process.env.PANEL_PRINT_HTML, 'utf8');
  } else {
    const dir = fs.mkdtempSync(path.join(require('node:os').tmpdir(), 'panel-print-'));
    const output = path.join(dir,'devices.html');
    try {
      require('node:child_process').execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname,'DeviceManagementRenderTest.php')], {
        env: {...process.env, PANEL_PRINT_HTML:output}
      });
      view = fs.readFileSync(output,'utf8');
    } finally { fs.rmSync(dir,{recursive:true,force:true}); }
  }
  const js = fs.readFileSync(path.join(__dirname, '../../public/assets/js/shop-devices.js'));
  const messages = require('../../public/resources/lang/page/pl/shop.json');
  const browser = await chromium.launch({headless:true, ...(process.env.CHROMIUM_PATH ? {executablePath:process.env.CHROMIUM_PATH} : {})});
  try {
    for (const width of [1920, 390]) {
      const page = await browser.newPage({viewport:{width,height:width===1920 ? 1080 : 844}, hasTouch:width===390});
      const devices = [
        {id:1,name:'First',type:'POS',supported_types:['product_label','recipe_ticket','order_list'],ready_types:['product_label']},
        {id:2,name:'Second',type:'pos',supported_types:null,ready_types:null},
        {id:4,name:'Kitchen',type:'kitchen_tablet',supported_types:null,ready_types:null}
      ];
      const choices = [
        ['webshop_order','device',2], ['product_label','paused',null], ['recipe_ticket','inherit_webshop',2],
        ['order_list','local',null], ['order_product_list','local',null]
      ].map(([type,mode,device_id]) => ({type,mode,device_id,capability:'unknown'}));
      const data = {devices,assignments:choices,auto_receipts:false};
      const writes = [];
      let error = false;
      await page.route('http://panel.test/**', async route => {
        if (route.request().url().includes('shop-devices.js')) return route.fulfill({contentType:'text/javascript',body:js});
        if (!route.request().url().endsWith('/ajax/shops/devices')) return route.fulfill({contentType:'text/html; charset=utf-8',body:view});
        if (error) return route.fulfill({status:502, json:{success:false}});
        if (route.request().method()==='PUT') {
          const {_csrf,auto_receipts,...update} = route.request().postDataJSON();
          assert.equal(_csrf,'<test-token>');
          Object.assign(choices.find(item=>item.type===update.type), update);
          if (auto_receipts !== undefined) data.auto_receipts = auto_receipts;
          writes.push(update);
        }
        await route.fulfill({json:{success:true,data}});
      });
      await page.goto('http://panel.test/panel/shops/devices');
      const recipe = page.locator('#device-recipe_ticket');
      const label = page.locator('#device-product_label');
      const button = type => page.locator('form[data-type="'+type+'"] button');
      const support = type => page.locator('form[data-type="'+type+'"] [data-support]');
      assert.equal(await recipe.inputValue(), 'inherit_webshop');
      assert.equal(await page.locator('[data-devices] tr').count(), 3);
      assert.match(await page.locator('[data-devices]').textContent(), /Kitchen/);
      assert.equal(await page.locator('form[data-type] option[value="4"]').count(), 0);
      assert.equal(await page.locator('form[data-type=recipe_ticket] [data-support]').textContent(), 'Second · '+messages.pa_unknown);
      await page.locator('#device-order_product_list').selectOption('1');
      assert.equal(await support('order_product_list').textContent(), messages.pa_unsupported);
      await page.locator('#device-order_product_list').selectOption('local');
      assert.equal(await support('order_product_list').textContent(), '');
      await recipe.selectOption('1');
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_configure_printer);
      await label.selectOption('1');
      assert.equal(await support('product_label').textContent(), '');
      await label.selectOption('2');
      assert.equal(await support('product_label').textContent(), '');
      assert.equal(writes.length,0);
      await page.check('#auto-receipts');
      await button('product_label').click();
      await page.getByText(messages.od_saved,{exact:true}).waitFor();
      assert.equal(await recipe.inputValue(),'1');
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_configure_printer);
      await button('recipe_ticket').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.deepEqual(writes,[{type:'product_label',mode:'device',device_id:2},{type:'recipe_ticket',mode:'device',device_id:1}]);
      assert.equal(data.auto_receipts,true);
      await page.reload();
      assert.equal(await recipe.inputValue(),'1');
      assert.equal(await page.locator('#auto-receipts').isChecked(),true);
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_configure_printer);
      devices[0].ready_types.push('recipe_ticket');
      await page.locator('[data-reload]').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.equal(await support('recipe_ticket').textContent(),'');
      devices[0].ready_types = null;
      await page.locator('[data-reload]').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.equal(await support('recipe_ticket').textContent(),messages.pa_readiness_unknown);
      await page.locator('#device-order_list').selectOption('paused');
      error = true;
      await button('order_list').click();
      await page.getByText(messages.od_failed,{exact:true}).waitFor();
      assert.equal(await page.locator('#device-order_list').inputValue(),'paused');
      error = false;
      await button('order_list').click();
      await page.getByText(messages.od_saved,{exact:true}).waitFor();
      assert.deepEqual(writes.at(-1),{type:'order_list',mode:'paused',device_id:null});
      await recipe.selectOption('2');
      await label.selectOption('1');
      await page.uncheck('#auto-receipts');
      const products = page.locator('#device-order_product_list');
      await products.selectOption('1');
      devices[1].type = 'kitchen_tablet';
      devices[0].name = 'Renamed register';
      devices.push({id:8,name:'New register',type:'POS'});
      const writesBeforeRefresh = writes.length;
      await page.locator('#device-order_list').selectOption('local');
      await button('order_list').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.equal(writes.length, writesBeforeRefresh + 1);
      assert.equal(choices.find(item=>item.type==='recipe_ticket').device_id, 1);
      assert.equal(await page.locator('[data-devices] tr').count(), 4);
      assert.equal(await page.locator('form[data-type] option[value="2"]').count(), 0);
      assert.equal(await page.locator('form[data-type] option[value="8"]').count(), 5);
      assert.equal(await recipe.inputValue(), '');
      assert.equal(await button('recipe_ticket').isDisabled(), true);
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_device_unavailable);
      assert.equal(await products.inputValue(), '1');
      assert.equal(await products.locator('option:checked').textContent(), 'Renamed register');
      assert.equal(await label.inputValue(), '1');
      assert.equal(await page.locator('#auto-receipts').isChecked(), false);
      await page.locator('[data-reload]').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.equal(await button('recipe_ticket').isDisabled(), true);
      assert.equal(await label.inputValue(), '1');
      assert.equal(await page.locator('#auto-receipts').isChecked(), false);
      await recipe.selectOption('8');
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_unknown);
      await button('recipe_ticket').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.deepEqual(writes.at(-1), {type:'recipe_ticket',mode:'device',device_id:8});
      // A stale saved selection needs the same warning as a draft, including inherited destinations.
      assert.equal(await support('webshop_order').textContent(), messages.pa_device_unavailable);
      assert.equal(await button('webshop_order').isDisabled(), true);
      await recipe.selectOption('inherit_webshop');
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_device_unavailable);
      assert.equal(await button('recipe_ticket').isDisabled(), true);
      devices.splice(devices.findIndex(item => item.id === 8), 1);
      await page.reload();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      assert.equal(await recipe.inputValue(), '');
      assert.equal(await support('recipe_ticket').textContent(), messages.pa_device_unavailable);
      assert.equal(await button('recipe_ticket').isDisabled(), true);
      devices[1].type = 'pos';
      devices[1].last_seen = '2020-01-01 10:00:00';
      await page.locator('[data-reload]').click();
      await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      await recipe.selectOption('inherit_webshop');
      assert.equal(await support('recipe_ticket').textContent(), 'Second · '+messages.pa_last_seen+' 2020-01-01 10:00:00 UTC · '+messages.pa_unknown);
      assert.equal(await button('recipe_ticket').isEnabled(), true);
      // A Panel upgrade must not break older APIs without the new assignment.
      const pickup = page.locator('#device-pickup_list');
      assert.equal(await pickup.isHidden(), true);
      assert.equal(await pickup.isDisabled(), true);
      choices.push({type:'pickup_list',mode:'local',device_id:null});
      const refresh = async () => {
        await page.locator('[data-reload]').click();
        await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
      };
      await refresh();
      assert.equal(await pickup.isVisible(), true);
      assert.equal(await page.locator('label[for="device-pickup_list"]').textContent(), messages.pa_pickup_list);
      assert.equal(await pickup.inputValue(), 'local');
      assert.deepEqual(await pickup.locator('option').evaluateAll(options=>options.map(o=>o.value)), ['paused','local']);
      devices[0].supported_types.push('pickup_list');
      devices[0].ready_types = [];
      await refresh();
      await pickup.selectOption('1');
      assert.equal(await support('pickup_list').textContent(),messages.pa_configure_printer);
      const savePickup = async (mode,device_id) => {
        await button('pickup_list').click();
        await page.waitForFunction(()=>!document.querySelector('[data-reload]').disabled);
        assert.deepEqual(writes.at(-1),{type:'pickup_list',mode,device_id});
      };
      await savePickup('device',1);
      devices[0].supported_types = null;
      await refresh();
      assert.equal(await button('pickup_list').isDisabled(),true);
      assert.equal(await support('pickup_list').textContent(),messages.pa_device_unavailable);
      await pickup.selectOption('paused');
      await savePickup('paused',null);
      await pickup.selectOption('local');
      await savePickup('local',null);
      choices.pop();
      await refresh();
      assert.equal(await pickup.isHidden(), true);
      assert.equal(await button('pickup_list').isDisabled(),true);
      assert.equal(await label.isEnabled(),true);
      await page.close();
    }
    console.log('PASS: six roles and legacy API, two viewport widths, complete inventory, POS selectors, refreshed options and retained eligible drafts, invalidated draft recovery, printer readiness, edits, CSRF, save, reload, failure and retry');
  } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
