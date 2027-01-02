# CA net par ETP, douze mois glissants

Panel TFB — Les chiffres › Mois. Ce document dit ce que l'écran va montrer, et ce qui manque dans TF Buddy pour le faire.

Captures jointes : `maquette-avant.png`, `maquette-apres.png`, `maquette-avant-apres.png` (1920 px) et `maquette-apres-1280.png`.

## L'écran

La carte « Les douze derniers mois » existe déjà. Elle a trois mesures : clients, panier moyen, articles par client. On en ajoute une quatrième, « CA net / ETP » :

- la courbe des douze derniers mois clos ;
- le même mois un an plus tôt, en pointillé ;
- un trait horizontal au minimum décidé par la marque, 13 000 € de CA net par ETP aujourd'hui ;
- les trois tuiles de droite, comme pour les autres mesures.

Le minimum est une valeur de réglage, pas une constante écrite dans le code. La marque la change quand elle veut.

## Le calcul

Pour un mois :

```
CA net      = total_sales − total_tax
ETP         = heures du personnel du mois ÷ 168
CA net/ETP  = CA net ÷ ETP
```

168 heures pour un ETP, c'est la convention déjà utilisée dans Mon équipe › Planning, où la même mesure existe pour le mois en cours.

Le minimum décidé vaut 13 000 € de CA net par ETP. Mon équipe › Planning affiche le même nombre, mais sur le CA encaissé, TVA comprise. Ici on divise le CA net, donc la barre est environ 6 % plus dure. C'est voulu : on garde 13 000 €, on ne le recalcule pas pour le net. Ne ramenez pas les deux écrans à une seule valeur.

## Ce qui manque

Le CA et la TVA du mois viennent déjà de `GET /shops/{shop}/statistics/monthly-summary`. Les heures du personnel, non.

`employee_cost` est dans la réponse, mais le coût ne remplace pas les heures : le taux horaire change d'une personne à l'autre et d'un mois à l'autre, et on obtiendrait un ETP faux.

Le seul endroit où le Panel peut lire des heures est le planning, `GET /shops/{shop}/schedule?date=`, un appel par jour. Douze mois font environ 365 appels, et avec le N-1 environ 730. Un écran ne peut pas s'ouvrir là-dessus.

## L'API à développer

### Ce qu'on préfère : trois champs de plus dans `monthly-summary`

Rien de nouveau à appeler, rien à changer côté Panel sur la route. La même requête qu'aujourd'hui :

```
GET /shops/{shop}/statistics/monthly-summary?date_from=2026-01&date_to=2026-12
```

La réponse garde tous ses champs et en gagne trois, dans chaque ligne de mois, à côté de `employee_cost` :

```json
{
  "period": "2026-12",
  "total_sales": 146000.00,
  "total_tax": 8264.15,
  "transactions_count": 13200,
  "employee_cost": 41200.00,
  "employee_cost_share": 29.90,

  "employee_hours": 1512.00,
  "employee_hours_worked": 1438.50,
  "franchisee_hours": 169.00
}
```

| champ | type | ce que c'est |
| --- | --- | --- |
| `employee_hours` | nombre ou `null` | heures payées du mois pour le magasin, absences payées comprises, franchisé compris |
| `employee_hours_worked` | nombre ou `null` | heures réellement au magasin, absences payées déduites |
| `franchisee_hours` | nombre ou `null` | heures du franchisé et de ses associés, déjà comptées dans les deux premières |

Décimales : deux suffisent. Unité : l'heure, pas la minute.

### Les règles de calcul

1. Les heures sont celles du planning du magasin, les mêmes que `GET /shops/{shop}/schedule?date=` rend jour par jour. Si on additionne les services d'un mois sur cette route, on doit retrouver `employee_hours` à l'arrondi près.
2. Un service à cheval sur deux mois compte entièrement dans le mois où il commence. C'est déjà la règle de `/schedule`, qui range un service de nuit sur sa date de début.
3. Une valeur inconnue vaut `null`, jamais `0`. Le Panel écrit « planning non lu » et ne trace pas le point. Un `0` donnerait un ETP nul et une division par zéro.
4. Les heures suivent la même source que `employee_cost`. Si le coût du mois est lu, les heures du mois le sont aussi.
5. `date_from` et `date_to` marchent comme aujourd'hui. Le Panel demandera vingt-quatre mois d'un coup, l'année en cours et celle d'avant.
6. Un mois en cours rend les heures déjà planifiées, du 1er à aujourd'hui compris.

### Si toucher à `monthly-summary` est trop lourd

Une route à part fait l'affaire, même contenu :

```
GET /shops/{shop}/statistics/monthly-staff-hours?date_from=2026-01&date_to=2026-12
```

```json
{
  "shop_id": 12,
  "months": [
    { "period": "2026-11", "employee_hours": 1445.00, "employee_hours_worked": 1389.00, "franchisee_hours": 160.00 },
    { "period": "2026-12", "employee_hours": 1512.00, "employee_hours_worked": 1438.50, "franchisee_hours": 169.00 }
  ]
}
```

Mêmes règles, mêmes types. Un mois sans planning lu sort quand même, avec ses trois champs à `null`.

### Erreurs

- `date_from` après `date_to`, ou un mois mal écrit : `400`.
- Plus de vingt-quatre mois demandés : `400`, avec le maximum dans le message.
- Magasin inconnu ou sans accès : comme `monthly-summary` aujourd'hui, ne changez rien.

### Comment on vérifiera

Un magasin, un mois clos. On additionne les services de `/schedule` sur les trente jours et on compare à `employee_hours`. On veut le même nombre à 0,5 h près. Donnez-nous le magasin et le mois sur lesquels vous avez testé, on refait le même calcul de notre côté.

### Une question à trancher

`employee_hours` inclut-il le franchisé ? Nous pensons que oui, et `franchisee_hours` sert à le retirer quand le magasin veut lire son ETP salarié seul. Si vous voyez les choses autrement, dites-le avant de coder.

## Côté Panel

C'est écrit et en place. Le Panel lit déjà `employee_hours` dans `monthly-summary`, en tire l'ETP et rend `caNet`, `etp` et `etpMinimum` sur chaque mois de `/ventes/semaines?vue=mois`. Tant que le champ n'arrive pas, `etp` vaut `null` et la mesure ne paraît pas du tout : la carte garde ses trois mesures d'aujourd'hui. Le jour où vous livrez les heures, la quatrième s'allume toute seule, sans rien à déployer chez nous.

On ne déduit pas des heures d'un coût, et un mois sans heures lues ne trace pas de point plutôt que d'en inventer un.

Fichiers : `services/ShopDashboard/period_figures.php` (`ep_mois_caNet`), `services/ShopDashboard/reports.php` (`rptMoisVentes`), `services/ShopDashboard/team_data.php` (`eqpEtp`, le minimum décidé) et `public/assets/js/shop-dashboard/figures.js` (`rendSemaines`). Le test `tests/browser/figures-ca-net-etp.cjs` tient les deux états.
