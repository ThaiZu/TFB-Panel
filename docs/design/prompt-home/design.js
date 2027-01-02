/* Maquettes « Panel-prompt ». Données fictives, aucun appel réseau.
 * Principe : on pose une question, la réponse est d'abord une image.
 * Le texte ne sert qu'à nommer ce qu'on voit. Tout est en aplats :
 * pas de hachure, pas de rond, pas de pastille. */
(function (global) {
  'use strict';

  var C = { ink: '#8d1d2c', ref: '#ddd5c9', grid: '#f0eae1', axis: '#e6e0d8',
            text: '#5c5852', dim: '#8c857c', ok: '#3f7a52', warn: '#7a5207', bad: '#b3261e' };

  var euro = function (n) {
    return n.toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ') + ' €';
  };
  var tint = function (a) { return 'rgba(141,29,44,' + a + ')'; };

  /* ---------- briques graphiques ---------- */

  /* Colonnes, une ou deux séries. */
  function bars(data, opts) {
    opts = opts || {};
    var w = opts.width || 1180, h = opts.height || 240, pad = opts.width ? 12 : 30, base = h - 26;
    var max = Math.max.apply(null, data.map(function (d) { return Math.max(d.v, d.ref || 0); })) * 1.14;
    var step = (w - pad * 2) / data.length;
    var bw = Math.min(50, step * (opts.ref ? 0.36 : 0.52));
    var s = '<svg viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="' + (opts.label || 'Graphique') + '">';
    [0.34, 0.67, 1].forEach(function (f) {
      var y = base - (base - 16) * f;
      s += '<line x1="' + pad + '" y1="' + y + '" x2="' + (w - pad) + '" y2="' + y + '" stroke="' + C.grid + '"/>';
    });
    s += '<line x1="' + pad + '" y1="' + base + '" x2="' + (w - pad) + '" y2="' + base + '" stroke="' + C.axis + '"/>';
    data.forEach(function (d, i) {
      var cx = pad + step * i + step / 2;
      var hv = Math.max(2, (d.v / max) * (base - 16));
      var fill = d.flag === 'low' ? C.bad : d.flag === 'soft' ? C.ref : C.ink;
      if (opts.ref) {
        var hr = Math.max(2, (d.ref / max) * (base - 16));
        s += '<rect x="' + (cx - bw - 2) + '" y="' + (base - hv) + '" width="' + bw + '" height="' + hv + '" rx="2" fill="' + fill + '"/>';
        s += '<rect x="' + (cx + 2) + '" y="' + (base - hr) + '" width="' + bw + '" height="' + hr + '" rx="2" fill="' + C.ref + '"/>';
      } else {
        s += '<rect x="' + (cx - bw / 2) + '" y="' + (base - hv) + '" width="' + bw + '" height="' + hv + '" rx="2" fill="' + fill + '"/>';
        if (opts.values !== false) {
          s += '<text x="' + cx + '" y="' + (base - hv - 8) + '" text-anchor="middle" font-size="11" fill="' + C.text + '">' + (d.t || d.v) + '</text>';
        }
      }
      s += '<text x="' + cx + '" y="' + (h - 7) + '" text-anchor="middle" font-size="10.5" fill="' + C.dim + '">' + d.k + '</text>';
    });
    return s + '</svg>';
  }

  /* Barres horizontales classées : le réseau, les produits. */
  function hbars(rows, opts) {
    opts = opts || {};
    var w = 1180, rowH = opts.rowH || 30, h = rows.length * rowH + 6;
    var max = Math.max.apply(null, rows.map(function (r) { return r.v; })) * 1.02;
    var lab = opts.lab || 230, tail = opts.tail || 140;
    var s = '<svg viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="' + (opts.label || 'Classement') + '">';
    rows.forEach(function (r, i) {
      var y = i * rowH + 3, bw = Math.max(2, (r.v / max) * (w - lab - tail));
      var fill = r.me ? C.ink : r.flag === 'bad' ? C.bad : r.flag === 'warn' ? C.warn : C.ref;
      var lc = r.me ? C.ink : r.flag === 'bad' ? C.bad : r.flag === 'warn' ? C.warn : C.text;
      s += '<text x="0" y="' + (y + 15) + '" font-size="12" fill="' + lc + '">' + r.k + '</text>';
      s += '<rect x="' + lab + '" y="' + (y + 4) + '" width="' + bw + '" height="15" rx="2" fill="' + fill + '"/>';
      s += '<text x="' + (lab + bw + 10) + '" y="' + (y + 16) + '" font-size="11.5" fill="' + (r.me || r.flag ? lc : C.dim) + '">' + r.t + '</text>';
    });
    return s + '</svg>';
  }

  /* Une barre unique découpée en états pleins. */
  function segbar(parts, opts) {
    opts = opts || {};
    var w = 1180, bh = opts.height || 34, total = parts.reduce(function (a, p) { return a + p.v; }, 0);
    var x = 0, s = '<svg viewBox="0 0 ' + w + ' ' + bh + '" role="img" aria-label="' + (opts.label || 'Répartition') + '">';
    parts.forEach(function (p, i) {
      var pw = (p.v / total) * w;
      s += '<rect x="' + (x + (i ? 1 : 0)) + '" y="0" width="' + Math.max(1, pw - (i ? 1 : 0)) + '" height="' + bh + '" rx="2" fill="' + p.c + '"/>';
      if (pw > 34) s += '<text x="' + (x + pw / 2) + '" y="' + (bh / 2 + 5) + '" text-anchor="middle" font-size="13" fill="#fff">' + p.v + '</text>';
      x += pw;
    });
    return s + '</svg>';
  }

  /* Bande horaire : un aplat par heure, intensité = activité. */
  function heat(cells, opts) {
    opts = opts || {};
    var w = 1180, bh = 30, gap = 4, cw = (w - gap * (cells.length - 1)) / cells.length;
    var max = Math.max.apply(null, cells.map(function (c) { return c.v; }));
    var s = '<svg viewBox="0 0 ' + w + ' ' + (bh + 17) + '" role="img" aria-label="' + (opts.label || 'Par heure') + '">';
    cells.forEach(function (c, i) {
      var x = i * (cw + gap), a = 0.08 + 0.92 * Math.pow(c.v / max, 1.25);
      s += '<rect x="' + x + '" y="0" width="' + cw + '" height="' + bh + '" rx="2" fill="' + tint(a.toFixed(2)) + '"/>';
      if (i % 2 === 0) s += '<text x="' + (x + cw / 2) + '" y="' + (bh + 13) + '" text-anchor="middle" font-size="10" fill="' + C.dim + '">' + c.k + '</text>';
    });
    return s + '</svg>';
  }

  /* Journée en blocs, sur un axe. */
  function timeline(blocks, opts) {
    opts = opts || {};
    var w = 1180, h = 62, inset = 18, from = opts.from || 4, to = opts.to || 20;
    var X = function (t) { return inset + ((t - from) / (to - from)) * (w - inset * 2); };
    var s = '<svg viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="Déroulé de la journée">';
    s += '<line x1="' + inset + '" y1="46" x2="' + (w - inset) + '" y2="46" stroke="' + C.axis + '"/>';
    for (var t = from; t <= to; t += 2) {
      s += '<line x1="' + X(t) + '" y1="42" x2="' + X(t) + '" y2="46" stroke="' + C.axis + '"/>';
      s += '<text x="' + X(t) + '" y="60" text-anchor="middle" font-size="10" fill="' + C.dim + '">' + t + ' h</text>';
    }
    blocks.forEach(function (b) {
      var x = X(b.a), bw = Math.max(3, X(b.b) - X(b.a));
      s += '<rect x="' + x + '" y="' + (b.lane ? 4 : 22) + '" width="' + bw + '" height="16" rx="2" fill="' + (b.c || C.ink) + '"/>';
      s += '<text x="' + (x + 8) + '" y="' + (b.lane ? 16 : 34) + '" font-size="11" fill="#fff">' + b.k + '</text>';
    });
    return s + '</svg>';
  }

  var lg = function (items) {
    return '<div class="legend">' + items.map(function (i) {
      return '<b style="color:' + i.c + ';font-weight:400">' + i.k + '</b>';
    }).join('') + '</div>';
  };

  /* ---------- le catalogue de réponses ---------- */
  var A = {};

  /* « Fais-moi… » — on voit le mois, puis on valide. */
  A.factures = {
    match: /factur|fais[- ]moi les factur|facturation/i,
    title: 'Les factures du mois',
    kind: 'Formulaire',
    html: function () {
      var c = [['Clinique Saint-Roch', '9 livraisons', 3180, 1], ['Mairie de Lomme', '4 livraisons', 2140, 1],
               ['Résidence Les Tilleuls', '6 livraisons', 1490, 1], ['Groupe Verdier', '3 livraisons', 830, 1],
               ['Cabinet Lefèvre', '2 livraisons', 560, 1], ['Atelier Nord', '1 livraison', 200, 0]];
      var h = '<div class="figs">' +
        '<div class="fig"><div class="k">À facturer</div><div class="v">8 400 €</div><div class="d">janvier</div></div>' +
        '<div class="fig"><div class="k">Clients</div><div class="v">6</div><div class="d">25 livraisons</div></div>' +
        '<div class="fig"><div class="k">Plus gros</div><div class="v">3 180 €</div><div class="d">Clinique Saint-Roch</div></div>' +
        '<div class="fig"><div class="k">Retard moyen</div><div class="v">11 j</div><div class="d up">−4 j vs décembre</div></div></div>' +
        hbars(c.map(function (r) { return { k: r[0], v: r[2], t: euro(r[2]), me: r[2] > 3000 }; }),
              { label: 'Montant par client', rowH: 29, lab: 250, tail: 130 }) +
        '<div class="form" style="margin-top:22px"><div>';
      c.forEach(function (r) {
        h += '<label class="pick"><input type="checkbox"' + (r[3] ? ' checked' : '') + ' data-amount="' + r[2] + '">' +
             '<span><b>' + r[0] + '</b><small>janvier · ' + r[1] + '</small></span>' +
             '<span class="num">' + euro(r[2]) + '</span></label>';
      });
      h += '</div><div class="two"><div class="field"><label for="f-date">Date de facture</label><input id="f-date" type="text" value="31/01/2027" inputmode="numeric"></div>' +
           '<div class="field"><label for="f-mode">Envoi</label><select id="f-mode"><option>Par e-mail, tout de suite</option><option>Par e-mail, demain 8 h</option><option>Générer sans envoyer</option></select></div></div>' +
           '<div class="total"><span>5 factures sélectionnées</span><b data-total>8 200 €</b></div></div>';
      return h;
    },
    actions: ['Générer et envoyer', 'Aperçu PDF', 'Enregistrer comme habitude']
  };

  /* « Donne-moi les chiffres de… » */
  A.chiffres = {
    match: /chiffre|ca |c\.a|donne[- ]moi les chiffre|vente|recette/i,
    title: 'Les chiffres de la semaine',
    kind: 'Graphique',
    html: function () {
      return '<div class="figs">' +
        '<div class="fig"><div class="k">Cette semaine</div><div class="v">18 940 €</div><div class="d up">+6 %</div></div>' +
        '<div class="fig"><div class="k">Ticket moyen</div><div class="v">14,20 €</div><div class="d up">+0,40 €</div></div>' +
        '<div class="fig"><div class="k">Clients</div><div class="v">1 334</div><div class="d down">−2 %</div></div>' +
        '<div class="fig"><div class="k">Meilleur jour</div><div class="v">Samedi</div><div class="d">3 980 €</div></div></div>' +
        lg([{ k: 'Cette semaine', c: C.ink }, { k: 'Même semaine l\'an dernier', c: C.dim }]) +
        bars([{ k: 'Lun', v: 2210, ref: 2090 }, { k: 'Mar', v: 2480, ref: 2310 }, { k: 'Mer', v: 2640, ref: 2720 },
              { k: 'Jeu', v: 2390, ref: 2180 }, { k: 'Ven', v: 3240, ref: 2980 }, { k: 'Sam', v: 3980, ref: 3640 },
              { k: 'Dim', v: 2000, ref: 1960 }], { ref: true, height: 250, label: 'CA par jour' }) +
        '<p class="µ" style="color:#8c857c;margin:26px 0 10px">Affluence par heure · moyenne de la semaine</p>' +
        heat([{ k: '6 h', v: 18 }, { k: '7 h', v: 46 }, { k: '8 h', v: 72 }, { k: '9 h', v: 58 }, { k: '10 h', v: 49 },
              { k: '11 h', v: 77 }, { k: '12 h', v: 100 }, { k: '13 h', v: 81 }, { k: '14 h', v: 34 }, { k: '15 h', v: 27 },
              { k: '16 h', v: 41 }, { k: '17 h', v: 69 }, { k: '18 h', v: 88 }, { k: '19 h', v: 52 }, { k: '20 h', v: 21 }],
             { label: 'Affluence par heure' });
    },
    actions: ['Épingler sur l\'accueil', 'Exporter en Excel', 'Comparer au réseau']
  };

  /* « Où est-ce que j'en suis avec… » */
  A.commandes = {
    match: /où en suis|ou en suis|j'en suis|commande|livraison|avanc/i,
    title: 'Où vous en êtes avec demain',
    kind: 'État',
    html: function () {
      return '<div class="figs">' +
        '<div class="fig"><div class="k">Commandes</div><div class="v">23</div><div class="d">pour demain</div></div>' +
        '<div class="fig"><div class="k">Prêtes</div><div class="v">14</div><div class="d up">à l\'heure</div></div>' +
        '<div class="fig"><div class="k">Bloquées</div><div class="v">2</div><div class="d down">beurre, levain</div></div>' +
        '<div class="fig"><div class="k">Départ camion</div><div class="v">06:40</div><div class="d">2 arrêts sans chauffeur</div></div></div>' +
        lg([{ k: 'Prêtes', c: C.ok }, { k: 'En production', c: C.ink }, { k: 'À confirmer', c: C.warn }, { k: 'Bloquées', c: C.bad }]) +
        segbar([{ v: 14, c: C.ok }, { v: 3, c: C.ink }, { v: 4, c: C.warn }, { v: 2, c: C.bad }], { label: 'État des 23 commandes' }) +
        '<p class="µ" style="color:#8c857c;margin:26px 0 8px">Votre journée de demain</p>' +
        timeline([{ a: 4, b: 6.6, k: 'Fournil', c: C.ink }, { a: 6.6, b: 11, k: 'Tournée', c: C.ok, lane: 1 },
                  { a: 11, b: 13.5, k: 'Service midi', c: tint(.55) }, { a: 16, b: 19, k: 'Retraits boutique', c: tint(.4), lane: 1 }]) +
        '<div class="steps" style="margin-top:22px">' +
        '<div class="step now"><span class="n">1</span><span>Confirmer 4 commandes arrivées après la clôture</span><small>avant 17 h</small></div>' +
        '<div class="step"><span class="n">2</span><span>Commander le beurre et le levain</span><small>débloque 2 commandes</small></div>' +
        '<div class="step"><span class="n">3</span><span>Affecter la tournée de 06:40</span><small>2 arrêts</small></div></div>';
    },
    actions: ['Confirmer les 4 commandes', 'Commander la matière', 'Ouvrir la tournée']
  };

  /* Réseau */
  A.reseau = {
    match: /réseau|reseau|classement|place|autres|compar/i,
    title: 'Votre place dans le réseau',
    kind: 'Comparaison',
    html: function () {
      return '<div class="figs">' +
        '<div class="fig"><div class="k">Votre place</div><div class="v">4<sup style="font-size:14px">e</sup> / 37</div><div class="d up">+2 ce mois-ci</div></div>' +
        '<div class="fig"><div class="k">Écart avec le podium</div><div class="v">3 500 €</div><div class="d">sur le mois</div></div>' +
        '<div class="fig"><div class="k">Ticket moyen</div><div class="v">14,20 €</div><div class="d down">−0,90 € vs top 3</div></div>' +
        '<div class="fig"><div class="k">Marge brute</div><div class="v">68 %</div><div class="d up">+2 pts vs réseau</div></div></div>' +
        lg([{ k: 'Votre boutique', c: C.ink }, { k: 'Boutiques comparables', c: C.dim }]) +
        hbars([{ k: 'Lille Vieille-Bourse', v: 79400, t: '79 400 €' }, { k: 'Bordeaux Chartrons', v: 74200, t: '74 200 €' },
               { k: 'Nantes Graslin', v: 71800, t: '71 800 €' }, { k: 'Lomme Grand-Place', v: 68300, t: '68 300 €', me: true },
               { k: 'Rennes Sainte-Anne', v: 66100, t: '66 100 €' }, { k: 'Tours Velpeau', v: 61400, t: '61 400 €' }],
              { label: 'CA du mois par boutique', lab: 250, tail: 130 }) +
        '<p class="µ" style="color:#8c857c;margin:26px 0 10px">Votre place, mois par mois · plus c\'est haut, mieux c\'est</p>' +
        bars([{ k: 'Août', v: 27, t: '11e' }, { k: 'Sept.', v: 29, t: '9e' }, { k: 'Oct.', v: 30, t: '8e' },
              { k: 'Nov.', v: 31, t: '7e' }, { k: 'Déc.', v: 32, t: '6e' }, { k: 'Janv.', v: 34, t: '4e' }],
             { height: 190, label: 'Place dans le réseau' });
    },
    actions: ['Voir le détail par produit', 'Épingler sur l\'accueil']
  };

  /* Produits */
  A.produits = {
    match: /produit|vendu|best|top|marge|gâteau|pain/i,
    title: 'Ce qui se vend, ce que ça rapporte',
    kind: 'Graphique',
    html: function () {
      return '<div class="figs">' +
        '<div class="fig"><div class="k">Marge brute</div><div class="v">68 %</div><div class="d up">+1 pt</div></div>' +
        '<div class="fig"><div class="k">Références</div><div class="v">42</div><div class="d">en vente</div></div>' +
        '<div class="fig"><div class="k">Sous la cible</div><div class="v">1</div><div class="d down">Sandwich du jour</div></div>' +
        '<div class="fig"><div class="k">Top produit</div><div class="v">1 840</div><div class="d">Tradition 400 g</div></div></div>' +
        lg([{ k: 'Dans la cible', c: C.ink }, { k: 'À surveiller', c: C.warn }, { k: 'Sous la cible', c: C.bad }]) +
        hbars([{ k: 'Tradition 400 g', v: 1840, t: '1 840 vendus · marge 71 %', me: true },
               { k: 'Croissant pur beurre', v: 1420, t: '1 420 · 68 %', me: true },
               { k: 'Pain aux céréales', v: 610, t: '610 · 64 %', me: true },
               { k: 'Éclair chocolat', v: 430, t: '430 · 59 %', flag: 'warn' },
               { k: 'Sandwich du jour', v: 388, t: '388 · 41 %', flag: 'bad' },
               { k: 'Brioche tressée', v: 212, t: '212 · 62 %', me: true }],
              { label: 'Volume vendu et marge', rowH: 32, lab: 250, tail: 220 }) +
        '<p class="µ" style="color:#8c857c;margin:26px 0 10px">Coût matière du sandwich du jour, semaine par semaine</p>' +
        bars([{ k: 'S-5', v: 172, t: '1,72 €' }, { k: 'S-4', v: 176, t: '1,76 €' }, { k: 'S-3', v: 181, t: '1,81 €', flag: 'low' },
              { k: 'S-2', v: 186, t: '1,86 €', flag: 'low' }, { k: 'S-1', v: 190, t: '1,90 €', flag: 'low' }],
             { height: 190, label: 'Coût matière' });
    },
    actions: ['Revoir le prix du sandwich', 'Exporter en Excel', 'Épingler sur l\'accueil']
  };

  /* Tâches */
  A.taches = {
    match: /tâche|tache|à faire|a faire|todo|reste/i,
    title: 'Ce qu\'il vous reste à faire',
    kind: 'Liste',
    html: function () {
      return '<div class="steps">' +
        '<div class="step now"><span class="n">1</span><span>Valider le relevé de caisse de samedi</span><small>écart 12,40 €</small></div>' +
        '<div class="step"><span class="n">2</span><span>Signer le planning de l\'équipe, semaine 5</span><small>avant vendredi</small></div>' +
        '<div class="step"><span class="n">3</span><span>Répondre à deux avis Google</span><small>notés 3 et 4</small></div></div>';
    },
    actions: ['Ouvrir le relevé de caisse', 'Tout marquer comme vu']
  };

  var ORDER = ['factures', 'chiffres', 'taches', 'commandes', 'reseau', 'produits'];

  function find(q) {
    for (var i = 0; i < ORDER.length; i++) {
      if (A[ORDER[i]].match.test(q)) return A[ORDER[i]];
    }
    return A.chiffres;
  }

  var PH = {
    waiting: '<div class="wait"><span>Lecture de vos données</span><span class="scan"></span></div>',
    answerFor: find,
    euro: euro,
    bars: bars,
    hbars: hbars,
    segbar: segbar,
    heat: heat,
    timeline: timeline,
    all: A,
    order: ORDER,

    /* Réserve sous le contenu la hauteur de la barre de saisie fixée en bas. */
    fitDock: function () {
      var dock = global.document.querySelector('.dock');
      if (!dock) return;
      var set = function () {
        global.document.documentElement.style.setProperty('--dockh', dock.offsetHeight + 'px');
      };
      set();
      global.addEventListener('resize', set);
      if (global.ResizeObserver) new global.ResizeObserver(set).observe(dock);
    },

    /* Branche un prompt : textarea + bouton + raccourcis. */
    wire: function (root, handler) {
      var box = root.querySelector('[data-ask]');
      if (!box) return;
      var ta = box.querySelector('textarea');
      var send = function () {
        var q = (ta.value || '').trim();
        if (!q) { ta.focus(); return; }
        handler(q);
        ta.value = '';
      };
      box.querySelector('.go').addEventListener('click', send);
      ta.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
      });
      root.querySelectorAll('[data-start]').forEach(function (b) {
        b.addEventListener('click', function () { handler(b.getAttribute('data-start')); });
      });
    },

    /* Le total du formulaire de factures suit les cases cochées. */
    wireTotals: function (scope) {
      scope.querySelectorAll('[data-total]').forEach(function (out) {
        var form = out.closest('.form');
        if (!form || form.dataset.wired) return;
        form.dataset.wired = '1';
        var boxes = form.querySelectorAll('input[type=checkbox]');
        var sync = function () {
          var n = 0, sum = 0;
          boxes.forEach(function (b) { if (b.checked) { n++; sum += Number(b.dataset.amount || 0); } });
          out.textContent = euro(sum);
          var lab = out.previousElementSibling;
          if (lab) lab.textContent = n + (n > 1 ? ' factures sélectionnées' : ' facture sélectionnée');
        };
        boxes.forEach(function (b) { b.addEventListener('change', sync); });
        sync();
      });
    }
  };

  global.PH = PH;
}(window));
