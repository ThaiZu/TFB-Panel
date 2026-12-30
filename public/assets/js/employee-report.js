/* The yearly report of a person: one request per month, the latest first; the table fills as the answers come in. */
(() => {
    const host = document.getElementById('employee-report');
    if (!host) return;
    const $ = name => host.querySelector(`[data-${name}]`);
    const { root, id, lastDay, currency, csrf } = host.dataset;
    const rate = parseFloat(host.dataset.rate) || null;
    const T = JSON.parse(host.dataset.texts);
    const locale = window.panelLocale || document.documentElement.lang || 'fr';
    const LAST_YEAR = +lastDay.slice(0, 4), FIRST_YEAR = LAST_YEAR - 4;
    /** The same limit as the server's, in one month: a few tickets rung up to help out do not make a seller. */
    const SELLER_TICKETS = 30, NOTES_SHOWN = 5, TO_RATE_SHOWN = 4, PARALLEL = 2;
    /** Up to this many evaluations in a month stand one by one in the line of the year; the PDF does the same. */
    const MARKS = 3;

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
    const fill = (text, values) => text.replace(/\{(\w+)\}/g, (_, k) => values[k]);
    const number = (v, digits = 0) => v == null ? '—' : v.toLocaleString(locale, { minimumFractionDigits: digits, maximumFractionDigits: digits });
    const money = (v, digits = 0) => v == null ? '—' : `${number(v, digits)} ${currency}`;
    const monthName = m => new Date(`${m}-15T12:00:00`).toLocaleDateString(locale, { month: 'long' });
    const day = (d, month = 'short') => new Date(`${d}T12:00:00`).toLocaleDateString(locale, { day: 'numeric', month });
    const stars = n => `<span class="er-stars" role="img" aria-label="${number(n, Number.isInteger(n) ? 0 : 1)} / 5">${'★'.repeat(Math.round(n))}<i>${'★'.repeat(5 - Math.round(n))}</i></span>`;

    const asked = +new URLSearchParams(location.search).get('year');
    let year = asked >= FIRST_YEAR && asked <= LAST_YEAR ? asked : LAST_YEAR;
    /** `toRate`: the finished shifts of the last two weeks without a rating; null while they are read, false when they cannot be. */
    let toRate = null, allToRate = false, only = 0;
    /** The form that is open, and what was typed for each shift: another shift opened by mistake never costs a comment. */
    let form = null, said = '';
    const drafts = {};
    let arriving = location.hash === '#evaluations';
    let months = {}, record = null, allNotes = false, run = 0, waiting = false, writing = false;

    const API = `${root}/ajax/shop-dashboard/dashboard/equipe/personne`;
    async function read(path, query) {
        const answer = await fetch(`${API}/rapport${path}?${new URLSearchParams({ id, ...query })}`, { credentials: 'same-origin' });
        if (!answer.ok) throw new Error(answer.status);
        return answer.json();
    }

    const monthsOf = y => Array.from({ length: y === LAST_YEAR ? +lastDay.slice(5, 7) : 12 }, (_, i) => `${y}-${String(i + 1).padStart(2, '0')}`);
    const failed = m => months[m] === false;
    const partial = m => months[m] && (!months[m].planningLu || months[m].nonLus > 0);

    async function readMonths(list) {
        const mine = ++run, queue = [...list].reverse();
        waiting = true; render();
        await Promise.all(Array.from({ length: PARALLEL }, async () => {
            for (let m; mine === run && (m = queue.shift());) {
                const value = await read('/mois', { mois: m }).catch(() => false);
                if (mine !== run) return;
                months[m] = value; render();
            }
        }));
        if (mine === run) { waiting = false; render(); }
    }
    async function readRecord() {
        record = await read('', {}).catch(() => ({ lues: false, evaluations: [] }));
        render(); renderRatings();
        if (arriving) { arriving = false; show(document.getElementById('evaluations'), 'start'); }
    }
    async function readToRate() {
        toRate = null; renderRatings();
        const answer = await fetch(`${API}/evaluations?${new URLSearchParams({ id })}`, { credentials: 'same-origin' }).then(r => r.ok ? r.json() : null).catch(() => null);
        keepToRate(answer); renderRatings();
    }
    /** Without the ratings already given, or without a day of the planning, the list would ask for shifts that are rated or leave some out. */
    const keepToRate = answer => { toRate = answer?.lues && answer.joursLus >= 14 ? answer.aNoter : false; };

    /** Sums first, one division at the end: an average of monthly averages would weigh a quiet month like a busy one. */
    const SUMS = ['minutes', 'services', 'ca', 'tickets', 'caHeures', 'minutesVente'];
    const add = list => Object.fromEntries(SUMS.map(k => [k, list.reduce((t, x) => t + (x[k] || 0), 0)]));
    const perHour = x => x.minutesVente > 0 && x.caHeures > 0 ? x.caHeures / (x.minutesVente / 60) : null;
    const perTicket = x => x.tickets > 0 ? x.ca / x.tickets : null;
    const costOf = minutes => rate && minutes > 0 ? minutes / 60 * rate : null;
    const notesOf = prefix => (record?.evaluations || []).filter(n => n.date.startsWith(prefix));
    const average = notes => { const l = notes.filter(n => n.note != null); return l.length ? l.reduce((t, n) => t + n.note, 0) / l.length : null; };

    function tile(label, value, under = '') { return `<div class="fb-kpi"><div>${esc(label)}</div><strong>${value}</strong><small>${under}</small></div>`; }
    function against(mine, team, show) {
        if (mine == null || team == null) return '';
        const gap = Math.round((mine / team - 1) * 100);
        return `${esc(fill(T.vs_team, { value: show(team) }))} · <span class="${gap > 0 ? 'er-up' : gap < 0 ? 'er-down' : ''}">${gap > 0 ? '+' : gap < 0 ? '−' : ''}${Math.abs(gap)} %</span>`;
    }

    /** The line of the year: twelve months, the evaluations above them, and the best month of a seller. A mark leads to its evaluation. */
    function line(list, seller, notes) {
        const compared = seller ? list.filter(m => months[m] && months[m].tickets >= SELLER_TICKETS && perHour(months[m]) != null) : [];
        const best = compared.length > 1 && !waiting ? compared.reduce((a, b) => perHour(months[b]) > perHour(months[a]) ? b : a) : null;
        const tone = v => v >= 3.5 ? 'er-up' : v >= 2.5 ? 'mid' : 'er-down';
        const mark = (n, shown, digits, under, title) => `<button type="button" class="er-mark" data-note="${n.id}" title="${esc(title)}" aria-label="${esc(title)}"><span>${esc(under)}</span><b class="${tone(shown)}">${esc(number(shown, digits))}</b></button>`;
        return Array.from({ length: 12 }, (_, i) => `${year}-${String(i + 1).padStart(2, '0')}`).map(m => {
            const of = notes.filter(n => n.date.startsWith(m) && n.note != null).reverse(), mean = average(of);
            const marks = of.length > MARKS ? mark(of[of.length - 1], mean, 1, `× ${of.length}`, `${monthName(m)} · ${number(mean, 1)} / 5 · ${fill(T.rated, { count: of.length })}`)
                : of.map(n => mark(n, n.note, 0, +n.date.slice(8), [day(n.date, 'long'), `${n.note} / 5`, n.mot].filter(Boolean).join(' · '))).join('');
            const name = new Date(`${m}-15T12:00:00`).toLocaleDateString(locale, { month: 'short' });
            return `<li class="${list.includes(m) ? '' : 'er-later'}"><div class="er-marks">${marks}</div><div class="er-when"><span>${esc(name)}</span>${m === best ? `<small class="er-up">${esc(T.best)}</small>` : ''}</div></li>`;
        }).join('');
    }

    /** The PDF is written once the year is read: the server then has the sales of each day at hand. */
    async function pdf(button) {
        const asked = year;
        button.disabled = writing = true; $('pdf-error').textContent = '';
        try {
            const answer = await fetch(`${root}/employees/${id}/report/pdf?year=${asked}`, { credentials: 'same-origin' });
            if (!answer.ok || !(answer.headers.get('Content-Type') || '').startsWith('application/pdf')) throw new Error(answer.status);
            const url = URL.createObjectURL(await answer.blob()), link = document.createElement('a');
            link.href = url; link.download = (/filename="([^"]+)"/.exec(answer.headers.get('Content-Disposition')) || [])[1] || `rapport-${asked}.pdf`;
            document.body.append(link); link.click(); link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 60000);
        } catch { $('pdf-error').textContent = T.pdf_failed; }
        writing = false; button.disabled = waiting;
    }

    function render() {
        const list = monthsOf(year), got = list.map(m => months[m]).filter(Boolean);
        const total = add(got), team = add(got.map(x => x.equipe)), seller = got.some(x => x.tickets >= SELLER_TICKETS);
        const notes = notesOf(String(year)), rating = average(notes), cost2 = v => money(v, 2);
        $('year-label').textContent = year;
        host.querySelector('[data-year="-1"]').disabled = year <= FIRST_YEAR;
        host.querySelector('[data-year="1"]').disabled = year >= LAST_YEAR;

        $('pdf').disabled = waiting || writing;
        $('line').innerHTML = line(list, seller, notes);

        const hours = got.some(x => x.planningLu) ? number(total.minutes / 60) + ' h' : '—';
        const noteTile = tile(T.rating, rating == null ? '—' : number(rating, 1), rating == null ? '' : stars(rating) + ' ' + esc(fill(T.rated, { count: notes.length })));
        const tiles = $('tiles');
        tiles.classList.toggle('er-four', !seller);
        tiles.classList.toggle('er-wait', waiting);
        tiles.setAttribute('aria-busy', waiting);
        tiles.innerHTML = seller
            ? tile(T.sales, money(total.ca), `${number(total.tickets)} ${esc(T.tickets.toLowerCase())}`)
                + tile(T.sales_hour, money(perHour(total)), against(perHour(total), perHour(team), v => money(v)))
                + tile(T.ticket_avg, cost2(perTicket(total)), against(perTicket(total), perTicket(team), cost2))
                + tile(T.hours, hours, rate ? esc(`${T.cost.toLowerCase()} ${money(costOf(total.minutes))}`) : '') + noteTile
            : tile(T.hours, hours) + tile(T.shifts, got.some(x => x.planningLu) ? number(total.services) : '—') + tile(T.cost, money(costOf(total.minutes))) + noteTile;

        const columns = [
            [T.shifts, x => number(x.services)], [T.hours, x => number(x.minutes / 60, 1)], ...(rate ? [[T.cost, x => money(costOf(x.minutes))]] : []),
            ...(seller ? [[T.sales, x => money(x.ca)], [T.sales_hour, x => money(perHour(x))], [T.tickets, x => number(x.tickets)], [T.ticket_avg, x => cost2(perTicket(x))]] : []),
        ];
        const planned = [T.shifts, T.hours, T.cost];
        const planRead = got.some(x => x.planningLu);
        const cells = (x, m) => columns.map(([name, show]) => {
            const unread = m && (planned.includes(name) ? !x.planningLu : !x.ventesLues);
            const empty = m ? !unread && x.minutes === 0 && x.tickets === 0 : !planRead && planned.includes(name);
            return `<td class="text-end">${unread ? `<span class="er-warn">${esc(T.not_read)}</span>` : empty ? '—' : esc(show(x))}</td>`;
        }).join('');
        const noteCell = value => `<td class="text-end">${value == null ? '—' : number(value, 1)}</td>`;
        const row = m => {
            const x = months[m], head = `<td>${esc(monthName(m))}</td>`;
            if (x) return `<tr>${head}${cells(x, m)}${noteCell(average(notesOf(m)))}</tr>`;
            return `<tr>${head}<td class="text-end ${failed(m) ? 'er-warn' : 'text-muted'}" colspan="${columns.length}">${esc(failed(m) ? T.not_read : T.loading)}</td>${noteCell(average(notesOf(m)))}</tr>`;
        };
        const teamRow = `<tr><td>${esc(T.team)}</td>${columns.map(([name]) => `<td class="text-end">${name === T.sales_hour ? money(perHour(team)) : name === T.ticket_avg ? cost2(perTicket(team)) : ''}</td>`).join('')}<td></td></tr>`;
        $('table').innerHTML = `<thead><tr><th>${esc(T.month)}</th>${columns.map(([name]) => `<th class="text-end">${esc(name)}</th>`).join('')}<th class="text-end">${esc(T.rating)}</th></tr></thead>
            <tbody>${list.map(row).join('')}</tbody>
            <tfoot class="${waiting ? 'er-wait' : ''}"><tr><td>${esc(T.total)}</td>${cells(total)}${noteCell(rating)}</tr>${seller ? teamRow : ''}</tfoot>`;

        const again = waiting ? [] : list.filter(m => failed(m) || partial(m)), days = got.reduce((t, x) => t + x.nonLus, 0);
        $('unread').innerHTML = again.length ? `<span>${esc(again.some(failed) || !days ? `${T.not_read} : ${again.map(monthName).join(', ')}` : fill(T.unread_days, { count: days }))}</span><button type="button" class="btn btn-outline-secondary btn-sm" data-retry>${esc(T.retry)}</button>` : '';
        $('namesake').hidden = !(seller && record?.homonyme);
        const outside = got.reduce((t, x) => t + (x.planningLu ? x.ca - x.caHeures : 0), 0), end = year === LAST_YEAR ? lastDay : `${year}-12-31`;
        $('basis').innerHTML = [fill(T.basis, { date: day(end, 'long') }), seller ? T.sales_basis : '', rate ? T.cost_basis : '', seller && outside >= 1 ? fill(T.outside, { amount: money(outside) }) : ''].filter(Boolean).map(t => `<span>${esc(t)}</span>`).join('');
    }

    const show = (element, block = 'center') => { element.focus({ preventScroll: true }); element.scrollIntoView({ block, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); };
    const when = n => new Date(`${n.date}T12:00:00`).toLocaleDateString(locale, { weekday: 'short', day: 'numeric', month: 'short' });
    const hoursOf = n => n.de ? `${n.de}${n.a ? `–${n.a}` : ''}` : '';
    const moment = n => `<span class="er-moment">${esc(when(n))} <small>${esc(hoursOf(n))}</small></span>`;
    /** TF Buddy takes a correction up to a year later. */
    const editable = n => n.service > 0 && n.date > `${+lastDay.slice(0, 4) - 1}${lastDay.slice(4)}`;
    const rate5 = (shift, value) => `<span class="er-rate" role="group" aria-label="${esc(T.rating)}">${[1, 2, 3, 4, 5].map(k => `<button type="button" data-star="${k}" data-shift="${shift.service}" data-value="${value}" aria-pressed="${k === value}" aria-label="${k} / 5" class="${k <= value ? 'on' : ''}">★</button>`).join('')}</span>`;

    function formOf(shift) {
        const draft = drafts[shift.service], off = form.busy ? ' disabled' : '';
        const problem = form.problem ? `<p class="er-warn" role="alert">${esc(form.problem)}${form.unsure ? ` <button type="button" class="btn btn-outline-secondary btn-sm" data-reread>${esc(T.reread)}</button>` : ''}</p>` : '';
        const actions = form.removing
            ? `<span class="er-ask">${esc(T.delete_ask)}</span><button type="button" class="btn btn-outline-danger btn-sm" data-remove${off}>${esc(T.delete)}</button><button type="button" class="btn btn-outline-secondary btn-sm" data-keep${off}>${esc(T.cancel)}</button>`
            : `<button type="button" class="btn btn-primary btn-sm" data-save${draft.note ? off : ' disabled'}>${esc(T.save)}</button><button type="button" class="btn btn-outline-secondary btn-sm" data-cancel${off}>${esc(T.cancel)}</button>${form.id ? `<button type="button" class="btn btn-outline-danger btn-sm er-end" data-ask-remove title="${esc(T.delete)}" aria-label="${esc(T.delete)}"${off}><i class="bi bi-trash"></i></button>` : ''}`;
        return `<div class="er-note er-open" id="shift-${shift.service}" aria-busy="${!!form.busy}"><div class="er-row">${moment(shift)}${rate5(shift, draft.note)}</div>
            <textarea class="form-control" rows="2" maxlength="500" data-word placeholder="${esc(T.word)}" aria-label="${esc(T.word)}"${off}>${esc(draft.mot)}</textarea>${problem}<div class="er-row er-do">${actions}</div></div>`;
    }

    /** On its own: a month that comes in must not redraw the comment being typed. */
    function renderRatings() {
        const notes = notesOf(String(year)), current = year === LAST_YEAR;
        const reread = (name, text = T.not_read) => `<div class="er-row"><span class="er-warn">${esc(text)}</span><button type="button" class="btn btn-outline-secondary btn-sm" data-${name}>${esc(T.retry)}</button></div>`;
        const more = (name, count) => `<button type="button" class="btn btn-outline-secondary btn-sm er-more" data-${name}>${esc(fill(T.show_all, { count }))}</button>`;

        const typing = document.activeElement === word() && word(), caret = typing && [typing.selectionStart, typing.selectionEnd];

        const asks = current && record?.lues && (!toRate || toRate.length > 0), due = toRate || [];
        const dueShown = allToRate ? due : due.filter((s, i) => i < TO_RATE_SHOWN || form?.service === s.service);
        $('to-rate').hidden = !asks;
        $('to-rate').innerHTML = !asks ? '' : `<h5>${esc(T.to_rate)}</h5>` + (toRate === null ? `<span class="text-muted">${esc(T.loading)}</span>` : toRate === false ? reread('retry-due')
            : dueShown.map(s => form?.service === s.service ? formOf(s) : `<div class="er-note" id="shift-${s.service}"><div class="er-row">${moment(s)}${rate5(s, 0)}</div></div>`).join('') + (dueShown.length < due.length ? more('all-due', due.length) : ''));
        $('two').classList.toggle('er-one', !asks);

        const counts = [5, 4, 3, 2, 1].map(k => [k, notes.filter(n => n.note === k).length]);
        if (only && !notes.some(n => n.note === only)) only = 0;
        const kept = only ? notes.filter(n => n.note === only) : notes, shown = allNotes || only ? kept : kept.filter((n, i) => i < NOTES_SHOWN || form?.id === n.id);
        const filter = notes.length > NOTES_SHOWN ? `<div class="er-filter" role="group" aria-label="${esc(T.rating)}">${counts.map(([k, count]) => `<button type="button" data-only="${k}" aria-pressed="${only === k}"${count ? '' : ' disabled'} aria-label="${k} / 5 : ${count}"><span>${k} <i>★</i></span><b>${count}</b></button>`).join('')}</div>` : '';
        const row = n => form?.id === n.id ? formOf(n) : `<div class="er-note" id="note-${n.id}" tabindex="-1"><div class="er-row">${moment(n)}${n.note == null ? '—' : stars(n.note)}<span class="er-by">${esc(n.par || '')}</span>${editable(n) ? `<button type="button" class="btn btn-outline-secondary btn-sm" data-edit="${n.id}" title="${esc(T.edit)}" aria-label="${esc(`${T.edit} · ${when(n)}`)}"><i class="bi bi-pencil"></i></button>` : ''}</div>${n.mot ? `<p>${esc(n.mot)}</p>` : ''}</div>`;
        $('ratings').innerHTML = (asks ? `<h5>${esc(T.given)}</h5>` : '') + (!record ? `<span class="text-muted">${esc(T.loading)}</span>` : !record.lues ? reread('retry-notes')
            : !notes.length ? `<span class="text-muted">${esc(fill(T.no_rating, { year }))}</span>` : filter + shown.map(row).join('') + (shown.length < kept.length ? more('all-notes', kept.length) : ''));
        $('said').textContent = said;
        if (typing && word()) { word().focus({ preventScroll: true }); word().setSelectionRange(...caret); }
    }

    const shiftOf = service => (toRate || []).find(s => s.service === service) || record.evaluations.find(n => n.service === service);
    const word = () => host.querySelector('[data-word]');
    function open(service, note) {
        const given = record.evaluations.find(n => n.service === service);
        drafts[service] ??= { note: given?.note || 0, mot: given?.mot || '' };
        if (note) drafts[service].note = note;
        form = { service, id: given?.id || 0 }; said = '';
        renderRatings(); word().focus({ preventScroll: true }); word().setSelectionRange(9999, 9999);
        document.getElementById(`shift-${service}`).scrollIntoView({ block: 'nearest' });
    }
    /** Saves or removes, then shows what TF Buddy holds; a refusal keeps what was typed. */
    async function send(method, body, done) {
        const mine = form, next = method === 'POST' && !mine.id;
        Object.assign(mine, { busy: true, problem: '', unsure: false }); renderRatings();
        let code = 0, answer = null;
        try {
            const r = await fetch(`${API}/evaluation`, { method, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ id: +id, ...body }) });
            code = r.status; answer = await r.json();
        } catch { /* no answer: the outcome is not known */ }
        mine.busy = false;
        // `ok` alone says it is written: the list read after it can fail with its own code.
        if (!answer?.ok) {
            mine.unsure = !answer || !!answer.incertain || code === 500 || code === 504; mine.removing = false;
            mine.problem = mine.unsure ? T.save_unsure : code === 403 ? T.save_refused : T.save_failed;
            renderRatings(); word()?.focus({ preventScroll: true });
            return;
        }
        delete drafts[mine.service]; form = null; said = done;
        // The rating is saved; when the list does not come back with it, it is read again rather than shown empty.
        if (answer.lues) { record.evaluations = answer.evaluations; keepToRate(answer); } else { readRecord(); readToRate(); }
        render(); renderRatings();
        (next && host.querySelector('[data-to-rate] [data-star]') || document.getElementById('evaluations')).focus({ preventScroll: true });
    }

    host.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || form?.busy && !('retry' in button.dataset || 'pdf' in button.dataset)) return;
        if (button.dataset.year) {
            year += +button.dataset.year; allNotes = false;
            form = null; only = 0; said = '';
            history.replaceState(null, '', `?year=${year}`); renderRatings();
            readMonths(monthsOf(year).filter(m => !months[m]));
        } else if ('retry' in button.dataset) {
            const list = monthsOf(year).filter(m => failed(m) || partial(m));
            list.forEach(m => delete months[m]);
            readMonths(list);
        } else if ('retryNotes' in button.dataset) { record = null; renderRatings(); readRecord(); readToRate(); }
        else if ('retryDue' in button.dataset) readToRate();
        else if ('allNotes' in button.dataset) { allNotes = true; renderRatings(); }
        else if ('allDue' in button.dataset) { allToRate = true; renderRatings(); }
        else if (button.dataset.only) { only = only === +button.dataset.only ? 0 : +button.dataset.only; const k = button.dataset.only; renderRatings(); host.querySelector(`[data-only="${k}"]`)?.focus({ preventScroll: true }); }
        else if (button.dataset.star) open(+button.dataset.shift, +button.dataset.star);
        else if (button.dataset.edit) open(record.evaluations.find(n => n.id === +button.dataset.edit).service);
        else if ('save' in button.dataset) { const s = shiftOf(form.service), d = drafts[form.service]; send('POST', { service: s.service, date: s.date, note: d.note, mot: d.mot.trim() }, T.saved); }
        else if ('askRemove' in button.dataset || 'keep' in button.dataset) { form.removing = 'askRemove' in button.dataset; renderRatings(); host.querySelector(form.removing ? '[data-keep]' : '[data-ask-remove]').focus({ preventScroll: true }); }
        else if ('remove' in button.dataset) send('DELETE', { evaluation: form.id }, T.deleted);
        else if ('cancel' in button.dataset) {
            const { service, id: given } = form; delete drafts[service]; form = null; renderRatings();
            host.querySelector(given ? `[data-edit="${given}"]` : `[data-star][data-shift="${service}"]`)?.focus({ preventScroll: true });
        } else if ('reread' in button.dataset) { form = null; record = null; renderRatings(); readRecord(); readToRate(); }
        else if ('pdf' in button.dataset) pdf(button);
        else if (button.dataset.note) { allNotes = true; only = 0; form = form?.id ? null : form; renderRatings(); show(document.getElementById(`note-${button.dataset.note}`)); }
    });
    host.addEventListener('input', event => { if ('word' in event.target.dataset) drafts[form.service].mot = event.target.value; });
    const unsaved = ([service, draft]) => { const given = record?.evaluations.find(n => n.service === +service); return draft.note !== (given?.note || 0) || draft.mot.trim() !== (given?.mot || ''); };
    addEventListener('beforeunload', event => { if (form?.busy || Object.entries(drafts).some(unsaved)) event.preventDefault(); });

    readToRate();
    readRecord();
    readMonths(monthsOf(year));
})();
