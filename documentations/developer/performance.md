# Performance

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | A developer who changes the code, or who must measure speed again |

This document holds the numbers from Step 7g (system-wide speed), what keeps the system fast, why a developer PC feels slower than the server, and the exact commands to measure again. Read *What keeps it fast* before you change a list, a report or a page that every user opens.

The developer guide ([developer-guide.md](developer-guide.md)) says how to set up the project. The server settings that matter for speed (OPcache, caches, power plan) are for the custodian in *Speed settings* of the Operations guide ([../custodian/operations-guide.md](../custodian/operations-guide.md)).

---

## 1. How it was measured

All numbers below were measured on **2026-10-26** on the developer's laptop: Intel Core 7 150U (2 fast cores and 8 power-saving cores), MySQL 8.0.45, PHP 8.5.

The data was a busy year in `patient_census_test`, made by `PerformanceSeeder`:

| What | Amount |
|---|---|
| Patients | 15,000 |
| Visits | 22,191 (about 60 ER visits a day for a year) |
| Audit entries | 100,000, all within the last year |
| Backup runs | 300 |

How a number was taken:

- **Server time** is from the first line of PHP to the end of the response.
- Each value is the **median of 5 requests**. For Excel and PDF it is the better of 2 (the phase table: the median of 3).
- Every run reloads the same database dump, so "before" and "after" see the same data.
- **Production mode** was measured in a copy of `system/` with its own `.env` (`APP_ENV=production`, `APP_DEBUG=false`, caches built, no Vite server). The real `.env` was never changed.
- The developer's own database (`patient_census`) was only **read**. The Excel and PDF phase table used a read-only MySQL session on it.

The measuring tools are in `system/scripts/perf/` (see section 7). The seeded database is not in the repository: you make it again with the tools.

---

## 2. Targets and results (production mode)

| What | Target | Before 7g | After 7g |
|---|---|---|---|
| Every ordinary screen (server time) | under 300 ms | up to 1,507 ms (Audit log, Record filter) | 31–127 ms |
| Patient search (as you type) | under 150 ms | 35–58 ms | 33–71 ms |
| Reports > Generate, monthly, counted | under 1 s | 221 ms | 199 ms (55 ms when remembered) |
| Excel, monthly / annual | under 2 s / 4 s | 0.27 / 0.35 s | 0.31 / 0.34 s |
| PDF, every tab (23–27 pages) | none set | 1.2–1.6 s | 1.4–1.5 s |

Every target was met. The Excel and PDF files were already fast in production mode: the "file is ready" background download that was considered was **not needed and not built**.

Earlier targets from Step 7d-3 (decided with the charts): a monthly export under 3 s and an annual one under 8 s. Both are met by a wide margin.

### Screens that changed most (production mode, milliseconds)

| Screen | Before | After |
|---|---|---|
| Audit log, Record filter | 1,507 | 41 |
| Audit log, last page | 595 | 125 |
| Records > Patients, last page | 372 | 44 |
| Records > Visits, name search | 306 | 57 |
| Records > Visits, page 1 | 126 | 33 |
| Trash | 210 | 38 |
| System health | 277 | 70 |
| Encode after Save & New | 30 queries | 12 queries |

The full table of every screen in dev mode, production mode and throttled mode was written in the Step 7g summary. It is not stored in this repository. To get it, measure again (section 7).

### The big finding

On the developer's laptop, **Windows power throttling** made PHP 3–4 times slower for the background `php artisan serve` that `composer dev` starts. That, not the code, was why "Excel feels slow" on the developer PC: 1.1–1.3 s per Excel in dev mode before 7g, while the file itself takes 0.14–0.20 s on the real dev data. See section 5.

---

## 3. What keeps it fast (keep these when you change code)

| Rule | Where it lives | If you break it |
|---|---|---|
| **The props every page gets are remembered for 60 seconds.** `AdminAlerts` keeps the Admin warning bars (backups, test restore, USB copy, audit clean-up, scheduler) in one cache entry (`AdminAlerts::SECONDS`). `HospitalSettings::shared()` keeps the hospital name, subtitle and logo version for 60 seconds. | `app/Services/AdminAlerts.php`, `app/Services/HospitalSettings.php`, `app/Http/Middleware/HandleInertiaRequests.php` | Seven queries run on every click of an Admin. |
| **Any change that can turn a bar on or off forgets the entry at once.** Models with the trait `ClearsAdminAlerts` (backup runs, backup marks, test restores, audit clean-up runs), `SchedulerHeartbeat::beat()` when the scheduler comes back, and every `Setting` save. A problem that comes only with time (no backup for 26 hours, scheduler silent for 5 minutes) shows within 60 seconds. | `app/Models/Concerns/ClearsAdminAlerts.php` | A bar stays on after the problem is fixed. **A new record type that changes a bar must use `ClearsAdminAlerts`.** |
| **Long lists page ids first.** `TablePaging::paginate($query, $request)` reads only the ids of the page from an index, then the 10–50 rows with their relations. Same rows and page numbers as Laravel's `paginate()`, but page 2,000 does not read 20,000 rows first. | `app/Services/TablePaging.php` | A late page of a list that grows past a few thousand rows gets slow. Use it for any such list. |
| **No query per row.** Load what a row needs for the whole page (`with`, `withExists`). Trash loads "still used?" with `withExists` (`TrashPolicy::HAS_VISITS`). A policy that asks "is this month closed?" for every row runs inside `MonthClosure::remembering(...)`, which reads the closed months once. Use `remembering` for building a page only, never around a close or reopen. | `app/Models/MonthClosure.php`, `app/Policies/TrashPolicy.php`, test `tests/Feature/Performance/QueryCountTest.php` | The query-count test fails when a list starts running a query per row. |
| **Indexes for the lists** (migration `2026_10_26_000002_add_performance_indexes`): `visits (deleted_at, visited_at)`, `patients (deleted_at, last_name, first_name)`, `audit_logs (action, created_at)`. Every list either hides Trash or shows only Trash, so each index starts with `deleted_at` and then the sort column. The report queries keep `visits (category, visited_at, deleted_at)`. | `database/migrations/` | Records, Trash and the Audit log filter slow down on a year of data. |
| **Search.** The patient search adds "last name starts with the typed text up to the first space or comma", which every match fulfils, so the name index is used. The browser waits 250 ms after the last key and cancels the previous request (`DEBOUNCE_MS`). Records > Visits finds the matching patients first and then their visits. The Audit log Record filter looks up the record's id first and lists the "deleted permanently" actions (`AuditRows::purgedActions`). | `app/Http/Controllers/Encode/PatientSearchController.php`, `resources/js/features/encode/patient-search.tsx`, `app/Http/Controllers/Audit/AuditRows.php` | `tests/Feature/Performance/SameResultsTest.php` keeps the old queries and checks the new ones give the same rows. `tests/Feature/Performance/PurgedActionsTest.php` fails if a new `.purged` action is missing from the Audit filter's list. |
| **Reports are remembered for one hour** per period, `ReportBuilder::VERSION` and the "report data version" (`ReportCache`, `ReportDataVersion`). Export right after Generate does not count again. The PDF's small logo is made once per logo file (cache key starts `picture-small:`, with the file's time and size). | `app/Services/ReportCache.php`, `app/Services/ReportDataVersion.php`, `app/Services/HospitalSettings.php` | Every Print, PDF and Excel counts the whole period again. A model that feeds a report must use `BumpsReportVersion`, or a remembered report is shown after a change. |
| **Excel.** Fixed column widths, styles applied per look over whole ranges, no formulas, no pre-calculation. Merged title cells use "hide" mode (`MERGE_CELL_CONTENT_HIDE`): the other cells are always empty, so nothing needs blanking. | `app/Exports/Reports/` | Styling cell by cell cost about 7 s on a year before 7d-3. |
| **System health.** Starting `mysql --version` costs about 0.2 s, so the page remembers that one answer for 10 minutes per program path. `census:health` always runs it. | `app/Services/HealthChecker.php` | The System health page gets 0.2 s slower. |
| **Static files.** `public/.htaccess` lets browsers keep `public/build/assets` for a year (the names change with every build) and compresses scripts, styles and SVG. Pages and JSON are **not** compressed: they carry the sign-in token, and compressing them is unsafe over HTTPS. The logo route sends `private, max-age=86400` with a `?v=` that changes with every new logo. | `public/.htaccess`, `app/Http/Controllers/Settings/HospitalController.php` | Every page load downloads the scripts again. |

**HTTPS (Step 7h)** changes none of these rules. Pages and JSON stay uncompressed: compressing a page that carries the sign-in token is exactly the risk over HTTPS (an attacker who can add text to a request and watch the size of the answer could guess the token). The built files keep their one-year cache. The certificate handshake happens once per connection; browsers keep the connection open for the next clicks, and Apache's `SSLSessionCache` lets a returning browser skip the full handshake. **Not measured yet:** on the spare PC, open the browser's developer tools (F12), Network, click the first page request, **Timing**: the "SSL" part is the handshake. It should be a few milliseconds on the hospital network.

---

## 4. Excel and PDF, phase by phase

Production mode, busy year, a 600 × 600 logo. Median of 3 runs, in milliseconds. Made with `scripts/perf/export-breakdown.php` (section 7).

| Phase | Monthly | Quarterly | Annual |
|---|---|---|---|
| Report counted (cache empty) / remembered | 96 / 8 | 548 / 9 | 1,004 / 8 |
| Excel: rows of the sheets | 1 | 2 | 1 |
| Excel: cells | 12 | 12 | 13 |
| Excel: styling | 201 | 219 | 224 |
| Excel: native charts (12) | 0.5 | 0.5 | 0.5 |
| Excel: hidden "Chart data" sheet | 2 | 2 | 2 |
| Excel: logo | 2 | 2 | 2 |
| Excel: writing the file (charts add about 4 ms) | 30 | 27 | 32 |
| Excel: reading the file back for the download | 34 | 33 | 25 |
| **Excel total (after the report)** | **287** | **323** | **308** |
| PDF: logo (remembered small copy) | 0.5 | 0.5 | 0.5 |
| PDF: HTML | 8 | 7 | 7 |
| PDF: load | 42 | 91 | 56 |
| PDF: layout (dompdf) | 1,041 | 1,291 | 1,358 |
| PDF: writing (fonts embedded whole, 1.3 MB) | 284 | 305 | 312 |

Reading the table:

- Styling is the biggest part of Excel. The PDF time is dompdf laying out 23–27 pages.
- On the developer's own dev database (15 visits), the Excel file takes 0.14–0.20 s and the PDF 0.5–0.7 s in either mode.
- **Font subsetting stays off** (decided in 7d-3, confirmed in 7g). With it the PDF is 76 KB instead of 1.3 MB, but writing it is about 90 ms slower.

### Report speed, Step 7d-3 (before the charts were tuned)

Dev PC, 28,470 visits in 2026, each request in a fresh PHP process, seconds. "After" is the first request, then the same period again from the cache in brackets.

| Open period | Screen | Print | PDF | Excel |
|---|---|---|---|---|
| Monthly | 1.5 → 0.33 (0.22) | 1.4 → 0.30 (0.11) | 2.3 → 1.8 (1.7) | 5.0 → 0.76 (0.62) |
| Quarterly | 4.1 → 1.0 (0.10) | 4.2 → 1.0 (0.21) | 5.1 → 2.3 (1.3) | 6.9 → 1.2 (0.52) |
| Annual | 13.1 → 2.0 (0.11) | 12.2 → 1.7 (0.11) | 11.1 → 3.6 (1.4) | 16.2 → 2.0 (0.64) |

A closed period (a saved copy) was under 0.2 s for screen and Print before and after. What made the difference then: 11 slow "latest visit" queries (about 0.9 s each on a year) became two window-function queries (`ROW_NUMBER()`, MySQL 8 required), Excel styling went from cell by cell to ranges, and a built report is remembered. The charts cost about 3 ms to build.

### Step 7d-4: the report cache stamp

The report cache used to run `CHECKSUM TABLE` on 8 tables for every report request, which read every row and locked the tables for a moment. A single number, the "report data version" (one row in the `settings` table), replaced it. Reading it is one small query. No timing table was kept for this step.

**Trade-off:** a change made by hand in MySQL is not noticed until the one-hour cache expires.

---

## 5. What is slow only on a developer PC

| Cause | Effect |
|---|---|
| **Windows power throttling.** On the Balanced power plan, Windows moves background processes without a window, such as `php artisan serve` from `composer dev`, to the power-saving cores after about a minute. | 3–4 times slower PHP. The empty `/up` route takes 13 ms fresh and 45–90 ms throttled. |
| No config, route, view and event caches, and `APP_DEBUG=true`. | About 100–150 ms more per request (the framework reads every config file and route each time). |
| The Vite dev server. | The first full page load fetches hundreds of small modules instead of a few built files. |
| `php artisan serve` handles one request at a time. | A slow request (a PDF) makes the next click wait. |
| Xdebug. | Not installed on the developer PC. If you install it, expect everything 2–3 times slower while it is on. |

How to live with it:

- To see real speed, measure in production mode with the tools below. They opt only their own process out of throttling.
- On the **server**, set the Windows power plan to **High performance**. The server runs Apache as a service with caches built, debug off and OPcache on, so none of the causes above apply. See *Speed settings* in the Operations guide.
- Do not judge speed from `composer dev` alone.

---

## 6. Bundle sizes

Built with `npm run build`, before and after 7g (no change: every page was already its own chunk, loaded on demand).

| File | Size | Gzipped |
|---|---|---|
| `app` (loaded by every page) | 118 KB | 34 KB |
| `utils` (React, React DOM, Inertia and helpers, loaded by every page) | 373 KB | 116 KB |
| One page chunk (Users is the largest) | 1–57 KB | – |
| CSS | 90 KB | 16 KB |

---

## 7. How to measure again

### The rules first

- Seeding and measuring run **only on `patient_census_test`**. Never on `patient_census`.
- The one exception is `export-breakdown.php --readonly`, which opens a **read-only** MySQL session, so it cannot write anything. Use it on `patient_census` if you want real data.
- Running `php artisan test` afterwards empties `patient_census_test` again (RefreshDatabase). The measuring tool seeds it again from its dump.
- Do not run two things on `patient_census_test` at the same time (two test runs, or a test run and a measurement). They deadlock and drop tables under each other.
- The tools are for developers only. Nothing on the server uses them.

### What each file does

| File | What it does |
|---|---|
| `PerformanceSeeder` (`system/database/seeders/PerformanceSeeder.php`) | Fills an empty database with the busy year above. It **refuses** any database whose name does not end in `_test`, and any database that already has patients or visits. It needs `PERF_PASSWORD` (8 or more characters). Accounts it makes: `perf.admin`, `perf.encoder1` to `perf.encoder4`, `perf.viewer`, `perf.sysadmin`, all with that password. The same random seed (`20261026`) gives the same data every time. |
| `scripts/perf/run-measure.sh` | The one command for a full run. First run: checks (with `tinker`) that the database is `patient_census_test`, runs `migrate:fresh`, seeds with `PerformanceSeeder`, and saves a dump `perf-seed.sql` in `PERF_OUT`. Every run: reloads that dump, runs `php artisan migrate` on it, runs `ANALYZE TABLE`, starts `php -S` with `perf-router.php`, switches off throttling for that server, runs `perf-drive.php`, then stops the server. Arguments: `<system dir> <port> <label> [reps] [throttled]`. |
| `scripts/perf/perf-router.php` | The router for `php -S`. Serves the app like `php artisan serve` and writes one JSON line per request to the file in `PERF_LOG`: server time, number of queries, query time, every query slower than 50 ms, response bytes and peak memory. |
| `scripts/perf/perf-drive.php` | Signs in as the `perf.*` accounts and opens every screen (login, Encode, patient search, Records, Lists, Trash, Audit log, Backups, System health, Users, Hospital settings, Reports counted and remembered, Excel, PDF, Import upload and preview). Prints one line per screen (first, median and best server time, queries, size) and writes `<label>.json`. It reads and writes only `patient_census_test`. It takes the database login from `system/.env`. |
| `scripts/perf/export-breakdown.php` | Times every phase of the report Excel and PDF exports with the real classes (table in section 4). Prints JSON. |
| `scripts/perf/unthrottle.ps1` | Opts **one** process (by `-Port` or `-ProcessId`) out of Windows power throttling (EcoQoS). Changes no Windows setting. |
| `scripts/perf/run-unthrottled.ps1` | Starts `php` with your arguments, opts that process out of throttling at once with `unthrottle.ps1`, waits and prints its output. |

### A. All screens, dev mode and production mode

Run from the `system` folder in **Git Bash** (the scripts use `curl`, `nohup` and `cygpath`). `.env` needs a working `DB_*` login and `MYSQLDUMP_PATH` (the script finds `mysql.exe` next to `mysqldump`).

1. **Dev mode (your own folder).** Make sure `public/hot` is not there if you want built files, or leave the Vite server off. Then run:

   ```
   PERF_OUT=/c/temp/perf PERF_PASSWORD=<8+ characters> \
     sh scripts/perf/run-measure.sh "$(pwd)" 8123 dev-run 5
   ```

2. **Production mode (a copy).** Build the screens first with `npm run build` in your folder, so `public/build` exists. Then copy `system` to a scratch folder **without `node_modules` and `tests`**, for example `C:\temp\prodcopy`. In the copy:
   - Put in a `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` and `DB_DATABASE=patient_census_test` (plus the usual `APP_KEY` and `DB_*` login).
   - Run `composer install --no-dev --optimize-autoloader`.
   - Run `php artisan optimize`.
   - Make sure `public/hot` is **not** there.

   Your own `.env` stays as it is. Then, from your own `system` folder:

   ```
   PERF_OUT=/c/temp/perf PERF_PASSWORD=<same> \
     sh scripts/perf/run-measure.sh /c/temp/prodcopy 8124 prod-run 5
   ```

3. Add `throttled` as the last argument to measure the way `composer dev` really runs:

   ```
   PERF_OUT=/c/temp/perf PERF_PASSWORD=<same> \
     sh scripts/perf/run-measure.sh "$(pwd)" 8125 dev-throttled 5 throttled
   ```

4. Read the results in `PERF_OUT`: `<label>.txt` (the printed table), `<label>.json` (all values), `<label>.log` (one line per request, with every query slower than 50 ms) and `<label>.server.out`.
5. Compare before and after a change with the **same label scheme** and the same dump.

The Print, PDF and Excel buttons share one rate limit (20 a minute per user, `report-files`). A script that exports more than that gets "429 Too many requests".

### B. Excel and PDF phases

Run from the `system` folder in PowerShell. The first argument after the script is the `system` folder to measure, then the period type, then the period.

Safe way 1, on your real data (nothing can be written):

```
powershell -NoProfile -File scripts\perf\run-unthrottled.ps1 `
  scripts/perf/export-breakdown.php C:\path\to\system monthly 2026-09 `
  --readonly --logo=C:\temp\logo.png
```

Safe way 2, on the test database with the real (database) cache:

```
$env:DB_DATABASE = 'patient_census_test'
powershell -NoProfile -File scripts\perf\run-unthrottled.ps1 `
  scripts/perf/export-breakdown.php C:\path\to\system monthly 2026-09 `
  --dbcache --logo=C:\temp\logo.png
Remove-Item Env:DB_DATABASE
```

| Argument | Meaning |
|---|---|
| `monthly 2026-09`, `quarterly 2026-Q3`, `annual 2026` | The period. Use a period that has data. |
| `--readonly` | The MySQL session is `READ ONLY`, so nothing can be written. |
| `--dbcache` | Use the configured database cache instead of an in-memory one. The script calls `Cache::flush()`, so **never use it without setting `DB_DATABASE` to the test database** (or on a read-only session). |
| `--logo=<a png>` | Use this picture as the logo (a 600 × 600 picture was used for the table). |
| `--runs=N` | Number of runs (default 3). |

The output is JSON: `report_counted_ms`, `report_remembered_ms`, one block per run for `excel` and `pdf`, `boot_ms` and `peak_mb`.

### C. One quick number

For a single screen, run `perf-drive.php` with a prefix of the screen name as the last argument (after starting a server with `perf-router.php`, as `run-measure.sh` does):

```
PERF_LOG=<file> PERF_PASSWORD=<password> php scripts/perf/perf-drive.php \
  http://127.0.0.1:8123 out.json 5 "audit"
```

---

## 8. Speed settings of the server

These are set by `install.bat` and `update.bat`. System health shows them as **Speed settings**. The custodian's version is in the Operations guide.

| Setting | Value on the server | Why |
|---|---|---|
| OPcache | On, with the `php.ini` lines in *Speed settings* of the Operations guide | Without it PHP reads and compiles about 1,500 files on every click. |
| Laravel caches | `php artisan optimize` (config, routes, views, events) | `census:update` and `census:install` build them (`AppMaintenance::rebuildCaches`: `config:cache`, `route:cache`, `view:cache`, `event:cache`). Run it again after any change to `.env`. |
| `APP_DEBUG` | `false` | Safety and speed. |
| `LOG_LEVEL` | `warning`, never `debug` | `debug` writes many lines on every click. |
| `public/hot` | Must not exist | It is a developer file. System health shows a Problem when it is there. |
| Windows power plan | High performance | See section 5. |
| Sessions and cache | Stay in the database | A nightly task at 01:30 deletes expired cache rows (`CacheCleaner::purgeExpired`). Expired sessions are removed by Laravel itself (about 1 click in 50). |
| Report cache | One hour per period, version and data version | `ReportCache` |
| Admin bars and hospital props | 60 seconds | `AdminAlerts`, `HospitalSettings::shared()` |
| Built files in the browser | One year (`public/.htaccess`) | The names change with every build. |

---

## 9. Checklist when you change something

1. A new list that can grow: use `TablePaging::paginate`, add an index that starts with `deleted_at` and then the sort column, and add the list to `tests/Feature/Paging/PagingEverywhereTest.php`.
2. A new row action on a list: load what it needs for the whole page. Do not ask the database per row. Add a bound to `tests/Feature/Performance/QueryCountTest.php`.
3. A new model a report is counted from: add the trait `BumpsReportVersion`.
4. A new record that changes a warning bar: add the trait `ClearsAdminAlerts`.
5. A new search: check with `EXPLAIN` that it uses an index, and add a "same results" test like `tests/Feature/Performance/SameResultsTest.php`.
6. Measure before and after with section 7, on the same data, and write the numbers in your step summary.
