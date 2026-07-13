# Daily Expenditure Management System — PRD

## Original problem statement (verbatim)
Create a PHP and MySQL web-based project titled "Daily Expenditure Management System" with:
- Roles: Admin (Supervisor), Operator (Data Entry)
- Operator files expenditures under a named head with amount + bill upload; entries stay pending
- Admin reviews the bill, approves or rejects
- Admin records payment against approved entries; operators see pending-payment notices
- Weekly & monthly reports grouped by head, filterable by name/head
- Multi-bill search that prints as a bank-statement
- Secure auth, mobile-responsive, professional design

The environment does not support PHP/MySQL, so implementation uses **React + FastAPI + MongoDB** with feature parity.

## Architecture
- **Frontend**: React 19 + React Router 7, Shadcn UI, TailwindCSS, Recharts, Sonner toasts
- **Backend**: FastAPI + Motor (async MongoDB) + Python-multipart
- **Auth**: Emergent-managed Google OAuth (cookie + optional Bearer)
- **Storage**: Emergent Object Storage (bills stored under `expenditure/bills/{user_id}/`)
- **DB Collections**: `users`, `user_sessions`, `expenditures`, `files`

## User Personas
1. **Admin (Supervisor)** — approves/rejects entries, records payments, manages roles, prints statements
2. **Operator (Data Entry)** — files expenditures with bills, sees own history and pending-payment notices

## Core Requirements (static)
- RBAC: admin-only routes protected server-side + client-side
- Bill upload: JPG/PNG/PDF only, max 10 MB, MIME whitelist
- Reports: weekly (ISO week) & monthly, filterable by head, only approved counted
- Print view: bank-statement layout with running totals, hidden until print

## Implemented (2026-02-13)
- Emergent Google Auth (session cookie, 7-day TTL) + first-user-is-admin bootstrap
- Object-storage-backed bill upload, preview (image `<img>` / pdf `<iframe>`) via `/api/files/{id}?auth=...`
- Expenditure CRUD (create, list with filters, get, delete-if-pending)
- Approval workflow with rejection reason
- Payment workflow (method / reference / note)
- Reports (`/api/reports/summary`, `/api/reports/stats`) grouped per head + period
- Distinct heads endpoint for filter dropdowns
- Team page with role toggling (guard against demoting only admin)
- Frontend pages: Login, Dashboard (role-aware), New Expenditure, Approvals, Payments, Reports, Search, Team, AuthCallback
- Mobile bottom-nav + responsive layout
- Print statement (bank-statement style) using `window.print()`
- Passed 30/30 backend pytest and full frontend flow test

## Backlog (Prioritized)
- **P1** Password-based fallback auth for offline demos (currently OAuth-only)
- **P1** CSV/Excel export of reports (currently print-only)
- **P2** Email notifications to operator when their entry is approved/paid
- **P2** Recurring expenditure templates
- **P2** Attachment carousel when multiple bills per entry
- **P3** Split backend into routers (`routers/{auth,expenditures,reports,files,users}.py`) as it grows

## Next Tasks
- Add CSV export for reports
- Add operator-facing filter presets ("This week", "This month")
- Add dashboard chart for top-5 heads by spend
