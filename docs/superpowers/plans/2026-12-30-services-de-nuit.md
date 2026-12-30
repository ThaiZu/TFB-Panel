# Services de nuit au planning — plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Qu'un service puisse commencer à 22:00 et finir le lendemain matin, et que la vue Jour aille de 22:00 (J-1) à 19:00.

**Architecture:** Un service appartient au jour où il commence ; sa fin peut dépasser minuit (12 h au plus). Le serveur rend l'heure de fin en heure d'horloge plus un drapeau `lendemain`, le client l'étend en minutes depuis le début du jour. La vue Jour lit aussi la veille et affiche ses débordements en report, non comptés. TF Buddy est inchangé.

**Tech Stack:** PHP 8 sans framework (`services/ShopDashboard/*.php`), JavaScript sans build (`public/assets/js/shop-dashboard/team.js`), tests en scripts PHP et Playwright `.cjs`.

**Spec:** `docs/superpowers/specs/2026-12-30-services-de-nuit-design.md`

## Global Constraints

- Un service dure au plus **12 h** (`EQP_NUIT_MAX = 720` minutes après minuit), au pas de **5 minutes** à l'écriture, au **quart d'heure** au geste.
- `a === de` reste refusé : pas de service de 24 h.
- `eqpMinutes('23:59:59') === 1440` : minuit du panel. Un service qui finit à 1440 **n'est pas** une nuit.
- Le contrat des routes ne change pas : `POST/PATCH/DELETE /dashboard/equipe/service {shop, employe|id, date, de, a}`, `de` et `a` en `HH:MM` d'horloge.
- Les heures d'un service comptent **entièrement sur son jour de début**, jamais coupées à minuit.
- AGENTS.md : avant toute retouche visuelle, lire `docs/design-system/DESIGN_RULES.md` et `REFERENCE_VIEWS.md`.

## Review Focus

1. **Minuit pile** — un service `22:00–23:59:59` finit à 1440 et n'est pas une nuit ; `22:00–00:00` l'est, et dure 2 h. Testé en tâche 1.
2. **Nuit très courte** — `23:55–00:05` dure 10 minutes, pas −1430. Testé en tâche 1.
3. **Chevauchement par-dessus minuit** — une nuit `22:00–06:00` de mardi chevauche un `05:00–12:00` de mercredi ; une nuit ne peut pas non plus chevaucher le service suivant de la même personne le lendemain. Testé en tâche 2.
4. **Nuit trop longue** — `22:00–11:00` (13 h) est refusée en 422 avec le motif de durée. Testé en tâche 2.
5. **Veille illisible** — si `/schedule?date=J-1` ne répond pas, la vue Jour de J s'affiche sans report au lieu de tomber. Testé en tâche 4.

---

### Task 1 : La lecture garde la nuit

**Files:**
- Modify: `services/ShopDashboard/common.php` (constante), `services/ShopDashboard/team.php` (`eqpServices`), `services/ShopDashboard/attendance.php` (`PTG_NUIT_MAX`)
- Test: `tests/contract/TeamNightShiftTest.php` (créer)

**Interfaces:**
- Produces: `const EQP_NUIT_MAX = 720;` dans `common.php`. `eqpServices()` rend désormais, par service, `['id','employe','de','a','lendemain','fin','nom']` : `de`/`a` en `HH:MM` d'horloge, `lendemain` booléen, `fin` en minutes depuis le début du jour (peut dépasser 1440).

- [ ] **Step 1 : Écrire le test qui échoue**

Dans `tests/contract/TeamNightShiftTest.php`, sur le modèle de `tests/contract/PlanningPrintTest.php` (mêmes `$check`, mêmes `require_once` de `['gateway','common','documents','staff','team']`), appeler `eqpServices()` sur une liste TF Buddy fictive et vérifier :

```php
$rep = [
  ['id_schedule' => 1, 'id_employee' => 7, 'id_shop' => 3, 'work_date' => '2026-12-29', 'start_hour' => '22:00:00', 'end_hour' => '06:00:00'],
  ['id_schedule' => 2, 'id_employee' => 8, 'id_shop' => 3, 'work_date' => '2026-12-29', 'start_hour' => '22:00:00', 'end_hour' => '23:59:59'],
  ['id_schedule' => 3, 'id_employee' => 9, 'id_shop' => 3, 'work_date' => '2026-12-29', 'start_hour' => '23:55:00', 'end_hour' => '00:05:00'],
  ['id_schedule' => 4, 'id_employee' => 9, 'id_shop' => 3, 'work_date' => '2026-12-29', 'start_hour' => '08:00:00', 'end_hour' => '08:00:00'],
];
$sv = eqpServices($rep, 3, '2026-12-29');
// 1 : la nuit reste, 22:00 → 06:00 le lendemain, 480 minutes
// 2 : minuit du panel, pas une nuit, fin 1440, 120 minutes
// 3 : nuit de 10 minutes
// 4 : a === de, jeté
// l'ordre : 08:00 d'abord (jeté ici), puis 22:00, 22:00, 23:55 — tri sur l'heure de début
```

- [ ] **Step 2 : Lancer le test, vérifier qu'il échoue**

Run: `php tests/contract/TeamNightShiftTest.php`
Expected: FAIL — `eqpServices()` jette aujourd'hui les services 1 et 3.

- [ ] **Step 3 : Implémenter**

Dans `common.php`, ajouter `const EQP_NUIT_MAX = 720;` avec une ligne de commentaire : la nuit la plus longue qu'un service peut couvrir. Dans `attendance.php`, remplacer `const PTG_NUIT_MAX = 720;` par `const PTG_NUIT_MAX = EQP_NUIT_MAX;` sans toucher à ses usages. Dans `team.php`, `eqpServices()` reprend la règle de `ptgServices()` (`attendance.php:72`) : rejeter `$de >= 1440` ou `$a === $de`, poser `$fin = $a > $de ? $a : $a + 1440`, rejeter `$fin - $de > EQP_NUIT_MAX`, et rendre `'a' => l'heure d'horloge de $fin`, `'lendemain' => $fin > 1440`, `'fin' => $fin`. Trier sur `$de` numérique, pas sur la chaîne.

- [ ] **Step 4 : Lancer le test, vérifier qu'il passe**

Run: `php tests/contract/TeamNightShiftTest.php && php tests/contract/TeamAttendanceTest.php && php tests/contract/PlanningPrintTest.php`
Expected: PASS les trois.

- [ ] **Step 5 : Commit**

```bash
git add tests/contract/TeamNightShiftTest.php services/ShopDashboard/common.php services/ShopDashboard/team.php services/ShopDashboard/attendance.php
git commit -m "Le planning garde les services qui passent minuit"
```

---

### Task 2 : L'écriture accepte la nuit

**Files:**
- Modify: `services/ShopDashboard/team.php` (`eqpServiceCadre`, `eqpChevauche`)
- Test: `tests/contract/TeamNightShiftTest.php`

**Interfaces:**
- Consumes: `eqpServices()` et `EQP_NUIT_MAX` de la tâche 1.
- Produces: le contexte de `eqpServiceCadre()` porte en plus `'fin' => int` (minutes depuis le début du jour). `eqpChevauche(array $services, int $emp, int $de, int $fin, int $sauf = 0): ?array` compare sur l'axe étendu.

- [ ] **Step 1 : Écrire le test qui échoue**

Ajouter à `tests/contract/TeamNightShiftTest.php`, avec le faux `ApiClient` de `tests/contract/TeamAttendanceTest.php` :

```php
// 22:00 → 06:00 : accepté, écrit start_hour 22:00:00 et end_hour 06:00:00 sur la date de départ
// 22:00 → 11:00 (13 h) : 422, motif de durée
// 22:00 → 22:00 : 422
// une nuit 22:00–06:00 déjà au planning, puis 05:00–12:00 pour la même personne le même jour : 422 chevauchement
// une nuit 22:00–06:00 déjà au planning, puis 20:00–21:00 la même personne : accepté
```

- [ ] **Step 2 : Lancer le test, vérifier qu'il échoue**

Run: `php tests/contract/TeamNightShiftTest.php`
Expected: FAIL — le premier cas rend 422 « le début avant la fin ».

- [ ] **Step 3 : Implémenter**

Dans `eqpServiceCadre()` (`team.php:613`), garder `$de` et `$a` en minutes d'horloge, calculer `$fin = $a > $de ? $a : $a + 1440`, et refuser en 422 : `$de === null || $a === null || $a === $de || $de >= 1440` avec le message actuel ; `$fin - $de > EQP_NUIT_MAX` avec « un service ne peut pas dépasser 12 h » ; le pas de 5 minutes inchangé. Mettre `'fin' => $fin` dans le contexte rendu. `eqpChevauche()` prend `$fin` au lieu de `$a` et compare chaque service sur `[$s['de'], $s['fin']]`, les deux ramenés à l'axe du jour. Les appelants (`wr_equipe_service_creer`, `wr_equipe_service_modifier`) passent `$c['fin']` ; l'écriture vers TF Buddy continue d'envoyer `$h($c['a'])`, l'heure d'horloge.

- [ ] **Step 4 : Lancer le test, vérifier qu'il passe**

Run: `php tests/contract/TeamNightShiftTest.php && php tests/contract/TeamAttendanceTest.php`
Expected: PASS les deux.

- [ ] **Step 5 : Commit**

```bash
git add tests/contract/TeamNightShiftTest.php services/ShopDashboard/team.php
git commit -m "Un service du planning peut passer minuit"
```

---

### Task 3 : Le planning imprimé

**Files:**
- Modify: `services/ShopDashboard/team.php` (`eqpPlanningDocument`, ligne ~589)
- Test: `tests/contract/PlanningPrintTest.php`

**Interfaces:**
- Consumes: les services portent `lendemain` et `fin` (tâche 1).

- [ ] **Step 1 : Écrire le test qui échoue**

Ajouter à `tests/contract/PlanningPrintTest.php` un service `['id' => 4, 'employe' => 1, 'de' => '22:00', 'a' => '06:00', 'lendemain' => true]` au premier jour, et vérifier que la page porte `22:00–06:00` suivi du repère du lendemain, et que l'en-tête de section compte ces 8 h (`1 personne · 16 h` pour Alain Roux avec son 04:00–12:00).

- [ ] **Step 2 : Lancer le test, vérifier qu'il échoue**

Run: `php tests/contract/PlanningPrintTest.php`
Expected: FAIL — la durée est comptée −16 h.

- [ ] **Step 3 : Implémenter**

Ligne ~589 de `team.php`, la durée devient `($s['fin'] ?? eqpMinutes($s['a'])) - eqpMinutes($s['de'])`, et le libellé ajoute un `<sup>+1</sup>` après l'heure de fin quand `!empty($s['lendemain'])`. Styler ce `sup` dans la feuille du document comme les autres mentions discrètes.

- [ ] **Step 4 : Lancer le test, vérifier qu'il passe**

Run: `php tests/contract/PlanningPrintTest.php`
Expected: PASS.

- [ ] **Step 5 : Commit**

```bash
git add tests/contract/PlanningPrintTest.php services/ShopDashboard/team.php
git commit -m "Le planning imprimé compte et marque les nuits"
```

---

### Task 4 : La veille est lue

**Files:**
- Modify: `services/ShopDashboard/team.php` (`eqpPlanningDonnees`)
- Test: `tests/contract/TeamNightShiftTest.php`

**Interfaces:**
- Produces: chaque jour rendu par `eqpPlanningDonnees()` porte en plus `'reports' => [{employe, de, a, fin, source}]` — les services de la veille dont `fin > 1440`, ramenés sur l'axe du jour (`de` négatif, en minutes), `source` étant la date de la veille. Absent (tableau vide) si la veille ne se lit pas.

- [ ] **Step 1 : Écrire le test qui échoue**

Dans `tests/contract/TeamNightShiftTest.php`, appeler `eqpPlanningDonnees(3, '2026-12-30', 1)` avec le faux client qui rend une nuit `22:00–06:00` au 2026-12-29 ; vérifier que `$out['jours'][0]['reports']` porte une entrée `de === -120`, `fin === 360`, `source === '2026-12-29'`, que `$out['jours'][0]['services']` ne la porte pas, et que le chemin `/shops/3/schedule?date=2026-12-29` a bien été lu. Puis refaire avec la veille en erreur : `reports` vaut `[]` et le jour reste `lu`.

- [ ] **Step 2 : Lancer le test, vérifier qu'il échoue**

Run: `php tests/contract/TeamNightShiftTest.php`
Expected: FAIL — `reports` n'existe pas.

- [ ] **Step 3 : Implémenter**

Dans `eqpPlanningDonnees()` (`team.php:408`), ajouter `$veille = date('Y-m-d', strtotime($du . ' -1 day'))` à `$chemins` sous la clé `'schVeille'`, puis, pour le premier jour seulement, bâtir `reports` à partir de `eqpServices($res['schVeille'], $shop, $veille)` filtré sur `fin > 1440`, avec `de` et `fin` décalés de −1440. Pour les jours suivants de l'étendue, la veille est le jour précédent déjà lu. `reports` reste `[]` quand la réponse n'est pas un tableau.

- [ ] **Step 4 : Lancer le test, vérifier qu'il passe**

Run: `php tests/contract/TeamNightShiftTest.php && php tests/contract/PlanningPrintTest.php`
Expected: PASS les deux.

- [ ] **Step 5 : Commit**

```bash
git add tests/contract/TeamNightShiftTest.php services/ShopDashboard/team.php
git commit -m "La vue Jour lit la veille pour ses nuits"
```

---

### Task 5 : Le client étend les heures et la fenêtre

**Files:**
- Modify: `public/assets/js/shop-dashboard/team.js` (`hh`, `servicesDe`, `bornes`, `echelleEd`)
- Test: `tests/Team/team-night-shift-ui.cjs` (créer, sur le modèle de `tests/Team/team-management-ui.cjs`)

**Interfaces:**
- Consumes: `services[].lendemain` et `jours[].reports` du serveur (tâches 1 et 4).
- Produces: `const NUIT_MAX = 720;` dans `team.js`. `servicesDe()` rend `a` en minutes depuis le début du jour (> 1440 pour une nuit). `hh(x)` rend l'heure d'horloge : `hh(1800) === '06:00'`, `hh(-120) === '22:00'`, `hh(1440) === '24:00'`.

- [ ] **Step 1 : Écrire le test qui échoue**

Dans `tests/Team/team-night-shift-ui.cjs`, charger la vue Jour avec un planning fictif portant un service `22:00–06:00` (`lendemain: true`) et vérifier dans le DOM : la barre de la personne porte le titre `22:00–06:00`, sa durée affichée est `8 h`, le total du jour compte ces 8 h, l'axe va de `22` à au moins `06`, et aucune valeur `30:00` n'apparaît.

- [ ] **Step 2 : Lancer le test, vérifier qu'il échoue**

Run: `node tests/Team/team-night-shift-ui.cjs`
Expected: FAIL — la barre a une largeur négative.

- [ ] **Step 3 : Implémenter**

`hh` (ligne 11) ramène d'abord son argument sur l'horloge : au-dessus de 1440 on retire 1440, en dessous de 0 on ajoute 1440, 1440 reste `24:00`. `servicesDe()` (ligne 104) pose `a: mn(s.a) + (s.lendemain ? 1440 : 0)` pour les services comme pour les absences. `bornes()` (ligne 429) et `echelleEd()` (ligne 748) partent de `[4 * 60, 20 * 60]`, descendent à `-120` dès qu'un report existe, et ne plafonnent plus à `24 * 60` mais à `24 * 60 + NUIT_MAX`, une constante `const NUIT_MAX = 720;` posée en tête du module à côté de `mn`/`hh` ; l'élargissement aux services et à l'ouverture est conservé tel quel. `calculJour()` n'est pas touché : `(s.a - s.de)` donne déjà les bonnes heures.

- [ ] **Step 4 : Lancer le test, vérifier qu'il passe**

Run: `node tests/Team/team-night-shift-ui.cjs && node tests/Team/team-management-ui.cjs`
Expected: PASS les deux.

- [ ] **Step 5 : Commit**

```bash
git add tests/Team/team-night-shift-ui.cjs public/assets/js/shop-dashboard/team.js
git commit -m "La vue Jour tient les heures qui passent minuit"
```

---

### Task 6 : Le report de la veille et l'éditeur

**Files:**
- Modify: `public/assets/js/shop-dashboard/team.js` (`rendJour`, `editeur`, `traceLignes`), `public/assets/css/shop-dashboard/dashboard.css` (classe `eqp-bar` voisine)
- Test: `tests/Team/team-night-shift-ui.cjs`

**Interfaces:**
- Consumes: `jours[].reports` (tâche 4), `hh` et les bornes étendues (tâche 5).

- [ ] **Step 1 : Écrire le test qui échoue**

Ajouter à `tests/Team/team-night-shift-ui.cjs` : avec un `reports` portant `{employe: 7, de: -120, fin: 360}`, la ligne de la personne porte une barre `.eqp-bar.rep`, sans `data-eqp-bar` (non cliquable), titrée `22:00–06:00 · la veille` ; le total d'heures du jour ne bouge pas. Puis, dans l'éditeur, tirer une ligne de `22:00` à `06:00` affiche `22:00–06:00`, la durée `8 h`, et la mention `fin le lendemain`.

- [ ] **Step 2 : Lancer le test, vérifier qu'il échoue**

Run: `node tests/Team/team-night-shift-ui.cjs`
Expected: FAIL — aucune barre de report n'est rendue.

- [ ] **Step 3 : Implémenter**

Avant de toucher au visuel, lire `docs/design-system/DESIGN_RULES.md` et la vue de référence la plus proche dans `docs/design-system/REFERENCE_VIEWS.md`. Dans `rendJour()`, la fonction `ligne(e)` ajoute les barres de `C.reports` filtrées sur la personne, en `<span class="eqp-bar rep">` sans `data-eqp-bar`, avec le titre `hh(de)–hh(fin) · la veille`. La classe `rep` reprend `eqp-bar` en aplat gris neutre du jeu de tokens, sans bord coloré. `calculJour()` ne les voit pas : elles ne passent pas par `servicesDe()`. Dans `editeur()` et `traceLignes()`, la bulle de fin ajoute `fin le lendemain` quand `l.a > 1440` ; `lignesBornes()` autorise désormais une fin au-delà de 1440, bornée par `l.de + NUIT_MAX`.

- [ ] **Step 4 : Lancer le test, vérifier qu'il passe**

Run: `node tests/Team/team-night-shift-ui.cjs && node tests/Team/team-management-ui.cjs`
Expected: PASS les deux.

- [ ] **Step 5 : Vérifier à l'écran**

Ouvrir la vue Jour sur données de test en 1920 × 1080 puis en 1280 de large : la nuit de la veille se lit comme un report, la nuit du jour sort du bord droit sans casser l'axe. Noter les limites de la vérification.

- [ ] **Step 6 : Commit**

```bash
git add tests/Team/team-night-shift-ui.cjs public/assets/js/shop-dashboard/team.js public/assets/css/shop-dashboard/dashboard.css
git commit -m "La nuit de la veille se lit en report, l'éditeur la dessine"
```
