(() => {
  'use strict';
  const root = document.querySelector('[data-print-assignments]');
  if (!root) return;
  const messages = JSON.parse(root.querySelector('[data-messages]').textContent);
  const forms = Array.from(root.querySelectorAll('form[data-type]'));
  const reload = root.querySelector('[data-reload]');
  const notice = root.querySelector('[data-notice]');
  const automatic = root.querySelector('#auto-receipts');
  let settings;
  let busy = false;
  let loaded = false;
  const dirty = new Set();

  const isPos = device => String(device.type).toUpperCase() === 'POS';
  function updateSupport(form) {
    const type = form.dataset.type;
    const value = form.querySelector('select').value;
    const inherited = value === 'inherit_webshop';
    const id = inherited
      ? settings.assignments.find(item => item.type === 'webshop_order')?.device_id
      : value;
    const device = settings.devices.find(item => isPos(item) && String(item.id) === String(id));
    const hints = [];
    // A formerly assigned POS can disappear or be re-registered as a tablet.
    const unavailable = !value || (inherited && !device);
    form.querySelector('select').setCustomValidity(unavailable ? messages.pa_device_unavailable : '');
    if (unavailable) hints.push(messages.pa_device_unavailable);
    if (device) {
      if (inherited) hints.push(device.name);
      if (device.last_seen && Date.parse(device.last_seen.replace(' ', 'T') + 'Z') < Date.now() - 120000) {
        hints.push(messages.pa_last_seen + ' ' + device.last_seen + ' UTC');
      }
      const supported = device.supported_types;
      const ready = device.ready_types;
      if (Array.isArray(supported) && !supported.includes(type)) {
        hints.push(messages.pa_unsupported);
      } else if (Array.isArray(supported) && Array.isArray(ready) && !ready.includes(type)) {
        hints.push(messages.pa_configure_printer);
      } else if (Array.isArray(supported) && !Array.isArray(ready)) {
        hints.push(messages.pa_readiness_unknown);
      } else if (!Array.isArray(supported) && ['recipe_ticket', 'order_list', 'order_product_list'].includes(type)) {
        // Old POS versions handle labels and WebShop without reporting capabilities.
        hints.push(messages.pa_unknown);
      }
    }
    form.querySelector('[data-support]').textContent = hints.join(' · ');
  }

  function render(data, savedType) {
    settings = data;
    const devices = data.devices.filter(isPos);
    for (const form of forms) {
      const type = form.dataset.type;
      const assignment = data.assignments.find(item => item.type === type);
      const select = form.querySelector('select');
      if (type === 'pickup_list') {
        // Older APIs still serve the other five assignments.
        form.hidden = !assignment;
        if (!assignment) {
          select.replaceChildren();
          dirty.delete(type);
          continue;
        }
      }
      if (!assignment) throw new Error('Missing print assignment');
      const keepDraft = dirty.has(type) && type !== savedType;
      const selection = keepDraft ? select.value
        : assignment.mode === 'device' ? String(assignment.device_id) : assignment.mode;
      select.replaceChildren();
      if (type !== 'webshop_order') select.add(new Option(messages.pa_paused, 'paused'));
      if (type === 'recipe_ticket') select.add(new Option(messages.pa_inherit_webshop, 'inherit_webshop'));
      if (['order_list', 'order_product_list', 'pickup_list'].includes(type)) select.add(new Option(messages.pa_local, 'local'));
      for (const device of devices) {
        if (type === 'pickup_list' && !(Array.isArray(device.supported_types) && device.supported_types.includes(type))) continue;
        select.add(new Option(device.name, String(device.id)));
      }
      // An unavailable assignment or draft has no matching option and must be replaced before saving.
      select.value = selection;
      if (!keepDraft) {
        dirty.delete(type);
        if (type === 'product_label') automatic.checked = data.auto_receipts === true;
      }
      updateSupport(form);
    }
    const tbody = root.querySelector('[data-devices]');
    tbody.replaceChildren();
    for (const device of data.devices) {
      const tr = tbody.insertRow();
      const lastSeen = device.last_seen ? device.last_seen + ' UTC' : '—';
      for (const text of [device.name, device.type, lastSeen]) tr.insertCell().textContent = text;
    }
  }

  function enableControls() {
    reload.disabled = busy;
    for (const form of forms) {
      const select = form.querySelector('select');
      select.disabled = busy || !loaded || select.options.length === 0;
      form.querySelector('button').disabled = select.disabled || !select.validity.valid;
    }
    automatic.disabled = busy || !loaded;
  }

  async function request(change) {
    if (busy) return;
    busy = true;
    enableControls();
    notice.textContent = messages.od_loading;
    try {
      const options = {credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}};
      if (change) {
        options.method = 'PUT';
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify({...change, _csrf: root.dataset.csrf});
      }
      const response = await fetch(root.dataset.endpoint, options);
      const body = await response.json();
      if (!response.ok || !body.success || !Array.isArray(body.data?.assignments) || !Array.isArray(body.data.devices)) throw new Error('Assignment request failed');
      render(body.data, change?.type);
      loaded = true;
      notice.textContent = change ? messages.od_saved : body.data.devices.some(isPos) ? '' : messages.od_empty;
    } catch (error) {
      notice.textContent = messages.od_failed;
    } finally {
      busy = false;
      enableControls();
    }
  }
  for (const form of forms) {
    form.addEventListener('change', () => {
      dirty.add(form.dataset.type);
      updateSupport(form);
      enableControls();
    });
    form.addEventListener('submit', event => {
      event.preventDefault();
      const type = form.dataset.type;
      const value = form.querySelector('select').value;
      if (!value) return;
      const id = Number(value);
      const mode = Number.isSafeInteger(id) && id > 0 ? 'device' : value;
      const change = {type, mode, device_id: mode === 'device' ? id : null};
      if (type === 'product_label') change.auto_receipts = automatic.checked;
      request(change);
    });
  }
  reload.addEventListener('click', () => request());
  request();
})();
