# Melk-o-Memar CRM

A custom customer-relationship-management system for a real-estate agency,
built in plain PHP (no framework), MySQL, and Bootstrap 5. The UI is
Persian/RTL, since that's the audience, but this documentation is in English.

It manages **property files**, each file's **customers**, a full **contact
history**, **staff attendance**, and a **management dashboard** — all gated
by role-based access control.

## Features

- 🔐 Secure login (`password_hash`/`password_verify`), CSRF protection on
  every form, and hardened sessions (HttpOnly + SameSite + regenerated ID)
- 👥 Four roles with different permissions: **admin**, **supervisor**,
  **sales rep**, **instagram admin**
- 📁 Property file management with full details (area, price, deed status,
  location, etc.)
- 👤 Customers attached to each file, plus a full history of contact reports
- 🔒 Phone numbers and exact addresses are hidden from anyone who isn't the
  file's owner (or an admin)
- 🔎 Quick search plus an advanced search (filter by area, price, year
  built, deed status, ...)
- 🗓 Staff attendance logging and reporting
- 📊 Management dashboard: totals, a 7-day contact-volume chart, and a
  printable report (PDF via the browser's print dialog)
- 🖨️ Printable summary for any single property file

## Project structure

```
.
├── index.php                 Main page: list of property files
├── login.php / logout.php    Authentication
├── add_file.php / edit_file.php / delete_file.php          Property file CRUD
├── add_customer.php / edit_customer.php / delete_customer.php   Customer CRUD
├── update_status.php         Log a contact report
├── save_property_details.php Create/update a file's details
├── create_user.php / update_user.php / delete_user.php / reset_password.php   User management
├── users_manage.php          User management page
├── advanced_search.php       Advanced search
├── attendance.php            Attendance
├── report.php                Management dashboard & reports
├── print_file.php            Printable view of one property file
│
├── config/
│   ├── config.example.php    Config template (committed)
│   └── config.php            Real config with DB credentials (⚠️ never committed)
│
├── src/
│   ├── bootstrap.php         Shared entry point: session, error handling, security headers
│   ├── db.php                PDO connection
│   ├── auth.php              Auth, roles, CSRF, file-ownership checks
│   ├── helpers.php           General helpers (e, redirect, flash, ...)
│   └── views/
│       ├── header.php        Shared page header
│       └── footer.php        Shared page footer
│
├── sql/
│   ├── schema.sql             Full schema for a fresh install
│   ├── migrate_existing.sql   Upgrade an existing install to the new schema
│   └── seed_admin.sql         Create the first admin user
│
├── assets/
│   ├── style.css               Site-specific styling
│   ├── logo.png                 (add your own — not included)
│   └── .htaccess                Blocks PHP execution in this folder
│
├── storage/                    Error log directory (not web-accessible)
└── .htaccess                   Root-level security rules
```

## Roles and permissions

| Role | Property files | Customers | Phone numbers | Attendance | User management |
|---|---|---|---|---|---|
| **admin** | full CRUD on all | full CRUD on all | sees all | view & log | full |
| **supervisor** | add/edit (no delete) | edit, log contact reports | only files they supervise | view & log | none |
| **sales rep** | only their own files | add/edit on their own files | only their own files | none | none |
| **instagram_admin** | none | add customers only | none | none | none |

Ownership of a file is determined by matching the logged-in user's full name
(`fullname`) against the `salesperson` column on `property_files`.

## Installation

### Requirements

- PHP ≥ 8.1 with the `pdo_mysql` and `mbstring` extensions
- MySQL/MariaDB ≥ 5.7 (InnoDB recommended)
- Apache with `mod_rewrite` (for `.htaccess`)

### Steps

1. **Clone or upload the project** to your host:
   ```bash
   git clone https://github.com/Erfaani/real-estate-crm.git crm
   cd crm
   ```

2. **Create the database and load the schema**:
   ```bash
   mysql -u USERNAME -p -e "CREATE DATABASE crm_database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u USERNAME -p crm_database < sql/schema.sql
   ```

   > Upgrading an existing installation instead of starting fresh? Back up
   > first, then run the migration script instead of `schema.sql`:
   > ```bash
   > mysqldump -u USERNAME -p crm_database > backup.sql
   > mysql -u USERNAME -p crm_database < sql/migrate_existing.sql
   > ```

3. **Create your config file**:
   ```bash
   cp config/config.example.php config/config.php
   ```
   Fill in `db.host`, `db.name`, `db.user`, `db.pass` with your real
   credentials. Keep `app.https` set to `true` if the site runs on HTTPS.

4. **Create the first admin user**:
   ```bash
   php -r "echo password_hash('YOUR_STRONG_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
   ```
   Paste the output into `sql/seed_admin.sql` in place of `REPLACE_WITH_HASH`,
   then run:
   ```bash
   mysql -u USERNAME -p crm_database < sql/seed_admin.sql
   ```

5. **Add a logo** (optional): drop your `logo.png` into `assets/`. The app
   degrades gracefully — no broken-image icon — if it's missing.

6. Open `login.php` and sign in with the admin account you just created.

### Local development

To see full error messages instead of a generic one, set in
`config/config.php`:
```php
'app' => [
    'env' => 'development',
    ...
]
```
Never leave this as `development` on a live server — it exposes internal
details (including query structure) in error output.

## Security notes

- `config/config.php` must never be committed or made publicly accessible
  (it's blocked by both `.gitignore` and `.htaccess`).
- Every POST form carries a CSRF token, verified server-side with
  `hash_equals()`.
- All database queries use PDO prepared statements.
- Passwords are stored and checked with `password_hash()`/`password_verify()`.
- If you suspect the database credentials leaked, rotate them on the host
  and update `config/config.php`.

## Known limitations

- There is no automated test suite; changes should be verified manually
  against a staging copy of the database before deploying.
- File ownership is matched by name string, not by a foreign key. Renaming
  a user's full name can silently disconnect them from files they used to
  own.

## License

Internal use — no public license specified.
