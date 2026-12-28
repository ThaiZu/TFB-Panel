# 07 · Fournisseurs et paiements

Le magasin voit ce qu’il doit à chaque fournisseur, quand il doit payer et ce qui est déjà payé. Ces deux pages n’ont pas encore de maquette dans le Panel : leur contenu est déduit du nom des menus et doit être confirmé avant de coder.

Écran du Panel : les entrées grises « Fournisseurs » et « Paiements » du menu Trésorerie.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les commandes de matières existent. Les factures d'un fournisseur se lisent côté fournisseur (`/material-suppliers/{supplierId}/orders/{orderId}/invoices`). Il n'y a pas de liste des factures à payer pour un magasin, ni de suivi des paiements.

## Tables

### `shop_supplier_bill`

Une facture reçue par le magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_material_supplier` | INT UNSIGNED | oui | → material_supplier | Le fournisseur connu de TF Buddy |
| `supplier_name` | VARCHAR(160) | non |  | Son nom au moment de la saisie |
| `bill_number` | VARCHAR(80) | non |  | Le numéro de la facture |
| `bill_date` | DATE | non |  | La date de la facture |
| `due_date` | DATE | non |  | La date limite |
| `amount_net` | DECIMAL(12,2) | non |  | Hors TVA |
| `vat_amount` | DECIMAL(12,2) | non |  | La TVA |
| `amount_gross` | DECIMAL(12,2) | non |  | Le total à payer |
| `id_material_order` | INT UNSIGNED | oui | → material_order | La commande liée |
| `id_attachment` | INT UNSIGNED | oui | → attachment | Le PDF |
| `is_disputed` | TINYINT(1) DEFAULT 0 | non |  | Le magasin conteste la facture |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_supplier_payment`

Un paiement, total ou partiel.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_bill` | BIGINT UNSIGNED | non | → `shop_supplier_bill` | La facture |
| `paid_on` | DATE | non |  | Le jour du paiement |
| `amount` | DECIMAL(12,2) | non |  | Le montant |
| `method` | ENUM('transfer','direct_debit','card','cash','other') | non |  | Le moyen |
| `reference` | VARCHAR(140) | oui |  | La communication |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_supplier_bill : id_shop
  material_supplier |o--o{ shop_supplier_bill : id_material_supplier
  material_order |o--o{ shop_supplier_bill : id_material_order
  attachment |o--o{ shop_supplier_bill : id_attachment
  shop_supplier_bill ||--o{ shop_supplier_payment : id_bill
```

### Migration SQL

```sql
CREATE TABLE shop_supplier_bill (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_material_supplier INT UNSIGNED NULL,
  supplier_name VARCHAR(160) NOT NULL,
  bill_number VARCHAR(80) NOT NULL,
  bill_date DATE NOT NULL,
  due_date DATE NOT NULL,
  amount_net DECIMAL(12,2) NOT NULL,
  vat_amount DECIMAL(12,2) NOT NULL,
  amount_gross DECIMAL(12,2) NOT NULL,
  id_material_order INT UNSIGNED NULL,
  id_attachment INT UNSIGNED NULL,
  is_disputed TINYINT(1) NOT NULL DEFAULT 0,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_supplier_bill (id_shop, supplier_name, bill_number),
  KEY idx_supplier_bill_due (id_shop, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_supplier_payment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_bill BIGINT UNSIGNED NOT NULL,
  paid_on DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('transfer','direct_debit','card','cash','other') NOT NULL,
  reference VARCHAR(140) NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_supplier_payment (id_bill),
  CONSTRAINT fk_shop_supplier_payment_1 FOREIGN KEY (id_bill) REFERENCES shop_supplier_bill (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/supplier-bills?status=&supplier=&due_before=` | Les factures, avec le total dû et en retard |
| GET | `/supplier-bills/suppliers` | Un total par fournisseur |
| POST | `/supplier-bills` | Ajoute une facture |
| PATCH | `/supplier-bills/{id}` | La corrige ou la conteste |
| POST | `/supplier-bills/{id}/payments` | Note un paiement |
| DELETE | `/supplier-bills/{id}/payments/{payment}` | Retire un paiement noté par erreur |

Réponse de `GET /supplier-bills` :

```json
{
  "data": {
    "totals": {"open": "8420.50", "overdue": "1210.00"},
    "items": [
      {
        "id": 5,
        "supplier": {"id": 12, "name": "Moulin du Nord"},
        "bill_number": "2026-1184",
        "bill_date": "2026-12-02",
        "due_date": "2027-01-01",
        "amount_gross": "1210.00",
        "paid": "500.00",
        "remaining": "710.00",
        "status": "partial",
        "version": 1
      }
    ]
  }
}
```

## Règles

- Le statut est calculé : `open`, `partial`, `paid`, `overdue` ou `disputed`.
- Refuser un paiement plus grand que le reste dû avec 422 `AMOUNT_TOO_HIGH`.
- Refuser deux fois le même numéro chez le même fournisseur avec 409 `BILL_EXISTS`.
- Cette API note des paiements. Elle n'en lance aucun à la banque.

## C'est prêt quand

- [ ] Deux paiements partiels ferment la facture au centime.
- [ ] Le total dû est égal à la somme des restes de la liste.
- [ ] Le contenu des deux pages a été validé avant le développement.
