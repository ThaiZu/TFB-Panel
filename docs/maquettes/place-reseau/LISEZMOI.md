# Ma place dans le réseau — la bande de comparaison, en tête de l'Opérationnel

Demande de Sam, 31/12/2026, devant la maquette du cockpit (variante « tuiles ») : « Code cette photo dans le panel
TFB, sur atelierby.be production. »

C'est la frise de comparaison entre franchisés, portée dans le panel TF Buddy : une tuile par mesure, en premier bloc
de la page, sous la frise des sept jours.

## 1. Ce que c'est

| | |
|---|---|
| Où | Dashboard magasin › Opérationnel, premier bloc, sous la frise des jours |
| Mesures | Chiffre d'affaires, Panier moyen, Trafic client — trois (Sam, 31/12/2026 : « ne garder que … ») |
| Lecture | `GET /dashboard/rapports/reseau?mois=AAAA-MM` — celle de Rapports › Réseau, aucune route nouvelle |
| Au téléphone | la même lecture, en carte : les trois jauges l'une sous l'autre, **sous le duel du jour** (Sam, 02/01/2027 : « laisser sous le duel ») — la comparaison est au mois, elle ne passe pas devant les chiffres du jour |
| Un clic | mène à Rapports › Réseau, au mois regardé |

Chaque tuile tient en trois lignes (Sam, 31/12/2026 : « tout sur une ligne ») : le **nom et le rang**, la **jauge**,
puis **les chiffres sur une seule ligne** — mon chiffre, la moyenne du réseau, l'**écart à la moyenne** entre
parenthèses (vert ou bordeaux selon le sens de la mesure : pour un coût, plus bas c'est mieux — le serveur le dit par
`bas`, et `moinsBien` tranche) et le meilleur chiffre. La bande reste **sur une seule ligne à toute largeur** : sous
1200 px les tuiles se resserrent et le gros chiffre passe au-dessus de ses repères, jamais coupé.

**Trafic client** est le `transactions_count` de TF Buddy, que Rapports › Réseau nomme « Tickets » : c'est le même
nombre, sous le mot de la comparaison entre franchisés (`RX_NOMS`).

## 2. Deux écarts avec la photo, et pourquoi

1. **Les autres magasins ne sont pas nommés.** La photo venait du cockpit du siège, qui lit les quatre magasins
   (`/exploitation/jour`). Ici, le magasin n'a que son `insights` : TF Buddy lui rend sa valeur, la moyenne du
   réseau, le meilleur chiffre et son rang — **jamais la liste des magasins**. Le panel le dit déjà dans Rapports ›
   Réseau (« les autres magasins ne sont pas nommés ici ») et refuse la lecture nominative
   (`/dashboard/analyse/reseau` → « Votre compte ne lit que les ventes de votre magasin. »). La jauge garde donc la
   forme de la photo avec ce qui existe : la moyenne au milieu, le meilleur à droite, mon point entre les deux.
2. **La comparaison est au MOIS, pas au jour.** `insights` ne compare qu'au mois. La bande dit lequel
   (« décembre 2026 · mois en cours ») et suit le jour regardé : un jour de novembre montre novembre.

La photo avait cinq mesures ; Sam n'en a gardé que trois le 31/12/2026 (Marge nette et Clients pro retirées).
`RX_MESURES` les nomme dans l'ordre voulu ; en ajouter une tient à cette liste.

## 3. La jauge

La moyenne du réseau est au milieu, le meilleur chiffre à droite ; mon point se place entre les deux, à l'échelle
de cet écart, et reste visible aux bords (2 % – 98 %). Pour un coût (« plus bas, c'est mieux ») le meilleur est le
plus bas : **la droite reste toujours le mieux**. Sans moyenne lue, la tuile dit « pas de comparaison » et ne dessine
pas de jauge : elle ne vaut jamais zéro.

## 4. Ce qui a changé

| Fichier | Quoi |
|---|---|
| `public/assets/js/shop-dashboard/figures.js` | `RX_MESURES`, `rxVal`, `rxPos`, `rxTuile`, `benchHtml(tel)` ; la lecture dans `charger()` (vue `ops`) ; le rendu dans `dessiner()` ; les gestes `rxtout` / `rxmesure` |
| `public/assets/css/shop-dashboard/dashboard.css` | `#sd .db-bench` et `#sd .db-bt` (portés du dashboard du cockpit, aux tokens du Panel) |
| `public/assets/js/shop-dashboard/phone.js` | la bande dans l'Opérationnel du téléphone, après le duel du jour |
| `public/assets/css/shop-dashboard/phone.css` | `#sd .rx-mob` : les jauges l'une sous l'autre, le repère en rectangle arrondi, pas de légende |
| `services/ShopDashboard/ShopDashboardScreen.php` | l'adresse `reseau` → `/analysis/insights`, pour le clic |

Rien au serveur : aucune route, aucune écriture, aucune table.

## 5. Les captures, et ce qu'elles valent

`bande.png` (1920), `bande-1440.png`, `bande-1180.png` (3 colonnes), `bande-760.png` (2 colonnes),
`insuffisant.png` (moins de trois magasins comparés), `tel-bande.png` et `tel-insuffisant.png` (390 px, le
téléphone, avec `phone.css` en plus).

Le téléphone est aussi vu en entier, dans sa page et avec les autres cartes, par `tests/browser/shop-phone.cjs`
(390, 360 et 820 px, TF Buddy en fixtures) : `SHOTS=<dossier> node tests/browser/shop-phone.cjs`.

Elles sortent du **vrai** `figures.js` et des **vraies** feuilles du Panel (`tokens.css`, `ui.css`,
`dashboard.css`, `panel.css` — donc la vraie police FB Gotham), avec un TF Buddy simulé : seule la lecture
`/dashboard/rapports/reseau` est nourrie (`banc/reseau.json`, `banc/insuffisant.json`), les autres rendent une
erreur.

**Les chiffres du banc sont ceux de Gosselies, lus dans TF Buddy le 31/12/2026** (`shops/{id}/statistics/sales/kpis`,
du 01 au 30/12/2026, les quatre magasins ; moyenne, meilleur, rang et écart recalculés ici) :

| Mesure | Gosselies | Moyenne | Meilleur | Rang |
|---|---|---|---|---|
| Chiffre d'affaires | 78 083,30 € | 99 924,03 € | 176 834,04 € (Corbais) | 2e / 4 |
| Panier moyen | 16,34 € | 15,77 € | 19,00 € (Corbais) | 2e / 4 |
| Trafic client | 4 779 | 6 130 | 9 305 (Corbais) | 4e / 4 |

**Deux limites à dire.** (1) Ce ne sont pas les chiffres d'`insights` : `/panel/shops/{s}/insights` ne s'ouvre qu'au
compte TF Buddy du magasin (401 `TOKEN_MISSING` depuis une session cloud ; aucune autre route ne le rend : 404 sur
`shops/{s}/insights`, `consultant/…`, `admin/…`). TF Buddy calcule sa moyenne et son rang lui-même ; les valeurs de
`kpis` et son découpage du mois peuvent différer un peu. (2) La bande n'a pas été vue en production : elle vit sur la
branche `claude/epic-edison-vd9y69`, et `deploy-production.yml` ne part que de `master`, à la main.

```sh
php -S 127.0.0.1:8099 -t .
node docs/maquettes/place-reseau/capturer.cjs        # [http://127.0.0.1:8099]
```
