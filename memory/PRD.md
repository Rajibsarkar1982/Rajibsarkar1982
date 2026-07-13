# PRD — Daily Expenditure Management System (DEMS)

## Original Problem Statement
Create a PHP + MySQL web-based project titled "Daily Expenditure Management System" with two roles (Admin/Supervisor, Operator/Data Entry), expenditure entry with bill upload, admin approval workflow, weekly/monthly reporting per head, payment management, bill search & print in bank-statement style, secure login, mobile-responsive Bootstrap UI.

## Architecture
- **Backend**: PHP 8.2 (OOP + PDO), no framework
- **Database**: MySQL / MariaDB with 3 tables (users, expenditures, payments) + FKs and indexes
- **Frontend**: Bootstrap 5 + Bootstrap Icons + Manrope font + custom teal/slate palette
- **Auth**: JWT (HS256) in HttpOnly cookie + PHP sessions for CSRF & flash
- **File uploads**: Local `public/uploads/bills/` with MIME + extension validation, PHP execution disabled via .htaccess
- **Location**: `/app/expenditure-mgmt/`

## User Personas
- **Admin (Supervisor)** — reviews and approves expenditures, records payments, manages users, views reports
- **Operator (Data Entry)** — submits expenditure entries with bill uploads, tracks status, sees pending payment notices

## Core Requirements (static)
1. Two roles with role-guarded routes
2. Expenditure entry (head, amount, description, date, bill upload) — pending until approved
3. Admin approval workflow with remarks + bill preview
4. Payment recording (method, ref#, date, notes) with paid/pending status
5. Weekly & Monthly reports grouped by head with paid/pending breakdown
6. Bill search & print by head, date range, status → statement-style print view
7. Secure login, session/JWT, CSRF, bcrypt passwords
8. Mobile-responsive UI with clean professional design

## Implemented (2026-02-13)
- [x] Full OOP layer: `Database`, `Auth`, `JWT`, `User`, `Expenditure`, `Payment`
- [x] MySQL schema + seed data + regeneration script (`sql/schema.sql`, `sql/seed.php`)
- [x] Login screen with seed-account hint (Bootstrap 5, gradient auth panel)
- [x] Role-based dashboard (stats: total / pending / approved amount / unpaid amount)
- [x] Operator: Add Expenditure (with file upload), My Expenditures (filterable), Pending Payments
- [x] Admin: Approvals (approve/reject with remarks modal), Payments (unpaid/paid tabs, record modal), Users CRUD, Reports (weekly/monthly)
- [x] Search & Print (statement view with signature lines, "Save as PDF" via browser print)
- [x] Security: CSRF on every POST, bcrypt passwords, JWT verification, MIME validation, upload directory PHP-execution block
- [x] Responsive sidebar with offcanvas drawer on mobile
- [x] `data-testid` attributes on all interactive elements
- [x] Verified end-to-end via curl: login → add expenditure → approve → pay → search → print

## Not Implemented / Deferred (P1/P2)
- **P1**: Password reset flow, "Change my password" for logged-in users
- **P1**: Edit/re-submit rejected expenditures (currently frozen)
- **P1**: Email notifications on approve/reject/payment
- **P2**: Bulk approve, bulk export CSV/Excel
- **P2**: Attachments beyond a single bill (multi-file)
- **P2**: Audit trail / activity log
- **P2**: Dashboard charts (per-head totals over time)

## How to Run
1. `cd /app/expenditure-mgmt`
2. `mysql -u root -p < sql/schema.sql`
3. `php sql/seed.php` (regenerate password hashes)
4. `cd public && php -S 0.0.0.0:8000` (or point Apache/nginx docroot to `public/`)
5. Open `http://localhost:8000/` — login with `admin@expense.com` / `Admin@123`

Full setup instructions are in `/app/expenditure-mgmt/README.md`.
