# Developer guide

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | A developer who takes over the system: set up a PC, find your way in the code, release a new version |

New to these tools? Start with [learning-path.md](learning-path.md). Every path below is inside `system/` unless it starts with `planning/` or `documentations/`.

## 1. The one rule you must never break

**Tests run only on the database `patient_census_test`.** Every test run empties its database completely. `phpunit.xml` sets the test database, so:

- Run tests only with `php artisan test`, and only one run at a time.
- Never change `DB_DATABASE` in `phpunit.xml`.
- **Run `php artisan config:clear` first if you ever ran `php artisan optimize` or `config:cache` on this PC.** With a saved config, Laravel ignores the settings in `phpunit.xml` and uses the database in `.env`.
- If the test database cannot be reached, stop and fix that. Do not point the tests at another database.
- Never run `install.bat`, `census:install`, `restore.bat` or `census:restore` on a development PC. Use a spare PC ([../handover/spare-pc-test.md](../handover/spare-pc-test.md)).

## 2. Set up a new development PC

Install the tools of [requirements.md, Part 2](../handover/requirements.md) first.

1. Get the code (the repository is private, GitHub asks you to sign in):

   ```
   git clone <the repository>
   cd boiler-project\system
   ```

2. Make the two databases and the account, in `mysql -u root -p`:

   ```
   CREATE DATABASE patient_census CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE patient_census_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'census_app'@'localhost' IDENTIFIED BY '<your own password>';
   GRANT ALL PRIVILEGES ON patient_census.* TO 'census_app'@'localhost';
   GRANT ALL PRIVILEGES ON patient_census_test.* TO 'census_app'@'localhost';
   ```

   If `php artisan test` later says "Access denied for user 'census_app'@'127.0.0.1'", MySQL sees the account under another address. Make the account and give the same two rights to `'census_app'@'127.0.0.1'` too.

   These wide rights are for a development PC only. On the server `census:install` gives far fewer.

3. Make your settings file: `copy .env.example .env`. Fill in `DB_PASSWORD`, `SEED_ADMIN_PASSWORD`, `SEED_SYSADMIN_PASSWORD`, `SEED_ENCODER_PASSWORD` and `SEED_VIEWER_PASSWORD`. If MySQL does not use port 3306, change `DB_PORT`. `.env` is never committed.
4. Install the packages and fill the database:

   ```
   composer install
   npm install
   php artisan key:generate
   php artisan migrate --seed
   ```

   The seeder makes the accounts `admin`, `sysadmin`, `encoder` and `viewer`. The last two only exist when `APP_ENV=local`.

5. Check it. Build first: the build also writes the route files that the type check needs.

   ```
   npm run build
   npm run types:check
   php artisan test
   ```

6. Start it with `composer run dev` and open `http://127.0.0.1:8000`. Log in as `admin`. Stop it with Ctrl + C.

**HTTPS on a development PC.** The development PC stays on plain `http://` with `SESSION_SECURE_COOKIE=false` in `.env` (with `true` the browser would not send the login cookie over `http://`). The certificate code is tested by Pest: `tests/Feature/Https/` makes real certificates with PHP's openssl in `storage/framework/testing`, and `TestCase` points the certificate folders there, so a test never touches a real one. To see the whole HTTPS chain (Apache on 443, `trust-certificate.bat`, the redirect), use a spare PC or a virtual machine with Laragon and `install.bat` ([../handover/spare-pc-test.md](../handover/spare-pc-test.md), sections 1, 10 and 11). Do not run `php artisan census:certificate` on the development PC: it limits `storage/app/https` to Administrators, and you would need an administrator prompt to delete it again.

**If the page stays white in development:** open the browser's console (F12) and the file `public/hot`. The address in it must be `http://127.0.0.1:5173`. The security rules of the page allow that address, not the `[::1]` form, so `vite.config.ts` sets `host` to `127.0.0.1`. If the Vite server is not running, delete `public/hot`: a left-over file makes the page look for it.

## 3. Daily commands

| Command | What it does |
|---|---|
| `composer run dev` | Starts the system for development |
| `php artisan test` | All tests |
| `php artisan test --filter=EncodeVisit` | Only tests with that name |
| `php artisan test tests/Feature/Security` | The security tests. Run them after any change to routes, roles, forms or settings. |
| `npm run types:check` | Checks the TypeScript |
| `npm run check` | Checks the format and the lint rules of the screens. `npm run check:fix` repairs what it can. |
| `composer lint` | Repairs the style of the PHP code |
| `composer types:check` | Checks the PHP types (PHPStan) |
| `npm run build` | Builds the screens for real use |
| `php artisan route:list --except-vendor` | Every address of the system |

### Sample data

To try the Reports without touching `patient_census`, use `patient_census_test` with made-up people: 700 patients and 1,000 visits, from January of this year to today. Stop `composer run dev` first, then from the `system` folder:

```
powershell -ExecutionPolicy Bypass -File scripts\dev\sample-server.ps1
```

Open `http://127.0.0.1:8000` and log in as `admin`, `encoder` or `viewer` with the `SEED_*` passwords in `.env`. Stop it with Ctrl + C.

- It changes nothing in `.env`: `composer run dev` still opens the database named there.
- It shows the built screens. After a change to the screens run `npm run build` first.
- Every `php artisan test` empties `patient_census_test`. The script fills it again when it is empty; `-Fresh` puts the sample data back as new. Never run the tests while it is on; it refuses to start while tests are running.
- Only the database is separate. The picture and backup folders are the same ones, so do not change the logo or the signature pictures and do not run a backup here.
- `SampleDataSeeder` refuses a database whose name does not end in `_test`, and one that already has patients.

## 4. Folder map

The rule: **code used by two or more features goes in a global folder. Code used by one feature stays in that feature's folder.** `STRUCTURE.md` has the full table.

| Folder | What is in it |
|---|---|
| `routes/web.php` | Every address, with the roles that may open it |
| `routes/console.php` | The scheduled tasks (backup, clean-up, test restore) |
| `bootstrap/app.php` | The middleware and how errors are shown |
| `config/census.php` | The project's own settings and the version number |
| `app/Http/Controllers/<Feature>/` | The controllers of one feature |
| `app/Http/Requests/<Feature>/` | The checks of each form |
| `app/Services/` | The real work: reports, months, backups, Trash, import |
| `app/Policies/` | Rules about one record, such as "only your own visit of today" |
| `app/Models/` | One class per table |
| `app/Observers/AuditObserver.php` | Writes the Audit Log when a record changes |
| `app/Console/Commands/` | The `census:` commands and `backup:run` |
| `app/Exports/` | The Excel files |
| `database/migrations/` | The tables, in the order they were made |
| `resources/js/pages/<feature>/` | One file per screen |
| `resources/js/features/<feature>/` | Parts used by that feature only |
| `resources/js/components/shared/` | Parts used by several screens |
| `resources/js/routes/`, `resources/js/actions/` | **Made by the build** (Wayfinder). Never edit, never commit. |
| `scripts/windows/` | The `.bat` files for the server |
| `scripts/perf/` | Tools to measure speed, for developers only |
| `tests/Feature/<Feature>/` | The tests |

## 5. The path of one request

What happens when someone clicks something:

1. **Route** (`routes/web.php`). It finds the controller. `auth` sends signed-out people to the login page. `role:admin` gives everyone else the 403 page.
2. **Middleware** (`bootstrap/app.php`):
   - `SecurityHeaders` adds the safety headers.
   - `HandleInertiaRequests` adds what every page gets: the user, the hospital name and the warning bars.
   - `EndSessionWhenAccessRemoved` signs out a locked, deactivated or deleted user.
   - `EndSessionAtDailyCutoff` signs everyone out after 8:00 PM.
   - `RequirePasswordChange` sends a user with a temporary password to the page to choose a new one.
3. **Form Request** (for a form). `authorize()` asks the Gate again. `rules()` checks every field.
4. **Controller**. It asks a Policy about this one record, calls a Service or a Model, and stays short.
5. **Model and observer**. Saving a record makes `AuditObserver` write the Audit Log.
6. **Answer**. `Inertia::render('encode/index', [...])` sends the data to the React page `resources/js/pages/encode/index.tsx`. After a save, the controller redirects and sends a short message.

The browser is never trusted. Every rule on the screen is checked again in steps 1, 3 and 4.

## 6. One feature from end to end: Encode

Open these files next to each other. This is the best way to learn the code.

| # | File | Look for |
|---|---|---|
| 1 | `routes/web.php` | `encode.index`, `patients.search`, `visits.store`, `visits.update` |
| 2 | `app/Http/Controllers/Encode/EncodeController.php` | What the page receives: the lists, today's entries, the visit being edited |
| 3 | `resources/js/pages/encode/index.tsx` | The page: the form and "My entries today" |
| 4 | `resources/js/features/encode/visit-form.tsx` | The form: what each field does and the keyboard shortcuts |
| 5 | `resources/js/features/encode/validate.ts` | The quick checks in the browser, only for convenience |
| 6 | `app/Http/Controllers/Encode/PatientSearchController.php` | The search while you type (at most 60 a minute) |
| 7 | `app/Http/Requests/Encode/StoreVisitRequest.php`, `app/Http/Requests/Encode/VisitRequest.php` | Who may save, and the rules |
| 8 | `app/Services/VisitFields.php` | The field rules, shared with the downtime import |
| 9 | `app/Http/Controllers/Encode/VisitController.php` | `store()`: a lock so a new patient is not saved twice, then one transaction for the patient and the visit |
| 10 | `app/Policies/VisitPolicy.php` | `update()`: encoders only their own visit of today; nobody in a closed month |
| 11 | `app/Models/Visit.php`, `app/Models/Patient.php` | The Visit No. and the Patient ID are made when a record is created |
| 12 | `app/Observers/AuditObserver.php` | The entry `visit.created` |
| 13 | `tests/Feature/Encode/EncodeVisitTest.php` | The rules above, proven |

The files of the other features are in [feature-notes.md](feature-notes.md).

## 7. How work is done here

1. One step, one branch from `main`. The decisions are in `planning/`, the rules in `CLAUDE.md`.
2. Build it with its tests. A new route needs an entry in the route matrix or the tests fail ([how-to.md](how-to.md)).
3. Run the checks: `npm run build`, `npm run types:check`, `php artisan test`.
4. **Update the documents that describe what you changed**, in the same step, with the exact words of the screen.
5. Update `planning/project-history.md`, commit, merge to `main`, push.

Ask the project owner before you add a package or collect a new piece of patient data.

## 8. Release a new version

1. Merge everything to `main`. All tests pass.
2. Change `'version'` in `config/census.php`, and the version at the top of the documents you changed. Commit.
3. If the report changed, check `ReportBuilder::VERSION` ([database-guide.md](database-guide.md), section 5).
4. Tag it, for example `git tag v1.1.0`, then `git push origin v1.1.0`.
5. Build the ready-to-install folder in a **clean copy**: [requirements.md, Part 2](../handover/requirements.md), *Build the ready-to-install folder*.
6. Try the update on the spare PC first: have the old version there, then update it to the new one.
7. Take the folder to the hospital on a USB drive and follow the update section of the [Operations guide](../custodian/operations-guide.md) (`update.bat`). It makes a backup first.
8. Open **System health** there and check that the new version number shows.

Never change code directly on the server. The next update overwrites it.

## 9. Performance

How fast the system is, what keeps it fast, and how to measure it again is in [performance.md](performance.md). In short, keep these when you change code:

- A list that can grow uses `TablePaging::paginate()`.
- No database query for each row. `tests/Feature/Performance/QueryCountTest.php` fails when that happens.
- A new kind of record that changes a warning bar uses the `ClearsAdminAlerts` trait.
- A new kind of record that changes a report uses the `BumpsReportVersion` trait.

## 10. Where to read more

| Question | Document |
|---|---|
| What does each feature do, and where is it? | [feature-notes.md](feature-notes.md) |
| What is in the database, and how are patients counted? | [database-guide.md](database-guide.md) |
| What must stay safe? | [security-notes.md](security-notes.md) |
| How do I add something? | [how-to.md](how-to.md) |
| Why was it built this way? | `planning/project-history.md`, section 4 |
