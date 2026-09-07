# Restructure status — DONE

This project has been fully restructured, fixed, documented, and pushed to
GitHub. Everything below is historical context, kept in case anything needs
re-checking.

## What changed

- Moved DB credentials out of code into `config/config.php` (gitignored),
  with `config/config.example.php` as the committed template.
- Extracted shared logic into `src/`: `bootstrap.php` (session/error/security
  headers), `db.php` (PDO singleton), `auth.php` (roles, CSRF, ownership),
  `helpers.php`, and `src/views/{header,footer}.php`.
- Every action script now starts with `require __DIR__ . '/src/bootstrap.php'`
  instead of its own ad-hoc `session_start()` + `require 'db.php'`.
- Added `sql/schema.sql` (fresh install, utf8mb4 throughout, proper foreign
  keys and unique constraints) and `sql/migrate_existing.sql` (upgrades a
  live installation without data loss).
- Renamed `login (1).php` → `login.php`, `index (2).php` → `index.php`.
- Rewrote `.htaccess` (the old one used a `<Directory>` block, which is
  invalid inside `.htaccess` and would have caused a 500 error) and added
  `assets/.htaccess` to block PHP execution there.
- Added `assets/style.css` (was previously referenced but missing → 404).
- Wrote `README.md` and this file.
- Committed and force-pushed to `https://github.com/Erfaani/real-estate-crm`
  (replacing that repo's earlier, pre-restructure snapshot — done with the
  user's explicit confirmation).

## Bugs found and fixed

| # | File(s) | Problem |
|---|---|---|
| 1 | `add_customer.php`, `edit_customer.php`, `edit_file.php`, `delete_file.php` | Literal ` ```php ` markdown fence as the first line of the file → output sent before headers → every redirect in these files was broken |
| 2 | `login (1).php`, `index (2).php` | Filenames had parentheses, but every link pointed to `login.php`/`index.php` |
| 3 | `index.php` (old, line 27) | Same named placeholder (`:s`) reused twice in one query — fails under `PDO::ATTR_EMULATE_PREPARES = false` → search was broken |
| 4 | `advanced_search.php` (line 83) | Selected `pd.location` without checking the column actually existed → confirmed `PDOException` in the production error log |
| 5 | Database | Tables were `latin1` → "Illegal mix of collations" on search (also confirmed in the error log) → fixed via `sql/migrate_existing.sql` |
| 6 | `index.php` | The "complete/edit details" button was shown to a sales rep who owned the file, but the modal it opened was never rendered → dead button |
| 7 | `create_user.php` | No allowlist on `role`, no duplicate-username handling, `status` was never set → new users often couldn't log in |
| 8 | Several files | `HTTP_REFERER` passed straight into a `Location:` header → open redirect / header injection risk |
| 9 | `delete_file.php`, `report.php` | Raw database exception messages were shown to the end user |
| 10 | `login.php` | No `session_regenerate_id()` on login → session fixation risk |

## Follow-up the user should do (not code changes)

The database password was hardcoded in plaintext in the old `db.php`. It now
lives only in `config/config.php` (gitignored, never pushed) — but since it
was in git-free plaintext on disk for a while, **rotate it in cPanel** and
update `config/config.php` with the new value.
