# Merivale University Management

A PHP and MySQL university portal for administration, students, faculty, and statistics staff.

## Features

- Role-based administration, faculty, student, and statistics portals
- Student course catalog, registration, programs, transcripts, and degree audits
- Faculty rosters, schedules, attendance, and attendance-change history
- Master schedule and account administration
- Secure password reset and session-based account access controls

## Requirements

- PHP 8.1 or later
- MySQL or MariaDB
- Apache via XAMPP, or another PHP-capable web server

## Local setup

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Create a MySQL database named `merivale`.
3. Import `schema.sql`, then optionally import `sampleData.sql`.
4. Open the project through Apache, for example `http://localhost/Merivale/Merivale-University-Management/`.

For an existing database, apply the SQL files in `database/migrations/` once before
signing in or using academic scheduling. The migrations add account access and the
reviewed academic course, section, and meeting metadata used by the application.

The default database settings are:

| Setting | Default |
| --- | --- |
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `merivale` |
| User | `root` |
| Password | empty |

Override the defaults with `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`.
The application logs database connection failures and shows a database-unavailable page
when MySQL is not reachable.

## Configuration

Set `MERIVALE_ENV=production` for production error handling. Additional mail and database
settings are documented in `config/` and `includes/environment.php`.

Do not expose `config/`, `includes/`, `tests/`, or `tools/` to public web users. Apache
protection is provided in the relevant directories where applicable.

## Tests

Run the available PHP test scripts from the project directory:

```powershell
php tests\registration_test.php
php tests\attendance-simulation.php
```

Manual login form scenarios are listed in [tests/login-test-cases.md](tests/login-test-cases.md).

## Project layout

- `admin/` - administrator pages
- `faculty/` - faculty pages
- `student/` - student pages
- `statistics/` - statistics pages
- `includes/` - shared application services and page helpers
- `config/` - environment and business configuration
- `assets/` - CSS, JavaScript, and images
- `tools/` - local administrative utilities