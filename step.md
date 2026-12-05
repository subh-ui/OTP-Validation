# IndiaHost OTP Verification Portal - Development Guide

> Every future AI coding agent must first inspect this step.md and the existing project files before creating, modifying, deleting or restructuring anything. Continue the existing architecture, preserve working functionality, and update step.md after every meaningful development task.

## Objective

Verify Indian mobile numbers using a server-generated four-digit, one-time password delivered through the IndiaHost OTP SMS API. The project is a dedicated XAMPP-compatible PHP application rooted in this repository; no nested duplicate project folder is used.

## Technology stack

- HTML5, CSS3, and minimal vanilla JavaScript
- PHP 8+ with sessions, password hashing, PDO, and cURL
- MySQL/MariaDB with InnoDB and utf8mb4
- Apache/XAMPP and phpMyAdmin
- IndiaHost OTP API

## Final folder structure

```text
OTP-Validation/
|-- assets/
|   |-- css/style.css
|   `-- js/app.js
|-- config/
|   |-- bootstrap.php
|   |-- database.php
|   `-- functions.php
|-- database/schema.sql
|-- includes/
|   |-- footer.php
|   `-- header.php
|-- services/
|   |-- IndiaHostService.php
|   `-- OtpService.php
|-- .env.example
|-- .gitignore
|-- .htaccess
|-- index.php
|-- logout.php
|-- README.md
|-- send-otp.php
|-- step.md
|-- success.php
`-- verify.php
```

`.env` is created locally from `.env.example` and is ignored by Git; it is not included in the repository.

## Important files

- `config/bootstrap.php`: environment loading, session/cookie settings, and common security headers.
- `config/functions.php`: environment parser, escaping, CSRF, Indian mobile normalization, and provider config validation.
- `config/database.php`: PDO connection, send-rate limiting, sanitized request logging, and verified-number persistence.
- `services/IndiaHostService.php`: HTTPS cURL POST, timeout and TLS validation, response mapping, and local simulated transport.
- `services/OtpService.php`: four-digit generation, password hashing, expiry and attempt policy.
- `index.php`: mobile number form and initial send request.
- `send-otp.php`: POST route for sending; it shares request handling with `index.php`.
- `verify.php`: verification, resend, change-number, expiry and attempt enforcement.
- `success.php`: session-protected completion page and new-number action.
- `logout.php`: CSRF-protected session logout endpoint.
- `database/schema.sql`: verified numbers, sanitized OTP request log, and rate-limit tables.
- `includes/header.php`, `includes/footer.php`: shared page shell and escaped flash messages.
- `assets/css/style.css`, `assets/js/app.js`: responsive dark navy UI and informational countdown only.
- `.htaccess`: disables directory listings and denies direct access to dotfiles, configuration, and SQL.

## IndiaHost API

- Endpoint: `https://otp.indiahost.org/send_otp.php`
- Method: POST with `application/x-www-form-urlencoded`
- Required fields: `mobile` (`+91` plus ten digits), `otp`, `user`, and `key`.
- The provider guide at `https://otp.indiahost.org/how.php` specifies exact `SUCCESS` success text and documents `INVALID KEY`, `LOW BALANCE`, `INVALID MOBILE`, and `MISSING PARAM`. The implementation also accepts a JSON-encoded string containing `SUCCESS`; other response shapes are not treated as success.
- The provider request is made only on the server; credentials are sent in the POST body, never frontend code or query strings.
- HTTP status and cURL results are checked. Connection/request timeouts are 5/12 seconds; TLS peer and hostname verification are enabled. Logs store only mapped response codes, never response bodies, OTPs, or credentials.

## Environment variables

Copy `.env.example` to `.env`; keep the example in sync with any new variables.

| Variable | Purpose |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | Runtime environment, debug mode, and local base URL |
| `INDIAHOST_OTP_USER`, `INDIAHOST_OTP_KEY`, `INDIAHOST_OTP_ENDPOINT` | Provider account, secret key, and HTTPS endpoint |
| `INDIAHOST_OTP_MOCK` | Explicit local simulation switch; permitted only with local environment and debug enabled |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection |
| `OTP_LENGTH`, `OTP_TTL_SECONDS`, `OTP_MAX_ATTEMPTS`, `OTP_RESEND_COOLDOWN` | OTP policy (length must be 4) |
| `SESSION_LIFETIME` | Session cookie and garbage-collection lifetime |

Missing/invalid provider settings are rejected with safe setup messages. Environment variables supplied by the process take precedence over `.env`.

## OTP generation and temporary storage

The server generates a number using `random_int(1000, 9999)` and hashes it with `password_hash()`. Only the hash, mobile, expiry timestamp, attempt count, creation time, and resend-available timestamp are placed in PHP's server-side session. For this XAMPP version, the default PHP file-based session handler is the temporary storage backend; OTPs are not stored in plaintext in MySQL or in browser storage/cookies. The browser receives only the session identifier cookie.

The session challenge is replaced only after the provider reports successful delivery. Failed sends do not replace the active challenge. The default expiry is five minutes.

## OTP verification workflow

1. Validate and normalize a 10-digit Indian mobile starting 6-9, then check provider configuration and server/database rate limits.
2. Generate/hash the OTP; send it to IndiaHost via server-side POST. A challenge is activated only after `SUCCESS` (or explicit local simulation).
3. Verify using `password_verify()`. Any malformed or incorrect code displays exactly `invalid otp`. Maximum failed attempts default to five; expiry and attempt limit invalidate the challenge.
4. A successful code is consumed before persistence; the verified number is upserted, session ID is regenerated, then the success state is stored in the session.
5. Resends enforce server-side cooldown and rate limits. Countdown JavaScript is informational; PHP enforces all policy.

## Database schema

- `verified_numbers`: unique ten-digit mobile, verified/created/updated timestamps.
- `otp_logs`: mobile, sent/failed status, sanitized provider response code, attempt counter, timestamp; contains neither OTP nor credentials.
- `otp_rate_limits`: hourly counters keyed by hashes for mobile and IP. Default policy: five send attempts per mobile and twenty per IP per hour.

All tables use InnoDB and utf8mb4. PDO uses prepared statements and native prepares. Verification persistence runs in a transaction; unique mobile upsert prevents duplicates.

## Security implementation

- Session-only hashed OTP challenges, one-time use, server expiry, max attempts, resend cooldown.
- CSRF token on all state-changing forms; session cookies are HttpOnly, SameSite=Lax, Secure on HTTPS, and strict-mode.
- Session ID regeneration on successful verification; success page requires verified session state.
- Prepared SQL, input validation, HTML escaping, mobile/IP throttling, and sanitized provider logging.
- Provider credentials never reach frontend; cURL has bounded timeouts and SSL verification.
- Apache restrictions deny `.env`/dotfiles, configuration files, and SQL; directory listing is disabled.
- Local simulation cannot be enabled outside `APP_ENV=local` and `APP_DEBUG=true`; it is clearly labeled and sends no SMS.

## XAMPP setup

See `README.md` for the step-by-step installation. In brief: place the repository under `htdocs`, create `.env`, start Apache and MySQL, import `database/schema.sql` in phpMyAdmin, check database settings and PHP cURL/PDO MySQL extensions, then visit `http://localhost/indiahost-otp-portal/` when the directory is named `indiahost-otp-portal`.

## Testing results and limitations

- Repository inspection found no prior application files or prior `step.md`; implementation was created at the existing repository root.
- The official API documentation was fetched and checked for endpoint, request parameters, and response values.
- PHP 8.2 syntax validation passed for all PHP files; the vanilla JavaScript syntax check also passed. Mobile normalization, SQL injection character rejection, XSS escaping, OTP generation/hash verification, local mock isolation, and missing-credential handling passed CLI assertions.
- HTTP smoke test returned status 200, rendered the CSRF form, and issued an HttpOnly session cookie. A valid mobile POST with missing API credentials showed the safe setup message and did not create an OTP challenge.
- MySQL on localhost was reachable and the previously absent `otp_portal` database was initialized from `database/schema.sql`. PDO persistence/upsert, duplicate handling, sanitized logging, and the five-per-hour mobile rate limit passed; test rows were removed.
- HTTP mock flow passed for simulated send, OTP non-disclosure in HTML, resend cooldown, exact `invalid otp` response, and invalidation after five failed attempts. A seeded isolated valid challenge verified success persistence, exact success text, verified-session state, and session ID regeneration; the OTP challenge was absent after success.
- Missing-credential send, alphabetic mobile rejection, missing-CSRF rejection, and unauthenticated success-page denial passed over HTTP. Apache served the page and denied `.env.example`, configuration/service PHP, and the SQL schema with 403.
- No IndiaHost credentials are supplied. Real SMS sending, provider responses, and account balance cannot be tested here.
- No `.env` or credentials were created. MySQL test records were cleaned up. A simulated flow does not prove delivery to an actual mobile device.
- To test local workflow without SMS, explicitly set local `APP_ENV=local`, `APP_DEBUG=true`, `INDIAHOST_OTP_MOCK=true`, and use a running MySQL database. The test mode intentionally does not reveal the OTP.

## Known limitations and pending work

- Provide valid IndiaHost account email/API key and adequate balance for real delivery tests.
- Add valid IndiaHost account credentials and adequate balance to test real SMS delivery and provider failures.
- On a separate XAMPP installation, import the schema and set that installation's database credentials.
- Provider documentation describes plain text or JSON string responses; unknown response formats are intentionally rejected rather than guessed.
- For deployment beyond local XAMPP, configure HTTPS, secure Apache overrides, backups, and operational monitoring.

## Development change log

- 2026-12-06: Inspected the repository (only the original README existed; no `step.md` or PHP/CSS/SQL/config files). Checked IndiaHost API documentation. Added the PHP OTP portal, configuration, PDO schema/rate limiting, provider integration, session OTP flow, UI, XAMPP guide, and this living development guide. Validated with PHP 8.2, local mock HTTP requests, the XAMPP MySQL service, and Apache. Real SMS remains pending valid IndiaHost credentials.
