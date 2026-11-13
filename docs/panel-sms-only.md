# SMS-only Panel sign-in

Deploy compatible API before Panel. No migration or password reset is required. Existing central account/employee/shop links and active membership are still required. This changes sign-in only: account creation in Admin and passwords used by other applications are unchanged.

Desktop and PWA use phone -> SMS code. AuthService.begin forwards only phone, not password. Existing API OTP limits/cooldown/five-minute expiry and12-hour absolute session remain. No session is issued before valid SMS confirmation. Generic sent message also covers unknown/ineligible numbers without actually sending a code. Existing sessions and account-change revocation remain compatible.

Validation: tests/contract/PanelSmsOnlyTest.php exercises the actual AuthService payload and actual Twig in5languages, desktop/PWA and both login steps (21 checks). API Unit/Panel regression covers SMS/session behavior. No real SMS or live account sign-in was performed. Existing legacy live-login Playwright test predates the SMS flow and was not executed.

Staging verification: enter linked phone, receive SMS, confirm once, check dashboard. Wrong/expired/reused code must fail; resend after60s replaces code without extending deadline. Unknown/inactive phone gets no SMS or session. Check desktop/PWA and12-hour reauthentication. Use controlled test accounts; existing credentials need not be changed.
