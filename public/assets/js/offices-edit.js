window.OfficeEdit = function (config) {
    'use strict';
    const {t, esc, field, detail, options, request, openModal, fields, dialog, values, openSettings} = config;
    const office = detail.office;
    const sites = detail.sites || [];
    const contact = (detail.contacts || []).find(item => item.active !== false && Number(item.active) !== 0 && item.role === 'contact') || {};
    let selectedSite = sites.find(site => Number(site.is_default) === 1) || sites[0] || null;
    let logo = office.logo_url || office.logo_data_url || '', logoChanged = false, geoPlace = null, geoSequence = 0, geoTimer;
    const q = selector => fields.querySelector(selector);
    const qa = selector => [...fields.querySelectorAll(selector)];
    const section = (title, content) => `<section class="office-edit-section"><h3>${esc(title)}</h3><div class="office-edit-grid">${content}</div></section>`;
    const read = (title, value) => `<div class="office-edit-read"><span>${esc(title)}</span><strong>${esc(value === null || value === undefined || value === '' ? t.not_set : value)}</strong></div>`;
    const siteFields = () => `${field('address')}${field('postal_code')}${field('city')}${field('country','text','BE')}`;
    const routeChoices = [{value:'',label:t.choose},...(options.routes || []).map(route=>({value:route.id,label:route.name}))];
    const primaryOptions = [{value:'',label:t.edit_new_site},...sites.map(site=>({value:site.id,label:site.name || site.address || '#'+site.id}))];
    const commercial = read(t.segment,t['segment_'+office.segment] || office.segment) + read(t.payment_terms,office.payment_terms) + read(t.credit_limit,office.credit_limit) + read(t.webshop_discount_percent,office.webshop_discount_percent) + read(t.free_shipping_terms,office.free_shipping_terms);
    const days = values => (Array.isArray(values) ? values : []).map(day=>t['day_'+day]).filter(Boolean).join(', ');
    const html = section(t.edit_identity, `${field('name','text',office.name || '',true)}${read(t.status,t[office.status] || office.status)}${field('tax_number','text',office.tax_number || '',true)}<p class="office-wide office-hint">${esc(t.edit_identity_hint)}</p><div class="office-wide"><label>${esc(t.company_logo)}<input type="file" accept="image/png,image/jpeg,image/webp" data-edit-logo></label><img data-edit-logo-preview ${logo?'':'hidden'} alt="${esc(t.company_logo)}"><button type="button" class="btn btn-outline-secondary" data-edit-logo-remove>${esc(t.remove)}</button><p class="office-hint">${esc(t.logo_hint)}</p></div>${field('site_id','select',selectedSite?.id || '',false,primaryOptions)}`) +
        section(t.edit_coordinates, siteFields() + '<div class="office-wide office-geo-suggestions" data-edit-geo></div><p class="office-wide office-hint" data-edit-geo-status></p>') +
        section(t.contacts, `${field('contact_name','text',contact.name || office.contact_person || '',true)}${field('contact_phone','tel',contact.phone || '')}${field('contact_email','email',contact.email || office.contact_email || '',true)}`) +
        section(t.edit_delivery, `${field('route_id','select',selectedSite?.route_id || '',false,routeChoices)}<div data-edit-route-inheritance class="office-wide"></div><div class="office-wide"><span>${esc(t.edit_drop)}</span><div class="office-chips" data-edit-drop></div><p class="office-hint">${esc(t.edit_drop_hint)}</p></div>${field('delivery_notes','textarea',selectedSite?.notes || '')}`) +
        section(t.edit_billing, `<div class="office-wide"><label>${esc(t.billing_mode)}</label><div class="office-chips">${[{value:'person',label:t.person},{value:'company',label:t.company_pays}].map(item=>`<label><input type="radio" name="billing_mode" value="${item.value}" ${(office.billing_mode || 'person')===item.value?'checked':''}><span>${esc(item.label)}</span></label>`).join('')}</div></div><p class="office-wide office-hint">${esc(t.edit_billing_hint)}</p>`) +
        section(t.edit_commercial, commercial) +
        section(t.delivery_commitment, read(t.edit_window,[office.delivery_window_start,office.delivery_window_end].filter(Boolean).join(' – ')) + `<fieldset class="office-wide"><legend>${esc(t.delivery_days)}</legend><div class="office-chips">${[1,2,3,4,5,6,7].map(day=>`<label><input type="checkbox" data-edit-delivery-day value="${day}" ${(office.delivery_days || []).map(Number).includes(day)?'checked':''}><span>${esc(t['day_'+day])}</span></label>`).join('')}</div><p class="office-hint">${esc(t.edit_delivery_days_hint)}</p></fieldset>` + read(t.delivery_validation,t['validation_'+office.delivery_validation] || '') + `<button type="button" class="btn btn-outline-primary office-wide" data-edit-delivery-settings>${esc(t.edit_change_delivery)}</button>`) +
        section(t.departments, read(t.departments,(detail.departments || []).filter(item=>Number(item.active ?? 1)!==0).map(item=>item.name).join(', ')));
    openModal(t.edit_office,html,async () => {
        const data = values();
        const changedAddress = ['address','postal_code','city','country'].some(key=>String(data[key] || '')!==String(selectedSite?.[key] || (key==='country'?'BE':'')));
        const chosenDrop = q('[name=access_minutes]:checked');
        const site = {id:selectedSite?.id || null,name:selectedSite?.name || data.name,address:data.address,postal_code:data.postal_code,city:data.city,country:data.country,route_id:data.route_id?Number(data.route_id):null,access_minutes:chosenDrop?Number(chosenDrop.value):selectedSite?.access_minutes ?? null,notes:data.delivery_notes};
        if (geoPlace) Object.assign(site,{place_id:geoPlace.place_id,latitude:geoPlace.lat,longitude:geoPlace.lng,street:geoPlace.street,street_number:geoPlace.street_number});
        else if (changedAddress) Object.assign(site,{place_id:'',latitude:null,longitude:null,street:'',street_number:''});
        if (!site.address && (selectedSite || site.postal_code || site.city || site.route_id || site.notes)) throw Error(t.site_address_required);
        await request('/'+office.id+'/editor','PATCH',{office:{name:data.name,tax_number:data.tax_number,delivery_days:qa('[data-edit-delivery-day]:checked').map(input=>Number(input.value)),billing_mode:q('[name=billing_mode]:checked').value,...(logoChanged?{logo_data_url:logo || null}:{})},contact:{id:contact.id || null,name:data.contact_name,email:data.contact_email,phone:data.contact_phone},site:site.address?site:null});
    });
    dialog.classList.add('office-edit-modal');
    if (logo && (/^https:\/\//.test(logo) || /^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(logo))) q('[data-edit-logo-preview]').src=logo;
    function renderRoute() {
        const route=(options.routes || []).find(item=>Number(item.id)===Number(q('[name=route_id]').value));
        q('[data-edit-route-inheritance]').innerHTML=read(t.edit_inherited_days,days(route?.allowed_days)) + read(t.edit_inherited_cutoff,route?.cutoff_time) + `<p class="office-hint">${esc(t.edit_inherited_hint)}</p>`;
    }
    function fillSite() {
        for (const key of ['address','postal_code','city','country']) q('[name='+key+']').value=selectedSite?.[key] || (key==='country'?'BE':'');
        q('[name=route_id]').value=selectedSite?.route_id || ''; q('[name=delivery_notes]').value=selectedSite?.notes || '';
        const minutes=selectedSite?.access_minutes == null?null:Number(selectedSite.access_minutes);
        const durationOptions=[...new Set([5,10,15,...(minutes!==null?[minutes]:[])])];
        q('[data-edit-drop]').innerHTML=durationOptions.map(value=>`<label><input type="radio" name="access_minutes" value="${value}" ${value===(minutes ?? 5)?'checked':''}><span>${value} min</span></label>`).join('');
        geoPlace=null;geoSequence++;q('[data-edit-geo]').innerHTML='';q('[data-edit-geo-status]').textContent='';renderRoute();
    }
    fillSite();
    return {
        click: async event => {
            if (event.target.closest('[data-edit-delivery-settings]')) {dialog.close();openSettings();}
            if (event.target.closest('[data-edit-logo-remove]')) {logo='';logoChanged=true;q('[data-edit-logo-preview]').hidden=true;q('[data-edit-logo]').value='';}
            const picked=event.target.closest('[data-edit-place]');
            if (picked) {const sequence=++geoSequence;try {const result=await request('/geo/place?'+new URLSearchParams({id:picked.dataset.editPlace,lang:document.documentElement.lang || 'en'}));if(sequence!==geoSequence)return;if(!result.place?.verified)throw Error(t.geo_manual);geoPlace=result.place;for(const [key,value] of Object.entries({address:[geoPlace.street,geoPlace.street_number].filter(Boolean).join(' ') || geoPlace.formatted_address,postal_code:geoPlace.postal_code,city:geoPlace.city,country:geoPlace.country}))q('[name='+key+']').value=value || '';q('[data-edit-geo]').innerHTML='';q('[data-edit-geo-status]').textContent=t.geo_verified;}catch(error){if(sequence===geoSequence)q('[data-edit-geo-status]').textContent=t.geo_manual;}}
        },
        change: async event => {
            if(event.target.name==='site_id'){selectedSite=sites.find(site=>Number(site.id)===Number(event.target.value)) || null;fillSite();}
            if(event.target.name==='route_id')renderRoute();
            if(event.target.matches('[data-edit-logo]')){const file=event.target.files[0];if(!file)return;if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>8*1024*1024)throw Error(t.invalid_logo);const bitmap=await createImageBitmap(file);const factor=Math.min(1,600/Math.max(bitmap.width,bitmap.height));const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(bitmap.width*factor));canvas.height=Math.max(1,Math.round(bitmap.height*factor));canvas.getContext('2d').drawImage(bitmap,0,0,canvas.width,canvas.height);bitmap.close();logo=canvas.toDataURL('image/png');if(logo.length>800000)logo=canvas.toDataURL('image/webp',.85);if(logo.length>800000)throw Error(t.invalid_logo);logoChanged=true;q('[data-edit-logo-preview]').src=logo;q('[data-edit-logo-preview]').hidden=false;}
        },
        input: event => {
            if(['address','postal_code','city','country'].includes(event.target.name)){geoPlace=null;geoSequence++;clearTimeout(geoTimer);q('[data-edit-geo-status]').textContent='';q('[data-edit-geo]').innerHTML='';}
            if(event.target.name==='address'&&event.target.value.trim().length>=3){const query=event.target.value.trim(),sequence=geoSequence;geoTimer=setTimeout(async()=>{try{const result=await request('/geo/autocomplete?'+new URLSearchParams({query,country:q('[name=country]').value || 'BE',lang:document.documentElement.lang || 'en'}));if(sequence!==geoSequence)return;q('[data-edit-geo]').innerHTML=(result.suggestions || []).map(item=>`<button type="button" class="btn btn-outline-secondary" data-edit-place="${esc(item.id)}">${esc(item.label)}</button>`).join('');q('[data-edit-geo-status]').textContent=result.available===false?t.geo_manual:t.geo_choose;}catch(error){if(sequence===geoSequence)q('[data-edit-geo-status]').textContent=t.geo_manual;}},350);}
        },
    };
};
