# Deployment guide

## A. InfinityFree (free PHP + MySQL — recommended for the course)
1. Create an account at infinityfree.net → **Create account** → pick a subdomain.
2. Control panel → **MySQL Databases** → create a database; note host (e.g. `sql123.infinityfree.com`), name, user, password.
3. Open **phpMyAdmin** → select the database → **Import** → choose `database/wildnout.sql`.
4. Upload the whole project (File Manager or FTP) into `htdocs/`. The root `.htaccess` routes requests into `public/` and blocks `src/`, `database/`, `.env`.
5. Copy `.env.example` to `.env` in `htdocs/` and set: `APP_ENV=production`, `APP_URL=https://yoursite.rf.gd`, `DB_DRIVER=mysql`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
6. Make `storage/logs` and `storage/cache` writable (chmod 755/775).
7. Visit `/admin/login.php` → `admin@wildnout.co.ke` / `ChangeMe@2026` → set a new password.
8. Record the live URL and GitHub URL in your report.
(000webhost works the same way. Free hosts may block outgoing calls to Safaricom, so live M-Pesa needs a host that allows outbound HTTPS.)

## B. Render.com (Docker)
Push to GitHub → New **Web Service** → pick the repo (it detects the `Dockerfile`) → add the `.env` values as environment variables → point `DB_*` to an external MySQL (e.g. a free tier from another provider) and import `database/wildnout.sql`.

## C. Real M-Pesa (Safaricom Daraja)
1. Create an app at developer.safaricom.co.ke, copy the **Consumer Key/Secret**.
2. Sandbox: `MPESA_ENV=sandbox`, shortcode `174379` and the sandbox passkey (already in `.env.example`).
3. Set `MPESA_CALLBACK_URL=https://yoursite/api/mpesa-callback.php` (public HTTPS) and a long random `MPESA_CALLBACK_SECRET`.
4. Live: get a Paybill/Till approved, set `MPESA_ENV=live`, your shortcode, passkey and (for Till) `MPESA_TXN_TYPE=CustomerBuyGoodsOnline` + `MPESA_PARTY_B`.
The amount is whatever the payer/admin types (KES 1 – 250,000, change with `MPESA_MIN_AMOUNT/MAX_AMOUNT`). Without keys the site stays in safe **simulation mode**.
