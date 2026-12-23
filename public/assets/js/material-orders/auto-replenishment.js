/* Commande automatique SL Food (TEST) — dessine la proposition lue par AutoReplenishmentService.
 * Rien ne part sans le bouton « Valider » : la commande passe par l'envoi de l'assistant « Nouvelle commande ». */
(function () {
    'use strict';
    const root = document.getElementById('ar-root');
    const dataEl = document.getElementById('ar-data');
    if (!root || !dataEl) return;
    const D = JSON.parse(dataEl.textContent || '{}') || {};
    const T = JSON.parse((document.getElementById('ar-text') || {}).textContent || '{}') || {};
    const BASE = root.dataset.root || '';
    const CUR = root.dataset.currency || '€';
    const LOCALES = { fr: 'fr-BE', nl: 'nl-BE', pl: 'pl-PL', en: 'en-GB', it: 'it-IT' };
    const LOCALE = LOCALES[String(root.dataset.lang || 'fr').slice(0, 2).toLowerCase()] || 'fr-BE';

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const t = (key, vars) => String(T['auto_' + key] || key).replace(/\{(\w+)\}/g, (m, n) => (vars && n in vars ? vars[n] : m));
    const num = (v, max) => new Intl.NumberFormat(LOCALE, { maximumFractionDigits: max == null ? 1 : max }).format(Number(v) || 0);
    const money = v => new Intl.NumberFormat(LOCALE, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(v) || 0) + ' ' + CUR;
    const day = s => new Date(String(s).slice(0, 10) + 'T12:00:00');
    const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const fDay = s => new Intl.DateTimeFormat(LOCALE, { weekday: 'short', day: '2-digit', month: '2-digit' }).format(day(s));
    const fLong = s => new Intl.DateTimeFormat(LOCALE, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(day(s));
    const fTime = s => String(s).slice(11, 16);
    const addDays = (s, n) => { const d = day(s); d.setDate(d.getDate() + n); return ymd(d); };

    if (D.error) {
        root.innerHTML = `<div class="card ar-card"><div class="card-body"><h2 class="ar-h2">${esc(t('title'))} <span class="mo-test-tag">${esc(t('test_tag'))}</span></h2>
            <p class="ar-empty">${esc(t(D.error.replace(/^auto_/, '')))}</p>
            <a class="btn btn-outline-primary" href="${esc(BASE)}/material-orders/new">${esc(t('open_wizard'))}</a></div></div>`;
        return;
    }

    const lines = D.lines || [];
    const schedule = D.schedule || [];
    const first = schedule[0], second = schedule[1];
    const st = { qty: {}, open: {}, month: null, confirm: false, busy: false, msg: null, sent: false };
    lines.forEach(l => { st.qty[l.id_material] = l.proposed; });
    st.month = day(D.today); st.month.setDate(1);

    /** Tout se compte en pièces (unité de base) ; seule la commande est en emballages. */
    /** TF Buddy donne les unités en polonais (szt., opak.…) : on les affiche dans la langue de l'écran, kg, g, l, ml restent tels quels. */
    const UNITS = { szt: 'unit_szt', sztuk: 'unit_szt', sztuki: 'unit_szt', opak: 'unit_opak', op: 'unit_opak', kpl: 'unit_kpl', komplet: 'unit_kpl', para: 'unit_para', par: 'unit_para', but: 'unit_but', butelka: 'unit_but', kart: 'unit_kart', karton: 'unit_kart', worek: 'unit_worek', wor: 'unit_worek', rolka: 'unit_rolka', rol: 'unit_rolka' };
    const unitName = u => { const key = UNITS[String(u || '').toLowerCase().replace(/\.$/, '').trim()]; return key ? t(key) : String(u || ''); };
    const unitOf = l => (l.unit ? unitName(l.unit) : t('pieces'));
    const qtyOf = l => st.qty[l.id_material] || 0;
    const recv = l => qtyOf(l) * l.pack_size;
    const pcs = (l, v) => num(v) + ' ' + unitOf(l);
    const packWord = l => (l.has_pack ? t('pack_of', { n: num(l.pack_size), unit: unitOf(l) }) : unitOf(l));
    /** Ce qui reste juste avant la livraison suivante, en pièces : stock + en route + reçu − consommation prévue (estimation). */
    const rest = l => Math.round((l.stock + l.in_order + recv(l) - l.forecast) * 10) / 10;
    const stateOf = l => {
        const r = rest(l);
        if (r < l.minimum) return { key: 'low', label: t('state_low'), cls: 'is-danger' };
        if (l.forecast > 0 && r > l.minimum + l.forecast) return { key: 'high', label: t('state_high'), cls: 'is-warning' };
        return { key: 'ok', label: t('state_ok'), cls: 'is-success' };
    };
    const whyOf = l => {
        if (qtyOf(l) !== l.proposed) return t('why_changed', { n: num(l.proposed, 0) });
        if (l.proposed === 0) return t('why_enough');
        const calc = l.has_pack ? t('why_round', { need: pcs(l, l.need), n: num(l.proposed, 0), size: num(l.pack_size), got: pcs(l, l.proposed * l.pack_size) }) : t('why_cover');
        return (l.stock < l.minimum ? t('why_below_min') + ' · ' : '') + calc;
    };
    const totals = () => lines.reduce((a, l) => { a.packs += qtyOf(l); a.value += qtyOf(l) * (l.pack_price_net || 0); a.proposed += l.proposed; return a; }, { packs: 0, value: 0, proposed: 0 });

    /* ── Graphique d'un produit : stock estimé en fin de journée, de cette livraison à la suivante ── */
    function chart(l) {
        if (!first || !second) return '';
        const end = second.date;
        const rate = (D.period_days > 0 ? l.forecast / D.period_days : 0);
        const days = [];
        // Même période que le calcul de l'API : de cette livraison à la suivante, stock + en route + reçu au départ.
        let s = l.stock + l.in_order + recv(l);
        for (let d = first.date; d < end && days.length < 21; d = addDays(d, 1)) {
            const delivery = d === first.date;
            s = Math.max(0, s - rate);
            days.push({ d, s: Math.round(s * 10) / 10, delivery });
        }
        if (!days.length) return '';
        const W = 720, H = 190, top = 14, bottom = 34, left = 36;
        const max = Math.max(l.minimum, ...days.map(x => x.s), 1) * 1.15;
        const y = v => top + (H - top - bottom) * (1 - v / max);
        const step = (W - left - 8) / days.length;
        const bw = Math.min(34, step * 0.62);
        const bars = days.map((x, i) => {
            const cx = left + step * i + step / 2;
            const low = x.s < l.minimum;
            return `<g><rect x="${(cx - bw / 2).toFixed(1)}" y="${y(x.s).toFixed(1)}" width="${bw.toFixed(1)}" height="${Math.max(1, y(0) - y(x.s)).toFixed(1)}" rx="3" class="${low ? 'ar-bar-low' : 'ar-bar'}"><title>${esc(fDay(x.d))} · ${esc(num(x.s))} ${esc(unitOf(l))}</title></rect>
                <text x="${cx.toFixed(1)}" y="${H - 18}" class="ar-axis${x.delivery ? ' is-delivery' : ''}" text-anchor="middle">${esc(fDay(x.d))}</text>
                ${x.delivery ? `<text x="${cx.toFixed(1)}" y="${H - 4}" class="ar-axis is-delivery" text-anchor="middle">${esc(t('chart_delivery'))}</text>` : ''}</g>`;
        }).join('');
        const ym = y(l.minimum).toFixed(1);
        return `<figure class="ar-chart"><svg viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(t('chart_label', { name: l.name }))}">
            <line x1="${left}" x2="${W - 4}" y1="${y(0).toFixed(1)}" y2="${y(0).toFixed(1)}" class="ar-base"/>
            ${bars}
            <line x1="${left}" x2="${W - 4}" y1="${ym}" y2="${ym}" class="ar-min"/>
            <text x="${left - 6}" y="${(+ym + 4).toFixed(1)}" class="ar-axis" text-anchor="end">${esc(num(l.minimum))}</text></svg>
            <figcaption><span class="ar-key ar-key-bar"></span>${esc(t('chart_stock'))} <span class="ar-key ar-key-low"></span>${esc(t('chart_low'))} <span class="ar-key ar-key-min"></span>${esc(t('chart_min'))}
            <span class="ar-muted">· ${esc(t('chart_estimate'))}</span></figcaption></figure>`;
    }

    function detail(l) {
        const u = esc(unitOf(l));
        const s = stateOf(l);
        const rows = [
            [t('f_forecast', { from: fDay(first.date), to: fDay(addDays(second.date, -1)) }), num(l.forecast) + ' ' + u],
            [t('f_last_period'), l.used_last_period == null ? '—' : num(l.used_last_period) + ' ' + u],
            [t('f_stock'), num(l.stock) + ' ' + u],
            [t('f_in_order'), num(l.in_order) + ' ' + u],
            [t('f_minimum'), num(l.minimum) + ' ' + u],
            [t('f_need'), num(l.need) + ' ' + u],
            [t('f_pack'), packWord(l)],
            [t('f_proposed'), num(l.proposed, 0) + ' ' + t('packs') + ' · ' + t('rounded_up')],
            [t('f_ordered'), t('f_receive_calc', { n: num(qtyOf(l), 0), size: num(l.pack_size), got: num(recv(l)), unit: unitOf(l) }) + (qtyOf(l) !== l.proposed ? ' · ' + t('changed') : '')],
            [t('f_rest'), num(rest(l)) + ' ' + u],
        ];
        return `<div class="ar-detail" id="ar-detail-${l.id_material}">${chart(l)}
            <dl class="ar-figures">${rows.map(r => `<div><dt>${esc(r[0])}</dt><dd>${esc(r[1])}</dd></div>`).join('')}</dl>
            <p class="ar-state-msg ${s.cls}">${esc(t('msg_' + s.key))}</p></div>`;
    }

    function orderCard() {
        const tot = totals();
        const below = D.min_order_value > 0 && tot.value < D.min_order_value;
        const list = lines.map(l => {
            const open = !!st.open[l.id_material];
            const id = l.id_material;
            return `<div class="ar-row${open ? ' is-open' : ''}" role="listitem">
                <button type="button" class="ar-toggle" data-act="open" data-id="${id}" aria-expanded="${open}" aria-controls="ar-detail-${id}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg><span class="visually-hidden">${esc(t('show_detail'))}</span></button>
                <div class="ar-name"><strong>${esc(l.name)}</strong><small>${esc(l.category)} · ${esc(packWord(l))}</small></div>
                <div class="ar-num" data-label="${esc(t('col_stock'))}">${esc(pcs(l, l.stock))}</div>
                <div class="ar-num" data-label="${esc(t('col_forecast'))}">${esc(pcs(l, l.forecast))}</div>
                <div class="ar-num" data-label="${esc(t('col_need'))}">${esc(pcs(l, l.need))}</div>
                <div class="ar-stepper" data-label="${esc(t('col_receive'))}">
                    <button type="button" class="btn btn-outline-primary" data-act="minus" data-id="${id}" aria-label="${esc(t('less', { name: l.name }))}"${qtyOf(l) <= 0 || st.sent ? ' disabled' : ''}>−</button>
                    <input type="number" min="0" step="1" inputmode="numeric" class="form-control" data-act="qty" data-id="${id}" value="${qtyOf(l)}" aria-label="${esc(t('qty_of', { name: l.name }))}"${st.sent ? ' disabled' : ''}>
                    <button type="button" class="btn btn-outline-primary" data-act="plus" data-id="${id}" aria-label="${esc(t('more', { name: l.name }))}"${st.sent ? ' disabled' : ''}>+</button>
                    <small class="ar-pieces">${esc(t('eq_pieces', { got: pcs(l, recv(l)) }))}</small>
                </div>
                <div class="ar-why">${esc(whyOf(l))}</div>
                ${open ? detail(l) : ''}</div>`;
        }).join('');
        const action = st.sent
            ? `<p class="ar-done is-success">${esc(t('sent'))} <a href="${esc(BASE)}/material-orders/pending">${esc(t('see_pending'))}</a></p>`
            : `<div class="ar-actions">
                ${st.confirm
                    ? `<button type="button" class="btn btn-primary" data-act="send"${st.busy ? ' disabled' : ''}>${esc(st.busy ? t('sending') : t('confirm_send', { date: fDay(first.date) }))}</button>
                       <button type="button" class="btn btn-outline-primary" data-act="cancel"${st.busy ? ' disabled' : ''}>${esc(t('cancel'))}</button>`
                    : `<button type="button" class="btn btn-primary" data-act="validate"${tot.packs <= 0 || below ? ' disabled' : ''}>${esc(t('validate', { date: fDay(first.date) }))}</button>
                       <button type="button" class="btn btn-outline-primary" data-act="reset"${tot.packs === tot.proposed && lines.every(l => qtyOf(l) === l.proposed) ? ' disabled' : ''}>${esc(t('reset'))}</button>`}
                <p class="ar-muted">${esc(t('manual_note', { cutoff: fDay(first.cutoff) + ' · ' + fTime(first.cutoff) }))}</p></div>`;
        return `<div class="card ar-card"><div class="card-body">
            <h2 class="ar-h2">${esc(t('order_for', { date: fDay(first.date) }))}</h2>
            <p class="ar-muted">${esc(t('order_cover', { date: fDay(second.date) }))}</p>
            ${lines.length ? `<div class="ar-list" role="list">
                <div class="ar-head" aria-hidden="true"><span></span><span>${esc(t('col_product'))}</span><span>${esc(t('col_stock'))}</span><span>${esc(t('col_forecast'))}</span><span>${esc(t('col_need'))}</span><span>${esc(t('col_receive'))}</span><span>${esc(t('col_why'))}</span></div>
                ${list}
                <div class="ar-total"><span></span><strong>${esc(t('total'))}</strong><span></span><span></span><span></span><strong>${esc(num(tot.packs, 0))} ${esc(t('packs'))}</strong><strong>${esc(money(tot.value))}</strong></div></div>`
                : `<p class="ar-empty">${esc(t('no_lines'))}</p>`}
            ${below ? `<p class="ar-state-msg is-warning">${esc(t('below_min_order', { min: money(D.min_order_value) }))}</p>` : ''}
            ${st.msg ? `<p class="ar-state-msg ${st.msg.ok ? 'is-success' : 'is-danger'}" role="status">${esc(st.msg.text)}</p>` : ''}
            ${lines.length ? action : ''}
            <p class="ar-how"><strong>${esc(t('how_title'))}</strong> ${esc(t('how_text'))}</p>
        </div></div>`;
    }

    function recap() {
        if (!lines.length) return '';
        const rows = lines.map(l => {
            const s = stateOf(l);
            return `<tr><td class="ar-mat">${esc(l.name)}<small>${esc(unitOf(l))}</small></td><td>${esc(num(l.stock))}</td><td>${esc(num(l.in_order))}</td><td>${esc(num(l.forecast))}</td>
                <td>${esc(num(l.minimum))}</td><td>${esc(num(l.need))}</td><td>${esc(l.has_pack ? '× ' + num(l.pack_size) : '—')}</td><td><strong>${esc(num(l.proposed, 0))}</strong></td>
                <td>${qtyOf(l) !== l.proposed ? `<strong>${esc(num(qtyOf(l), 0))}</strong>` : '—'}</td><td>${esc(num(recv(l)))}</td>
                <td>${esc(num(rest(l)))}</td><td><span class="ar-state ${s.cls}">${esc(s.label)}</span></td></tr>`;
        }).join('');
        const tot = totals();
        return `<div class="card ar-card"><div class="card-body"><h2 class="ar-h2">${esc(t('recap_title'))}</h2>
            <div class="table-responsive"><table class="table ar-table"><thead><tr>
                <th scope="col">${esc(t('col_product'))}</th><th scope="col">${esc(t('col_stock'))}</th><th scope="col">${esc(t('col_in_order'))}</th><th scope="col">${esc(t('col_forecast'))}</th>
                <th scope="col">${esc(t('col_minimum'))}</th><th scope="col">${esc(t('col_need'))}</th><th scope="col">${esc(t('col_pack'))}</th><th scope="col">${esc(t('col_proposed'))}</th><th scope="col">${esc(t('col_changed'))}</th><th scope="col">${esc(t('col_received'))}</th><th scope="col">${esc(t('col_rest', { date: fDay(second.date) }))}</th><th scope="col">${esc(t('col_state'))}</th></tr></thead>
            <tbody>${rows}</tbody><tfoot><tr><td class="ar-mat">${esc(t('total'))}</td><td colspan="6"></td><td>${esc(num(tot.proposed, 0))}</td><td>${tot.packs !== tot.proposed ? esc(num(tot.packs, 0)) : '—'}</td><td colspan="3">${esc(money(tot.value))}</td></tr></tfoot></table></div>
            <p class="ar-muted">${esc(t('recap_note'))}</p></div></div>`;
    }

    function calendar() {
        const m = st.month;
        const y = m.getFullYear(), mo = m.getMonth();
        const startOffset = (new Date(y, mo, 1).getDay() + 6) % 7;
        const daysIn = new Date(y, mo + 1, 0).getDate();
        const byDate = {};
        schedule.forEach((s, i) => { (byDate[s.date] = byDate[s.date] || {}).possible = true; if (i === 0) byDate[s.date].next = true; });
        if (first) (byDate[first.cutoff.slice(0, 10)] = byDate[first.cutoff.slice(0, 10)] || {}).cutoff = first.cutoff;
        (D.orders || []).forEach(o => { const e = (byDate[o.date] = byDate[o.date] || {}); e[o.delivered ? 'delivered' : 'planned'] = (e[o.delivered ? 'delivered' : 'planned'] || 0) + o.value; });
        const names = [];
        for (let i = 0; i < 7; i++) names.push(new Intl.DateTimeFormat(LOCALE, { weekday: 'short' }).format(new Date(2027, 0, 4 + i)));
        let cells = '';
        for (let i = 0; i < startOffset; i++) cells += '<div class="ar-day is-out" aria-hidden="true"></div>';
        for (let n = 1; n <= daysIn; n++) {
            const d = ymd(new Date(y, mo, n));
            const e = byDate[d] || {};
            const cls = ['ar-day'];
            let label = '';
            if (d < D.today) cls.push('is-past');
            if (d === D.today) cls.push('is-today');
            if (e.delivered) { cls.push('is-delivered'); label = t('cal_delivered'); }
            else if (e.planned) { cls.push('is-planned'); label = t('cal_planned'); }
            else if (e.next) { cls.push('is-next'); label = t('cal_next', { n: num(totals().packs, 0) }); }
            else if (e.possible) { cls.push('is-possible'); label = t('cal_possible'); }
            if (e.cutoff) { cls.push('is-cutoff'); label = (label ? label + ' · ' : '') + t('cal_cutoff', { time: fTime(e.cutoff) }); }
            cells += `<div class="${cls.join(' ')}"><span class="ar-day-n">${n}</span>${label ? `<span class="ar-day-l">${esc(label)}</span>` : ''}</div>`;
        }
        const title = new Intl.DateTimeFormat(LOCALE, { month: 'long', year: 'numeric' }).format(m);
        const legend = [['is-next', t('leg_next')], ['is-possible', t('leg_possible')], ['is-planned', t('leg_planned')], ['is-delivered', t('leg_delivered')], ['is-today', t('leg_today')], ['is-cutoff', t('leg_cutoff')]];
        return `<div class="card ar-card"><div class="card-body">
            <div class="ar-cal-head"><h2 class="ar-h2">${esc(t('cal_title'))}</h2>
                <div class="ar-cal-nav"><button type="button" class="btn btn-outline-primary" data-act="prev" aria-label="${esc(t('cal_prev'))}">‹</button>
                <strong aria-live="polite">${esc(title)}</strong>
                <button type="button" class="btn btn-outline-primary" data-act="next" aria-label="${esc(t('cal_next_month'))}">›</button></div></div>
            <div class="ar-cal" role="grid">${names.map(x => `<div class="ar-dow" role="columnheader">${esc(x)}</div>`).join('')}${cells}</div>
            <p class="ar-legend">${legend.map(([c, l]) => `<span><i class="ar-sw ${c}"></i>${esc(l)}</span>`).join('')}</p>
            <p class="ar-muted">${esc(t('cal_rule', { days: (D.delivery_days || []).map(n => new Intl.DateTimeFormat(LOCALE, { weekday: 'long' }).format(new Date(2027, 0, 3 + n))).join(', '), hours: num(D.lead_time_hours, 0) }))}</p>
        </div></div>`;
    }

    function volumes() {
        const W = D.weeks || [];
        if (!W.length) return '';
        const max = Math.max(1, ...W.map(w => w.value), totals().value);
        const bars = W.map(w => `<div class="ar-vol"><span class="ar-vol-v">${esc(w.value ? num(w.value, 0) : '')}</span><span class="ar-vol-bar" style="height:${Math.round(110 * w.value / max)}px"></span><span class="ar-vol-l">${esc(w.label)}</span></div>`).join('')
            + `<div class="ar-vol is-proposed"><span class="ar-vol-v">${esc(num(totals().value, 0))}</span><span class="ar-vol-bar" style="height:${Math.round(110 * totals().value / max)}px"></span><span class="ar-vol-l">${esc(new Intl.DateTimeFormat(LOCALE, { day: '2-digit', month: '2-digit' }).format(day(first.date)))}</span></div>`;
        return `<div class="card ar-card"><div class="card-body"><h2 class="ar-h2">${esc(t('vol_title'))}</h2><p class="ar-muted">${esc(t('vol_sub', { cur: CUR }))}</p>
            <div class="ar-vols">${bars}</div>
            <p class="ar-legend"><span><i class="ar-sw is-vol"></i>${esc(t('vol_delivered'))}</span><span><i class="ar-sw is-next"></i>${esc(t('vol_proposed'))}</span></p></div></div>`;
    }

    function render() {
        const tot = totals();
        const focus = document.activeElement && document.activeElement.dataset ? { act: document.activeElement.dataset.act, id: document.activeElement.dataset.id } : null;
        root.innerHTML = `
        <div class="card ar-card ar-intro"><div class="card-body">
            <div><h2 class="ar-h1">${esc(t('title_supplier', { supplier: D.supplier.name }))} <span class="mo-test-tag">${esc(t('test_tag'))}</span></h2>
            <p class="ar-muted">${esc(t('intro', { date: fLong(D.today) }))}</p></div>
            <div class="ar-auto"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" disabled aria-describedby="ar-auto-hint"><span class="form-check-label">${esc(t('auto_send'))}</span></label>
            <small id="ar-auto-hint" class="ar-muted">${esc(t('auto_send_hint'))}</small></div>
        </div></div>
        <div class="ar-kpis">
            <div class="card ar-kpi"><span>${esc(t('k_next'))}</span><strong>${esc(fDay(first.date))}</strong><small>${esc(t('k_next_sub', { hours: num(D.lead_time_hours, 0) }))}</small></div>
            <div class="card ar-kpi"><span>${esc(t('k_cutoff'))}</span><strong>${esc(fDay(first.cutoff))} · ${esc(fTime(first.cutoff))}</strong><small>${esc(t('k_cutoff_sub'))}</small></div>
            <div class="card ar-kpi"><span>${esc(t('k_cover'))}</span><strong>${esc(fDay(second.date))}</strong><small>${esc(t('k_cover_sub', { n: D.period_days }))}</small></div>
            <div class="card ar-kpi"><span>${esc(t('k_total'))}</span><strong>${esc(num(tot.packs, 0))} ${esc(t('packs'))}</strong><small>${esc(money(tot.value))}${D.min_order_value > 0 ? ' · ' + esc(t('k_min_order', { min: money(D.min_order_value) })) : ''}</small></div>
        </div>
        ${orderCard()}
        ${recap()}
        <div class="ar-two">${calendar()}${volumes()}</div>`;
        if (focus && focus.act) {
            const el = root.querySelector(`[data-act="${focus.act}"]${focus.id ? `[data-id="${focus.id}"]` : ''}`);
            if (el && !el.disabled) el.focus();
        }
    }

    function setQty(id, v) {
        st.qty[id] = Math.max(0, Math.min(9999, Math.round(Number(v) || 0)));
        st.confirm = false; st.msg = null;
    }

    function send() {
        const items = lines.filter(l => qtyOf(l) > 0).map(l => ({
            id_material: l.id_material, supplier_sku: l.supplier_sku || null, catalog_position_id: l.catalog_position_id || null,
            material_name: l.name, pack_size_in_base_unit: l.pack_size, id_unit: l.id_unit || null,
            qty: qtyOf(l) * l.pack_size, qty_delivery_1: qtyOf(l) * l.pack_size, qty_delivery_2: 0, pack_price_net: l.pack_price_net,
        }));
        if (!items.length) return;
        st.busy = true; render();
        fetch(`${BASE}/ajax/material-suppliers/${encodeURIComponent(D.supplier.id)}/orders/new`, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ delivery_mode: 1, delivery_date: first.date, items, order_params: D.order_params }),
        }).then(r => r.json().catch(() => ({})).then(b => ({ ok: r.ok, b })))
            .then(({ ok, b }) => {
                if (ok && (b.ok || b.code === 200 || b.code === 201)) { st.sent = true; st.msg = null; }
                else st.msg = { ok: false, text: b.message || t('send_error') };
            })
            .catch(() => { st.msg = { ok: false, text: t('connection_error') }; })
            .finally(() => { st.busy = false; st.confirm = false; render(); });
    }

    root.addEventListener('click', e => {
        const b = e.target.closest('[data-act]');
        if (!b || b.disabled || b.tagName === 'INPUT') return;
        const id = b.dataset.id;
        switch (b.dataset.act) {
            case 'open': st.open[id] = !st.open[id]; break;
            case 'minus': setQty(id, (st.qty[id] || 0) - 1); break;
            case 'plus': setQty(id, (st.qty[id] || 0) + 1); break;
            case 'reset': lines.forEach(l => { st.qty[l.id_material] = l.proposed; }); st.confirm = false; st.msg = null; break;
            case 'validate': st.confirm = true; break;
            case 'cancel': st.confirm = false; break;
            case 'send': send(); return;
            case 'prev': st.month = new Date(st.month.getFullYear(), st.month.getMonth() - 1, 1); break;
            case 'next': st.month = new Date(st.month.getFullYear(), st.month.getMonth() + 1, 1); break;
            default: return;
        }
        render();
    });
    root.addEventListener('change', e => {
        const i = e.target.closest('input[data-act="qty"]');
        if (!i) return;
        setQty(i.dataset.id, i.value);
        render();
    });

    if (!first || !second) {
        root.innerHTML = `<div class="card ar-card"><div class="card-body"><p class="ar-empty">${esc(t('no_delivery_days'))}</p></div></div>`;
        return;
    }
    render();
})();
