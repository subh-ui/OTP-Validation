# IndiaHost OTP Verification Portal

A server-rendered PHP 8+ application for verifying Indian mobile numbers with four-digit OTPs sent by the IndiaHost OTP API.

## Requirements

- XAMPP with PHP 8+, Apache, MySQL/MariaDB, PDO MySQL, and PHP cURL enabled.
- IndiaHost OTP account email, API key, and sufficient SMS balance for live delivery.

## XAMPP setup

1. Install XAMPP and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this project to `C:\xampp\htdocs\indiahost-otp-portal` (or use the actual folder name and adjust the URL).
3. Copy `.env.example` to `.env`. Add the IndiaHost email and API key to `INDIAHOST_OTP_USER` and `INDIAHOST_OTP_KEY`. Do not commit `.env`.
4. Open `http://localhost/phpmyadmin/`, select **Import**, choose `database/schema.sql`, then click **Import**. The script creates the `otp_portal` database and required tables.
5. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `.env` to match your local MySQL account. XAMPP commonly uses `root` with an empty password unless you changed it.
6. In XAMPP's PHP configuration (`php.ini`), ensure `extension=curl` and `extension=pdo_mysql` are enabled; restart Apache after changing `php.ini`.
7. Open `http://localhost/indiahost-otp-portal/` (or the matching folder URL).
8. Submit a valid Indian mobile number to test live OTP delivery. Real SMS testing requires valid IndiaHost credentials and sufficient account balance.

`INDIAHOST_OTP_MOCK=true` can be used only with `APP_ENV=local` and `APP_DEBUG=true` to exercise local application flow without sending an SMS. It displays a simulated-delivery notice; it does not reveal the generated OTP. Set it to `false` for real delivery. Mock delivery still requires a working database and does not prove delivery to a phone.

## Troubleshooting

- **OTP delivery is not configured:** add the real account email and API key in `.env`.
- **Database unavailable:** ensure MySQL is running, import `database/schema.sql`, and verify `.env` database settings.
- **cURL/PDO driver unavailable:** enable `curl` and `pdo_mysql` in the active XAMPP `php.ini`, then restart Apache.
- **INVALID KEY / LOW BALANCE:** check IndiaHost credentials and account balance; provider details are intentionally not exposed.
- **Unexpected provider response:** check the local Apache/PHP error log for the sanitized `[IndiaHost OTP]` diagnostic (HTTP status, cURL details, content type, and redacted provider response). Do not share API keys, OTPs, or complete phone numbers when reporting it.
- **Empty provider response:** an HTTP success code with an empty body is not delivery confirmation. The app will not activate an OTP challenge; check the sanitized server diagnostic and contact IndiaHost if it persists.
- **No SMS / timeout:** confirm outbound HTTPS and SSL certificate verification work from the host, then check provider status and balance.
- **`.env` appears accessible:** use Apache 2.4 with `mod_authz_core` enabled and confirm the project `.htaccess` is honored (`AllowOverride All`).

For architecture, workflows, security details, limitations, and testing notes, see [step.md](step.md).

## Latest integration test

On 2026-12-06, real mode was enabled and two authorized requests reached the configured IndiaHost endpoint. Both returned HTTP 200 with no cURL error, but neither returned the documented `SUCCESS` or a documented failure response. The second response had `Content-Type: text/html` and an empty body. The user confirmed no SMS arrived. The portal correctly treated both as failures and created no OTP challenge. Credential presence/format was checked without displaying values; this does not verify credential validity. Real OTP verification therefore remains untested.

PHP/JavaScript checks, MySQL/schema checks, and local non-delivery response-parser tests passed. See [step.md](step.md) for per-test detail.

**Security action required:** the local `.env.example` was found to contain the same IndiaHost credential values as `.env`, and those values appeared in a tool result during this session. It has been replaced with placeholders and no credential values remain in the project outside ignored `.env`. Rotate the IndiaHost API key in the provider dashboard, then update `.env` before further live testing.
