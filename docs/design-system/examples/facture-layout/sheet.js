/* Rendu partagé des maquettes de facture : le fac-similé de la facture actuelle
   et les blocs de la feuille documents du Panel. Chargé après data.js. */
const F = window.FAC;
const eur = v => v.toLocaleString('fr-BE',{minimumFractionDigits:2,maximumFractionDigits:2}).replace(/\u202f|\u00a0/g,' ') + ' €';
const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;');

/* ───────── AVANT : page 1 de la facture actuelle ───────── */
function avant(){
  const rows = F.lignes.map((l,i)=>
    `<tr><td class="ix">${i+1}</td><td>${esc(l[0])}${l[6]?`<span class="sub">${esc(l[6])}</span>`:''}</td>`+
    `<td class="num">${esc(l[1])}</td><td class="num">${l[2].toFixed(2)}</td><td class="num">${l[3].toFixed(2)}</td>`+
    `<td class="num">${F.taux}%</td><td class="num">${l[4].toFixed(2)}</td><td class="num">${l[5].toFixed(2)}</td></tr>`).join('');
  return `<div class="sheet av">
    <div class="logo">L'ATELIER<span>SUCRÉ · SALÉ · À EMPORTER</span></div>
    <h1>Facture</h1>
    <table class="meta"><tr><td>Date de facture</td><td>01.01.2027</td></tr>
      <tr><td>Numero de facture</td><td>${F.numero}</td></tr></table>
    <table class="parties"><tr>
      <td><div class="lab">Émetteur</div><b>${esc(F.emetteur.nom)}</b>${esc(F.emetteur.adresse)}<br>${esc(F.emetteur.cp)}
        <div class="sm">Numéro TVA: BE0000.000.097<br>Téléphone: 000.00.00.00</div></td>
      <td><div class="lab">Acheteur</div><b>${esc(F.client.nom)}</b>${esc(F.client.adresse)}<br>${esc(F.client.cp)}
        <div class="sm">Numéro TVA: be0000000196</div></td></tr></table>
    <table class="t"><thead><tr><th class="ix">#</th><th>Produit</th><th class="num">Qté</th><th class="num">Remise HT</th>
      <th class="num">PU HT</th><th class="num">TVA</th><th class="num">Total net</th><th class="num">Total brut</th></tr></thead>
      <tbody>${rows}</tbody></table>
    <div class="cut"></div></div>`;
}

/* ───────── APRÈS : chrome commun de la feuille documents ───────── */
const head = `<table class="hd"><tr>
  <td><div class="brand">L'ATELIER<span>SUCRÉ · SALÉ · À EMPORTER</span></div></td>
  <td class="hd-r"><b>Facture</b>N° ${F.numero}</td></tr></table>`;

const foot = (n, page = 1) => `<div class="foot"><span>Atelier by Exemple - Corbais · Facture ${F.numero} · édité le 01/01/2027</span><span>Page ${page} / ${n}</span></div>`;

const parties = `<table class="parties"><tr>
  <td><div class="lab">Émetteur</div><b>${esc(F.emetteur.nom)}</b><br>${esc(F.emetteur.adresse)}<br>${esc(F.emetteur.cp)}<br>${esc(F.emetteur.tva)}<br>${esc(F.emetteur.tel)}</td>
  <td><div class="lab">Client</div><b>${esc(F.client.nom)}</b><br>${esc(F.client.adresse)}<br>${esc(F.client.cp)}<br>${esc(F.client.tva)}</td></tr></table>`;

const refs = `<table class="refs"><tr>
  <td><div class="lab">Date de facture</div><div class="v">${F.date}</div></td>
  <td><div class="lab">Échéance</div><div class="v">${F.echeance}</div></td>
  <td><div class="lab">Période</div><div class="v">25/11 → 28/12/2026</div></td>
  <td><div class="lab">À payer</div><div class="v">${eur(F.brut)}</div></td></tr></table>`;

const totaux = `<table class="tx">
  <tr><td>Total HT</td><td class="num">${eur(F.net)}</td></tr>
  <tr><td>TVA ${F.taux} % sur ${eur(F.net)}</td><td class="num">${eur(F.tva)}</td></tr>
  <tr class="du"><td>Total TTC</td><td class="num">${eur(F.brut)}</td></tr></table>`;

const pay = `<div class="pay"><div class="lab">Paiement</div><table>
  <tr><td class="k">Échéance</td><td>${F.echeance}</td><td class="k">IBAN</td><td>${F.iban}</td><td class="k">Banque</td><td>${F.banque}</td></tr>
  <tr><td class="k">Mode</td><td>${F.paiement}</td><td class="k">BIC</td><td>${F.bic}</td><td class="k">Communication</td><td>Facture ${F.numero}</td></tr>
</table></div>`;

/* ───────── la barre de sections : le lien amène la section sous la barre et lui donne le focus ───────── */
function autofocus(){
  const liens = [...document.querySelectorAll('.nav a')];
  liens.forEach(a => a.addEventListener('click', e => {
    e.preventDefault();
    const s = document.querySelector(a.getAttribute('href'));
    s.scrollIntoView({behavior:'smooth', block:'start'});
    s.focus({preventScroll:true});
    history.replaceState(null, '', a.getAttribute('href'));
  }));
  const io = new IntersectionObserver(es => es.forEach(en => {
    if (!en.isIntersecting) return;
    liens.forEach(a => a.classList.toggle('on', a.getAttribute('href') === '#' + en.target.id));
  }), {rootMargin:'-90px 0px -70% 0px'});
  document.querySelectorAll('section').forEach(s => io.observe(s));
  if (location.hash) {
    const s = document.querySelector(location.hash);
    if (s) { s.scrollIntoView(); s.focus({preventScroll:true}); }
  }
}
