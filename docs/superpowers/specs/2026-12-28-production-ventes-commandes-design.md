# Production › Ventes et commandes

Approved mockup of 28 December 2026. Page `/production/sales-orders` (French menu), screen `production`, page `besoins`.

**Why.** The production needs what left the shop between two dates, product by product, and what to make for the days ahead.

**Two pages, one toggle**

- *Ce qui s’est vendu* (up to yesterday, 62 days at most): sold, of which orders, thrown away, share thrown away, average of each weekday.
- *À prévoir* (from today, 14 days at most): for each day, the usual sale at the counter plus the orders to collect.

**Rules**

- Quantities are whole products (`full_product_equivalent`): two halves of a tart are one tart.
- An order counts on the day it is collected. TF Buddy counts an order paid in advance on the day it is paid, so it is taken out of that day. The day of payment is deduced from the order of the ticket numbers, because the order does not carry it.
- Orders are read with `include=products`; without it they come without lines. Cancelled orders are left out; orders waiting for payment are not planned.
- Usual sale: average of the same weekdays over the last 28 days, closed days left out, rounded to the piece. Weather, holidays and promotions are not taken into account.
- No figure and no file while a day is missing. A long period is read two days at a time, in several answers; what is read is kept, and the screen goes on by itself while it progresses.
- No name of a client is kept.

**Files.** PDF, CSV and Excel follow the dates and the family chosen. The Excel to plan has a second sheet with the orders only.

**Not known yet.** What TF Buddy answers for a closed day: an empty list and a 404 are both taken as closed; another error would leave the day unread.
