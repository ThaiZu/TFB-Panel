# 16 · Profils de fidélité

Le Panel range les clients selon leur rythme de passage. Les seuils sont écrits dans son code ; chaque magasin doit pouvoir les régler.

Écran du Panel : `/panel/clients/loyalty`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les clients et leurs tickets se lisent. Aucun réglage de profil n'existe. Les valeurs de départ sont dans la constante `LOYALTY_PROFILES` de `services/ShopDashboard/loyalty.php`, dans le dépôt du Panel.

## Tables

### `loyalty_profile`

Un profil. Les lignes sans magasin sont celles du réseau, utilisées par défaut.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | oui |  | Le magasin ; vide : tout le réseau |
| `name` | VARCHAR(40) | non |  | Le nom |
| `visits` | TINYINT UNSIGNED DEFAULT 0 | non |  | Le nombre de passages |
| `per_unit` | ENUM('week','month','base') | non |  | Par semaine, par mois, ou le profil du bas sans condition |
| `color` | CHAR(7) | non |  | La couleur, #rrggbb |
| `position` | TINYINT UNSIGNED | non |  | L'ordre, 1 pour le plus fidèle |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ loyalty_profile : id_shop
```

### Migration SQL

```sql
CREATE TABLE loyalty_profile (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  name VARCHAR(40) NOT NULL,
  visits TINYINT UNSIGNED NOT NULL DEFAULT 0,
  per_unit ENUM('week','month','base') NOT NULL,
  color CHAR(7) NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_loyalty_profile (id_shop, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/loyalty/profiles` | Les profils du magasin, ou ceux du réseau |
| PUT | `/loyalty/profiles` | Remplace toute la liste |
| DELETE | `/loyalty/profiles` | Revient à ceux du réseau |

Réponse de `GET /loyalty/profiles`, avec les valeurs actuelles du Panel :

```json
{
  "data": {
    "source": "network",
    "revision": "9f2c4e",
    "items": [
      {"id": 1, "name": "Fanbase", "visits": 3, "per_unit": "week", "color": "#8d1d2c", "position": 1},
      {"id": 2, "name": "Fidèle", "visits": 2, "per_unit": "week", "color": "#b03048", "position": 2},
      {"id": 3, "name": "Hebdo", "visits": 1, "per_unit": "week", "color": "#b0792a", "position": 3},
      {"id": 4, "name": "Régulier", "visits": 2, "per_unit": "month", "color": "#3f7a52", "position": 4},
      {"id": 5, "name": "Occasionnel", "visits": 1, "per_unit": "month", "color": "#1b6fa8", "position": 5},
      {"id": 6, "name": "Découverte", "visits": 0, "per_unit": "base", "color": "#9a948b", "position": 6}
    ]
  }
}
```

## Règles

- De deux à six profils, dont un seul `base`, toujours en dernier.
- Les seuils descendent. Une semaine compte pour quatre semaines par mois : 1 fois par semaine = 4 par mois.
- Deux seuils égaux sont refusés avec 422 `THRESHOLDS_NOT_ORDERED`.
- La migration crée les profils du réseau avec les valeurs actuelles du Panel, pour que rien ne bouge.
- `PUT` envoie la `revision` lue. Si elle a changé, répondre 409.

## C'est prêt quand

- [ ] Un magasin sans réglage reçoit les profils du réseau.
- [ ] Le changement d'un magasin n'a pas d'effet sur les autres.
- [ ] `DELETE` rend à nouveau `source: network`.
