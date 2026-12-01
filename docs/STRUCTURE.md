# Project structure (modular, one job per file)

```
wild-n-out-cleaners/
├── public/                  ← the ONLY folder the web server serves
│   ├── index.php            Home          services.php  Pickup / report / water-care form
│   ├── shop.php             Shop          learn.php     Education guide
│   ├── pay.php              M-Pesa payment page   contact.php  Contact & coverage
│   ├── api/                 JSON endpoints: checkout, mpesa-stk, mpesa-status, mpesa-callback
│   ├── admin/               Staff area: login, logout, password, index (dashboard),
│   │                        requests, problem-reports, orders, payments, products,
│   │                        education, locations, analytics (reports), users, source
│   └── assets/
│       ├── css/             site.css (original design), extra.css (new components), admin.css
│       ├── js/              site.js (validation, location dropdowns), cart.js, mpesa.js,
│       │                    shop.js, learn.js, services.js, pay.js, admin.js
│       └── img/             favicon.svg
├── src/                     ← PHP logic, never web-accessible
│   ├── bootstrap.php        Loads config, session, libraries (included by every page)
│   ├── lib/                 config, db (PDO), session (CSRF, flash), validation, auth,
│   │                        locations, catalog, requests, orders, mpesa, reports,
│   │                        source_viewer, icons, helpers
│   └── views/               layout.php (public), admin_layout.php, admin_cases.php, partials.php
├── database/                schema.mysql.sql, wildnout.sql (import file), install.php,
│                            build-sql.php, seeds/ (users, locations, products, education)
├── storage/                 logs/ and cache/ (writable, git-ignored)
├── tests/smoke_test.php     End-to-end test cases
├── docs/                    This documentation
├── .env.example             Settings template (copy to .env — never commit .env)
├── .htaccess / Dockerfile   Hosting helpers
└── .github/workflows/ci.yml Lint + tests on every push
```
Course mapping: arrays/control structures/functions → `src/lib/*`; forms + server validation → `validation.php`, `requests.php`; cookies & sessions → `session.php`, `auth.php`; modular external files → `bootstrap.php`; CRUD → `public/admin/*`; ≥3 reports → `analytics.php`.
