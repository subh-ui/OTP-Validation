# Mobile OTP verification (PHP + MySQL + Apache / XAMPP)

## Setup
1. Install XAMPP (PHP 7.4 or newer). Start **Apache** and **MySQL**.
2. Copy the `otp-app` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin, choose **Import**, and import `database/database.sql`.
4. Copy `.env.example` to `.env` and set `OTP_API_USER` and `OTP_API_KEY`
   (from your IndiaHost dashboard; SMS balance is required).
5. Open http://localhost/otp-app/

## Folder structure
```
otp-app/
├── public/        pages the browser can open (index, verify, success)
│   └── assets/    CSS
├── src/           PHP logic (config, OTP, page layout)
├── database/      database.sql
├── docs/          step.md (progress)
├── .env.example   copy to .env
├── .htaccess      allows only public/
└── README.md
```

## Test without sending SMS
Set `OTP_DEMO_MODE=true` in `.env`. The OTP is written to the PHP error log
(usually `C:\xampp\php\logs\php_error_log` or `C:\xampp\apache\logs\error.log`).
Set it back to `false` for real use.

## Flow
`index.php` (number) → OTP generated, hash cached, sent by API → `verify.php` →
`success.php`, or "invalid otp".

## Rules
- The OTP is cached in a MySQL `MEMORY` table (held in RAM).
- Expires after 5 minutes, works once, 5 attempts maximum.
- 60 seconds between sends, per number and per IP.

## Troubleshooting
- "Could not send the OTP": see the error log for the API reply
  (INVALID KEY, LOW BALANCE, INVALID MOBILE, MISSING PARAM).
- cURL errors: enable `extension=curl` in `php.ini` and check its CA bundle (`curl.cainfo`).
- Blank database error: confirm MySQL is running and `database/database.sql` was imported.

## Before going live
Use HTTPS, add the `secure` flag to the session cookie, use a non-root database
user, and add a CAPTCHA and daily send limits to protect your SMS balance.
