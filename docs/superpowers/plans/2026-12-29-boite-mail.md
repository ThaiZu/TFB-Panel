# Shop mailbox: implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/mailbox` reads the shop's mailbox and sends from its address, with an offer or an invoice attached.

**Architecture:** The IMAP, MIME and SMTP code of consultant_BO is ported into `services/ShopDashboard/`, like the other modules. The mailbox password lives only in an encrypted cookie of the browser; each request opens its own IMAP session. One new screen script draws the page; without `PANEL_MAILBOX_KEY` the current preview stays.

**Tech Stack:** PHP 8.2 (openssl, mbstring; no imap extension, no new library), Twig, plain JavaScript, Playwright for screenshots, Dovecot for the local check.

**Spec:** `docs/superpowers/specs/2026-12-29-boite-mail-design.md`

**Source to port (read-only clone):** `/home/user/samsam2703mfc/consultant_bo/panel/`: `src/boite_protocole.php`, `src/boite_mail.php`, `public/dashboard/boite.js`, `boite.css`, `bin/tests_boite_mail.php`. Keep the `bm…` names, as the other ported modules do.

## Global constraints

- Cookie valid 30 days; bound to device, account and shop; AES-256-GCM; key `PANEL_MAILBOX_KEY` = 32 bytes in base64.
- 8 failed attempts in 15 minutes, then wait. 50 e-mails per page. 30 recipients and 15 MB of attachments at most. Above 25 MB only the headers of an e-mail are read.
- Default servers `ssl0.ovh.net:993:ssl` and `ssl0.ovh.net:465:ssl`; overridden only by the server's `PANEL_MAILBOX_IMAP` and `PANEL_MAILBOX_SMTP`, never by a request. Certificates are always verified.
- The password never appears in an answer, a log or an exception message. No permanent deletion.
- Interface in French, code comments in English. Read `docs/design-system/README.md` and `DESIGN_RULES.md` first. Every CSS rule starts with `#sd`. Rounded rectangles only: no pill, dot or round badge, no coloured edge stripe, little text.
- Out of scope: automatic messages, AI, the shop's own templates, vault, catalogues, moving to another folder, phone version.

## Review focus

1. The SMTP server drops the line after the message was handed over: the screen says to check « Envoyés » and nothing is resent (task 1, task 4).
2. A second employee signs in on the same computer: the mailbox is closed for them (task 2).
3. An invoice or offer id of another shop is put in the request: nothing is sent (task 4).
4. The mailbox password was changed elsewhere: the page asks for it again and says why, without a loop (task 3).
5. A hostile e-mail (script, form, `javascript:` link, remote image, line break in a subject): nothing runs, nothing is fetched, no header is injected (tasks 1 and 5).

---

### Task 1: Mail protocols

**Files:** create `services/ShopDashboard/mail_protocol.php`; modify `services/ShopDashboard/ShopDashboard.php` (module list); test `tests/contract/MailProtocolTest.php`, `tests/fixtures/smtp-server.php`.

**Produces:** `BmImap::ouvrir(array $srv, string $user, string $password): self` and its methods, `bmServeur(string $value, string $default): array`, `bmMimeLire`, `bmMimeCouper`, `bmMimeContenu`, `bmEntete`, `bmAdresses`, `bmHtmlPropre`, `bmComposer(...): array{0:string,1:string}`, `BmSmtp::envoyer(array $srv, string $user, string $password, string $from, array $rcpts, string $message): void`, exceptions `BmRefus`, `BmPartiel`, and new `BmIncertain`, all extending `RuntimeException`.

- [ ] **Step 1: failing test.** Port the offline checks of `bin/tests_boite_mail.php` (headers, addresses, multipart, compose and reread, HTML cleaning) to the `$check` style of `BelgianCompanyRegisterTest.php`. Add:

```php
[$raw] = bmComposer(['nom' => 'Halle', 'adresse' => 'a@b.be'], [['nom' => "X\r\nBcc: z@z.be", 'adresse' => 'c@d.be']], [], "Hi\r\nBcc: z@z.be", 'ok');
$check(!preg_match('/^Bcc:/mi', explode("\r\n\r\n", $raw, 2)[0]), 'No header can be injected');
$html = bmHtmlPropre('<form action="x"><input></form><svg onload="a()"></svg><a href=" javascript:a()">l</a><script>a()</script>', [], fn($id) => $id);
$check(!preg_match('/<form|onload|javascript:|<script/i', $html), 'Nothing active is left');
foreach (['drop' => BmIncertain::class, 'refuse' => RuntimeException::class, 'partial' => BmPartiel::class] as $mode => $class) $check($thrown($mode) === $class, "SMTP $mode");
$check($thrown('ok') === null && $received() === 1, 'One message handed over');
```

`smtp-server.php <port> <mode>` is a small local SMTP server started with `proc_open`: `ok` accepts; `drop` closes after the final dot without an answer; `refuse` answers 550 to the final dot; `partial` refuses the second recipient. `$thrown(mode)` returns the exact class thrown by `BmSmtp::envoyer`, `$received()` the number of messages the server stored.

- [ ] **Step 2:** `php tests/contract/MailProtocolTest.php` → fails, file missing.
- [ ] **Step 3: port the file** into the `App\User\Services\ShopDashboard` namespace; add `'mail_protocol'` to the module list. Three changes: `callable` strings such as `'bmAdresseEntete'` become `bmAdresseEntete(...)`; an empty or cut answer after the final dot throws `BmIncertain`; a refused SMTP or IMAP password throws `BmRefus`.
- [ ] **Step 4:** same command → `OK`.
- [ ] **Step 5: commit** « Mailbox: mail protocols ».

### Task 2: The key on the device

**Files:** create `core/MailboxCookie.php`; modify `core/CookieManager.php` (`unsetCookies`); test `tests/contract/MailboxCookieTest.php`.

**Produces:** `App\User\Core\MailboxCookie` with `available(): bool`, `write(int $shop, int $employee, string $address, string $password): void`, `read(int $shop, int $employee): ?array` (`['address', 'password']`), `clear(): void`.

- [ ] **Step 1: failing test** (fake `setcookie` as in `FranchiseCsrfCookieTest.php`):

```php
MailboxCookie::write(3, 7, 'halle@example.be', 'S3cret!');
$check(MailboxCookie::read(3, 7) === ['address' => 'halle@example.be', 'password' => 'S3cret!'], 'Opens for its owner');
$check(MailboxCookie::read(3, 8) === null && MailboxCookie::read(4, 7) === null, 'Closed for another account or shop');
$check(!str_contains($cookie['value'], 'S3cret') && !str_contains(base64_decode(strtr($cookie['value'], '-_', '+/')), 'halle@'), 'Nothing readable');
$check($cookie['options'] === ['expires' => $cookie['options']['expires'], 'path' => '/panel/ajax/shop-dashboard/dashboard/boite', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict'], 'Cookie options');
```

Also: one changed byte → null; an expiry in the past inside the sealed value → null; another key → null; no key, or a key that is not 32 bytes → `available()` false, `read()` null, `write()` throws; `unsetCookies()` clears it.

- [ ] **Step 2:** run it → fails, class missing.
- [ ] **Step 3: implement.** Cookie `__Secure-panel_mailbox`, base64url of `iv(12) . tag(16) . ciphertext`. Sealed JSON: address, password, expiry (now + 30 days). Additional data: `panel.mailbox.v1|{shop}|{employee}`. The key is read with `getenv`, then `$_ENV`, as in `PanelDashboard::switchedOn`. Path from `ROOT`.
- [ ] **Step 4:** run it, then `FranchiseCsrfCookieTest.php` and `CsrfAuthLifecycleTest.php` → all pass.
- [ ] **Step 5: commit** « Mailbox: encrypted key on the device ».

### Task 3: Open, read, file away

**Files:** create `services/ShopDashboard/mailbox.php`; modify `ShopDashboard.php` (module list, `mailRoute(...)` in `handle`); test `tests/contract/PanelMailboxTest.php`.

**Consumes:** tasks 1 and 2. **Produces:** `mailRoute(string $method, string $path): ?array` and `bmImap(array $account): BmImap`, where `$account` is `['adresse', 'motDePasse', 'nom', 'imap', 'smtp']`. `ShopDashboard::$mailbox` is a public nullable callable `(array $server, string $user, string $password): object`, which a test replaces (as with `$companies`).

| Route under `/dashboard/boite` | Input | Answer |
|---|---|---|
| `GET` (root) | | `{ouverte, adresse, nom, dossiers:[{brut, nom, role, nonLus}], erreur?}`; closed: `adresse` suggests the shop's e-mail |
| `POST /ouvrir` | `{adresse, motDePasse}` | `{ok}`; 401 refused, 429 too many attempts, 422 incomplete |
| `POST /fermer` | | `{ok}` |
| `GET /messages` | `dossier, page, q` | `{dossier, page, parPage, total, messages}` |
| `GET /message` | `dossier, uid` | as `bmMessage` of the source |
| `GET /piece` | `dossier, uid, partie, telecharger` | the file |
| `POST /geste` | `{dossier, uids, action: lu\|nonlu\|archiver\|corbeille}` | `{ok, n, cree}` |

- [ ] **Step 1: failing test** through `ShopDashboard::handle`, with a fake IMAP object that records its calls. Assert: closed → 401 with `etat: 'fermee'` on every route but root, `ouvrir`, `fermer`; the ninth attempt within 15 minutes → 429 without calling the server; `BmRefus` during a read → 401, `etat: 'refusee'`, cookie cleared; a server error → 502 and the cookie stays; an unknown folder → 502 and nothing selected; `effacer` and `deplacer` → 422; archiving creates the folder once when missing; the password is absent from `json_encode` of every answer; no key → 404 on every route.
- [ ] **Step 2:** `php tests/contract/PanelMailboxTest.php` → fails.
- [ ] **Step 3: port** the matching functions of `boite_mail.php` (`bmEtat`, `bmDossierDemande`, `bmDossierRole`, `bmStructurePj`, `bmDate`, `bmCriteres`, `bmMessages`, `bmMessage`, `bmPiece`, `bmGeste`), without database, journal, agents or AI. Attempts are kept with `ReadingStore` under `mailbox-attempts:{shop}` as a list of timestamps. Sender name and suggested address come from `printedShop()`, as « L’Atelier By {name} ».
- [ ] **Step 4:** run it → `OK`; `PanelShopDashboardScreensTest.php` still passes.
- [ ] **Step 5: commit** « Mailbox: open, read and file away ».

### Task 4: Send, with an offer or an invoice

**Files:** create `services/ShopDashboard/mail_sending.php`; modify `files.php` and `offers_data.php` (extract the PDF), `ShopDashboard.php`, `controllers/Franchise/ShopDashboardController.php` (`'boite/envoyer'` in `PHOTO_PATHS`); test `tests/contract/PanelMailboxSendingTest.php`.

**Consumes:** `mailRoute`, `bmImap`, `BmSmtp`. **Produces:** `invoicePdf(int $shop, int $id, string $lang): array` and `offerPdf(int $shop, int $id, string $lang): array`, both `[?string $bytes, string $name, int $code, string $error]`, also used by the existing document routes; `POST /envoyer {a, cc, objet, texte, reponse?, transfert?, offre?, facture?, langue?, pieces?}` → `{ok, avertissement}`; `GET /modeles` → `{modeles:[{id, nom, objet, corps}]}`. `ShopDashboard::$smtp` is replaceable, as `$mailbox`.

- [ ] **Step 1: failing test.** Assert: a reply carries `In-Reply-To`, marks the original answered and drops one copy in « Envoyés »; a forward attaches the original as `.eml`; `facture: 12` attaches TF Buddy's PDF; an invoice or offer of another shop → 403 or 404 and the SMTP fake is never called; 31 recipients, no valid recipient, over 15 MB, or `{offre}`, `{total}`, `{jour}`, `{objet}`, `{magasin}` left in subject or text → 422 and nothing sent; `BmIncertain` → 504 with `incertain: true` and one SMTP call only; a failed copy → `ok: true` with `avertissement`; `BmPartiel` → `ok: true` naming the refused address; six templates.
- [ ] **Step 2:** run it → fails.
- [ ] **Step 3: port** `bmEnvoyer`, `bmEnvoyerRoute` and `BM_MODELES_BASE`; extract the two PDF functions and make `invoiceDocument` and `ep_offres_client_pdf` call them, with unchanged answers. Messages: « L’e-mail est peut-être parti : regardez dans Envoyés avant de le renvoyer. » and « Complétez {offre} avant d’envoyer. » (the word found).
- [ ] **Step 4:** run it and every `tests/contract/Panel*.php` → same results as before the change, plus this one.
- [ ] **Step 5: commit** « Mailbox: send with an offer or an invoice ».

### Task 5: The screen

**Files:** create `public/assets/js/shop-dashboard/mailbox.js`, `public/assets/css/shop-dashboard/mailbox.css`; modify `panel.js` (`mailbox` entry), `ShopDashboardScreen.php` (`SCRIPTS`, `NEW_SCREENS`, the stylesheet for this screen), `ShopFiguresController.php::mailbox()`, `PanelShopDashboardScreensTest.php`.

**Consumes:** the routes of tasks 3 and 4, `GET /exploitation/offres-client`, `GET /dashboard/factures/emises?periode=`. **Produces:** `window.DashBoite.racine(shop, options): HTMLElement`.

- [ ] **Step 1: failing test** in `PanelShopDashboardScreensTest.php`: with a valid `PANEL_MAILBOX_KEY`, `mailbox()` renders screen `mailbox`; without it, `previews` with page `boite`; both assets exist; `mailbox.css` passes the `#sd` rule check; `mailbox.js` contains neither `localStorage` nor `sessionStorage`.
- [ ] **Step 2:** run it → fails.
- [ ] **Step 3: build the screen**, starting from `boite.js` (« classique » mode only) and the components of the Panel. States: open (address filled in, password), list, message, writing. Under 900 px one pane at a time, with « ‹ Liste ». Writing: template, « Joindre » → Offre, Facture (search on number and client), Fichier. Reading: `srcdoc` frame with `sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"` and the content policy of `corpsHtml`; remote images after a click. Folder counts are plain numbers. Focus goes to the text when replying, to « À » otherwise, back to the list line on closing; Escape leaves the message, and asks first when text was typed. While sending, the button is disabled. An uncertain answer keeps the text and offers « Voir Envoyés ». Missing first name: « Bonjour, ».
- [ ] **Step 4:** run it → `OK`; `node --check public/assets/js/shop-dashboard/mailbox.js`.
- [ ] **Step 5: commit** « Mailbox: the screen ».

### Task 6: Check on a real server, and documents

**Files:** create `tests/browser/mailbox.cjs`; modify `docs/design-system/REFERENCE_VIEWS.md`.

- [ ] **Step 1:** `apt-get install -y dovecot-imapd`; a local Dovecot on 127.0.0.1:1143 with one test account and five e-mails (accents, HTML with a remote image and a script, PDF attachment, long subject, empty subject), `smtp-server.php` for sending, and the Panel served with `PANEL_MAILBOX_IMAP=127.0.0.1:1143:aucune`, `PANEL_MAILBOX_SMTP=127.0.0.1:2525:aucune`. TF Buddy's answers are examples.
- [ ] **Step 2:** `mailbox.cjs` drives it: wrong then right password, read, reply with an invoice, archive, search, close, reopen. It fails on any console error, sideways scroll or request to an outside host before the click on images. Run with `node tests/browser/mailbox.cjs` → `OK`.
- [ ] **Step 3:** screenshots before (preview) and after, at 1920 × 1080 and 820 wide, plus keyboard only through list, message and reply.
- [ ] **Step 4:** add the mailbox to `REFERENCE_VIEWS.md` in Polish, like the rest of the file. Run every contract test again.
- [ ] **Step 5: commit** « Mailbox: local check and documents ». Then a message for Szymon's coding agent: open ports 993 and 465 to `ssl0.ovh.net`, set `PANEL_MAILBOX_KEY` (`openssl rand -base64 32`, one per environment), then try a real mailbox in TEST.
