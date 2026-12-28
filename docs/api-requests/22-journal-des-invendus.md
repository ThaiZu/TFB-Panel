# 22 · Journal des invendus

Le magasin voit qui a noté quoi, à quelle heure et pour quelle raison, sur la période de son choix.

Écran du Panel : `Les chiffres › Invendus` : la personne et l’heure de chaque saisie.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les données sont déjà là : la table `product_movement` garde `id_employee`, `id_product`, `quantity`, `reason`, `source` et `created_at` pour chaque mouvement `WASTE`. `GET /shops/{idShop}/products/waste` rend seulement des totaux par produit. `GET /shops/{shop}/waste-reports/today` donne le détail, mais pour le jour même et seulement avec le jeton d'un appareil.

## Tables

### `product_movement` (table existante, à compléter)

Aucune colonne à ajouter. Un index suffit, s’il n’existe pas déjà.


### Migration SQL

```sql
ALTER TABLE product_movement
  ADD KEY idx_movement_waste (id_shop, movement_type, created_at, id);
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/waste-log?from=&to=&employee=&product=&cursor=` | Les saisies, la plus récente en premier |

Réponse :

```json
{
  "data": {
    "from": "2026-12-22",
    "to": "2026-12-28",
    "items": [
      {
        "id": 55120,
        "created_at": "2026-12-28T18:42:10+01:00",
        "employee": {"id": 41, "display_name": "Camille D."},
        "product": {"id": 118, "name": "Croissant"},
        "quantity": "6.000",
        "reason": "unsold",
        "reason_label": "Invendu",
        "source": "KITCHEN",
        "value_net": "4.32"
      }
    ],
    "next_cursor": null
  }
}
```

## Règles

- Lecture seule.
- La période fait 92 jours au plus, avec 200 lignes par page.
- Une saisie sans personne rend `employee: null`.
- `value_net` est le coût de recette du magasin, hors TVA. Il vaut `null` si la recette n'a pas de coût.
- La somme des quantités doit être celle de `GET /shops/{idShop}/products/waste` sur la même période.
- Le code de caisse et le téléphone de la personne ne sortent pas.

## C'est prêt quand

- [ ] La somme du journal d'une journée est égale au total affiché aujourd'hui.
- [ ] Une saisie faite à 23 h 50 reste sur le bon jour.
- [ ] Le compte du magasin y accède sans jeton d'appareil.
