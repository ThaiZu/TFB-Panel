# 14 · Lancer un bundle

Le Panel propose déjà des couples de produits et un prix. Le magasin doit pouvoir lancer le bundle lui-même, chez lui seulement.

Écran du Panel : `/panel/products/promotions`, le bouton « Lancer ».

Lire d'abord [les règles communes](00-regles-communes.md). Le bundle créé se lit avec la [fiche 13](13-lire-toutes-les-promotions.md) et se mesure avec la [fiche 12](12-promotion-sur-le-ticket.md). L’envoi de la fiche à l’équipe est dans la [fiche 25](25-boite-mail-et-messages-automatiques.md).

## Ce que TF Buddy a déjà

`POST /admin/promotions/bundles` et `POST /admin/promotions/bundles/calculate` existent, avec la permission `MENU.BUNDLE.MANAGE`. Le corps accepte `shop_scope_type`, `shop_ids`, `bundle_promotion.bundle_price`, `items` et `schedule`. Il n'a ni date de début, ni date de fin, ni canal de vente.

## Tables

### `promotion` (table existante, à compléter)

La table des promotions. Son nom est supposé : utiliser le vrai.

| Colonne à ajouter | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_owner_shop` | INT UNSIGNED | oui | → shops | Le magasin qui l'a créée ; vide : le réseau |
| `valid_from` | DATE | oui |  | À ajouter si les bundles n'ont pas de dates |
| `valid_to` | DATE | oui |  | À ajouter si les bundles n'ont pas de dates |
| `request_key` | CHAR(36) | oui |  | Empêche de créer deux fois |

### Migration SQL

```sql
ALTER TABLE promotion
  ADD COLUMN id_owner_shop INT UNSIGNED NULL,
  ADD COLUMN valid_from DATE NULL,
  ADD COLUMN valid_to DATE NULL,
  ADD COLUMN request_key CHAR(36) NULL,
  ADD UNIQUE KEY uq_promotion_request (id_owner_shop, request_key),
  ADD KEY idx_promotion_owner (id_owner_shop, valid_to);
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| POST | `/promotions/bundles/calculate` | Le prix normal, la remise et la marge, sans rien créer |
| POST | `/promotions/bundles` | Crée et lance le bundle |
| PATCH | `/promotions/bundles/{id}` | Change le nom, la date de fin ou les horaires |
| POST | `/promotions/bundles/{id}/stop` | L'arrête tout de suite |

Corps de `POST /promotions/bundles` :

```json
{
  "request_key": "a2b6c1a0-8f5e-4f2e-9a0b-6f1f3f6b2d44",
  "name": "Café et croissant",
  "bundle_price": "4.50",
  "items": [
    {"id_product": 118, "id_product_portion": null, "quantity": 1},
    {"id_product": 240, "id_product_portion": null, "quantity": 1}
  ],
  "valid_from": "2027-01-04",
  "valid_to": "2027-01-31",
  "sales_channel_scope": "POS",
  "schedule": []
}
```

Réponse :

```json
{
  "data": {"id": 312, "status": "planned", "regular_price": "5.20", "bundle_price": "4.50", "discount": "0.70", "margin_percent": "61.4", "version": 1}
}
```

## Règles

- Le serveur impose `SELECTED_SHOPS` avec le seul magasin du jeton. Un `shop_ids` envoyé est refusé avec 422.
- Les prix et les coûts de recette sont ceux du magasin, relus au serveur.
- Refuser un prix égal ou plus haut que le prix normal (422 `NO_DISCOUNT`) et un prix sous le coût des recettes (422 `BELOW_COST`).
- Chaque produit doit être en vente dans le magasin.
- La durée maximale et le nombre de bundles en même temps se règlent côté réseau. Proposer 31 jours et 3 bundles.
- Le magasin ne modifie que ses propres bundles. Les produits et le prix ne changent plus une fois le bundle lancé.
- Un bundle qui commence aujourd'hui arrive en caisse sans redémarrer le poste.

## C'est prêt quand

- [ ] Un bundle créé par un magasin marche à sa caisse et pas dans un autre magasin.
- [ ] Deux clics sur « Lancer » créent un seul bundle.
- [ ] Arrêter le bundle le retire de la caisse en moins d'une minute.
