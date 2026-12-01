# Wild N Out Cleaners — Smart Waste Management Website
SPI 2301 Web Application Development II · Kirinyaga University

PHP 8 + MySQL web application (HTML/CSS/JS front end, PDO back end). Keeps the original design and interface.

## What is included
| Requirement | Where |
|---|---|
| Waste pickup / problem report / water-care requests with **County → District → Location → Ward → Specifics** dropdowns (Kirinyaga & Embu) | `public/services.php`, `src/lib/locations.php`, `database/seeds/locations.php` |
| Shop: 44 products in 4 purposes (Waste tools, Sanitary care, Health & safety, Water care), **KES 20 – 2,500** | `public/shop.php`, `database/seeds/products.php` |
| **M-Pesa STK push** for any amount (shop checkout, `pay.php`, admin) | `src/lib/mpesa.php`, `public/api/mpesa-*.php` |
| Education: 13 safety / e-waste / hazard topics + waste-stream table from the E-waste guide | `public/learn.php`, `database/seeds/education.php` |
| Admin area: login/logout (sessions + cookies), dashboard, CRUD, 5 reports + CSV, staff accounts, **source-code viewer & zip download** | `public/admin/` |
| MySQL database + schema + seed data | `database/` |

## Quick start (local)
```bash
cp .env.example .env            # set DB_NAME / DB_USER / DB_PASS (MySQL)
php database/install.php        # creates tables + seed data
php -S 127.0.0.1:8000 -t public # open http://127.0.0.1:8000
```
No MySQL handy? `php database/install.php --sqlite` with `DB_DRIVER=sqlite` in `.env` gives a quick test database.

Admin: `/admin/login.php` — **admin@wildnout.co.ke / ChangeMe@2026** (you are forced to change it on first login).

M-Pesa runs in **simulation mode** (no money moves) until you add Daraja keys — see `docs/DEPLOYMENT.md`.

## Documentation
`docs/STRUCTURE.md` (file layout) · `docs/DATABASE.md` (ERD + schema) · `docs/DEPLOYMENT.md` · `docs/TESTING.md` · `docs/USER_MANUAL.md`
