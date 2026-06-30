# Daily Attendance Management System (PHP + MySQL)

A complete, self-contained PHP + MySQL + Bootstrap web application for daily
attendance management with photo capture (selfie), GPS location, search,
reports and PDF/Excel export.

---

## Features

- **Photo-based attendance**: IN and OUT time recorded with a selfie/photo
- **Role-based workers**: Mistry / Helper / General
- **Manual Out-Time entry** with Hazri selection (1 or 2)
- **GPS coordinates** captured automatically (browser geolocation)
- **Search & Report**: filter by Name, Role, Date Range; total Hazri at bottom
- **Export**: Excel (.xls) and PDF (print-to-PDF)
- **Admin login** with two role types: **Admin** and **Supervisor**
- **Secure uploads** (MIME-validated, unique filenames, 5 MB cap, image-only)
- **Single-page Bootstrap 5 UI** with tabs (responsive, mobile-first)

---

## Requirements

- PHP 7.4+ (8.x recommended)
- MySQL 5.7+ / MariaDB 10.3+
- Apache / Nginx (or any PHP-capable server). XAMPP / WAMP / Laragon work great.
- Browser with geolocation + camera support (mobile recommended for selfies)

---

## Installation

### 1. Copy project to web root
Copy the `php_attendance_app` folder to your web server's document root.
Examples:
- XAMPP:    `C:\xampp\htdocs\php_attendance_app\`
- WAMP:     `C:\wamp64\www\php_attendance_app\`
- Laragon:  `C:\laragon\www\php_attendance_app\`
- Linux:    `/var/www/html/php_attendance_app/`

### 2. Create database
Open phpMyAdmin (or MySQL CLI) and run the schema file:

```bash
mysql -u root -p < sql/schema.sql
```

Or in phpMyAdmin: **Import → choose `sql/schema.sql` → Go**.

### 3. Configure DB credentials
Edit `config/database.php` if your MySQL credentials differ:

```php
$DB_HOST = 'localhost';
$DB_NAME = 'attendance_db';
$DB_USER = 'root';
$DB_PASS = '';
```

### 4. Seed admin accounts
Open in browser **once**:

```
http://localhost/php_attendance_app/setup_admin.php
```

This creates two default accounts with proper bcrypt hashes:

| Username     | Password   | Role        |
|--------------|------------|-------------|
| `admin`      | `admin123` | Admin       |
| `supervisor` | `super123` | Supervisor  |

> ⚠️ **Delete `setup_admin.php` after running it.** Then change passwords from the database.

### 5. Set folder permissions (Linux/Mac only)
```bash
chmod 775 uploads/
chown www-data:www-data uploads/   # adjust user for your server
```

### 6. Open the app
```
http://localhost/php_attendance_app/login.php
```

---

## File Structure

```
php_attendance_app/
├── config/
│   └── database.php           # PDO connection settings
├── includes/
│   ├── auth.php               # Session helpers
│   ├── functions.php          # Upload, helpers
│   ├── header.php             # Bootstrap nav
│   └── footer.php
├── api/                       # AJAX endpoints (return JSON)
│   ├── save_attendance.php    # Handles IN & OUT (with photo)
│   ├── manual_out.php         # Manual out-time entry
│   ├── search.php             # Returns filtered rows + total hazri
│   └── user_suggest.php       # Autocomplete name list
├── assets/
│   ├── css/style.css
│   └── js/app.js              # All front-end logic (vanilla JS)
├── sql/
│   └── schema.sql             # MySQL schema + sample workers
├── uploads/                   # Selfie/photo storage (auto-created)
├── index.php                  # Single-page UI (tabs)
├── users.php                  # Manage workers
├── login.php
├── logout.php
├── setup_admin.php            # One-time admin seeder (delete after use)
├── export_excel.php           # XLS download
├── export_pdf.php             # Print-friendly PDF view
└── README.md
```

---

## Database Schema

### `admins`
| Column        | Type                       |
|---------------|----------------------------|
| id            | INT PK AUTO_INCREMENT      |
| username      | VARCHAR(60) UNIQUE         |
| password_hash | VARCHAR(255)               |
| role          | ENUM('Admin','Supervisor') |
| created_at    | TIMESTAMP                  |

### `users` (workers)
| Column      | Type                                |
|-------------|-------------------------------------|
| id          | INT PK AUTO_INCREMENT               |
| name        | VARCHAR(120)                        |
| role        | ENUM('Mistry','Helper','General')   |
| photo_path  | VARCHAR(255) NULL                   |
| created_at  | TIMESTAMP                           |

### `attendance`
| Column     | Type                                 |
|------------|--------------------------------------|
| id         | INT PK AUTO_INCREMENT                |
| user_id    | INT FK → users(id) ON DELETE CASCADE |
| date       | DATE                                 |
| in_time    | TIME NULL                            |
| in_photo   | VARCHAR(255) NULL                    |
| out_time   | TIME NULL                            |
| out_photo  | VARCHAR(255) NULL                    |
| hazri      | TINYINT (1 or 2)                     |
| latitude   | DECIMAL(10,7) NULL                   |
| longitude  | DECIMAL(10,7) NULL                   |
| is_manual  | TINYINT(1) (0/1)                     |
| created_at | TIMESTAMP                            |

---

## Usage Guide

### Marking IN attendance
1. Open the **Attendance In** tab.
2. Enter worker name (autocomplete from existing list).
3. Select role (auto-creates worker if new).
4. Take selfie (mobile opens front camera automatically) or upload photo.
5. Submit — IN-Time + GPS coordinates are saved.

### Marking OUT attendance
1. Open **Attendance Out** tab.
2. Enter name, select Hazri (1 or 2).
3. Capture selfie + submit.

### Manual Out-Time
- Use when worker forgot to mark OUT. No photo needed — just name, date,
  out-time and Hazri.

### Search & Report
1. Open **Search & Report** tab.
2. Filter by Name (partial match), Role, Date range (default: this month).
3. Total Hazri shown at table bottom.
4. Click **Export Excel** or **Export PDF** to download the report.

### Manage workers
- Click **Workers** in navbar (Admin can add/delete; Supervisor add-only).

---

## Security Notes

- ✅ PDO prepared statements (no SQL injection)
- ✅ Bcrypt password hashing (`password_hash` / `password_verify`)
- ✅ MIME-validated image uploads, unique filenames
- ✅ Session-based auth on every endpoint
- ✅ Output escaped with `htmlspecialchars`
- ⚠️ Set `uploads/` to non-executable (add `.htaccess` denying `.php`)
- ⚠️ Use HTTPS in production
- ⚠️ Delete `setup_admin.php` after seeding

### Recommended `uploads/.htaccess`
```
<FilesMatch "\.(php|phtml|phps)$">
    Require all denied
</FilesMatch>
```

---

## Customisation

- **Add more worker roles**: edit `users.role` ENUM in `sql/schema.sql` and
  update the `<select>` options in `index.php` / `users.php`.
- **Change Hazri values**: edit `hazri` clamp in `api/save_attendance.php`
  and `<option>` values in `index.php`.
- **Branding**: edit `assets/css/style.css` (`--brand`, `--brand-accent`).

---

## Troubleshooting

| Issue                                  | Fix                                                                    |
|----------------------------------------|------------------------------------------------------------------------|
| "Database connection failed"           | Check `config/database.php` credentials, ensure MySQL is running       |
| Photo upload silently fails            | Check `uploads/` folder permissions and `upload_max_filesize` in php.ini |
| Camera doesn't open on mobile          | App must be served over HTTPS (required by browsers for camera access) |
| GPS shows "Unavailable"                | User denied permission, or page not served over HTTPS                  |
| Login keeps failing                    | Re-run `setup_admin.php` to reseed hashes                              |
| Excel opens with warnings              | This is normal — .xls is HTML-based, click "Yes" to open               |

---

## License
Free to use, modify and distribute. No warranty.
