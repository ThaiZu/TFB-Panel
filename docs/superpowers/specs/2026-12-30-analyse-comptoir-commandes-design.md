# Analyse › Tous les produits : le comptoir et les commandes

Approved on 30 December 2026. Page `/analysis/products` (French menu), screen `analysis`, tab *Tous les produits*.

**Why.** The pieces of a product were one figure. A plateau, a cougnou or a galette is mostly ordered; a sandwich is
mostly taken at the counter. Without the split, neither the production nor the display of the shop can be read from it.

**The columns.** *Pièces* becomes three: **Comptoir**, **Commandes**, **Pièces**, in that order, before *CA TTC*. The
total is kept beside the split, so a family, a category, a product and the period all read at once. The other columns do
not change, and the chiffre d'affaires is not split: it would double the width of an already dense table.

**Rules**

- **Commandes**: the pieces of the client orders of the period, in the same unit as the sales (`sold_qty`): two halves of
  a tart are two pieces, as everywhere else on this screen.
- An order counts **the day it is collected**, as in Production › Ventes et commandes. Cancelled orders and orders that
  were not collected are left out.
- **Comptoir**: the pieces that are left, never below zero. TF Buddy counts an order paid in advance on the day it is
  paid, so at the two ends of a long period an order can be collected on one side and paid on the other; the shop sees a
  figure that cannot go negative rather than a difference it could not explain.
- Orders are read with their lines (`client-orders` with `include=products`), in one reading for the whole period, kept
  like the other readings. **No name of a client is kept**, neither on the screen nor in the document.
- When TF Buddy does not give the orders, *Comptoir* and *Commandes* read `—` and the note under the table says why.
  *Pièces*, and every other column, stay as they are: a reading that failed never changes a figure that was read.

**The shop chooses its columns.** Beside *Tout replier*, a *Colonnes* button says how many columns are on (*9 sur 11*)
and opens a list with one checkbox per column — Comptoir, Commandes, Pièces, CA TTC, CA HT, Prix moyen, Coût matière,
Food cost, Marge brute, Part du CA, Évolution — plus *Tout cocher* and *Tout décocher*. Only the product's name stays
whatever happens. The list closes on Escape, on a click outside, and on the button itself; it stays open while boxes are
being ticked, so several go in one move. The choice is kept on that computer.

**Prix moyen and Coût matière are off at the first opening**, the other nine on. They are the two columns a shop reads
least often, and the two that make the table scroll sideways on a narrow screen: left out, the table holds in 1100 px,
where with them it did not. When *Coût matière* is out, a food cost and a margin left empty for want of a recipe cost
say why when the mouse rests on them, and *À corriger* above the table names the products. The document does not follow
the checkboxes: it always carries the three pieces columns and the material cost.

**Document.** « Exporter en PDF » carries the same three columns, in both of its tables, and the same note.

**Verified** on example data at 1920 × 1080, 1280 × 900 and 1100 px: the three columns, the sums (comptoir +
commandes = pièces) at the period, the family and the product, the column list (each box, the count on the button, tout cocher and tout décocher, Escape and the click outside), the two columns off at the first opening and what the list keeps after a reload, the
state without the orders, and the document.
[Test de l'écran](../../../tests/browser/analysis-counter-orders.cjs) ·
[test des règles](../../../tests/contract/AnalysisCounterOrdersTest.php)
