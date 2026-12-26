# BCE company lookup: implementation plan

**Goal:** fill in Belgian companies from API BCE in the B2B client and invoice screens.

**Spec:** `docs/superpowers/specs/2026-12-26-bce-entreprises-design.md`

**Global constraints:** keys only from the environment; any BCE failure falls back to VIES; contact details only when their source is `BCE`; nothing is written by a lookup.

- [x] **1. `services/B2B/BelgianCompanyRegister.php`** — `number(string): ?string`, `vat(string): string`, `find(string): ?array` (company fields, `active`, or null). Test: `tests/contract/BelgianCompanyRegisterTest.php`.
- [x] **2. New dashboard, server** — `wr_clients_tva()` merges TF Buddy and BCE and adds `tvaConfirmee` and `inactive`; bare Belgian numbers are accepted when creating, converting and correcting a recipient. Same test file, through `ShopDashboard::handle`.
- [x] **3. New dashboard, screens** — `offices.js`, `invoices.js`, `deliveries.js`: source, unconfirmed VAT, inactive company.
- [x] **4. Current B2B page** — `B2BClientService::viesFetch()` asks BCE first; `index.twig` accepts bare numbers, fills empty contacts and shows the warning; texts in the five languages.
- [x] **5. Check** — contract tests against the baseline, a live lookup, screenshots before and after.

**Review focus:** VAT unknown to VIES but company in BCE; quota or timeout; box number in the address; wrong contact data; a staff-typed contact.
