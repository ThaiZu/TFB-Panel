# Panel phone + PIN + SMS sign-in

Deploy API, Panel and Admin together: phone and four-digit employee PIN are required before SMS. Old phone-only clients receive 422. No new migration or password reset. Existing employee PIN must have a valid pin_hash and must not require reset; legacy plaintext PIN is not accepted here.

Desktop and PWA forward phone and PIN only. Wrong PIN/unknown or inactive account receives 401 without SMS; missing/malformed PIN receives 422. Valid SMS confirmation alone creates the 12-hour session. Existing cooldown, limits, expiry and account-change revocation remain.

Admin hides and disables password fields. Omitted/empty password for a new account produces an unexposed random secret hash; existing central-account passwords remain unchanged.

Validation: tests/contract/PanelPinSmsTest.php tests actual service payload and Twig across five languages, desktop/PWA and both steps. API Unit/Panel tests cover PIN validation, SMS and optional account password. No real SMS sent. Verify controlled linked account with correct PIN, SMS, resend, wrong/reset PIN and expired code on staging.
