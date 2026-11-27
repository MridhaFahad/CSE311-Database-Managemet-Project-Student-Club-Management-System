# ClubHub — Student Club Management System

A database-backed PHP application for managing university clubs, recruitment, registrations, memberships, activities, executives, events and personal tasks. This is a revised clean-install edition of the CSE311.L Group 17 project. No Composer, Node.js, or internet-based CSS library is required.

## Run locally on Windows (recommended: MySQL)

1. Install XAMPP with PHP 8.2+ and enable `pdo_mysql` in `php.ini` if necessary. Start **MySQL** in XAMPP Control Panel. Apache is not required when using the launcher.
2. Extract the project ZIP into a writable folder (e.g. `C:\projects\club-management-system`). Keep its directory structure intact.
3. Double-click **`start-windows.bat`**. The launcher creates the database and tables using the supplied schema, seeds three clubs and prompts for an administrator on first run. Enter your own ID, name, email and a password of 8–72 bytes. Password entry is visible in this terminal. No default administrator credentials are shipped.
4. Open **http://localhost:8000**. Sign in with your new administrator credentials. Leave the terminal open while using the application. Press Ctrl+C to stop it. Restarting preserves existing data.

Default MySQL configuration: `127.0.0.1:3306`, database `club_management`, user `root`, blank password (local XAMPP only). If you use different credentials, create `app/config.local.php` as shown below. Setup requires permission to create the database and tables. If port 8000 is busy, run `php -S localhost:8001 -t public` after setup.

## Alternative: SQLite local demonstration

If MySQL is unavailable, you can run the same application using SQLite, without starting a database server. Enable `pdo_sqlite` in PHP. From Command Prompt in the project directory, run `start-windows.bat sqlite`. This creates a separate local database at `storage/club.sqlite`; the database is excluded from Git. SQLite and MySQL data are independent. Use MySQL for the CSE311.L database demonstration unless your instructor allows SQLite. On Linux/macOS use `sh start.sh` for MySQL or `sh start.sh sqlite` for SQLite.

## Manual setup (Apache/XAMPP)

Place the extracted folder in `C:\xampp\htdocs\club-management-system`. Start Apache and MySQL. Import `sql/club_management.sql` via http://localhost/phpmyadmin/ or run:

```bat
cd C:\xampp\htdocs\club-management-system
C:\xampp\php\php.exe scripts\setup.php
```

The setup script creates an administrator if none exists. If the schema is already imported, `setup.php` preserves data and seeds missing original clubs. Open http://localhost/club-management-system/public/. For manual CLI admin creation later: `php scripts/create-admin.php`. Do not install into the original project's database; this is a fresh schema, not a migration.

### Local configuration

Create `app/config.local.php` (ignored by Git) if needed:

```php
<?php
return [
    'driver' => 'mysql',
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'club_management',
    'user' => 'root',
    'password' => '',
    'timezone' => 'Asia/Dhaka',
];
```

Alternatively set `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SQLITE_PATH`, `APP_TIMEZONE`. Local config takes precedence over environment values. To use SQLite with Apache, explicitly set `'driver' => 'sqlite'` in local config and run setup with the same config. For internet deployment, serve only `public/`, use HTTPS, a limited database user, secure configuration and backups. The development server is for localhost only.

## Demo walkthrough

| Role | Permissions |
| --- | --- |
| Administrator | Create clubs, assign/revoke club leads and manage all clubs |
| Club lead | Manage assigned club's executives, applicants, memberships, activity and events; personal tasks |
| Member | View clubs, register for events, access personal tasks in enrolled clubs |
| Registered student | Browse clubs, apply and register for events |

1. Create the administrator during setup; register a separate lead and member account through the web UI.
2. Sign in as administrator → open Robotics Club → Club leads → Assign lead using the lead's student ID.
3. Sign in as student → open Robotics Club → Apply for membership. Enter the applicant's name, birth date and mobile number.
4. Sign in as lead → Club registration → select applicant. The student can view selection status. Enrollment is separate: Club membership → enter the registered student's ID → choose plan. A lead may also directly enroll a registered account.
5. Membership totals are computed: Yearly BDT 1,000; Half Yearly BDT 500. These are configured plan fees, not payments. Member records share membership activity and are available immediately.
6. Add/remove executives and events; registered students may register for upcoming events and cancel. Members can create/update/remove their own tasks.
7. Recruitment also supports manual applicants and session drafts; use Save all drafts to persist them. Drafts disappear at logout. A manual applicant needs an account before being enrolled.

## Project layout

- `app/` — connection, validation, authorization, action handlers and views
- `public/` — web entry point and local responsive CSS
- `sql/` — complete MySQL and optional SQLite schema
- `scripts/` — setup and administrator creation
- `storage/` — private SQLite data directory (no committed database)
- `tests/` — PHP unit and HTTP integration checks
- `.github/workflows/` — native MySQL and SQLite continuous integration
- `start-windows.bat`, `start.sh` — local setup and launcher
- `REVIEW.md` — findings, design decisions and verification limits

## Testing

Run `php tests/unit.php` for validation and helper tests. The GitHub Actions workflow runs PHP lint, unit tests and HTTP integration checks with native MySQL and SQLite drivers. The HTTP test uses a disposable database with an administrator `testadmin` / `TestPass123`; **never use those credentials or run the suite against real data**. Locally configure a fresh test database, create that test administrator with `scripts/setup.php`, start `php -S 127.0.0.1:8080 -t public`, then run `python tests/http_test.py`. Set `CLUB_TEST_URL` to use a different port.

## GitHub

Create an empty GitHub repository and run inside this folder:

```sh
git init
git add .
git commit -m "Release revised ClubHub management system"
git branch -M main
git remote add origin https://github.com/YOUR-USERNAME/club-management-system.git
git push -u origin main
```

The Actions tab shows test status after pushing. GitHub Pages cannot execute PHP/MySQL. For online use, deploy to a compatible PHP host. Do not commit private database configuration, live database files, student records or the academic report containing student IDs. The report is supplied separately.

## Limits

The original ZIP contained no database export. A fresh install is required; back up and manually migrate any old records after review. Baseline security controls are included, but email/student identity verification, password recovery, login rate limiting, and production monitoring are future work. See `REVIEW.md` for the exact verification scope and outstanding environment checks.

The logical database diagram is available in `docs/erd.png` (editable Graphviz source: `docs/erd.dot`).
