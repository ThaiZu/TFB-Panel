/* Team, tab « Pointages »: the clockings next to the planning, their corrections, the validation of a day.
   team.js draws the tabs around it and gives it its connection. */
(function () {
  'use strict';
  const esc = v => String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const mn = t => { const m = /^(\d{1,2})\s*[:h.]?\s*(\d{2})$/i.exec(String(t || '').trim()); return m && +m[1] < 24 && +m[2] < 60 ? 60 * +m[1] + +m[2] : null; };
  const hh = x => String(Math.floor(x / 60)).padStart(2, '0') + ':' + String(x % 60).padStart(2, '0');
  const du = x => Math.floor(x / 60) + ' h ' + String(x % 60).padStart(2, '0');
  const ini = n => String(n || '?').split(/\s+/).filter(Boolean).map(x => x[0]).slice(0, 2).join('').toUpperCase();
  const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const dt = s => new Date(s + 'T12:00:00');
  const plus = (s, n) => { const d = dt(s); d.setDate(d.getDate() + n); return ymd(d); };
  const lundiDe = s => plus(s, -((dt(s).getDay() + 6) % 7));
  const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  const maj = t => t[0].toUpperCase() + t.slice(1);
  const date = s => dt(s).getDate() + ' ' + MOIS[dt(s).getMonth()] + ' ' + dt(s).getFullYear();
  const long = s => maj(JOURS[dt(s).getDay()]) + ' ' + date(s);
  const court = s => maj(JOURS[dt(s).getDay()].slice(0, 3)) + ' ' + dt(s).getDate();
  const COCHE = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  const MOTIFS = [['oubli', 'Oubli'], ['panne', 'Panne'], ['erreur', 'Erreur']];
  // Le mot et la couleur de chaque état ; « ko » bloque la validation.
  const ETATS = { a_l_heure: ['À l’heure', 'ok'], retard: ['Retard', 'att'], hors_planning: ['Hors planning', 'att'], corrige: ['Corrigé', 'ok'], absence: ['Absence', 'nt'],
    en_cours: ['En cours', 'nt'], a_venir: ['À venir', 'nt'], pas_pointe: ['Pas pointé', 'ko'], depart_oublie: ['Départ oublié', 'ko'] };
  const NUIT_MAX = 960;

  const st = { shop: null, api: '', envoyer: null, el: null, vue: 'jour', jour: null, V: null, err: null, dit: null, f: null, occupe: false, op: null, n: 0 };

  /* ── TF Buddy ──────────────────────────────────────────────────────────────────────────────────────────────── */
  const debut = () => st.vue === 'jour' ? st.jour : lundiDe(st.jour);
  function lire(initial = false) {
    const n = ++st.n, p = new URLSearchParams({ shop: st.shop, du: debut(), jours: st.vue === 'jour' ? 1 : 7 });
    st.err = null;
    return window.DashTfb.fetch(st.api + '/dashboard/equipe/pointages?' + p, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => ({})).then(j => (r.ok && Array.isArray(j.jours) ? j : Promise.reject(new Error(j.error || 'HTTP ' + r.status)))))
      .then(V => {
        if (n !== st.n) return;
        // A terminal can already be on another day. Never replace an explicit date.
        if (initial && V.lu && V.aujourdhui && V.aujourdhui !== st.jour) {
          st.jour = V.aujourdhui;
          return lire();
        }
        st.V = V;
      }, e => { if (n === st.n) { st.V = null; st.err = e.message; } })
      // Une réponse qui arrive tiroir ouvert attend sa fermeture : elle effacerait ce qui se tape.
      .then(() => { if (n === st.n) { if (!st.f) { rendre(); } } });
  }
  /** Le même envoi garde son numéro tant que son issue est inconnue : TF Buddy ne le compte qu'une fois. */
  function numero(cle) {
    if (!st.op || st.op.cle !== cle) {
      const o = new Uint8Array(20); window.crypto.getRandomValues(o);
      st.op = { cle, id: Array.from(o, x => x.toString(16).padStart(2, '0')).join('') };
    }
    return st.op.id;
  }
  function envoyer(methode, chemin, corps) {
    const operation = numero(JSON.stringify([methode, chemin, corps]));
    return st.envoyer(methode, '/dashboard/equipe/pointages' + chemin, Object.assign({ operation }, corps)).then(r => { st.op = null; return r; }, e => {
      const j = e.j || null;
      // La session a expiré : le message de l'écran dit quoi faire.
      if (!j && e.code === 401) { e.dit = e.message; throw e; }
      // Sans réponse lisible, l'issue est inconnue ; un refus, lui, est définitif.
      const inconnue = !j || !j.error || !!j.incertain || !e.code || e.code === 500;
      if (!inconnue) { st.op = null; }
      e.dit = inconnue ? 'TF Buddy n’a pas répondu. Réessayez : rien ne sera compté deux fois.' : e.message + (j.detail ? ' (' + j.detail + ')' : '');
      e.relire = !!(j && j.relire && !inconnue);
      throw e;
    });
  }

  /* ── L'écran ───────────────────────────────────────────────────────────────────────────────────────────────── */
  const jourVu = () => st.V && st.vue === 'jour' ? st.V.jours[0] : null;
  const plage = L => L.map(s => s.de + '–' + s.a).join(', ');
  const corrigeable = J => !!(st.V.droits.corriger && J.statut === 'ouvert');
  const etat = l => { const e = ETATS[l.etat]; return e ? [e[0] + (l.etat === 'retard' ? ' ' + l.retard + ' min' : ''), e[1]] : ['–', 'nt']; };

  function rendre() {
    if (!st.el) { return; }
    const foyer = repere();
    const V = st.V, J = jourVu(), auj = V ? V.aujourdhui : ymd(new Date()), du0 = debut();
    const ici = st.vue === 'jour' ? st.jour === auj : du0 === lundiDe(auj);
    const finSemaine = plus(du0, 6);
    const debutSemaine = du0.slice(0, 4) !== finSemaine.slice(0, 4) ? date(du0)
      : du0.slice(0, 7) === finSemaine.slice(0, 7) ? dt(du0).getDate() : dt(du0).getDate() + ' ' + MOIS[dt(du0).getMonth()];
    const nav = `<span class="eqp-nav"><button type="button" class="btn btn--icon" data-ptg="pas" data-n="-1" aria-label="${st.vue === 'jour' ? 'Jour précédent' : 'Semaine précédente'}">‹</button><span>${st.vue === 'jour' ? long(st.jour) : 'Semaine du ' + debutSemaine + ' au ' + date(finSemaine)}</span><button type="button" class="btn btn--icon" data-ptg="pas" data-n="1" aria-label="${st.vue === 'jour' ? 'Jour suivant' : 'Semaine suivante'}">›</button>${ici ? '' : `<button type="button" class="btn btn--sm btn--ghost" data-ptg="auj">${st.vue === 'jour' ? 'Aujourd’hui' : 'Cette semaine'}</button>`}</span>`;
    const seg = `<div class="seg" role="group" aria-label="Affichage">${[['jour', 'Jour'], ['semaine', 'Semaine']].map(([k, t]) => `<button type="button" class="${st.vue === k ? 'is-on' : ''}" aria-pressed="${st.vue === k}" data-ptg="vue" data-v="${k}">${t}</button>`).join('')}</div>`;
    const acte = !J || !V.droits.valider || !J.lignes.length || J.date > auj ? '' : J.statut === 'ouvert'
      ? `<button type="button" class="btn btn--primary${st.occupe ? ' is-busy' : ''}" data-ptg="valider"${J.validable && !st.occupe ? '' : ' disabled'}>Valider le jour</button>`
      : J.statut === 'valide' ? `<button type="button" class="btn${st.occupe ? ' is-busy' : ''}" data-ptg="rouvrir"${st.occupe ? ' disabled' : ''}>Rouvrir</button>` : '';
    const valide = J && J.statut === 'valide' ? `<span class="ptg-valide" role="status">${COCHE}Jour validé</span>` : '';
    const revision = J?.revision === 'close_conflict' ? 'La caisse a fermé avant un départ corrigé. Les heures saisies ont été conservées. Vérifiez-les avant de valider.'
      : J?.revision === 'schedule_changed' ? 'Le planning a changé depuis la validation. Vérifiez les pointages du jour.' : '';
    const dits = (revision ? `<div class="eqp-err" role="status">${revision}</div>` : '') + (V && !V.lu ? `<div class="eqp-err${V.motif === 'absent' ? ' ptg-attend' : ''}" role="status">${esc(V.texte)}${V.motif === 'panne' ? ' ' + REESSAYER : ''}</div>` : '')
      + (V && V.nonLus.length ? `<div class="eqp-err" role="status">TF Buddy n’a pas rendu le planning de ${V.nonLus.map(court).join(', ')}. ${REESSAYER}</div>` : '')
      + (st.dit ? `<div class="eqp-flash ko" role="alert">${esc(st.dit)}</div>` : '');
    const corps = st.err ? `<div class="eqp-err" role="alert">Impossible de lire les pointages : ${esc(st.err)}. ${REESSAYER}</div>`
      : !V ? '<div class="eqp-attente">Lecture des pointages…</div>' : dits + (J ? rendJour(J) : rendSemaine(V));
    st.el.innerHTML = `<div class="ptg-corps"><div class="eqp-pbar">${nav}<span class="eqp-sp"></span>${seg}${valide}${acte}</div>${corps}</div>${rendTiroir()}`;
    const jour = st.el.querySelector('.ptg-sem thead [aria-current="date"]');
    if (jour) {
      const carte = jour.closest('.ptg-carte');
      const noms = carte.querySelector('th').offsetWidth;
      const colonne = jour.closest('th').getBoundingClientRect();
      carte.scrollLeft = colonne.left - carte.getBoundingClientRect().left + (colonne.width - carte.clientWidth - noms) / 2;
    }
    if (foyer) { viser(foyer); }
  }
  /** Le bouton qui a le foyer, pour le lui rendre après un nouveau dessin. */
  function repere() {
    const a = document.activeElement;
    if (!a || !st.el.contains(a) || !a.dataset.ptg) { return null; }
    return ['ptg', 'n', 'v', 'emp', 'id', 'd'].filter(k => a.dataset[k] != null).map(k => `[data-${k}="${a.dataset[k]}"]`).join('');
  }
  const REESSAYER = '<button type="button" class="linklike" data-ptg="relire">Réessayer</button>';

  function fin(s) {
    if (!s.a) { return null; }
    const end = mn(s.a) + (s.lendemain ? 1440 : 0);
    // During a clock rollback the displayed exit can precede the arrival.
    return end <= mn(s.de) && s.minutes > 0 ? mn(s.de) + s.minutes : end;
  }
  // A split shift is a suggestion, never a reason to invent hours for validation.
  function serviceLibre(l) {
    return l.services.find(p => !l.pointages.some(s => mn(s.de) < fin(p) && (fin(s) == null || fin(s) > mn(p.de))));
  }

  // The wall time alone is ambiguous even after validation, when the drawer is unavailable.
  function detailPassages(J, s) {
    if (!s.entree || (s.offsets ?? J.offsets)?.length < 2) { return ''; }
    const p = passages({ ...s, date: J.date, offsets: s?.offsets ?? J.offsets, occurrences: {} });
    return ['de', 'a'].map(k => !p[k].occurrence ? '' :
      `<span class="ptg-passage">${k === 'de' ? 'Arrivée' : 'Départ'} au ${p[k].occurrence === '1' ? '1er' : '2e'} passage</span>`).join('');
  }

  function rendJour(J) {
    const lu = st.V.lu, nb = (v, f) => v == null ? '–' : f ? f(v) : v;
    const tuiles = [['Prévu', nb(J.prevu, du), ''], ['Pointé', nb(J.pointe, du), ''], ['Retards', nb(J.retards), J.retards ? 'att' : ''], ['À corriger', nb(J.aCorriger), J.aCorriger ? 'ko' : '']]
      .map(([t, v, c]) => `<div class="card"><div class="ptg-t">${t}</div><div class="ptg-v ${c ? 'ptg-' + c : ''}">${v}</div></div>`).join('');
    // L'échelle : de 5 h à 20 h, élargie aux heures du jour ; les heures après minuit continuent à droite.
    const bornes = J.lignes.flatMap(l => l.services.concat(l.pointages).flatMap(s => [mn(s.de), fin(s)])).filter(x => x != null);
    const H0 = Math.min(300, ...bornes.map(x => Math.floor(x / 60) * 60)), H1 = Math.max(1200, ...bornes.map(x => Math.ceil(x / 60) * 60));
    const x = m => ((m - H0) / (H1 - H0) * 100).toFixed(2) + '%';
    const barre = (s, c) => { const a = mn(s.de), b = fin(s); return `<i class="${c}" style="left:${x(a)};width:${b == null ? '9px' : x(H0 + b - a)}"></i>`; };
    const pas = H1 - H0 > 1200 ? 360 : 180;
    const heures = []; for (let h = Math.ceil(H0 / pas) * pas; h < H1; h += pas) { if (h > H0) { heures.push(`<span style="left:${x(h)}">${h / 60 % 24} h${h >= 1440 ? ' +1' : ''}</span>`); } }
    const peut = corrigeable(J);
    const lignes = J.lignes.map(l => {
      const verifier = peut && l.complet && !l.reste && l.services.length > 1 && serviceLibre(l);
      const [mot, c] = verifier ? ['À vérifier', 'att'] : etat(l), d = l.complet && l.services.length ? l.minutes - l.prevu : l.complet ? l.minutes : null;
      const pointe = l.pointages.map(s => { const t = s.de + '–' + (s.a || '?') + (s.lendemain ? ' (lendemain)' : '');
        const heures = peut && (s.a || s.oublie) ? `<button type="button" class="ptg-h" data-ptg="ouvrir" data-emp="${l.employe}" data-id="${s.id}" aria-label="Corriger ${t} de ${esc(l.nom)}">${t}</button>` : t;
        const ancien = s.fuseau && s.fuseau !== st.V.fuseau ? `<span class="ptg-passage">${esc(s.fuseau)}</span>` : '';
        return heures + ancien + detailPassages(J, s); }).join('<br>') || '–';
      const ecart = d == null ? '–' : (d < 0 ? '−' : '+') + du(Math.abs(d));
      const detail = J.planLu ? `<span class="ptg-detail">Prévu ${plage(l.services) || '–'}${d == null ? '' : '<br>Écart ' + ecart}</span>` : '';
      const precisions = [];
      if (l.etat !== 'retard' && l.retard > 0) { precisions.push('Retard ' + l.retard + ' min'); }
      if (l.etat === 'corrige' && l.horsPlanning) { precisions.push('Hors planning'); }
      const indication = precisions.map(t => `<br><span class="ptg-att">${t}</span>`).join('');
      const mots = peut && l.etat === 'absence' ? `<button type="button" class="ptg-h" data-ptg="ouvrir" data-emp="${l.employe}" aria-label="Corriger l’absence de ${esc(l.nom)}">${mot}</button>` : mot;
      return `<tr><th scope="row"><span class="ptg-qui"><span class="eqp-av" aria-hidden="true">${esc(ini(l.nom))}</span><span>${esc(l.nom)}</span></span></th>
        <td class="ptg-l"><div class="ptg-b" aria-hidden="true">${l.services.map(s => barre(s, 'p')).join('')}${l.pointages.map(s => barre(s, s.oublie ? 'c ko' : 'c')).join('')}</div></td>
        <td class="ptg-g ptg-gris">${plage(l.services) || '–'}</td><td>${pointe}${detail}</td><td class="num ptg-g">${l.minutes == null ? '–' : du(l.minutes)}</td>
        <td class="num ptg-g ptg-gris">${ecart}</td>
        <td><div class="ptg-e"><span class="ptg-${c}">${mots}${indication}</span>${verifier ? `<button type="button" class="btn btn--sm ptg-corriger" data-ptg="ouvrir" data-emp="${l.employe}" aria-label="Ajouter un pointage de ${esc(l.nom)}">Ajouter</button>` : peut && c === 'ko' ? `<button type="button" class="btn btn--sm ptg-corriger" data-ptg="ouvrir" data-emp="${l.employe}" aria-label="Corriger le pointage de ${esc(l.nom)}">Corriger</button>` : ''}</div></td></tr>`;
    }).join('') || `<tr><td colspan="7" class="ptg-vide">${!J.planLu ? 'Planning non lu.' : lu ? 'Personne ce jour.' : 'Personne au planning ce jour.'}</td></tr>`;
    const ajout = peut && J.date <= st.V.aujourdhui && st.V.equipe?.length
      ? `<div class="ptg-ajout"><label for="ptg-personne">Pointage supplémentaire</label>
        <select class="input" id="ptg-personne"><option value="">Choisir une personne</option>${st.V.equipe.map(e => `<option value="${e.employe}">${esc(e.nom)}</option>`).join('')}</select>
        <button type="button" class="btn" data-ptg="ajouter" disabled>Ajouter un pointage</button></div>` : '';
    return `<div class="ptg-tuiles">${tuiles}</div><section class="card ptg-carte"><table class="ptg-tab"><thead><tr><th scope="col">Personne</th><th scope="col" class="ptg-l"><div class="ptg-ech" aria-hidden="true">${heures.join('')}</div></th><th scope="col" class="ptg-g">Prévu</th><th scope="col">Pointé</th><th scope="col" class="num ptg-g">Heures</th><th scope="col" class="num ptg-g">Écart</th><th scope="col">État</th></tr></thead><tbody>${lignes}</tbody></table></section>${ajout}`;
  }

  function rendSemaine(V) {
    const gens = new Map();
    V.jours.forEach((J, i) => J.lignes.forEach(l => { const g = gens.get(l.employe) || { nom: l.nom, prevu: 0, minutes: 0, L: [] }; g.L[i] = l; g.prevu += l.prevu; g.minutes += l.minutes || 0; gens.set(l.employe, g); }));
    const cel = l => { if (!l || !l.etat || l.etat === 'a_venir') { return '<td class="num ptg-nt">–</td>'; }
      const [mot, c] = etat(l), dit = c === 'ko' || l.etat === 'absence' || l.etat === 'en_cours';
      return `<td class="num ${dit ? 'ptg-' + c : ''}">${dit ? mot : du(l.minutes)}</td>`; };
    const lignes = [...gens.values()].sort((a, b) => a.nom.localeCompare(b.nom, 'fr')).map(g => `<tr><th scope="row">${esc(g.nom)}</th>${V.jours.map((J, i) => cel(g.L[i])).join('')}<td class="num ptg-gris">${du(g.prevu)}</td><td class="num">${V.lu ? du(g.minutes) : '–'}</td></tr>`).join('')
      || '<tr><td colspan="10" class="ptg-vide">Personne cette semaine.</td></tr>';
    const pied = V.jours.map(J => {
      const [t, c] = !J.lignes.length || J.date > V.aujourdhui || !J.statut ? ['–', 'nt'] : J.statut === 'valide' ? ['Validé', 'ok'] : J.aCorriger ? [J.aCorriger + ' à corriger', 'ko'] : J.enCours ? ['En cours', 'nt'] : J.planLu ? ['À valider', 'att'] : ['–', 'nt'];
      return `<td class="num">${t === '–' ? '<span class="ptg-nt">–</span>' : `<button type="button" class="ptg-h ptg-${c}" data-ptg="jour" data-d="${J.date}" aria-label="${long(J.date)} : ${t}">${t}</button>`}</td>`; }).join('');
    const somme = k => V.jours.reduce((a, J) => a + (J[k] || 0), 0);
    return `<p class="ptg-defiler">Faites défiler le tableau pour voir les autres jours et les totaux.</p><section class="card ptg-carte"><table class="ptg-tab ptg-sem"><thead><tr><th scope="col">Personne</th>${V.jours.map(J => `<th scope="col" class="num"><button type="button" class="eqp-jb"${J.date === st.jour ? ' aria-current="date"' : ''} data-ptg="jour" data-d="${J.date}">${court(J.date)}</button></th>`).join('')}<th scope="col" class="num">Prévu</th><th scope="col" class="num">Pointé</th></tr></thead><tbody>${lignes}</tbody><tfoot><tr><th scope="row" aria-label="État des jours et totaux"></th>${pied}<td class="num ptg-gris">${du(somme('prevu'))}</td><td class="num">${V.lu ? du(somme('pointe')) : '–'}</td></tr></tfoot></table></section>`;
  }

  /* ── Le tiroir d'une correction ────────────────────────────────────────────────────────────────────────────── */
  /** Les deux heures tapées : minutes travaillées (une nuit finit le lendemain), ou null. */
  // Resolve the shop wall clock independently of the browser time zone.
  function instants(f, minutes, demain = false) {
    if (minutes == null) { return []; }
    const wall = Date.parse(f.date + 'T00:00:00Z') / 1000 + (minutes + (demain ? 1440 : 0)) * 60;
    const offsets = f.offsets?.length ? f.offsets : [[0, 0]];
    const choices = offsets.map(([, offset]) => wall - offset).filter(t => {
      const row = offsets.filter(([from]) => from <= t).pop();
      return row && t + row[1] === wall;
    });
    return [...new Set(choices)].sort((a, b) => a - b);
  }
  function passages(f) {
    const a = mn(f.de), b = mn(f.a), starts = instants(f, a);
    let ends = instants(f, b);
    const fold = b < a && starts.length === 2 && ends.length === 2;
    const lendemain = b != null && b < a && !fold;
    if (lendemain) { ends = instants(f, b, true); }
    function pick(k, choices, original) {
      let i = k === 'de' && fold ? 0 : choices.length - 1;
      if (choices.length === 2) {
        const sameHour = choices.findIndex(t => Math.floor(t / 3600) === Math.floor(original / 3600));
        if (sameHour >= 0) { i = sameHour; }
        if (f.occurrences[k]) { i = +f.occurrences[k] - 1; }
      }
      const t = choices[i];
      return { time: original != null && Math.floor(original / 60) === t / 60 ? original : t,
        occurrence: choices.length === 2 ? String(i + 1) : null };
    }
    return { de: pick('de', starts, f.entree), a: pick('a', ends, f.sortie), lendemain };
  }
  function duree(f) {
    const { de, a, lendemain } = passages(f);
    if (de.time == null || a.time == null || a.time <= de.time || a.time - de.time > NUIT_MAX * 60) { return null; }
    return { minutes: Math.floor((a.time - de.time) / 60), lendemain };
  }
  function choixPassages(f) {
    const p = passages(f);
    return ['de', 'a'].map(k => !p[k].occurrence ? '' : `<label>${k === 'de' ? 'Arrivée' : 'Départ'} au changement d’heure
      <select class="input" data-occurrence="${k}"${f.occupe ? ' disabled' : ''}>
        <option value="1"${p[k].occurrence === '1' ? ' selected' : ''}>Premier passage</option>
        <option value="2"${p[k].occurrence === '2' ? ' selected' : ''}>Deuxième passage</option>
      </select></label>`).join('');
  }
  const pret = f => !f.occupe && (f.mode === 'absence' ? !f.deja : f.mode === 'heures' && !!duree(f) && !!f.motif);
  const ditDuree = f => { const d = duree(f); return d ? du(d.minutes) + (d.lendemain ? ', départ le lendemain' : '') : mn(f.de) != null && mn(f.a) != null ? 'Le départ doit suivre l’arrivée. Vérifiez le changement d’heure et la limite de 16 h.' : ''; };

  function ouvrir(emp, id, ajout = false) {
    const J = jourVu(), personne = st.V.equipe?.find(x => x.employe === emp);
    const l = J?.lignes.find(x => x.employe === emp) || (ajout && personne && { nom: personne.nom, pointages: [], services: [] });
    if (!l) { return; }
    const s = ajout ? null : l.pointages.find(x => x.id === id) || l.pointages.find(x => x.oublie) || null, P = l.services;
    st.dit = null;
    const heuresSeules = ajout || !!s || l.pointages.length > 0;
    const manque = serviceLibre(l);
    st.f = { emp, ajout, occurrences: {}, fuseau: s?.fuseau ?? st.V.fuseau, retour: id, heuresSeules, offsets: s?.offsets ?? J.offsets, entree: s?.entree, sortie: s?.sortie, nom: l.nom, prevu: plage(P) || 'non', date: J.date, id: s ? s.id : 0, version: s ? s.version : '', deja: l.etat === 'absence', mode: heuresSeules ? 'heures' : l.etat === 'absence' ? 'absence' : '',
      de: s ? s.de : manque?.de || '', a: s ? s.a || '' : manque?.a || '', motif: '', err: null, occupe: false };
    rendre(); viser(!heuresSeules ? '[data-ptg="mode"]' : !s || s.a ? '#ptg-de' : '#ptg-a');
  }
  function rendTiroir() {
    const f = st.f; if (!f) { return ''; }
    const choix = (quoi, L, on) => `<div class="ptg-choix" role="group" aria-label="${quoi === 'mode' ? 'Ce jour' : 'Motif'}">${L.map(([k, t]) => `<button type="button" class="btn${on === k ? ' is-on' : ''}" aria-pressed="${on === k}" data-ptg="${quoi}" data-v="${k}"${f.occupe ? ' disabled' : ''}>${t}</button>`).join('')}</div>`;
    const champ = (k, t) => `<label for="ptg-${k}">${t}<input class="input" id="ptg-${k}" data-ptg-h="${k}" value="${esc(f[k])}" inputmode="numeric" autocomplete="off" placeholder="--:--" maxlength="5"${f.occupe ? ' disabled' : ''}></label>`;
    return `<div class="eqp-voile ptg-voile" data-ptg="voile"><section class="ptg-tiroir" role="dialog" aria-modal="true" aria-labelledby="ptg-nom">
      <header><div><h2 id="ptg-nom">${esc(f.nom)}</h2><p>Prévu ${esc(f.prevu)}${f.fuseau ? ' · ' + esc(f.fuseau) : ''}</p></div><button type="button" class="btn ptg-x" data-ptg="fermer" aria-label="Fermer">×</button></header>
      ${f.heuresSeules ? '' : choix('mode', [['heures', 'A travaillé'], ['absence', 'Absence']], f.mode)}
      ${f.mode === 'heures' ? `<div class="ptg-heures">${champ('de', 'Arrivée')}${champ('a', 'Départ')}<div class="ptg-passages">${choixPassages(f)}</div><p id="ptg-duree" aria-live="polite">${ditDuree(f)}</p></div><div><p class="ptg-t">Motif</p>${choix('motif', MOTIFS, f.motif)}</div>` : ''}
      ${f.err ? `<p class="error" role="alert">${esc(f.err)}</p>` : ''}
      <button type="button" class="btn btn--primary ptg-enr${f.occupe ? ' is-busy' : ''}" data-ptg="enregistrer"${pret(f) ? '' : ' disabled'}>${f.occupe ? 'Enregistrement…' : 'Enregistrer'}</button>
    </section></div>`;
  }
  function viser(sel) { const n = st.el.querySelector(sel); if (n && !n.disabled) { n.focus(); if (n.select) { n.select(); } } }
  function fermer() {
    const f = st.f; if (!f || f.occupe) { return; }
    st.f = null; rendre(); viser(f.ajout ? '#ptg-personne' : `[data-ptg="ouvrir"][data-emp="${f.emp}"]${f.retour ? `[data-id="${f.retour}"]` : ':not([data-id])'}`);
  }
  function enregistrer() {
    const f = st.f; if (!f || !pret(f)) { return; }
    const heures = f.mode === 'heures' ? { de: hh(mn(f.de)), a: hh(mn(f.a)), motif: f.motif } : null;
    if (heures) {
      const p = passages(f);
      for (const k of ['de', 'a']) { if (p[k].occurrence) { heures['occurrence_' + k] = p[k].occurrence; } }
    }
    f.occupe = true; f.err = null; rendre();
    const envoi = !heures ? envoyer('POST', '/absence', { employe: f.emp, date: f.date }) : f.id
      ? envoyer('PATCH', '', Object.assign({ id: f.id, version: f.version, date: f.date }, heures)) : envoyer('POST', '', Object.assign({ employe: f.emp, date: f.date }, heures));
    envoi.then(() => { st.f = null; return lire().then(() => viser('.ptg-corriger, [data-ptg="valider"]:not(:disabled)')); }, e => {
      f.occupe = false;
      // Le jour a changé chez TF Buddy : on le relit, tiroir fermé, avec la raison.
      if (e.relire) { st.f = null; st.dit = e.dit; return lire(); }
      f.err = e.dit; rendre(); viser('[data-ptg="enregistrer"]');
    });
  }
  function changerJour(statut) {
    const J = jourVu(); if (!J || st.occupe) { return; }
    st.occupe = true; st.dit = null; rendre();
    envoyer('POST', '/jour', { date: J.date, version: J.version, statut }).then(() => { st.occupe = false; return lire(); }, e => {
      st.occupe = false; st.dit = e.dit; return e.relire ? lire() : rendre();
    }).then(() => viser('[data-ptg="rouvrir"], [data-ptg="valider"]:not(:disabled)'));
  }

  /* ── Les gestes ────────────────────────────────────────────────────────────────────────────────────────────── */
  function aller(ch) { Object.assign(st, ch, { V: null, f: null, dit: null }); rendre(); return lire(); }
  function clic(ev) {
    const b = ev.target.closest('[data-ptg]'); if (!b || !st.el.contains(b)) { return; }
    const k = b.dataset.ptg, f = st.f;
    if (k === 'voile') { if (ev.target === b) { fermer(); } return; }
    if (k === 'fermer') { fermer(); return; }
    if (k === 'enregistrer') { enregistrer(); return; }
    if (k === 'mode') { f.mode = b.dataset.v; f.err = null; rendre(); viser(f.mode === 'heures' ? '#ptg-de' : pret(f) ? '[data-ptg="enregistrer"]' : '[data-ptg="mode"][aria-pressed="true"]'); return; }
    if (k === 'motif') { f.motif = b.dataset.v; f.err = null; rendre(); viser(pret(f) ? '[data-ptg="enregistrer"]' : mn(f.de) == null ? '#ptg-de' : '#ptg-a'); return; }
    if (st.occupe) { return; }
    if (k === 'ouvrir') { ouvrir(+b.dataset.emp, +b.dataset.id || 0); }
    else if (k === 'ajouter') { ouvrir(+st.el.querySelector('#ptg-personne').value, 0, true); }
    else if (k === 'valider') { changerJour('valide'); }
    else if (k === 'rouvrir') { changerJour('ouvert'); }
    else if (k === 'relire') { aller({}); }
    else if (k === 'vue') { if (st.vue !== b.dataset.v) { aller({ vue: b.dataset.v }).then(() => viser(`[data-ptg="vue"][data-v="${st.vue}"]`)); } }
    else if (k === 'jour') { aller({ vue: 'jour', jour: b.dataset.d }).then(() => viser('[data-ptg="vue"][data-v="jour"]')); }
    else if (k === 'auj') { aller({ jour: st.V ? st.V.aujourdhui : ymd(new Date()) }).then(() => viser(`[data-ptg="vue"][data-v="${st.vue}"]`)); }
    else if (k === 'pas') { const n = +b.dataset.n; aller({ jour: plus(st.jour, st.vue === 'jour' ? n : 7 * n) }); }
  }
  function saisie(ev) {
    if (ev.target.id === 'ptg-personne') {
      st.el.querySelector('[data-ptg="ajouter"]').disabled = !ev.target.value;
      return;
    }
    const { ptgH: k, occurrence } = ev.target.dataset, f = st.f;
    if (!f || (!k && !occurrence)) { return; }
    f.err = null;
    if (occurrence) {
      f.occurrences[occurrence] = ev.target.value;
    } else {
      f[k] = ev.target.value;
      if (ev.type === 'change' && mn(f[k]) != null) { f[k] = ev.target.value = hh(mn(f[k])); }
      const box = st.el.querySelector('.ptg-passages');
      if (ev.type === 'input' || !box.childElementCount) { box.innerHTML = choixPassages(f); }
    }
    st.el.querySelector('#ptg-duree').textContent = ditDuree(f);
    st.el.querySelector('[data-ptg="enregistrer"]').disabled = !pret(f);
  }
  function touche(ev) {
    if (!st.f || !st.el || !st.el.isConnected) { return; }
    if (ev.key === 'Escape') { ev.preventDefault(); ev.stopImmediatePropagation(); fermer(); return; }
    if (ev.key === 'Enter' && ev.target.dataset && ev.target.dataset.ptgH) { ev.preventDefault(); saisie({ target: ev.target, type: 'change' }); if (pret(st.f)) { enregistrer(); } else { viser(ev.target.id === 'ptg-de' ? '#ptg-a' : '[data-ptg="motif"]'); } return; }
    if (ev.key !== 'Tab') { return; }
    const L = [...st.el.querySelectorAll('.ptg-tiroir :is(button, input, select):not(:disabled)')], i = L.indexOf(document.activeElement);
    if (L.length && (i < 0 || i === (ev.shiftKey ? 0 : L.length - 1))) { ev.preventDefault(); L[ev.shiftKey ? L.length - 1 : 0].focus(); }
  }
  document.addEventListener('keydown', touche, true);

  window.DashPointages = {
    racine(shop, o) {
      if (!st.el || st.shop !== String(shop)) {
        Object.assign(st, { shop: String(shop), api: o.apiBase, envoyer: o.envoyer, vue: 'jour', jour: o.date || ymd(new Date()), V: null, f: null, dit: null, op: null, occupe: false });
        st.el = document.createElement('div'); st.el.className = 'ptg';
        st.el.addEventListener('click', clic); st.el.addEventListener('input', saisie); st.el.addEventListener('change', saisie);
        rendre(); lire(!o.date);
      } else if (!st.f && !st.occupe) { lire(); }
      return st.el;
    },
    relire() { if (st.el && !st.f && !st.occupe) { lire(); } },
  };
})();
