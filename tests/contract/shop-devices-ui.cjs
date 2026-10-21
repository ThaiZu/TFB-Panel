const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({headless:true, ...(process.env.CHROMIUM_PATH ? {executablePath:process.env.CHROMIUM_PATH} : {})});
  try {
    const page = await browser.newPage();
    const fixture = process.env.ORDER_PRINT_RESPONSE_FIXTURE;
    const data = fixture ? JSON.parse(fs.readFileSync(fixture,'utf8')).data : {
      device_id:2, devices:[{id:1,name:'First',type:'pos'},{id:2,name:'Second',type:'pos'},{id:4,name:'Kitchen',type:'kitchen_tablet'}]
    };
    const messages = JSON.parse(fs.readFileSync(path.join(__dirname,'../../public/resources/lang/page/pl/shop.json'),'utf8'));
    let mode = 'normal';
    let writes = 0;
    await page.route('http://panel.test/**', async route => {
      const request = route.request();
      if (request.url().endsWith('/ajax/shops/devices')) {
        if (request.method() === 'PUT') {
          const body = request.postDataJSON();
          assert.equal(body._csrf,'test-csrf');
          assert.equal(body.device_id,1);
          data.device_id = body.device_id; writes++;
        }
        await route.fulfill({status:mode==='error'?502:200,contentType:'application/json',body:JSON.stringify(mode==='error'?{success:false}:{success:true,data:mode==='empty'?{device_id:null,devices:[]}:data})});
      } else await route.fulfill({contentType:'text/html; charset=utf-8',body:`<div data-order-printer data-endpoint="/ajax/shops/devices" data-csrf="test-csrf"><script type="application/json" data-messages>${JSON.stringify(messages)}</script><form data-form><select data-device></select><button data-save>Save</button></form><button data-reload>Reload</button><p data-notice></p><table><tbody data-devices></tbody></table></div>`});
    });
    await page.goto('http://panel.test/shops/devices');
    await page.addScriptTag({path:path.join(__dirname,'../../public/assets/js/shop-devices.js')});
    await page.waitForFunction(() => document.querySelector('[data-device]').options.length===2);
    assert.equal(await page.locator('[data-device]').inputValue(),'2');
    assert.equal(await page.locator('[data-devices] tr').count(),3);
    assert.equal(await page.locator('[data-device]').isEnabled(),true);
    await page.selectOption('[data-device]','1');
    await page.click('[data-save]');
    await page.waitForFunction(message => document.querySelector('[data-notice]').textContent===message,messages.od_saved);
    assert.equal(writes,1);
    await page.click('[data-reload]');
    await page.waitForFunction(() => !document.querySelector('[data-reload]').disabled);
    assert.equal(await page.locator('[data-device]').inputValue(),'1');
    mode='empty'; await page.click('[data-reload]');
    await page.waitForFunction(message => document.querySelector('[data-notice]').textContent===message,messages.od_empty);
    assert.equal(await page.locator('[data-device] option').count(),0);
    assert.equal(await page.locator('[data-save]').isDisabled(),true);
    mode='error'; await page.click('[data-reload]');
    await page.waitForFunction(message => document.querySelector('[data-notice]').textContent===message,messages.od_failed);
    mode='normal'; await page.click('[data-reload]');
    await page.waitForFunction(() => document.querySelector('[data-device]').options.length===2);
    assert.equal(await page.locator('[data-device]').isEnabled(),true);
    console.log('PASS: POS options without is_active, selection, save with CSRF, reload, empty list and error recovery');
  } finally { await browser.close(); }
})().catch(error => {console.error(error);process.exitCode=1;});
