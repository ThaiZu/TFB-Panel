# Central OPEN material prices

No schema migration. Requires the existing material source/reference-price and recipe cache schema.

- Admin `/materials/open-prices`: all `material.source_type=OPEN`, including unset prices; one net price per displayed canonical material unit (g, ml, piece). For example EUR 2/kg = EUR 0.002/g. No gross/net conversion is implicit.
- GET `/api/v1/admin/open-material-prices`; PATCH `/api/v1/admin/open-material-prices/{material}` with decimal `reference_unit_price_net` (0 is explicit, NULL/unset is distinct). Verified identity and NETWORK/GLOBAL scope, no per-app or permission gate.
- The save locks the material and updates its reference price, existing OPEN package suggestion, all current shop/base prices, and active package prices. Package prices are derived from size/unit. Existing package-price periods are closed and new current rows created, preserving closed history.
- Invalidates dependent flattened recipe caches and recomputes their real cost in every shop and reference context, including parent recipes. All writes and recalculation are one transaction: any failure rolls back prices, cache and archive changes.
- Delivery upserts use the central price when configured; manual price edits are rejected. Manual OPEN receipts derive package price on the server even if the caller supplies another price. Package creation derives its price too.
- Exception agreed with the user: if Admin has not set a reference price, the franchisee must explicitly enter a nonnegative local price; blank is rejected. This only affects their shop, never promotes that price to a central reference. Network users may still manage selected shops. An Admin central save replaces those differences and locks local editing. Explicit zero is a configured price.
- Existing single-material reference and OPEN-param edits also synchronize central pricing/recalculate; reference/OPEN-param mutations require network scope.
- Historical orders, deliveries and closed cost archive records remain unchanged. No migration, deployment or production data operation is performed by these changes.

## Manual verification
1. OPEN material without reference: Panel manual receipt requires a price; receiving for shop A leaves shop B and central reference untouched.
2. Admin sets a price: confirm cross-shop/recalculation warning; verify shop A/B base price, package-price conversion and direct/parent recipe costs.
3. Panel reload: price becomes read-only; quantity stays editable. Forged receipt price is replaced server-side, direct manual-price request fails.
4. Test explicit zero, decimal precision, invalid input, CENTRAL material rejection, shop versus network scope.
5. Trigger a recalculation failure in an isolated fixture: price and published recipe cost must remain unchanged.

Automated coverage: disposable MySQL `tests/Integration/Material/OpenMaterialPriceMySqlTest.php`, delivery normalizer `tests/Unit/Material/Order/OpenMaterialDeliveryPriceTest.php`, existing material/cache regressions. Admin strict-Twig/five-locale rendering and Panel extracted JavaScript checks live in their respective repositories. No live browser/account or production receipt was used.

Verification outcome: 212 material/cache unit tests (1,410 assertions), 4 disposable-MySQL integration tests (20 assertions), 107 Admin render checks and Panel JavaScript checks passed. The full material suite also exposes two existing `WebhookTenantScopeTest` failures (ORDER_NOT_FOUND / expected supplier lookup not called), reproduced using unchanged baseline source; they are unrelated to this change. No live browser end-to-end test was performed.
