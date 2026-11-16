# Resume an existing Panel session from the login landing page

The refresh token, refresh expiry and panel_session_deadline cookies already use an explicit Expires timestamp equal to the original API session deadline. They are persistent cookies, not browser-session cookies. Short-lived access cookies can expire after five minutes; their absence must not prevent session restoration.

The default root route opens Auth. Previously Auth and the inherited PWA login screen always rendered the login form, even with an active persistent refresh token. GET now checks AuthService.ensureValidSession against the API session endpoint and redirects to the desktop overview, safe next path or PWA home. This issues a new short-lived access token using the existing session and immutable deadline. It neither trusts local cookie claims nor bypasses the API.

Expired/revoked sessions display the login form. API unavailability displays the existing translated unavailable message with HTTP503 and preserves the refresh cookie. Login POST, PIN/SMS verification, logout and 12-hour policy are unchanged. No API change, migration or new translation keys.

Validation: tests/contract/PanelSessionResumeTest.php exercises the actual controller, AuthService and CookieManager using an offline API stub and captured cookie writes. It checks persistent 12-hour expirations, refresh-only re-entry, desktop/PWA paths, safe next redirects, expiry/revocation, outage retention and anonymous access without API calls. This simulates a new browser request; it does not launch and close a real browser or mutate live accounts.

Manual staging check: sign in, note the refresh cookie expiration, close the browser, reopen /panel or /panel/pwa/login before the original deadline. It should resume without PIN/SMS. Repeat after access-token expiry. Verify the refresh expiration has not moved. After 12hours or server revocation, require login again. Verify an API outage leaves persistent cookies intact for a later retry. A browser configured to delete all cookies on exit cannot retain a session through this application change.
