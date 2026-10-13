/* Reuses the existing office-site API and the shared office dialog. */
window.OfficeSites = function (config) {
    'use strict';
    const {t, esc, field, detail, options, request, openModal, fields, dialog, onChanged} = config;
    const officeId = Number(detail.office.id);
    let sites = [...(detail.sites || [])], editing = null, state = 'list';
    const submit = dialog.querySelector('[data-submit]');
    const button = (action, title, id = '') => `<button type="button" class="btn btn-outline-primary" data-sites-action="${action}" data-site-id="${id}">${esc(title)}</button>`;
    const routeOptions = [{value:'',label:t.sites_no_route_change}, ...(options.routes || []).map(r => ({value:r.id,label:r.name}))];
    const update = result => {
        if (!Array.isArray(result?.sites)) throw Error(t.failed);
        sites = result.sites; onChanged(sites);
        renderList(t.sites_saved);
    };
    function renderList(message = '') {
        state = 'list'; editing = null; submit.hidden = true;
        const available = (options.delivery_sites || []).filter(point => !sites.some(s => Number(s.delivery_site_id) === Number(point.id)));
        fields.innerHTML = `<p><strong>${esc(detail.office.name)}</strong></p><p class="office-hint">${esc(t.sites_manage_hint)}</p>
            <p data-sites-result role="status">${esc(message)}</p>
            <section class="office-edit-section"><h3>${esc(t.existing_site_title)}</h3><div class="office-inline office-existing-site">
            ${field('existing_delivery_site_id','select','',false,[{value:'',label:t.choose},...available.map(s => ({value:s.id,label:[s.name,s.address].filter(Boolean).join(' · ')}))])}
            ${button('link',t.add_existing_site)}</div></section>
            <div class="office-actions">${button('new',t.add_new_site)}</div>
            <div class="office-overflow"><table class="office-table"><thead><tr><th>${esc(t.name)}</th><th>${esc(t.address)}</th><th>${esc(t.status)}</th><th>${esc(t.edit_actions)}</th></tr></thead><tbody>
            ${sites.map(site => `<tr><td><strong>${esc(site.name)}</strong>${Number(site.is_default)===1?`<small class="office-hint">${esc(t.is_default)}</small>`:''}</td><td>${esc(site.address)}<small class="office-hint">${esc([site.postal_code,site.city].filter(Boolean).join(' '))}</small></td><td>${esc(Number(site.active)!==0?t.active:t.inactive)}</td><td>${button('edit',t.edit,Number(site.id))}</td></tr>`).join('') || `<tr><td colspan="4">${esc(t.empty)}</td></tr>`}
            </tbody></table></div>`;
    }
    function edit(id = null) {
        editing = sites.find(site => Number(site.id) === id) || null; state = 'edit';
        const row = editing || {};
        fields.innerHTML = `<p><strong>${esc(detail.office.name)}</strong></p>${button('list',t.back)}
            ${row.delivery_site_id?`<p class="office-hint">${esc(t.sites_shared_warning)}</p>`:''}
            <div class="office-grid">${field('name','text',row.name || '',true)}${field('address','text',row.address || '',true)}
            ${field('postal_code','text',row.postal_code || '')}${field('city','text',row.city || '')}
            ${field('country','text',row.country || '').replace('<input ', '<input maxlength="2" pattern="[A-Za-z]{2}" placeholder="BE" ')}
            ${field('building','text',row.building || '')}${field('floor','text',row.floor || '')}
            ${field('access_minutes','number',row.access_minutes ?? '').replace('step="0.01"','step="1" max="1440"')}
            ${field('route_id','select',row.route_id || '',false,routeOptions)}
            ${field('notes','textarea',row.notes || '')}${field('is_default','checkbox',editing?Number(row.is_default)===1:sites.length===0)}
            ${field('active','checkbox',Number(row.active ?? 1)!==0)}</div><p class="office-hint">${esc(t.country_code_invalid)}</p><p class="office-hint">${esc(t.sites_route_hint)}</p>`;
        submit.hidden = false;
    }
    openModal(t.sites_manage,'',async data => {
        if (state === 'link') {
            const id=Number(data.existing_delivery_site_id);
            const point=(options.delivery_sites || []).find(site=>Number(site.id)===id);
            if(!point) throw Error(t.existing_site_choose);
            if(sites.some(site=>Number(site.delivery_site_id)===id)) throw Error(t.existing_site_already_added);
            update(await request(`/${officeId}/sites`,'POST',{delivery_site_id:id,name:point.name,
                postal_code:point.postal_code || '',city:point.city || '',is_default:sites.length===0,active:true}));
            return false;
        }
        if (state !== 'edit') return false;
        if(!data.name || !data.address) throw Error(t.sites_required);
        const payload = {...data, country:(data.country || '').toUpperCase(),
            route_id:data.route_id?Number(data.route_id):null,
            access_minutes:data.access_minutes===''?null:Number(data.access_minutes)};
        if (payload.country && !/^[A-Z]{2}$/.test(payload.country)) throw Error(t.country_code_invalid);
        if (['address','postal_code','city','country'].some(k => String(payload[k] || '') !== String(editing?.[k] || ''))) {
            Object.assign(payload,{place_id:'',latitude:null,longitude:null,street:'',street_number:''});
        }
        const result = await request(`/${officeId}/sites${editing?'/'+Number(editing.id):''}`,editing?'PATCH':'POST',payload);
        update(result);
        return false; // Keep the manager open and show the refreshed list + confirmation.
    });
    dialog.classList.add('office-edit-modal','office-sites-modal');
    renderList();
    return {click:async event => {
        const target = event.target.closest('[data-sites-action]'); if (!target || target.disabled) return;
        dialog.querySelector('[data-modal-feedback]').textContent = '';
        if (target.dataset.sitesAction === 'new') edit();
        if (target.dataset.sitesAction === 'edit') edit(Number(target.dataset.siteId));
        if (target.dataset.sitesAction === 'list') renderList();
        if (target.dataset.sitesAction === 'link') {
            state='link'; dialog.querySelector('form').requestSubmit();
        }
    }};
};
