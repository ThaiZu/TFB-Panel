/* Le choix des colonnes d'un tableau : un bouton « Colonnes », la liste des cases, et le choix gardé sur cet ordinateur.
   Partagé par Analyse › Tous les produits et Production › Ventes et commandes. */
(function () {
  'use strict';
  const esc = v => String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const garde = (c, d) => { try { const v = localStorage.getItem(c); return v === null ? d : v === '1'; } catch (e) { return d; } };
  const retenir = (c, v) => { try { localStorage.setItem(c, v ? '1' : '0'); } catch (e) { /* storage refused: the choice lasts until the page is left */ } };

  /**
   * Un choix de colonnes.
   * cle : d'où vient le choix gardé sur cet ordinateur, un par tableau. cols : [clé, libellé, cochée à la première
   * ouverture, groupe facultatif] dans l'ordre du tableau ; un groupe sert au trait qui sépare deux blocs de colonnes.
   * rendre : ce qui redessine l'écran. o.classe : la classe du bouton, celle de l'écran qui l'accueille. o.pied : la
   * ligne sous la liste. Les colonnes qui ne se décochent pas, le nom du produit en tête, ne sont pas de la liste.
   */
  function creer(cle, cols, rendre, o) {
    const opt = o || {}, nom = k => cle + '.' + k;
    const etat = Object.fromEntries(cols.map(([k, , d]) => [k, garde(nom(k), d)]));
    let ouvert = false;
    const focus = (el, sel) => { const n = el.querySelector(sel); if (n) { n.focus(); } };
    // La liste s'en va sans redessiner le tableau pour si peu : le bouton reprend son air fermé.
    const fermer = el => {
      ouvert = false;
      const p = el.querySelector('.dcol-pop'); if (p) { p.remove(); }
      const b = el.querySelector('[data-dcol-dd]'); if (b) { b.classList.remove('ouvert'); b.setAttribute('aria-expanded', 'false'); }
    };
    return {
      /** La colonne est-elle de la partie ? */
      on: k => !!etat[k],
      /** Les colonnes cochées, dans leur ordre ; deb marque la première de son groupe. */
      visibles() {
        const vus = {};
        return cols.filter(([k]) => etat[k]).map(c => {
          const g = c[3] == null ? c[0] : c[3], deb = !vus[g];
          vus[g] = 1;
          return { k: c[0], lib: c[1], deb };
        });
      },
      /** Le bouton, et la liste quand elle est ouverte. */
      html() {
        const n = cols.filter(([k]) => etat[k]).length;
        const liste = `<div class="dcol-pop" role="dialog" aria-label="Les colonnes du tableau">
          <div class="dcol-t"><button type="button" class="linklike" data-dcol-tout="1" data-foc="dcol-t1">Tout cocher</button><button type="button" class="linklike" data-dcol-tout="0" data-foc="dcol-t0">Tout décocher</button></div>
          <ul>${cols.map(([k, lib]) => `<li><label class="dcol-cb"><input type="checkbox" data-dcol="${esc(k)}" data-foc="dcol-${esc(k)}"${etat[k] ? ' checked' : ''}>${esc(lib)}</label></li>`).join('')}</ul>
          <p class="dcol-p">${esc(opt.pied || 'Le nom du produit reste toujours là. Le choix est gardé sur cet ordinateur.')}</p></div>`;
        return `<span class="dcol-w"><button type="button" class="${esc(opt.classe || 'btn btn--ghost btn--sm')} dcol-b${ouvert ? ' ouvert' : ''}" data-dcol-dd="1" data-foc="dcol-dd" aria-expanded="${ouvert}">Colonnes
          <span class="v">${n} sur ${cols.length}</span><span class="fl" aria-hidden="true">▾</span></button>${ouvert ? liste : ''}</span>`;
      },
      /** Un clic dans l'écran ; rend true quand la liste l'a pris. Un clic ailleurs la referme. */
      clic(e, el) {
        const t = e.target.closest('[data-dcol-dd],[data-dcol-tout]');
        if (ouvert && !e.target.closest('.dcol-w')) { fermer(el); }
        if (!t || !el.contains(t)) { return false; }
        if (t.dataset.dcolDd != null) { ouvert = !ouvert; rendre(); focus(el, '[data-dcol-dd]'); return true; }
        const v = t.dataset.dcolTout === '1';
        cols.forEach(([k]) => { etat[k] = v; retenir(nom(k), v); });
        rendre(); focus(el, `[data-dcol-tout="${t.dataset.dcolTout}"]`); return true;
      },
      /** Une case cochée ou décochée : le tableau suit, et le choix est gardé. */
      change(e, el) {
        if (!e.target.matches('[data-dcol]')) { return false; }
        const k = e.target.dataset.dcol;
        etat[k] = e.target.checked; retenir(nom(k), etat[k]);
        rendre(); focus(el, `[data-dcol="${k}"]`); return true;
      },
      /** Échap referme la liste. */
      touche(e, el) {
        if (e.key !== 'Escape' || !ouvert) { return false; }
        ouvert = false; rendre(); focus(el, '[data-dcol-dd]'); return true;
      },
    };
  }
  window.DashColonnes = { creer };
})();
