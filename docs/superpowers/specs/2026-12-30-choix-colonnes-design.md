# Le choix des colonnes d'un tableau

Approved on 30 December 2026. Shared control, `public/assets/js/shop-dashboard/columns.js`
(`window.DashColonnes`), used by Analyse › Tous les produits and Production › Ventes et commandes.

**Why.** These tables grew past the width of a screen. Every shop reads two or three columns of them every day and the
rest now and then, but not the same ones: a shop that watches its waste is not the one that watches its food cost.
Hiding a column for everyone would take away someone's figure; letting each shop say what it reads takes away none.

**The control.** A *Colonnes* button beside the other actions of the table, carrying the count of the columns that are
on (*9 sur 11*). It opens a list with one checkbox per column, in the order of the table, and *Tout cocher* /
*Tout décocher* above them. The first column, the product's name, is never in the list: a table of figures without its
names would say nothing. The list is a panel under the button, not a page of settings: the table is right there and
redraws at each tick.

**Behaviour**

- The list stays open while boxes are ticked, so several columns go in one move; it closes on Escape, on a click
  outside, and on the button itself. The keyboard comes back to the box that was just ticked.
- The choice is kept on that computer (`localStorage`), column by column, under a key of its own table. A screen with
  two pages keeps one choice per page: *Ce qui s'est vendu* and *À prévoir* do not share theirs.
- A block of columns can be one entry: *Les sept jours* and *Le détail des jours* are one checkbox for seven or more
  columns. The line that separates two blocks moves to the first column of the block that is still on.
- Unticking everything leaves the names alone. It is allowed: *Tout cocher* brings the table back.
- The documents (PDF, CSV, Excel) do not follow the choice. They are the whole table, so that a file sent on does not
  depend on what the shop happened to have on its screen.

**What each table opens on.** Analyse › Tous les produits: everything but *Prix moyen* and *Coût matière*, the two that
made it scroll sideways under 1200 px. Production › Ventes et commandes: everything, on both pages.

**Verified** on example data at 1920 × 1080 and 1280 × 900, on both screens: the list, the count on the button, each
box, the two block entries, the separating line, tout cocher and tout décocher, Escape, the click outside, one choice
per page, and the choice after a reload. The cells of every row follow the headers, families and totals included.
[Test de l'écran Production](../../../tests/browser/production-columns.cjs) ·
[test de l'écran Analyse](../../../tests/browser/analysis-counter-orders.cjs)
