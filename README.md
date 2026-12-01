# Hospital Appointment Management System (HAMS)

A complete, secure, full-stack **Hospital Appointment Management System** built with **PHP 8+, MySQL, HTML5, CSS3 and vanilla JavaScript**. Designed to run locally on **XAMPP / WAMP** on Windows, macOS, or Linux.

The project supports three roles — **Admin**, **Doctor**, and **Patient** — with role-based access control, password hashing, activity logging, and real database **backup / restore** functionality.

---

## What's New in This Version (v2.0)

### Fixed
- **Stylesheet not loading on inner pages** — the `base_url()` helper previously built asset URLs from the *current script's folder*, so every page inside `admin/`, `doctor/` or `patient/` pointed to a wrong CSS path like `/hospital-appointment-system/admin/assets/css/style.css` and rendered completely unstyled (plain white page with raw links). `base_url()` now resolves the **project root** correctly (verified against XAMPP, WAMP, LAMP root installs, and PHP's built-in server), so the design loads on **every** page.

### Redesigned UI
- New **dark navy sidebar** with teal accents, inline SVG icons, and a mini user-profile card
- Modern **topbar** with live date chip, role pill, and user avatar
- **Stat cards** with colored icon chips, hover lift effect, and accent hairlines
- Rich **gradient welcome banner** with decorative rings and glass-style action buttons
- Refined **tables** (uppercase headers, teal row hover) and **status badges with dot indicators**
- Premium **login / register** split-screen with a gradient panel and floating card
- Fully offline — still **no Bootstrap, no CDN, no web fonts**; works without internet

---

## 1. Features Implemented

### Authentication & Security
- Secure PHP session-based authentication
- `password_hash()` + `password_verify()` (bcrypt by default)
- Hardened session cookie (`HttpOnly`, `SameSite=Lax`, custom session name)
- `session_regenerate_id(true)` on login to prevent session fixation
- Role-based access control (`admin`, `doctor`, `patient`) — patients and doctors cannot reach each other's pages
- 403 forbidden page for unauthorised access attempts (with logging)
- All database queries use **PDO prepared statements** — no SQL injection
- Output escaping with `htmlspecialchars()` everywhere

### Roles & Capabilities

| Capability | Admin | Doctor | Patient |
|---|:--:|:--:|:--:|
| Login / Logout | ✓ | ✓ | ✓ |
| Self-register | – | – | ✓ |
| Dashboard with statistics | ✓ | ✓ | ✓ |
| Manage doctors (add / edit / delete) | ✓ | – | – |
| View all patients | ✓ | – | – |
| View all appointments | ✓ | – | – |
| Approve / Cancel / Complete appointments | ✓ | ✓ | – |
| Book appointment | – | – | ✓ |
| Cancel own appointment | – | – | ✓ |
| View own appointment history | – | – | ✓ |
| View own appointments | – | ✓ | ✓ |
| View / update own profile | – | – | ✓ |
| View activity logs (with filters) | ✓ | – | – |
| Create database backup | ✓ | – | – |
| Restore database | ✓ | – | – |

### Appointment workflow
```
Patient books           → status = Pending
Doctor/Admin approves   → status = Approved
Doctor/Admin cancels    → status = Cancelled
Doctor/Admin completes  → status = Completed
```
- Duplicate booking (same doctor + date + time) is **prevented** by a `UNIQUE` constraint and a runtime check.
- Past dates cannot be selected (HTML `min` attribute + server-side validation).
- Status badge colours:
  - Pending = amber
  - Approved = green
  - Cancelled = red
  - Completed = blue

### Activity Logging
Every important action is recorded in `activity_logs` with user id, action key, description, IP address, and timestamp:
- `LOGIN`, `LOGOUT`, `REGISTER`
- `BOOK_APPOINTMENT`, `APPROVE_APPOINTMENT`, `CANCEL_APPOINTMENT`, `COMPLETE_APPOINTMENT`
- `CREATE_DOCTOR`, `EDIT_DOCTOR`, `DELETE_DOCTOR`, `UPDATE_PROFILE`
- `BACKUP_DATABASE`, `RESTORE_DATABASE`, `DELETE_BACKUP`
- `UNAUTHORIZED_ACCESS` (attempted access to a restricted page)

Admin logs page supports filtering by **action**, **user**, and **date**.

### Database Backup & Restore
- **Backup**: Pure-PDO generator (no shell commands required) writes a valid `.sql` dump containing:
  - `DROP TABLE IF EXISTS` statements
  - `CREATE TABLE` definitions (via `SHOW CREATE TABLE`)
  - `INSERT INTO ... VALUES` for every row
  - `SET FOREIGN_KEY_CHECKS=0/1` wrapping for clean restore
- File saved as `backups/backup_YYYY-MM-DD_HH-MM-SS.sql`
- **Restore**: Admin selects a `.sql` file from `backups/`, gets a warning prompt, then the file is split into statements and executed.
- The `backups/` directory is protected from direct browser access via `.htaccess` (`Require all denied`).
- Only `.sql` extension is accepted for restore operations.

---

## 2. Technology Stack

| Layer       | Technology                                  |
|-------------|---------------------------------------------|
| Frontend    | HTML5, CSS3, vanilla JavaScript (no framework, no Bootstrap) |
| Backend     | PHP 8+ (tested up to 8.3)                   |
| Database    | MySQL 8 / MariaDB 10+                       |
| Driver      | PHP PDO                                     |
| Server      | Apache 2.4 (via XAMPP / WAMP)               |
| Sessions    | PHP native session, hardened cookie         |
| Password    | bcrypt via `password_hash()` / `password_verify()` |

---

## 3. Requirements

- **XAMPP** (recommended) or **WAMP** — any recent version
- Apache 2.4+
- MySQL 8 / MariaDB 10+ (any version that supports utf8mb4)
- PHP 8.0 / 8.1 / 8.2 / 8.3 (8.3 recommended)

Verify your versions in XAMPP control panel, or run:
```bash
php -v
mysql --version
```

---

## 4. Installation (Step-by-Step)

### Step 1 — Install XAMPP
1. Download XAMPP from <https://www.apachefriends.org/download.html>
2. Run the installer with default options. On Windows it installs to `C:\xampp`.
3. Open the **XAMPP Control Panel**.
4. Click **Start** next to **Apache** (it should turn green).
5. Click **Start** next to **MySQL** (it should turn green).

### Step 2 — Copy the project to htdocs
1. Unzip `hospital-appointment-system.zip`.
2. Copy the entire `hospital-appointment-system` folder into:
   - **Windows (XAMPP)**: `C:\xampp\htdocs\hospital-appointment-system\`
   - **Windows (WAMP)**: `C:\wamp64\www\hospital-appointment-system\`
   - **macOS (XAMPP)**: `/Applications/XAMPP/htdocs/hospital-appointment-system/`
   - **Linux**: `/opt/lampp/htdocs/hospital-appointment-system/`
3. Verify the path: `C:\xampp\htdocs\hospital-appointment-system\login.php` should exist.

### Step 3 — Create the database
1. Open your browser and go to: <http://localhost/phpmyadmin/>
2. Click **Import** in the top menu (or create database first then import).
3. In **File to import**, click **Choose File** and select `database.sql` from the project folder.
4. Leave all other settings at their defaults (the SQL file already contains `CREATE DATABASE` and `USE` statements).
5. Click **Go** / **Import** at the bottom.
6. You should see a green success message. The database `hospital_appointment_system` now appears in the left sidebar.

> Alternative using the SQL tab:
> 1. Click **New** on the left sidebar → **Import** → choose `database.sql` → **Go**.

### Step 4 — Configure database credentials (only if your MySQL has a password)
By default, XAMPP uses:
- User: `root`
- Password: *(empty)*

If your MySQL has a different password, edit:
```
config/database.php
```
and update these constants:
```php
const DB_HOST    = '127.0.0.1';
const DB_NAME    = 'hospital_appointment_system';
const DB_USER    = 'root';     // <-- change if needed
const DB_PASS    = '';          // <-- change if needed
const DB_CHARSET = 'utf8mb4';
```

### Step 5 — Open the application in your browser
Open:
```
http://localhost/hospital-appointment-system/
```
This will automatically redirect to the login page.

### Step 6 — Login with one of the demo accounts

| Role    | Email                  | Password     |
|---------|------------------------|--------------|
| Admin   | admin@hospital.com     | Admin@123    |
| Doctor  | doctor@hospital.com    | Doctor@123   |
| Patient | patient@hospital.com   | Patient@123  |

There are also 3 more doctors and 2 more patients seeded — see section 8 below.

---

## 5. Project Structure

```
hospital-appointment-system/
│
├── index.php                     # Landing page (redirects by role)
├── login.php                     # Login form + handler
├── register.php                  # Patient self-registration
├── logout.php                    # Session destroy + redirect
├── database.sql                  # Full database schema + sample data
├── README.md                     # This file
├── .htaccess                     # Root safety rules
│
├── config/
│   └── database.php              # PDO connection (edit credentials here)
│
├── includes/
│   ├── auth.php                  # Session bootstrap + RBAC helpers
│   ├── functions.php             # Shared utility helpers
│   ├── header.php                # Shared HTML head + sidebar
│   ├── footer.php                # Shared HTML footer + script tag
│   └── logger.php                # Centralised activity logger
│
├── assets/
│   ├── css/
│   │   └── style.css             # Complete custom stylesheet (no Bootstrap)
│   └── js/
│       └── script.js             # Form validation, password toggle, sidebar, confirm
│
├── admin/
│   ├── dashboard.php             # Stats + recent activity
│   ├── patients.php              # All patients
│   ├── doctors.php               # All doctors (+ delete action)
│   ├── add_doctor.php            # Create new doctor
│   ├── edit_doctor.php           # Edit existing doctor
│   ├── appointments.php          # All appointments (filter + actions)
│   ├── logs.php                  # Activity logs (filter by action/user/date)
│   ├── backup.php                # Create database backup
│   ├── restore.php               # Restore from .sql backup
│   └── delete_backup.php         # Delete an existing backup file
│
├── doctor/
│   ├── dashboard.php             # Today's + upcoming appointments
│   ├── appointments.php          # All appointments (filter + approve/cancel/complete)
│   └── view_appointment.php      # Detailed view of one appointment
│
├── patient/
│   ├── dashboard.php             # Stats + upcoming
│   ├── doctors.php               # Browse available doctors
│   ├── book.php                  # Book an appointment
│   ├── appointments.php          # My appointments
│   ├── cancel_appointment.php    # Cancel own appointment
│   └── profile.php               # View/edit own profile
│
└── backups/
    ├── .htaccess                 # Require all denied (browser cannot access)
    └── index.html                # Fallback guard
```

---

## 6. Database Schema

```
users (id PK, name, email UNIQUE, phone, password, role ENUM, created_at, updated_at)
patients (id PK, user_id FK→users.id, date_of_birth, gender, address, created_at)
doctors  (id PK, user_id FK→users.id, specialization, qualification, experience,
          consultation_fee, availability, created_at)
appointments (id PK, patient_id FK→patients.id, doctor_id FK→doctors.id,
              appointment_date, appointment_time, reason, status ENUM,
              created_at, updated_at,
              UNIQUE(doctor_id, appointment_date, appointment_time))
activity_logs (id PK, user_id FK→users.id NULL, action, description,
               ip_address, created_at)
```

Indexes: email unique, role, specialization, doctor+date composite, status, action, created_at.

---

## 7. Using Backup and Restore

### Create a backup
1. Login as **admin@hospital.com / Admin@123**.
2. Click **Backup** in the sidebar.
3. Click **Create Database Backup**.
4. Wait a few seconds — a new file `backup_YYYY-MM-DD_HH-MM-SS.sql` will appear in the list.
5. The file lives on disk in `C:\xampp\htdocs\hospital-appointment-system\backups\`.

### Restore a backup
1. Login as admin → click **Restore** in the sidebar.
2. Click **Select** next to the backup you want to restore.
3. You will see the warning prompt. Click **Yes, restore now** to confirm.
4. The application will read the `.sql` file, split it into statements, and execute them.
5. A success message confirms the restore.

### Delete a backup
From the **Backup** page, click **Delete** next to a file. A confirmation dialog appears.

> The `backups/` directory is protected by `.htaccess` — direct browser access to `http://localhost/hospital-appointment-system/backups/...sql` returns a 403 Forbidden error.

---

## 8. Demo / Sample Accounts

The following accounts are seeded by `database.sql`. All passwords use bcrypt hashing via `password_hash()`.

| Role    | Email                  | Password     | Full Name            |
|---------|------------------------|--------------|----------------------|
| Admin   | admin@hospital.com     | Admin@123    | System Administrator |
| Doctor  | doctor@hospital.com    | Doctor@123   | Dr. Aarav Sharma (Cardiology) |
| Doctor  | priya@hospital.com     | Doctor@123   | Dr. Priya Verma (Dermatology) |
| Doctor  | rohan@hospital.com     | Doctor@123   | Dr. Rohan Mehta (Orthopedics) |
| Doctor  | sneha@hospital.com     | Doctor@123   | Dr. Sneha Iyer (Pediatrics) |
| Patient | patient@hospital.com   | Patient@123  | Rahul Patient |
| Patient | anita@example.com      | Patient@123  | Anita Desai |
| Patient | vikram@example.com     | Patient@123  | Vikram Singh |

Sample appointments are also seeded (some dated relative to the import date so the dashboards are not empty on first run).

---

## 9. End-to-End Test Checklist

When testing the project, verify:

### Authentication
- [x] Patient registration (all fields validated, password complexity)
- [x] Patient login works
- [x] Doctor login works
- [x] Admin login works
- [x] Wrong password is rejected with an error
- [x] Logout destroys the session
- [x] A patient cannot reach `/admin/...` or `/doctor/...` pages (returns 403)

### Appointments
- [x] Patient can browse doctors
- [x] Patient can book an appointment
- [x] Duplicate slot (same doctor + date + time) is rejected
- [x] Past dates are blocked
- [x] Doctor can approve / cancel / complete
- [x] Admin can approve / cancel / complete
- [x] Patient can cancel own pending/approved appointments
- [x] Status filters work on every appointments page

### Admin
- [x] Admin can add a doctor (created user + doctor profile)
- [x] Admin can edit a doctor (with optional password change)
- [x] Admin can delete a doctor (cascades to user + appointments)
- [x] Admin can view all patients
- [x] Admin can view all appointments
- [x] Admin can view logs filtered by action / user / date

### Backup
- [x] Clicking "Create Database Backup" produces a real `.sql` file in `backups/`
- [x] The file contains `DROP TABLE`, `CREATE TABLE`, `INSERT INTO` statements
- [x] The backup file is restorable (see below)

### Restore
- [x] Admin can select a backup file
- [x] The warning prompt is shown
- [x] Restore runs successfully and replaces the database content
- [x] The action is logged in `activity_logs`

---

## 10. Common Issues & Fixes

### "Database connection failed"
- Make sure **MySQL** is started in the XAMPP control panel (green light).
- Make sure you imported `database.sql` (see Step 3).
- Check credentials in `config/database.php`.

### "Access denied for user 'root'@'localhost'"
- Your MySQL has a non-empty root password. Edit `DB_PASS` in `config/database.php`.

### "Pages load but look plain / unstyled (white page, raw links)"
- **Fixed in v2.0** — this was a bug in `base_url()` which broke the CSS path on pages inside `admin/`, `doctor/` and `patient/` sub-folders. Replace your old copy with this updated version.
- If it ever reappears: open the page, view its source, and confirm the `<link rel="stylesheet">` URL points to `.../hospital-appointment-system/assets/css/style.css` (with **no** `admin/`, `doctor/` or `patient/` before `assets`). Then open that CSS URL directly in the browser — it should show CSS text, not a 404.
- Make sure the folder name is exactly `hospital-appointment-system` and the file `assets/css/style.css` exists inside it.

### "404 Not Found" when opening the URL
- Verify the project is in `C:\xampp\htdocs\hospital-appointment-system\` (folder name must be exactly `hospital-appointment-system`).
- Verify Apache is running.

### "403 Forbidden" when trying to open a `backups/*.sql` file
- This is **expected behaviour** — the `.htaccess` is doing its job. Use the Admin → Backup page in the app instead.

### "Session doesn't persist" / "Logged out unexpectedly"
- Check that PHP's `session.save_path` is writable. XAMPP sets this to `C:\xampp\tmp` by default.

### Backup is empty (0 bytes)
- Check the `backups/` directory is writable by Apache. On Linux/Mac: `chmod 775 backups`.

---

## 11. Security Notes

- This is an **academic project**. For production deployment you should additionally:
  - Use HTTPS (TLS) — the session cookie settings assume HTTPS will be enabled
  - Set `session.cookie_secure = 1` in `php.ini` once HTTPS is on
  - Add CSRF tokens to all state-changing POST forms
  - Add rate limiting on the login endpoint
  - Move the `config/database.php` file outside the web root and `require` it from a higher path
  - Audit the `restore.php` path further (consider only allowing pre-existing files created by `backup.php`, not arbitrary uploads — this implementation already does that)
- Plain-text demo passwords are included in this README only for convenience. In `database.sql` every password is stored as a bcrypt hash.

---

## 12. License / Usage

This project is provided for **educational and academic use only**. You may freely use, modify, and submit it as your own coursework. No warranty is provided.

---

## 13. Quick Start Summary

```bash
# 1. Start XAMPP, start Apache + MySQL
# 2. Copy project to:
#    C:\xampp\htdocs\hospital-appointment-system\

# 3. Open phpMyAdmin → Import → database.sql

# 4. Visit:
#    http://localhost/hospital-appointment-system/

# 5. Login:
#    admin@hospital.com / Admin@123
#    doctor@hospital.com / Doctor@123
#    patient@hospital.com / Patient@123
```

Done. Happy testing!
