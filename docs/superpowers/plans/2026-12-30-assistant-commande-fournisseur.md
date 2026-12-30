# Assistant de commande fournisseur : plan

> **Retiré le 30 décembre 2026, à la demande du client.** « Nouvelle commande » est revenue à une seule page. Le code de l'assistant reste dans l'historique (PR 187, 190 et 191).

**Goal:** the new supplier order in 4 steps, as in the approved mockup.
**Architecture:** `st.nv.etape` (1 to 4) chooses what `pageNouvelle()` draws; the server adds two fields per line and more dates. The order sent is unchanged.
**Spec:** `docs/superpowers/specs/2026-12-30-assistant-commande-fournisseur-design.md`

## Constraints
- Existing components and tokens of `#sd`; no pills, dots, edge stripes or hatching; equal tiles; little text.
- Class names start with `ach-nv-`: `.ach-etapes` already belongs to the tracking panel.
- `commander` and `demande` keep their bodies.

## Review focus
- Under the supplier's minimum: the request can still be kept, the order cannot.
- A supplier without fee tiers, minimum or periods: no empty block, no empty filter.
- Materials in kg or litres: never added to pieces.
- A line hidden by a filter stays in the order; a material added from step 3 is always visible.
- A refused order stays on step 4 with its quantities.

## Tasks
- [x] **1. Server.** `achPeriodesLigne(array $r): array{periodes: list<{id,nom,du,au,chaque}>, dispos: list<{du,au}>}` merged into each line of `achBesoin`; `calendrier` (five weeks) in `achPeriode` and `ep_achats_besoin`. Test: `tests/contract/SupplierOrderNeedTest.php`.
- [x] **2. Step 1.** Steps bar, parameters, filters, columns, footer. Tests: `purchases-new-order.cjs` and `supplier-order-tiles.cjs` adapted.
- [x] **3. Steps 2 to 4.** Calendar, tiers, lines, adding, summary, sending. Test: new `tests/browser/purchases-order-steps.cjs`.
- [x] **4. Look and documents.** Pictures at 1920, 1000 and 390 against the mockup; UI_PATTERNS, DESIGN_DECISIONS, REFERENCE_VIEWS, UI_AUDIT.
