# 11 · Comparaison au réseau

Le magasin se compare aux autres pour un jour, une semaine, une période ou un produit, sans jamais voir leur nom ni leurs chiffres.

Écran du Panel : la place du magasin dans La semaine, L’année et le briefing du lundi ; les lignes « réseau » de l’analyse des produits.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

`GET /panel/shops/{shopId}/insights?year=&month=` donne déjà, pour un mois, la valeur du magasin, la moyenne du réseau et la place (`your_value`, `network_avg`, `your_rank`, `total_count`). Le Panel l'affiche dans Rapports › Réseau. Pour la place du mois, il n'y a donc rien à créer. Il manque les autres durées, les produits et les tâches.

## Tables

### `shop_metric_daily`

Un total par magasin, par jour et par mesure, rempli chaque nuit. Il évite de relire tous les tickets du réseau à chaque affichage.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `metric_date` | DATE | non | PK | Le jour |
| `metric_key` | VARCHAR(60) | non | PK | La mesure : `revenue`, `transactions_count`, `items_sold`, `waste_value`, `tasks_done`, `tasks_total` |
| `dimension` | ENUM('shop','category','product') DEFAULT 'shop' | non | PK | Tout le magasin, une catégorie ou un produit |
| `id_dimension` | INT UNSIGNED DEFAULT 0 | non | PK | Le numéro de la catégorie ou du produit ; 0 pour tout le magasin |
| `value` | DECIMAL(14,3) | non |  | Le total du jour |
| `is_final` | TINYINT(1) DEFAULT 0 | non |  | Le jour est clos |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_metric_daily : id_shop
```

### Migration SQL

```sql
CREATE TABLE shop_metric_daily (
  id_shop INT UNSIGNED NOT NULL,
  metric_date DATE NOT NULL,
  metric_key VARCHAR(60) NOT NULL,
  dimension ENUM('shop','category','product') NOT NULL DEFAULT 'shop',
  id_dimension INT UNSIGNED NOT NULL DEFAULT 0,
  value DECIMAL(14,3) NOT NULL,
  is_final TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,metric_date,metric_key,dimension,id_dimension),
  KEY idx_metric_network (metric_key, dimension, id_dimension, metric_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/network-comparison?from=&to=&metrics=` | La valeur, la moyenne et la place sur la période |
| GET | `/network-comparison/series?from=&to=&metric=&step=week` | La même chose, semaine par semaine |
| GET | `/network-comparison/products?from=&to=&product=` | Un produit face à la moyenne |
| GET | `/network-comparison/products?from=&to=&category=` | Une catégorie face à la moyenne |

Réponse de `GET /network-comparison` :

```json
{
  "data": {
    "from": "2026-12-21",
    "to": "2026-12-27",
    "shop_count": 9,
    "metrics": {
      "avg_ticket": {"unit": "amount", "lower_is_better": false, "your_value": "11.42", "network_avg": "10.87", "your_rank": 3, "total_count": 9}
    }
  }
}
```

## Règles

- Moins de trois magasins avec des chiffres : répondre 422, comme `insights`.
- Ne rendre ni nom, ni numéro, ni valeur d'un autre magasin. Ne pas ajouter la valeur du premier.
- Une moyenne de rapport se calcule sur les totaux : panier moyen = ventes du réseau ÷ tickets du réseau.
- Garder les mêmes noms de champs et les mêmes mesures que `insights`.
- Un magasin fermé toute la période ne compte ni dans la moyenne ni dans la place.
- Quand un ticket est corrigé après coup, recalculer son jour.

## C'est prêt quand

- [ ] Sur un mois entier, la réponse est égale à celle de `insights`.
- [ ] Avec deux magasins actifs, la réponse est 422.
- [ ] Une recherche du nom des autres magasins dans la réponse ne trouve rien.
