# Testing
Run: `php -S 127.0.0.1:8000 -t public &` then `php tests/smoke_test.php` (fresh DB). Result on the build machine (SQLite, simulation mode): **60 passed, 0 failed**.

| ID | Scenario | Expected | Result |
|---|---|---|---|
| TC01 | Valid pickup request with Kirinyaga/Embu location chain | One row stored, reference shown | Pass |
| TC02 | Missing name, bad phone/email, fake ward, no CSRF token | Rejected, nothing stored, errors shown | Pass |
| TC03 | Improper-disposal report | Stored with status `new` | Pass |
| TC04 | Cart with tampered browser prices / negative quantity | Total = database price × qty; negative refused | Pass |
| TC05 | Order + M-Pesa prompt for a custom amount (777) | Payment saved with exact amount; part payment recorded; throttling; bad amounts/phones refused | Pass |
| TC06 | Visitor vs staff access, login, forced password change, status update | Visitor redirected; admin pages load; update saved; no-CSRF refused | Pass |
| TC07 | Admin prompt for "1,250" | Accepted as KES 1250 | Pass |
| TC08 | Product price KES 15 / 9,999 / 20 / 2,500 | Out-of-range refused, edges accepted | Pass |
| TC09–TC12 | Reports + CSV, education content, location coverage, logout | As expected | Pass |

Not tested here: live MySQL server (tested on SQLite with an equivalent schema) and real Safaricom delivery — repeat TC01–TC12 on your host and attach screenshots.
