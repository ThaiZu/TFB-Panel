/* The yearly report of a person: one request per month, the latest first; the table fills as the answers come in. */
(() => {
    const host = document.getElementById('employee-report');
    if (!host) return;
    const $ = name => host.querySelector(`[data-${name}]`);
    const { root, id, lastDay, currency } = host.dataset;
    const rate = parseFloat(host.dataset.rate) || null;
    const T = JSON.parse(host.dataset.texts);
    const locale = window.panelLocale || document.documentElement.lang || 'fr';
    const LAST_YEAR = +lastDay.slice(0, 4), FIRST_YEAR = LAST_YEAR - 4;
    /** The same limit as the server's, in one month: a few tickets rung up to help out do not make a seller. */
    const SELLER_TICKETS = 30, NOTES_SHOWN = 6, PARALLEL = 2;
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
    let months = {}, record = null, allNotes = false, run = 0, waiting = false, writing = false;

    async function read(path, query) {
        const answer = await fetch(`${root}/ajax/shop-dashboard/dashboard/equipe/personne/rapport${path}?${new URLSearchParams({ id, ...query })}`, { credentials: 'same-origin' });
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
        render();
    }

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

        const shown = allNotes ? notes : notes.slice(0, NOTES_SHOWN);
        $('ratings').innerHTML = !record ? `<span class="text-muted">${esc(T.loading)}</span>`
            : !record.lues ? `<span class="er-warn">${esc(T.not_read)}</span> <button type="button" class="btn btn-outline-secondary btn-sm" data-retry-notes>${esc(T.retry)}</button>`
            : !notes.length ? `<span class="text-muted">${esc(fill(T.no_rating, { year }))}</span>`
            : shown.map(n => `<div class="er-note" id="note-${n.id}" tabindex="-1"><span>${esc(day(n.date))}${n.de ? ` · ${esc(n.de)}` : ''}</span>${stars(n.note || 0)}<span>${esc(n.par || '')}</span>${n.mot ? `<p>${esc(n.mot)}</p>` : ''}</div>`).join('')
                + (shown.length < notes.length ? `<button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-all-notes>${esc(fill(T.show_all, { count: notes.length }))}</button>` : '');
    }

    host.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.year) {
            year += +button.dataset.year; allNotes = false;
            history.replaceState(null, '', `?year=${year}`);
            readMonths(monthsOf(year).filter(m => !months[m]));
        } else if ('retry' in button.dataset) {
            const list = monthsOf(year).filter(m => failed(m) || partial(m));
            list.forEach(m => delete months[m]);
            readMonths(list);
        } else if ('retryNotes' in button.dataset) { record = null; render(); readRecord(); }
        else if ('allNotes' in button.dataset) { allNotes = true; render(); }
        else if ('pdf' in button.dataset) pdf(button);
        else if (button.dataset.note) {
            allNotes = true; render();
            const note = document.getElementById(`note-${button.dataset.note}`);
            note.focus({ preventScroll: true }); note.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
    });

    readRecord();
    readMonths(monthsOf(year));
})();
