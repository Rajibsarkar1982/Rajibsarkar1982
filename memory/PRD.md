# Daily Attendance Management System — PHP + MySQL

## Original Problem Statement
PHP + MySQL project for daily attendance with photo capture (selfie) for IN/OUT,
worker roles (Mistry/Helper/General), manual out-time with Hazri (1 or 2),
search/report with date range, PDF/Excel export, admin login, Bootstrap single-page UI.

## User Choices
- Tech: PHP + MySQL **source code only** (downloadable; user runs on own server)
- Admin auth: simple session-based login with bcrypt
- Photo storage: local `/uploads/` folder
- Export: both PDF and Excel
- Admin roles: Admin + Supervisor (login users); Worker roles: Mistry/Helper/General

## Architecture
- PHP 7.4+ with PDO + MySQL (utf8mb4)
- Bootstrap 5 + vanilla JS (Fetch API) front end
- Single-page tabbed UI: Attendance In / Out / Manual / Search & Report
- AJAX JSON endpoints under `/api/`
- File uploads validated by MIME type + extension + size cap (5MB)

## Delivered
- `/app/php_attendance_app/` — full source tree (22 files)
- `/app/php_attendance_app.zip` — ready to download (26KB)
- All PHP files pass `php -l` syntax check
- SQL schema with sample workers seeded
- `setup_admin.php` to bootstrap admin/supervisor accounts
- Print-to-PDF view + .xls export
- Geolocation auto-capture, photo preview, autocomplete worker names

## Default Credentials
- admin / admin123  (Admin role)
- supervisor / super123  (Supervisor role)
Run `setup_admin.php` once, then delete it.

## Next Action Items / Possible Enhancements
- Add face-recognition verification using IN-photo (e.g., compare against worker profile photo)
- Wages calculation per role × Hazri × date range (salary report)
- Worker self-login (separate from admin) so each worker marks own attendance
- WhatsApp / SMS notification on out-of-geofence punch
