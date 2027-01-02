/* Le modèle belge pour toutes les dates du Panel : jj/mm/aaaa, quelle que soit la langue du navigateur.
   Un champ natif (input[type=date], month, datetime-local) s'affiche dans la langue DU NAVIGATEUR : en
   anglais il écrit mm/jj/aaaa, en polonais jj.mm.aaaa. Le Panel reprend donc l'affichage et ne lui laisse
   que le calendrier. Le champ garde son élément, sa classe, son id, ses data-*, ses bornes min et max ;
   sa valeur reste AAAA-MM-JJ pour les écrans qui la lisent et pour les formulaires qui l'envoient.
   window.PanelDates donne la même forme aux dates que les vues écrivent elles-mêmes. */
(function () {
    'use strict';

    const VAL = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const p2 = n => String(n).padStart(2, '0');

    /* ── Écrire une date ────────────────────────────────────────────────────────────────────────────── */

    /** Une date à partir de ce que les vues tiennent : objet Date, horodatage, « AAAA-MM-JJ » ou « AAAA-MM-JJ hh:mm:ss ». */
    function dateDe(v) {
        if (v == null || v === '') { return null; }
        if (v instanceof Date) { return isNaN(v.getTime()) ? null : v; }
        if (typeof v === 'number') { const d = new Date(v); return isNaN(d.getTime()) ? null : d; }
        const t = String(v).trim();
        // Sans fuseau, la date est celle qui est écrite : midi, pour qu'aucun décalage ne la fasse changer de jour.
        const m = /^(\d{4})-(\d{2})(?:-(\d{2}))?(?:[T ](\d{2}):(\d{2})(?::\d{2}(?:\.\d+)?)?)?$/.exec(t);
        if (m) { return new Date(+m[1], +m[2] - 1, +(m[3] || 1), +(m[4] || 12), +(m[5] || 0)); }
        const d = new Date(t);
        return isNaN(d.getTime()) ? null : d;
    }
    /** 02/01/2027 */
    const jour = v => { const d = dateDe(v); return d ? p2(d.getDate()) + '/' + p2(d.getMonth() + 1) + '/' + d.getFullYear() : '—'; };
    /** 02/01 */
    const jourCourt = v => { const d = dateDe(v); return d ? p2(d.getDate()) + '/' + p2(d.getMonth() + 1) : '—'; };
    /** 01/2027 */
    const mois = v => { const d = dateDe(v); return d ? p2(d.getMonth() + 1) + '/' + d.getFullYear() : '—'; };
    /** 07:43 */
    const heure = v => { const d = dateDe(v); return d ? p2(d.getHours()) + ':' + p2(d.getMinutes()) : '—'; };
    /** 02/01/2027 07:43 */
    const jourHeure = v => { const d = dateDe(v); return d ? jour(d) + ' ' + heure(d) : '—'; };

    /* ── Les champs ─────────────────────────────────────────────────────────────────────────────────── */

    const GENRES = {
        date: { chiffres: 8, gabarit: 'jj/mm/aaaa', taille: 11 },
        month: { chiffres: 6, gabarit: 'mm/aaaa', taille: 8 },
        'datetime-local': { chiffres: 12, gabarit: 'jj/mm/aaaa hh:mm', taille: 17 },
    };
    const SELECTEUR = 'input[type="date"],input[type="month"],input[type="datetime-local"]';
    const VRAI = (a, m, j) => { const d = new Date(a, m - 1, j); return d.getFullYear() === a && d.getMonth() === m - 1 && d.getDate() === j; };

    /** « 02011970 » → « 02/01/1970 » : la forme belge, même à moitié tapée. */
    function masque(c, genre) {
        if (genre === 'month') { return c.slice(0, 2) + (c.length > 2 ? '/' + c.slice(2, 6) : ''); }
        let t = c.slice(0, 2) + (c.length > 2 ? '/' + c.slice(2, 4) : '') + (c.length > 4 ? '/' + c.slice(4, 8) : '');
        if (genre === 'datetime-local' && c.length > 8) { t += ' ' + c.slice(8, 10) + (c.length > 10 ? ':' + c.slice(10, 12) : ''); }
        return t;
    }
    /** Les chiffres tapés → la valeur du champ (AAAA-MM-JJ) ; vide si la date n'existe pas. */
    function versISO(c, genre) {
        if (genre === 'month') {
            const m = +c.slice(0, 2), a = +c.slice(2, 6);
            return m >= 1 && m <= 12 && a >= 1000 ? a + '-' + p2(m) : '';
        }
        const j = +c.slice(0, 2), m = +c.slice(2, 4), a = +c.slice(4, 8);
        if (!(m >= 1 && m <= 12) || !(a >= 1000) || !VRAI(a, m, j)) { return ''; }
        const d = a + '-' + p2(m) + '-' + p2(j);
        if (genre !== 'datetime-local') { return d; }
        const h = +c.slice(8, 10), mn = +c.slice(10, 12);
        return h <= 23 && mn <= 59 ? d + 'T' + p2(h) + ':' + p2(mn) : '';
    }
    /** La valeur du champ → la forme belge. */
    function deISO(v, genre) {
        const t = String(v || '');
        if (genre === 'month') { return /^\d{4}-\d{2}$/.test(t) ? t.slice(5, 7) + '/' + t.slice(0, 4) : ''; }
        const m = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/.exec(t);
        if (!m) { return ''; }
        const d = m[3] + '/' + m[2] + '/' + m[1];
        return genre === 'datetime-local' && m[4] ? d + ' ' + m[4] + ':' + m[5] : d;
    }

    const etat = el => el.pdate;
    const montrer = el => { const s = etat(el); VAL.set.call(el, deISO(s.valeur.value, s.genre)); };
    /** Le champ ne dit « change » qu'une fois la date entière, comme un champ de date ; celui que le navigateur
        envoie en quittant un champ de texte n'arrive donc pas jusqu'à l'écran, qui s'y redessinerait deux fois. */
    const dire = el => { const ev = new Event('change', { bubbles: true }); ev.pdate = true; el.dispatchEvent(ev); };
    const taire = ev => { if (!ev.pdate) { ev.stopPropagation(); ev.stopImmediatePropagation(); } };

    /** Ce qui est tapé devient la valeur dès que la date est entière ; tant qu'elle ne l'est pas, celle d'avant tient. */
    function poser(el, fini) {
        const s = etat(el), c = VAL.get.call(el).replace(/\D/g, '');
        if (!c.length) { if (s.valeur.value) { s.valeur.value = ''; dire(el); } return; }
        if (c.length < GENRES[s.genre].chiffres) { if (fini) { montrer(el); } return; }
        const v = versISO(c, s.genre);
        if (!v) { if (fini) { montrer(el); } return; }
        if (v !== s.valeur.value) { s.valeur.value = v; dire(el); }
        if (fini) { montrer(el); }
    }

    /** Le calendrier du navigateur, sur le champ : le champ porteur l'ouvre, invisible et hors du flux. */
    function calendrier(el) {
        const s = etat(el), r = el.getBoundingClientRect();
        for (const a of ['min', 'max', 'step']) { if (el.hasAttribute(a)) { s.porte.setAttribute(a, el.getAttribute(a)); } else { s.porte.removeAttribute(a); } }
        s.porte.value = s.valeur.value;
        s.porte.style.left = r.left + 'px'; s.porte.style.top = r.top + 'px';
        s.porte.style.width = r.width + 'px'; s.porte.style.height = r.height + 'px';
        try { s.porte.showPicker(); } catch (e) { /* le navigateur n'ouvre pas le calendrier : le champ se tape */ }
    }

    function reprendre(el) {
        const genre = el.getAttribute('type');
        if (!GENRES[genre] || el.pdate || el.classList.contains('pdate-porte') || el.classList.contains('flatpickr-input') || el.hasAttribute('data-pdate-non')) { return; }

        // La valeur que le formulaire envoie : un champ caché, que le navigateur ne contrôle jamais.
        const valeur = document.createElement('input');
        valeur.type = 'hidden';
        if (el.hasAttribute('name')) { valeur.name = el.getAttribute('name'); el.removeAttribute('name'); }
        valeur.value = VAL.get.call(el);
        // Le champ porteur n'est là que pour ouvrir le calendrier : « form » sans formulaire le met hors de tout envoi et de tout contrôle.
        const porte = document.createElement('input');
        porte.type = genre;
        porte.tabIndex = -1;
        porte.setAttribute('aria-hidden', 'true');
        porte.setAttribute('form', 'pdate-aucun');
        porte.className = 'pdate-porte';
        el.after(valeur, porte);

        el.pdate = { genre, valeur, porte };
        el.type = 'text';
        el.setAttribute('data-pdate', genre);
        el.setAttribute('inputmode', 'numeric');
        el.setAttribute('autocomplete', 'off');
        el.setAttribute('maxlength', String(GENRES[genre].gabarit.length));
        el.setAttribute('size', String(GENRES[genre].taille));
        el.setAttribute('placeholder', GENRES[genre].gabarit);
        Object.defineProperty(el, 'value', {
            configurable: true,
            get() { return valeur.value; },
            set(v) { valeur.value = String(v == null ? '' : v); montrer(el); },
        });
        montrer(el);

        el.addEventListener('keydown', ev => {
            if (ev.key === 'Backspace' && el.selectionStart === el.selectionEnd && el.selectionStart > 1 && /\D/.test(VAL.get.call(el).charAt(el.selectionStart - 1))) {
                ev.preventDefault();
                const t = VAL.get.call(el), i = el.selectionStart;
                VAL.set.call(el, t.slice(0, i - 2) + t.slice(i));
                el.setSelectionRange(i - 2, i - 2);
                el.dispatchEvent(new Event('input', { bubbles: true }));
            } else if (ev.key === 'ArrowDown' && ev.altKey) { ev.preventDefault(); calendrier(el); }
        });
        el.addEventListener('input', () => {
            const t = VAL.get.call(el), bout = el.selectionStart === t.length;
            const f = masque(t.replace(/\D/g, '').slice(0, GENRES[genre].chiffres), genre);
            if (f !== t) { VAL.set.call(el, f); if (bout) { el.setSelectionRange(f.length, f.length); } }
            poser(el, false);
        });
        // Le champ quitté se remet en forme hors de l'événement : l'écran qui se redessine l'enlève parfois du document.
        el.addEventListener('blur', () => setTimeout(() => { if (el.isConnected && document.activeElement !== el) { poser(el, true); } }, 0));
        el.addEventListener('mousedown', ev => {
            if (el.disabled || el.readOnly || ev.button !== 0) { return; }
            if (ev.clientX >= el.getBoundingClientRect().right - 24) { ev.preventDefault(); el.focus(); calendrier(el); }
        });
        el.addEventListener('change', taire, true);
        porte.addEventListener('change', ev => { ev.stopPropagation(); ev.stopImmediatePropagation(); }, true);
        porte.addEventListener('input', ev => { ev.stopPropagation(); valeur.value = porte.value; montrer(el); dire(el); });
    }

    /* Un formulaire remis à zéro reprend la valeur de départ ; un formulaire envoyé n'emporte pas un champ éteint. */
    document.addEventListener('reset', ev => {
        const form = ev.target;
        if (!form.querySelectorAll) { return; }
        setTimeout(() => form.querySelectorAll('input[data-pdate]').forEach(el => { if (el.pdate) { el.pdate.valeur.value = el.getAttribute('value') || ''; montrer(el); } }), 0);
    }, true);
    document.addEventListener('submit', ev => {
        const form = ev.target;
        if (!form.querySelectorAll) { return; }
        form.querySelectorAll('input[data-pdate]').forEach(el => { if (el.pdate) { el.pdate.valeur.disabled = el.disabled; } });
    }, true);

    const reprendreTout = n => {
        if (n.nodeType !== 1) { return; }
        if (n.matches && n.matches(SELECTEUR)) { reprendre(n); }
        if (n.querySelectorAll) { n.querySelectorAll(SELECTEUR).forEach(reprendre); }
    };

    window.panelDateLocale = 'fr-BE';
    window.PanelDates = { locale: 'fr-BE', jour, jourCourt, mois, heure, jourHeure, dateDe, reprendre: reprendreTout };

    new MutationObserver(lots => { for (const l of lots) { for (const n of l.addedNodes) { reprendreTout(n); } } })
        .observe(document.documentElement, { childList: true, subtree: true });
    document.addEventListener('DOMContentLoaded', () => reprendreTout(document.body));
})();
