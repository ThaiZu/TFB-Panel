# 15 · Règles de fidélité et Bingo

Le magasin lit les règles qui s’appliquent chez lui, pour les expliquer au comptoir.

Écran du Panel : `/panel/clients/cards` : « Ses règles » et « Bingo de la saison ».

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les règles existent côté réseau : `GET /admin/loyalty/personal/config` et `GET /admin/loyalty/personal/bingo`, avec la permission `LOYALTY.MANAGE`. Le magasin lit seulement les clients et les totaux (`/shops/{shopId}/loyalty/customers` et `/shops/{shopId}/loyalty/statistics`).

## Tables

Aucune table à créer. Lire les tables qui servent déjà aux routes `/admin/loyalty/*`.


## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/loyalty/rules` | Les points, les cadeaux et les cartes à timbres |
| GET | `/loyalty/bingo` | La saison en cours et la suivante |

Réponse de `GET /loyalty/rules` :

```json
{
  "data": {
    "points": {
      "slice_cents": 100,
      "points_per_slice": 1,
      "multipliers": [
        {"weekday": 2, "starts_at": "14:00", "ends_at": "17:00", "coefficient": "2.00"}
      ]
    },
    "offers": [
      {"id_product": 118, "product_name": "Croissant", "point_price": 40, "validity_days": 30}
    ],
    "stamp_programs": [
      {
        "id": 2,
        "name": "Carte pain",
        "products": [
          {"id": 77, "name": "Pain blanc"}
        ],
        "stamps_required": 10,
        "reward": "Un pain offert",
        "validity_days": 365
      }
    ]
  }
}
```

Réponse de `GET /loyalty/bingo` :

```json
{
  "data": {
    "current": {
      "id": 4,
      "name": "Hiver",
      "start_date": "2026-12-07",
      "end_date": "2027-03-07",
      "threshold_cents": 1000,
      "validity_days": 30,
      "weeks": [
        {"number": 1, "start_date": "2026-12-07", "theme": "Cannelle", "icon": "star"}
      ],
      "rewards": [
        {"milestone": 3, "amount_cents": 200}
      ]
    },
    "next": null
  }
}
```

## Règles

- Lecture seule. Les réglages restent au réseau.
- Ne rendre que les multiplicateurs de ce magasin et ceux qui valent partout.
- Ne pas rendre les numéros de campagne ni les autres réglages internes.
- Les textes sortent dans la langue de `Accept-Language`, en français par défaut.
- Sans saison en cours, `current` vaut `null`.
- Les noms des champs des cartes à timbres sont à aligner sur le programme existant : la documentation ne montre pas son réglage.

## C'est prêt quand

- [ ] Un compte sans `LOYALTY.MANAGE` lit ces deux routes et reçoit toujours 403 sur les routes du réseau.
- [ ] Les règles rendues sont celles que la caisse applique.
- [ ] Un multiplicateur réservé à un autre magasin n'apparaît pas.
