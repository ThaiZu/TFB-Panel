# Ma place dans le réseau — la bande de comparaison, en tête de l'Opérationnel

Demande de Sam, 31/12/2026, devant la maquette du cockpit (variante « tuiles ») : « Code cette photo dans le panel
TFB, sur atelierby.be production. »

C'est la frise de comparaison entre franchisés, portée dans le panel TF Buddy : une tuile par mesure, en premier bloc
de la page, sous la frise des sept jours.

## 1. Ce que c'est

| | |
|---|---|
| Où | Dashboard magasin › Opérationnel, premier bloc, sous la frise des jours |
| Mesures | Chiffre d'affaires, Tickets, Panier moyen, Marge nette, Clients pro |
| Lecture | `GET /dashboard/rapports/reseau?mois=AAAA-MM` — celle de Rapports › Réseau, aucune route nouvelle |
| Au téléphone | rien (comme la frise des jours : `S.tel` dessine ses propres pages) |
| Un clic | mène à Rapports › Réseau, au mois regardé |

Chaque tuile dit **mon rang** (`2e / 4`), la **jauge**, **mon chiffre**, la **moyenne du réseau**, **le meilleur
chiffre**, et **l'écart à la moyenne** — en vert ou en bordeaux selon le sens de la mesure (pour un coût, plus bas
c'est mieux : le serveur le dit par `bas`, et `moinsBien` tranche).

## 2. Deux écarts avec la photo, et pourquoi

1. **Les autres magasins ne sont pas nommés.** La photo venait du cockpit du siège, qui lit les quatre magasins
   (`/exploitation/jour`). Ici, le magasin n'a que son `insights` : TF Buddy lui rend sa valeur, la moyenne du
   réseau, le meilleur chiffre et son rang — **jamais la liste des magasins**. Le panel le dit déjà dans Rapports ›
   Réseau (« les autres magasins ne sont pas nommés ici ») et refuse la lecture nominative
   (`/dashboard/analyse/reseau` → « Votre compte ne lit que les ventes de votre magasin. »). La jauge garde donc la
   forme de la photo avec ce qui existe : la moyenne au milieu, le meilleur à droite, mon point entre les deux.
2. **La comparaison est au MOIS, pas au jour.** `insights` ne compare qu'au mois. La bande dit lequel
   (« décembre 2026 · mois en cours ») et suit le jour regardé : un jour de novembre montre novembre.

Deux détails suivent la même règle : la photo disait « Marge brute » et « B2B · clients pro » ; TF Buddy rend
`net_margin_pct` (**Marge nette**) et `b2b_clients_count` (**Clients pro**, un nombre de clients, pas un montant).
Les noms sont ceux du serveur, les mêmes que dans Rapports › Réseau.

## 3. La jauge

La moyenne du réseau est au milieu, le meilleur chiffre à droite ; mon point se place entre les deux, à l'échelle
de cet écart, et reste visible aux bords (2 % – 98 %). Pour un coût (« plus bas, c'est mieux ») le meilleur est le
plus bas : **la droite reste toujours le mieux**. Sans moyenne lue, la tuile dit « pas de comparaison » et ne dessine
pas de jauge : elle ne vaut jamais zéro.

## 4. Ce qui a changé

| Fichier | Quoi |
|---|---|
| `public/assets/js/shop-dashboard/figures.js` | `RX_MESURES`, `rxVal`, `rxPos`, `rxTuile`, `benchHtml` ; la lecture dans `charger()` (vue `ops`) ; le rendu dans `dessiner()` ; les gestes `rxtout` / `rxmesure` |
| `public/assets/css/shop-dashboard/dashboard.css` | `#sd .db-bench` et `#sd .db-bt` (portés du dashboard du cockpit, aux tokens du Panel) |
| `services/ShopDashboard/ShopDashboardScreen.php` | l'adresse `reseau` → `/analysis/insights`, pour le clic |

Rien au serveur : aucune route, aucune écriture, aucune table.

## 5. Les captures, et ce qu'elles valent

`bande.png` (1920), `bande-1440.png`, `bande-1180.png` (3 colonnes), `bande-760.png` (2 colonnes),
`insuffisant.png` (moins de trois magasins comparés).

Elles sortent du **vrai** `figures.js` et des **vraies** feuilles du Panel (`tokens.css`, `ui.css`,
`dashboard.css`, `panel.css` — donc la vraie police FB Gotham), avec un TF Buddy simulé : seule la lecture
`/dashboard/rapports/reseau` est nourrie (`banc/reseau.json`, `banc/insuffisant.json`), les autres rendent une
erreur. **Limite** : les chiffres du banc sont plausibles, pas réels — `/panel/shops/{s}/insights` ne s'ouvre qu'au
compte TF Buddy du magasin, et rend 401 depuis une session cloud. La bande n'a donc pas encore été vue sur des
chiffres de production.

```sh
php -S 127.0.0.1:8099 -t .
node docs/maquettes/place-reseau/capturer.cjs        # [http://127.0.0.1:8099]
```
