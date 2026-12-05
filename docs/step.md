# Project steps and progress

Update this file after each step: tick the box and add a line to the log.

## Done
- [x] 1. Read the IndiaHost OTP API document (https://otp.indiahost.org/how.php)
- [x] 2. Mobile number form (`public/index.php`)
- [x] 3. Generate 4-digit OTP (`src/otp.php`)
- [x] 4. Cache the OTP hash in a MySQL MEMORY table (`database/database.sql`)
- [x] 5. Send the OTP through the API (written, not yet tried with a real SMS)
- [x] 6. OTP input and verification (`public/verify.php`)
- [x] 7. Success page "Arigato Osai Mus" and "invalid otp" message
- [x] 8. Credentials in environment variables (`.env.example`)
- [x] 9. Expiry, attempt limit, resend wait, CSRF protection
- [x] 10. Tested the flow in demo mode, with SQLite in place of MySQL
- [x] 10a. Organised files into public, src, database and docs folders

## Next: run on XAMPP
- [ ] 11. Copy `otp-app` to `C:\xampp\htdocs\` and start Apache and MySQL
- [x] 11. Copy `otp-app` to `C:\xampp\htdocs\` and start Apache and MySQL
- [x] 12. Import `database/database.sql` in phpMyAdmin
- [x] 13. Copy `.env.example` to `.env`
- [x] 14. Set `OTP_DEMO_MODE=true` and test correct and wrong OTPs
- [ ] 15. Check that http://localhost/otp-app/.env, /database/database.sql,
      /docs/step.md and /src/config.php are all refused (403)
- [ ] 16. Add real API credentials, set `OTP_DEMO_MODE=false`, send a real SMS
- [ ] 17. Confirm the API success reply is accepted (check the PHP error log if not)

## Before going live
- [ ] 18. Enable HTTPS and the `secure` session cookie flag
- [ ] 19. Use a non-root MySQL user with a password
- [ ] 20. Add a CAPTCHA and daily send limits

## Open question
- Success text: keep "Arigato Osai Mus", or change to "Arigato Gozaimasu"?

## Log
| Date       | Step | Notes                                      |
|------------|------|--------------------------------------------|
| 2026-12-06 | 1-10 | First version built and tested (demo mode) |
| 2026-12-06 | 10a  | Folder restructure, flow re-tested         |
| 2026-12-06 | 11-14 | Local `.env` created, demo OTP send verified |
| 2026-12-06 | 16 | Real API test identified invalid IndiaHost credentials |
