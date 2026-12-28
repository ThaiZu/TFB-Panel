# 13 · Lire toutes les promotions

Le magasin voit toutes les promotions qui le concernent : « X+Y », bundles, quantités et remises, en cours, à venir et terminées.

Écran du Panel : `/panel/products/promotions` et `Ventes par catégorie › Promotions`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

`GET /shops/{shopId}/scheduled-product-discounts/active` donne au magasin les remises programmées en cours. Les autres (`/admin/promotions/bundles`, `/admin/promotions/buy-x-get-y`, `/admin/promotions/quantity`, `/admin/promotions/scheduled-product-discount`) demandent la permission `MENU.BUNDLE.MANAGE`.

## Tables

Aucune table à créer. Lire les tables qui servent déjà aux routes `/admin/promotions/*`.


## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/promotions?status=&type=&from=&to=` | La liste |
| GET | `/promotions/{id}` | Le détail d'une promotion |

Réponse de `GET /promotions` :

```json
{
  "data": {
    "items": [
      {
        "id": 45,
        "type": "BUY_X_GET_Y",
        "name": "2 croissants + 1",
        "status": "running",
        "valid_from": "2026-12-01",
        "valid_to": "2026-12-31",
        "sales_channel_scope": "POS",
        "activation_mode": "AUTOMATIC",
        "schedule": [
          {"day_of_week": 1, "time_from": "07:00", "time_to": "11:00"}
        ],
        "products": [
          {"id_product": 118, "id_product_portion": null, "role": "trigger", "quantity": 2},
          {"id_product": 118, "id_product_portion": null, "role": "reward", "quantity": 1}
        ],
        "discount": {"type": "FREE", "value": null},
        "bundle_price": null,
        "owner": "network",
        "editable": false
      }
    ],
    "pagination": {"page": 1, "limit": 50, "total": 1}
  }
}
```

## Règles

- Rendre les promotions de tous les magasins et celles où ce magasin est choisi. Pas les autres.
- Ne pas rendre la liste des autres magasins concernés, ni l'auteur.
- `status` est calculé à l'heure du magasin : `planned`, `running`, `finished` ou `stopped`.
- Les brouillons du réseau ne sortent pas.
- Une promotion terminée reste lisible au moins 25 mois, pour comparer avec l'an passé.
- Ne pas élargir la permission `MENU.BUNDLE.MANAGE` aux magasins : créer cette lecture à part.

## C'est prêt quand

- [ ] Une promotion réservée à un autre magasin n'apparaît pas et son détail répond 404.
- [ ] Les quatre types ressortent avec leurs produits.
- [ ] Une promotion finie le mois passé se retrouve avec `status=finished`.
