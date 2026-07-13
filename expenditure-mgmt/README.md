# Daily Expenditure Management System (DEMS)

A PHP + MySQL web application for tracking daily expenditures with role-based approval, payment tracking, and bank-statement-style bill printing.

**Stack**
- Backend: PHP 8.x (OOP, PDO, no framework)
- Database: MySQL 5.7+ / MariaDB 10+
- Frontend: Bootstrap 5, Bootstrap Icons, vanilla JS
- Auth: JWT (HS256, HttpOnly cookie) + PHP sessions

---

## 1. Features

| Module            | Description                                                                                     |
|-------------------|-------------------------------------------------------------------------------------------------|
| Authentication    | Secure login for **Admin** and **Operator**. JWT stored in HttpOnly cookie. Bcrypt passwords.   |
| Expenditure Entry | Operator submits: head, amount, description, date, and bill upload (PDF/JPG/PNG, max 5 MB).     |
| Approvals         | Admin reviews the bill and approves or rejects with remarks.                                    |
| Payment           | Admin records payment (method, ref#, date, notes). Payment status becomes **Paid**.             |
| Notices           | Operator sees a "Pending Payments" list for approved-but-unpaid entries.                        |
| Reports           | Weekly / Monthly totals grouped by head with paid / pending breakdown.                          |
| Search & Print    | Search bills by head / date / status and print a **bank-statement-style** report.               |
| User Management   | Admin can add / delete operators and other admins.                                              |
| UI                | Responsive Bootstrap 5 UI, professional teal + slate palette, mobile sidebar drawer.            |

---

## 2. Directory Layout

```
expenditure-mgmt/
├── classes/            # OOP classes (Auth, JWT, Database, User, Expenditure, Payment)
├── config/             # config.php (constants), database.php (DB creds)
├── includes/           # bootstrap.php, header/footer/sidebar, functions.php
├── public/             # Web root — point Apache/nginx here
│   ├── admin/          # approvals, payments, users, reports
│   ├── operator/       # add / my / pending
│   ├── reports/        # search, print
│   ├── assets/         # css, js
│   ├── uploads/bills/  # bill uploads
│   ├── index.php, login.php, logout.php, dashboard.php
│   └── .htaccess
├── sql/
│   ├── schema.sql      # creates DB, tables, seed data
│   └── seed.php        # regenerate seed users with fresh bcrypt
├── logs/
└── README.md
```

---

## 3. Requirements

- PHP **8.0+** with extensions: `pdo_mysql`, `fileinfo`, `openssl`
- MySQL **5.7+** or MariaDB **10+**
- Apache (with `mod_rewrite`) or Nginx or PHP built-in server

---

## 4. Installation

### 4.1 Local (XAMPP / LAMP / MAMP)

1. Copy the entire `expenditure-mgmt/` folder to your web root (`htdocs`, `www`, or `/var/www/html`).
2. Point your web server document root to **`expenditure-mgmt/public`** (recommended). If you can't, DEMS still works when placed inside a subfolder like `http://localhost/expenditure-mgmt/public/`.
3. Create the database and tables:
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
4. (Optional but recommended) regenerate the seed users with fresh bcrypt hashes:
   ```bash
   cd expenditure-mgmt
   php sql/seed.php
   ```
5. Update DB credentials if needed in **`config/database.php`** or set env vars: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
6. Ensure the uploads folder is writable:
   ```bash
   chmod 755 public/uploads/bills
   ```
7. Open in your browser:
   ```
   http://localhost/expenditure-mgmt/public/
   ```

### 4.2 Using PHP built-in server (fastest test)

```bash
cd expenditure-mgmt/public
php -S 0.0.0.0:8000
```
Then browse to `http://localhost:8000`.

---

## 5. Default Login

| Role     | Email                     | Password       |
|----------|---------------------------|----------------|
| Admin    | `admin@expense.com`       | `Admin@123`    |
| Operator | `operator@expense.com`    | `Operator@123` |

If login fails immediately after `schema.sql`, run `php sql/seed.php` — this regenerates the password hashes using your PHP's exact bcrypt implementation.

---

## 6. Security Notes

- Passwords stored with `password_hash()` (BCrypt, cost 10).
- JWT signed with HMAC-SHA256. **Change `JWT_SECRET` in `config/config.php` before production.**
- CSRF tokens on every POST form.
- File uploads validated by extension AND MIME type; PHP execution blocked in the uploads folder via `.htaccess`.
- Config folder blocked from direct web access via `.htaccess`.

---

## 7. Workflow

1. **Operator** logs in → *Add Expenditure* → enters head, amount, date, uploads bill.
2. Entry appears as **Pending**.
3. **Admin** logs in → *Approvals* → reviews bill file → Approves or Rejects (with remarks).
4. Approved entry is visible under *Payments* → **Unpaid** tab.
5. **Admin** records the payment → entry is marked **Paid**, appears under **Paid** tab.
6. Anyone can go to *Search & Print* → filter by head / date / status → click *Print Statement* → prints or saves as PDF (browser's built-in "Save as PDF").
7. *Reports* page shows weekly / monthly grouped totals, filterable by head.

---

## 8. Printing / PDF Export

- Every table view has a **Print** button (browser print).
- The **statement view** (`reports/print.php`) is optimised for printing and includes signature lines. Use your browser's *Save as PDF* option to export.

---

## 9. Configuration Env Vars (optional)

Set these before running to avoid editing files:

```bash
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_NAME=expenditure_db
export DB_USER=root
export DB_PASS=secret
```

---

## 10. Troubleshooting

| Issue                                       | Fix                                                                 |
|--------------------------------------------|---------------------------------------------------------------------|
| "Database connection failed"                | Check `config/database.php` credentials, verify MySQL is running.   |
| Uploaded file gives 403                     | Ensure `public/uploads/bills/` exists and is writable.              |
| Seed logins don't work                      | Run `php sql/seed.php` to regenerate bcrypt hashes.                 |
| Assets 404 (CSS / JS)                       | Confirm you're browsing via `.../public/...`, not the parent folder. |
| Session errors / "Invalid session"          | Clear browser cookies for the site, then retry.                     |

---

## 11. License

MIT — free to use, modify and distribute.
