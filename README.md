<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/img/logo-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="assets/img/logo-light.svg">
    <img src="assets/img/logo.png" alt="SAMS – Smart Attendance Management System" width="380">
  </picture>
</p>

<h1 align="center">SAMS – Smart Attendance Management System</h1>
<p align="center"><em>Precision in Every Presence.</em></p>

A role-based PHP & MySQL college attendance management system featuring **live rotating QR code check-ins**, **one-click manual roll call with audit trails**, **automated 75% shortage alerts & target insights**, **CSV/PDF reporting**, and a **custom Indigo / Emerald-Teal / Slate UI with full Light & Dark mode support**.

Designed for **WampServer 2.4** (Apache 2.4, **PHP 5.4+**, **MySQL 5.6+**) as well as modern XAMPP/WAMP setups. Works **100% offline** with bundled Bootstrap 5, Bootstrap Icons, Chart.js, `qrcode.js`, and `html5-qrcode`.

---

## Highlights & UI Features

- **Professional Vector Brand Identity** — Custom QR-checkmark geometric SVG emblem (`assets/img/icon.svg`) and theme-adaptive wordmarks (`logo-light.svg`, `logo-dark.svg`, plus transparent PNG exports).
- **Cohesive Light & Dark Modes** — Automatic `prefers-color-scheme` detection on first visit, persistent `localStorage` preference (`sams-theme`), glassmorphic topbar toggle, and theme-reactive Chart.js graphs.
- **Creative Auth Experience** — Split showcase login with a floating live QR preview card, role-selector cards (`Admin`, `Teacher`, `Student`), and a real-time password strength rule checklist on `change_password.php`.
- **Teacher Live QR Stage** — Anti-proxy SHA-256 rotating QR codes with visual countdown progress bar, auto-close timer, and real-time scanned student feed.
- **Student Smart Attendance Insight** — Interactive circular attendance ring plus automatic calculation of either how many consecutive classes are needed to reach 75% (`MIN_ATTENDANCE`) or the safe buffer above 75%.
- **Full Auditability** — Attendance edits require a reason and are permanently logged in `attendance_logs` and `activity_logs`.

---

## 1. Setup on WampServer / XAMPP

1. Start WampServer (or XAMPP) and ensure **Apache** and **MySQL** are running.
2. Copy the `sams` folder into `C:\wamp\www\sams\` (or `htdocs/sams/`).
3. Open **http://localhost/phpmyadmin** → **Import** → choose `sql/sams.sql` → **Go**.
   - Creates `sams_db`, all tables, 10 sample courses, semesters, 156 subjects, divisions A–D, 12 teachers, 135 students, and sample attendance records.
4. Open **http://localhost/sams/check.php** — verify all checks show **OK**.
5. Open **http://localhost/sams/** and sign in.

Database settings can be adjusted in `config/config.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `MIN_ATTENDANCE`, `QR_DEFAULT_INTERVAL`, `QR_DEFAULT_DURATION`).

### Sample Demo Accounts (`sql/sams.sql`)

| Role | Username | Initial Password | Notes |
| --- | --- | --- | --- |
| **Admin** | `admin` | `Admin@123` | Prompts to set a new password on first login |
| **Teacher** | `teacher01` … `teacher12` | `Teacher@123` | Assigned across sample courses/divisions |
| **Student** | `bca5a01`, `bca5c03`, `bba3b02`, … | `Student@123` | Lowercase enrollment number = username |

> **Note:** For local academic demo convenience, `index.php` compares plain-text credentials stored in `users.password_hash`. Do not deploy with plain-text passwords to a public internet server; switch to `password_hash()` / `password_verify()` (polyfilled in `includes/compat.php` for PHP 5.4) for production hosting.

---

## 2. Core Workflows

### Admin Portal
- **Academics (`admin/academics.php`)** — Manage courses, semesters, divisions, and subjects.
- **Teachers & Students (`admin/teachers.php`, `admin/students.php`)** — Create accounts (generates one-time temporary password), edit details, reset passwords, or activate/deactivate without losing historical attendance.
- **Assign Subjects (`admin/assign.php`)** — Map teachers to subjects by specific division or all divisions.
- **Records, Reports & Logs (`admin/attendance.php`, `admin/reports.php`, `admin/logs.php`)** — View/edit sessions with mandatory audit reasons, export CSV/PDF reports, and review activity & edit logs.

### Teacher Portal
- **Manual Attendance (`teacher/manual.php`)** — One-click Present/Absent roll call with live present-percentage bar and bulk mark controls.
- **QR Attendance (`teacher/qr.php`)** — Start timed sessions with rotating SHA-256 tokens (`15–60s` interval); closing the session automatically marks un-scanned eligible students as Absent.

### Student Portal
- **Scan QR (`student/scan.php`)** — Live camera scanner (`https` or `localhost`) plus photo upload fallback for scanning over local LAN `http://`.
- **Dashboard & Breakdown (`student/dashboard.php`, `student/attendance.php`)** — Overall & subject-wise percentages, 75% warning alerts, target/buffer insight, and daily/monthly/history filters.

---

## 3. Folder Structure

```text
sams/
├── index.php               # Split-showcase login & role selector
├── logout.php              # Session + remember-me cleanup
├── forgot_password.php     # Admin reset request form
├── change_password.php     # Password update with live strength rules
├── check.php               # PHP/PDO/MySQL environment check
├── config/config.php       # DB settings, 75% threshold, BASE_URL auto-detection
├── includes/               # compat.php (PHP 5.4 polyfills), db.php, auth.php,
│                           # functions.php, layout.php, shared views
├── admin/                  # Admin dashboard, academics, users, assign, logs, reports
├── teacher/                # Teacher dashboard, manual, QR generator + qr_api.php, records
├── student/                # Student dashboard, QR scanner + scan_api.php, attendance
├── assets/
│   ├── css/style.css       # Indigo/Teal/Slate Light & Dark theme design system
│   ├── js/app.js           # Theme engine, Chart.js sync, filters, modal helpers
│   ├── img/                # SVG vector icon/logos + PNG exports
│   └── vendor/             # Offline Bootstrap 5, Icons, Chart.js, QR libraries
└── sql/sams.sql            # Full schema + sample dataset
```
