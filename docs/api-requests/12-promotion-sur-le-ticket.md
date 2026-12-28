# 12 · La promotion de chaque ligne de ticket

Aujourd’hui le Panel devine la promotion d’une ligne à partir du montant de la remise. Avec le numéro de la promotion, le compte est exact.

Écran du Panel : `Ventes par catégorie › Promotions` et « Où les promotions sont utilisées ».

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

La caisse envoie déjà `promotion_id` et `promotion_group` pour chaque produit dans `POST /pos/transactions/commit-paid-sale`. La réponse contient aussi `applied_promotions`. En revanche `GET /shops/{id}/transactions?include=products` ne rend que `item_discount_value`. À vérifier d'abord : si le numéro est déjà enregistré quelque part, il suffit de le rendre.

## Tables

### `transaction_product` (table existante, à compléter)

À faire seulement si le numéro n’est pas déjà enregistré.

| Colonne à ajouter | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_promotion` | INT UNSIGNED | oui | → promotion | La promotion appliquée |
| `promotion_type` | VARCHAR(40) | oui |  | Son type au moment de la vente |
| `promotion_name` | VARCHAR(160) | oui |  | Son nom au moment de la vente |
| `promotion_group_key` | CHAR(36) | oui |  | Relie les lignes d'un même bundle ou d'un même « X+Y » |
| `id_voucher` | INT UNSIGNED | oui | → voucher | Le bon utilisé |
| `discount_source` | ENUM('promotion','voucher','manual','flash_sale','client') | oui |  | D'où vient la remise |

### Migration SQL

```sql
ALTER TABLE transaction_product
  ADD COLUMN id_promotion INT UNSIGNED NULL,
  ADD COLUMN promotion_type VARCHAR(40) NULL,
  ADD COLUMN promotion_name VARCHAR(160) NULL,
  ADD COLUMN promotion_group_key CHAR(36) NULL,
  ADD COLUMN id_voucher INT UNSIGNED NULL,
  ADD COLUMN discount_source ENUM('promotion','voucher','manual','flash_sale','client') NULL,
  ADD KEY idx_tp_promotion (id_promotion, id_transaction);
```

## API à créer

Toutes les adresses commencent par `/api/v1`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/shops/{id}/transactions?date=&include=products` | Existe : ajouter `promotion` à chaque ligne |
| GET | `/shops/{shopId}/transactions/{transactionId}` | Existe : même ajout |
| GET | `/panel/shops/{shop}/promotions/usage?from=&to=` | Nouvelle : le total par promotion |

Une ligne de ticket :

```json
{
  "id_product": 118,
  "quantity": "2.000",
  "unit_gross_price": "3.20",
  "item_discount_value": "1.60",
  "total_gross_value_after_discount": "4.80",
  "promotion": {"id": 45, "type": "BUY_X_GET_Y", "name": "2 croissants + 1", "group": "8f6c1f0e-5a1c-4d57-9a57-0c8a3f1f6b11", "source": "promotion"}
}
```

Réponse de `GET /promotions/usage` :

```json
{
  "data": {
    "from": "2026-12-01",
    "to": "2026-12-28",
    "items": [
      {
        "promotion": {"id": 45, "name": "2 croissants + 1", "type": "BUY_X_GET_Y"},
        "tickets": 62,
        "uses": 70,
        "quantity": "210.000",
        "sales_gross": "448.00",
        "discount_gross": "224.00"
      }
    ],
    "other_discounts": {"tickets": 11, "discount_gross": "38.40"},
    "unknown_before": "2027-01-15"
  }
}
```

## Règles

- Le numéro s'écrit au moment de la vente et ne change plus, même si la promotion est modifiée ou supprimée.
- Les anciennes lignes restent vides. `promotion: null` avec une remise veut dire « on ne sait pas ».
- `unknown_before` donne la date à partir de laquelle les numéros sont enregistrés.
- Un bundle vendu deux fois compte deux utilisations, même sur un seul ticket.
- Une vente annulée ou corrigée sort du total.
- La vente en caisse ne doit pas ralentir ni échouer à cause de ces champs.

## C'est prêt quand

- [ ] Un « X+Y », un bundle, une remise programmée et un bon passés en caisse ressortent chacun avec leur source.
- [ ] La somme des remises par promotion et des autres remises est égale à la remise totale du jour.
- [ ] Un ancien lecteur de l'API qui ignore `promotion` fonctionne comme avant.
