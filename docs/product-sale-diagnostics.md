# Shop sale diagnostics

The Products overview links to `/products/sale-diagnostics`. The page shows the current server-side POS sale status for every product in the authenticated user's shop, including blocked products. It is read-only and requires no database migration.

Search and status filters operate locally. The list is fetched once; opening a product modal requests fresh details from `/ajax/products/{id}/sale-diagnostics`. The Panel proxy always derives the shop from the authenticated user. It does not accept a shop override.

The API checks product activation, ordinary versus personalization product, assigned category existence, its connection to at least one existing category group (required for POS display), and shop assignment, shop sale switch, active availability period, shop product record, a priced active sale variant, inventory initialization and positive physical stock. Zero prices are valid. Uninitialized legacy stock is hidden. Every passed or failed check is shown, with central/shop responsibility and guidance for failed checks. Price and stock management links are included.

Availability uses the shop timezone and the existing calendar period rules. At least one priced active variant is sufficient. This is a current server snapshot, not a history or a diagnosis of POS device synchronization, requested quantities, weight, customer restrictions, promotions or webshop fulfillment.

API deployment must precede Panel deployment. The API exposes summary and single-product detail routes under `/shops/{shopId}/products`. Both require authenticated matching shop scope. Database queries are bulk queries independent of product count (shop, timezone, products, periods and portions), with product filtering for detail. No per-row database request is issued for the overview.

Verification:

- `tests/contract/ShopSaleDiagnosticTest.php`: controller shop isolation and failure behavior, rendering, route and translation coverage.
- `tests/contract/shop-sale-diagnostics-ui.cjs`: Chromium desktop/mobile search, filters, on-demand modal, all checks, safe rendering, retry and failure states. Uses a rendered fixture and mocked API responses.
- API `ShopSaleDiagnosticTest`: real SQLite queries covering blockers, calendar rollover, zero/portion prices, weighted/addon products, uninitialized inventory, shop isolation and read-only behavior.

No live shop or physical POS was used during verification.
