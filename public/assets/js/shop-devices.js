(() => {
  'use strict';
  const root = document.querySelector('[data-order-printer]');
  if (!root) return;
  const messages = JSON.parse(root.querySelector('[data-messages]').textContent);
  const select = root.querySelector('[data-device]');
  const save = root.querySelector('[data-save]');
  const reload = root.querySelector('[data-reload]');
  const notice = root.querySelector('[data-notice]');
  let busy = false;
  async function request(device) {
    if (busy) return;
    busy = true; save.disabled = true; select.disabled = true; reload.disabled = true;
    notice.textContent = messages.od_loading;
    try {
      const options = {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'application/json'}};
      if (device !== undefined) {
        options.method = 'PUT'; options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify({device_id: device, _csrf: root.dataset.csrf});
      }
      const response = await fetch(root.dataset.endpoint, options);
      const body = await response.json();
      if (!response.ok || body.success !== true || !Array.isArray(body.data?.devices)) throw new Error('Request failed');
      select.replaceChildren();
      const tbody = root.querySelector('[data-devices]'); tbody.replaceChildren();
      for (const device of body.data.devices) {
        const active = Number(device.is_active) === 1;
        const tr = document.createElement('tr');
        for (const value of [device.name, device.type, active ? messages.od_active : messages.od_inactive]) {
          const td = document.createElement('td'); td.textContent = value; tr.append(td);
        }
        tbody.append(tr);
        if (active && String(device.type).toUpperCase() === 'POS') {
          const option = document.createElement('option'); option.value = device.id; option.textContent = device.name;
          option.selected = Number(device.id) === Number(body.data.device_id); select.append(option);
        }
      }
      // Do not silently display another default when the configured device became inactive.
      if (!Array.from(select.options).some(o => Number(o.value) === Number(body.data.device_id))) select.selectedIndex = -1;
      notice.textContent = select.options.length === 0 ? messages.od_empty : (device === undefined ? '' : messages.od_saved);
      select.disabled = select.options.length === 0;
      save.disabled = select.options.length === 0;
    } catch (error) { notice.textContent = messages.od_failed; }
    finally { busy = false; reload.disabled = false; }
  }
  root.querySelector('[data-form]').addEventListener('submit', event => {
    event.preventDefault(); const id = Number(select.value); if (Number.isInteger(id) && id > 0) request(id);
  });
  reload.addEventListener('click', () => request());
  request();
})();
