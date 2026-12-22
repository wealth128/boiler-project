# Database guide

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-10-26 |
| **For** | A developer who needs to understand the tables, how report numbers are made, what a backup holds and how deleting works |

The database is MySQL 8 (it is required: the report counting uses window functions), database name `patient_census`, character set `utf8mb4`, collation `utf8mb4_unicode_ci`. With that collation MySQL ignores upper and lower case and accents when it compares text, so "Peña" and "pena" are the same name. The tests use a separate database, `patient_census_test`, and only that one.

This guide was written from the migrations in `database/migrations/` and the models in `app/Models/`. Where the older plan `planning/database-schema.md` is different, this guide follows the code. For what each feature does, see `feature-notes.md`. For the rules that protect the data, see `security-notes.md`.

## Contents

1. Table list (index)
2. How the tables relate (diagram)
3. The tables in plain words
4. How report counts are made
5. Saved copies for months, quarters and years
6. The report data version and the report cache
7. Soft delete and permanent delete
8. What a backup contains, and restore
9. Migrations in order

<!-- pagebreak -->

## 1. Table list (index)

| Table | Model | What it holds | Soft delete |
|---|---|---|---|
| `users` | `User` | Accounts and roles | Yes |
| `patients` | `Patient` | One row per person | Yes |
| `visits` | `Visit` | One row per visit; what reports count | Yes |
| `branches` | `Branch` | Army, Navy, Air Force, Marines, Others | No (switched on or off) |
| `ranks` | `Rank` | Ranks of each branch, and the "Others" types | Yes |
| `diagnoses` | `Diagnosis` | The diagnosis list | Yes |
| `age_brackets` | `AgeBracket` | Age ranges for reports | Yes |
| `month_closures` | `MonthClosure` | Which months are closed | No |
| `month_deletions` | `MonthDeletion` | One row per "Delete month report" | No (the row is removed when restored or deleted permanently) |
| `report_snapshots` | `ReportSnapshot` | Saved copy of a closed month, quarter or year | No |
| `import_batches` | `ImportBatch` | One row per downtime import | No |
| `audit_logs` | `AuditLog` | Who did what, when | No (see *Audit retention* below) |
| `audit_prune_runs` | `AuditPruneRun` | Result of each audit clean-up run | No |
| `backup_runs` | `BackupRun` | Result of each backup | No |
| `backup_marks` | `BackupMark` | "USB copy" and "Test restore" marks | No |
| `test_restore_runs` | `TestRestoreRun` | Result of each test restore | No |
| `settings` | `Setting` | Hospital texts, picture names, the report data version | No |
| `sessions` | none | Logins (database session driver) | No |
| `cache`, `cache_locks` | none | Remembered reports, locks, the scheduler heartbeat (database cache store) | No |
| `jobs`, `job_batches`, `failed_jobs` | none | Laravel's queue tables. They exist but nothing uses them: no job is ever dispatched | No |
| `migrations` | none | Which migrations have run | No |

Only visits, patients, users, diagnoses, ranks and age brackets use the trait `app/Models/Concerns/MovesToTrash.php` (`SoftDeletes` plus `deleted_by` and `delete_reason`).

Model names used in `audit_logs.subject_type` are short names set by `Relation::enforceMorphMap()` in `AppServiceProvider::configureDefaults()`: `users`, `patients`, `visits`, `branches`, `ranks`, `diagnoses`, `age_brackets`, `month_closures`, `month_deletions`, `import_batches`, `report_snapshots`, `backup_runs`, `backup_marks`, `audit_prune_runs`, `test_restore_runs`, `settings`. A model that is not in this map cannot be saved in the audit log.

## 2. How the tables relate (diagram)

```mermaid
erDiagram
    users ||--o{ visits : "encoded_by"
    users ||--o{ audit_logs : "user_id"
    patients ||--o{ visits : "patient_id"
    branches ||--o{ ranks : "branch_id"
    branches ||--o{ visits : "branch_id"
    ranks ||--o{ visits : "rank_id"
    diagnoses ||--o{ visits : "diagnosis_id"
    import_batches ||--o{ visits : "import_batch_id"
    import_batches ||--o{ patients : "import_batch_id"
    month_deletions ||--o{ visits : "month_deletion_id"
    users ||--o{ month_closures : "closed_by"
    users ||--o{ report_snapshots : "created_by"
    users ||--o{ import_batches : "imported_by"
    users ||--o{ backup_marks : "marked_by"
    backup_runs ||--o{ test_restore_runs : "backup_run_id"
```

In words: a patient has many visits. A visit points to one patient, one branch, one rank, one diagnosis and the user who encoded it. A rank belongs to one branch. Age ranges (`age_brackets`) are not linked by a key: a report puts each visit's `age` into a range when the report runs. Every table that records "who" points to `users`; this is why a user who has visits or audit entries can never be deleted permanently.

## 3. The tables in plain words

Columns that every table has by Laravel's default (`id`, and `created_at` / `updated_at` where the model uses timestamps) are not repeated. "FK" means a foreign key to another table. Unless a rule says otherwise, a foreign key refuses to delete the row it points to.

### users
The accounts. Roles are `encoder`, `admin`, `system_admin`, `viewer`.

| Column | Meaning |
|---|---|
| `name` (100), `username` (50, unique) | The person and the login name (lowercase) |
| `password` | Hashed. Never shown, never logged |
| `role`, `office` | Enums. Office is `ER`, `OPD`, `Admission`, `Admin`, `IT` or `Command` |
| `is_active` | Switched off = cannot log in (separate from Trash) |
| `failed_attempts`, `locked_at` | Wrong-password counter; set at 5 and cleared by an unlock |
| `must_change_password` | True after Admin, System Admin or IT sets the password |
| `remember_token` | Changed with every new password |
| `deleted_at`, `deleted_by` (FK users), `delete_reason` | Soft delete |

Index: (`role`, `is_active`) for the "only one active Admin" check. There is no `email` column (removed on 2026-10-09).

### patients
One row per person. Name, sex and birthdate live here, so a correction fixes all of that person's visits.

| Column | Meaning |
|---|---|
| `patient_no` (12, unique, nullable) | `P-000012`, built from `id` right after the insert, so it is briefly empty inside the saving transaction |
| `last_name`, `first_name` (60), `middle_initial` (2, nullable) | Name; M.I. is saved in capitals without periods |
| `sex` | `Male` or `Female` |
| `birthdate` | Date |
| `serial_no` (20, nullable) | AFP serial number, personnel and retirees only, in capitals. Empty for everyone else and while it is not known. Not unique in the database (a patient in Trash keeps theirs); Encode and the import refuse a number that is on file for someone else, and so does Restore from Trash |
| `import_batch_id` (FK, nullable) | Set only for a patient first created by a downtime import (used by Undo import) |
| `deleted_at`, `deleted_by`, `delete_reason` | Soft delete |

Indexes: (`serial_no`), (`last_name`, `first_name`) and (`deleted_at`, `last_name`, `first_name`) for the name search and the sorted lists.

### visits
One row per visit. This is what reports count.

| Column | Meaning |
|---|---|
| `visit_no` (12, unique, nullable) | `V-000045`, built from `id` after the insert |
| `patient_id` (FK) | The patient |
| `visited_at` | Date and time the visit was encoded (server clock, Asia/Manila); a visit counts in the month of this value |
| `age` (tinyint) | Auto from birthdate, editable. Reports use this value, not the birthdate |
| `branch_id`, `rank_id` (FK) | Kept per visit because a rank changes over time |
| `rank_other` (60), `diagnosis_other` (120) | The typed text, used only when "Other (specify)" is chosen |
| `diagnosis_id` (FK) | The diagnosis |
| `category` | `OPD`, `ER` or `Admission` |
| `remarks` | Text |
| `written_by` (60) | Who wrote the row in the downtime sheet. Set only by an import |
| `import_batch_id` (FK, nullable) | Set only on imported visits |
| `encoded_by` (FK users), `updated_by` (FK users, nullable) | Who saved it and who edited it last |
| `deleted_at`, `deleted_by`, `delete_reason` | Soft delete |
| `month_deletion_id` (FK, null on delete) | Set when the visit went to Trash through "Delete month report" |

Indexes: (`category`, `visited_at`, `deleted_at`) for reports; (`patient_id`, `visited_at`) for repeat checks; (`encoded_by`, `visited_at`) for "My entries today"; (`import_batch_id`); (`deleted_at`, `visited_at`) for the Records and Trash lists (added 2026-10-26).

### branches
Army, Navy, Air Force, Marines, Retired Army, Retired Navy, Retired Air Force, Retired Marines, Retired (service not known) and Others. `name` (30, unique), `is_afp` (false only for Others, which is shown as "Type" instead of "Rank"; true means AFP personnel in the reports and a serial number in Encode), `sort_order`, `is_active`. No soft delete and no screen to edit them.

### ranks
`branch_id` (FK), `name` (60), `is_other` (the fixed "Other (specify)" entry), `sort_order` (seniority order inside the branch; set with Move up and Move down), soft delete columns. Unique (`branch_id`, `name`): the database blocks an exact repeat even for a rank in Trash; the app also blocks repeats that differ only in letter case. The "Others" branch holds the types Dependent, Civilian Employee, Civilian and Other (specify). Each "Retired ..." branch has its own copy of its service's ranks: a rank added to Army later is not added to Retired Army. Plain "Retired" has one rank, also "Retired", because a visit always needs a rank.

### diagnoses
`name` (120, unique), `is_other`, `sort_order` (not used: diagnoses are listed alphabetically with "Other (specify)" last), soft delete columns.

### age_brackets
`min_age`, `max_age` (empty = "and above", shown as "60 & above"), `sort_order` (not used: ranges are listed by `min_age`), soft delete columns. The app keeps active ranges from overlapping. They are never linked to visits, so they can always be deleted permanently. The first install seeds 0–17, 18–25, 26–35, 36–45, 46–59 and 60 & above (`AgeBracketSeeder`).

### month_closures
One row per month that was ever closed. `period` (`YYYY-MM`, unique), `is_closed`, `closed_by`, `closed_at`, `reopened_by`, `reopened_at`. A reopened month keeps its row with `is_closed` false.

### month_deletions
One row per "Delete month report": `period` (indexed), `visit_count`, `deleted_by`, `delete_reason`, `deleted_at`. The visits of that month point back to it (`visits.month_deletion_id`). The row is removed when the month report is restored or deleted permanently.

### report_snapshots
The saved copy of a closed period (see section 5). `period` (char 7, unique): `2026-09`, `2026-Q3` or `2026`. `data` (JSON): the whole report. `signature_block` (JSON, nullable): names, titles and the file names of the frozen signature pictures. `created_by`, `created_at` (no `updated_at`).

### import_batches
One row per downtime import: `file_name`, `original_rows`, `imported_count`, `skipped_count`, `imported_by`, `created_at` (indexed), `undone_at`, `undone_by`. The uploaded file itself is not stored here.

### audit_logs
`user_id` (nullable: the scheduler and the IT commands have no user), `action` (40, such as `visit.created`), `subject_type` and `subject_id`, `changes` (JSON: old and new values, or other detail), `ip_address` (nullable), `created_at` (no `updated_at`). The model refuses `update()` and `delete()`; only `AuditPruner` removes rows, with the query builder. Indexes: (`subject_type`, `subject_id`), `created_at`, (`user_id`, `created_at`), (`action`, `created_at`).

### audit_prune_runs
One row per run of the audit clean-up: `started_at`, `finished_at`, `status` (`success` or `failed`), `rows_count`, `archive_name`, `message`. Read by System health and the red Admin bar. Index (`started_at`, `id`).

### backup_runs
One row per backup: `started_at`, `finished_at`, `status`, `file_name`, `size_bytes` (the dump), `zip_name`, `zip_size_bytes` (the picture zip), the four count pairs `patients_count` / `patients_count_max`, `visits_count` / `visits_count_max`, `users_count` / `users_count_max`, `closed_months_count` / `closed_months_count_max`, and `message` (an error, cleaned of secrets). Index `started_at`.

### backup_marks
`type` (`usb_copy` or `test_restore`), `marked_by` (FK users, restrict on delete), `marked_at`. Index (`type`, `marked_at`). Overdue after 8 days (USB copy) or 35 days (test restore); never marked counts as overdue. A reminder only.

### test_restore_runs
One row per test restore: `trigger` (`automatic` or `manual`), `status`, `backup_run_id` (FK, null on delete), `started_by` (FK users, nullable, restrict on delete), `started_at`, `finished_at`, `message`. Only the latest result is shown.

### settings
A key-value table. `key` (50, primary key) and `value` (text).

| Key | Meaning |
|---|---|
| `hospital_name`, `hospital_subtitle` | Name for the top bar, login page and reports; the subtitle is set by the seeder and has no form field |
| `report_office`, `prepared_by`, `prepared_by_title`, `noted_by`, `noted_by_title` | Report header and signatures; empty means the default (`HospitalSettings::DEFAULTS`) |
| `logo_path`, `prepared_by_signature`, `noted_by_signature` | The name of a picture file on the private disk, or empty |
| `report_data_version` | The counter in section 6. Created by the first change |

Defaults are seeded by `SettingSeeder`; existing values are never overwritten.

### sessions, cache, cache_locks
Laravel's own. `sessions` holds logins (`SESSION_DRIVER=database`). `cache` holds remembered reports, `AdminAlerts`, `HospitalSettings::shared()` and the scheduler heartbeat (`CACHE_STORE=database`). `cache_locks` holds the locks `backup-run`, `month-close:YYYY`, `new-patient:<hash>` and `import-confirm:<token>`. A backup keeps the structure of these three tables but not their rows.

<!-- pagebreak -->

## 4. How report counts are made

All counting is in `app/Services/ReportBuilder.php`. It uses grouped queries with bound values only; no text typed by anyone goes into the SQL. `ReportSections` turns the result into tables, and every format (screen, Print, PDF, Excel) draws those tables. Nothing else counts.

**The period.** `build()` takes a start moment and an end moment: from the first moment of the period up to, not including, the first moment after it, in Asia/Manila. A month is `build('2026-09')`. A visit belongs to the period that contains `visited_at`.

**Which visits are counted.** `visitsInPeriod()` starts from `Visit::query()->toBase()`, so visits in Trash (`deleted_at` set) are left out everywhere.

**Each patient once per category per period (the latest visit).** For each patient and category, the visit with the latest `visited_at` (ties: the highest `id`) is the one that counts. It is found with a window function, in two queries for the whole report:

```
ROW_NUMBER() OVER (PARTITION BY patient_id, category
                   ORDER BY visited_at DESC, id DESC)   -- one row per patient per category
ROW_NUMBER() OVER (PARTITION BY patient_id
                   ORDER BY visited_at DESC, id DESC)   -- one row per patient, for the Summary
```

The rows with number 1 are joined to `patients`, `branches` and `ranks` and counted in PHP. The patient's **sex** comes from `patients.sex`. The **age range**, **branch** and **rank** come from that latest visit (the visit's `age`, `branch_id`, `rank_id`). A test (`WindowCountEquivalenceTest`) compares this with the older slower method on every month, quarter and year of a seeded year; they match.

**Totals.** "Patients" in a category is the number of those rows. "Visits" is `COUNT(*)` of every visit in the category and period. The grand total is `COUNT(DISTINCT patient_id)` and `COUNT(*)` over the chosen categories.

**The Summary** counts each patient once across all categories, using their latest visit in any category (same rule as the grand total). So the Summary total can be lower than the three categories added together; the page says so.

**Diagnosis per visit.** The diagnosis tables count every visit, not the latest one, so the lines add up to "Visits". A visit with "Other (specify)" is counted under its typed text, cleaned of extra spaces and compared ignoring case. If the typed text matches a listed diagnosis (including one in Trash), it counts under that listed name; if nothing was typed the line is "Other (unspecified)". A listed diagnosis ignores typed text. Lines are sorted by count (highest first), then by name. On the Summary only the top 20 show (`ReportBuilder::TOP_DIAGNOSES`), with no "Others" line.

**Ranks.** Typed "Other" ranks are merged the same way, but only into a listed rank of the same branch.

**Age ranges.** Each visit's `age` goes into the active range that contains it. A line "No bracket" appears only if an age fits no range. Each category also has the ranges split by sex (`age_sex`).

**New or returning.** Of the patients counted, a patient is *returning* if they have an earlier visit (not in Trash) before the start of the period; otherwise *new*. On a category page the earlier visit must be in that category; on the Summary, in any category.

**AFP or others.** Patients are split by the branch's `is_afp` flag (Army, Navy, Air Force and Marines against Others).

**Previous period.** Compared with the period of the same length just before: a whole number of months (month, quarter, year) with the same number of months before, any other range with the same number of days before. It is left out (`null`) when that earlier period starts before 2016-01-01 (`ReportBuilder::EARLIEST_DATA`, the oldest day the system accepts), or before 2026-01-01 (`SYSTEM_START`) and no old visits were imported for it. The percent change is a dash when the earlier figure is 0.

**Daily census.** Visits per category: one row for each day when the period is 31 days or fewer (`DAILY_MAX_DAYS`), otherwise one row for each month. Days and months with no visits are listed. The busiest day (or month) is named; on a tie the earlier one. On screen the table shows only the totals and the busiest day; the days are in the chart, and in Excel on the very hidden sheet "Chart data".

**The result.** A plain array with every label inside: `version`, `period`, `from`, `to`, `generated_at`, `totals`, `categories` (OPD, ER, Admission), `summary`, `daily`, `previous`. Because labels are inside, a saved copy can be shown later without looking at the lists again.

## 5. Saved copies for months, quarters and years

`MonthService` writes `report_snapshots`; `ReportSheetResolver` decides whether to use one.

- **Close a month** (only from the 1st of the next month): the report for that month is built once (`ReportBuilder::build($period)`) and saved with the key `YYYY-MM`, together with the frozen signature block.
- **Quarter and year:** when closing a month makes every month of its quarter (or year) closed, a copy of that quarter (key `YYYY-Qn`) or year (key `YYYY`) is saved too, built by the same call over the whole range, with its own frozen signature block. Months closed before this was built (6x) have no automatic quarter or year copy, and there is no backfill.
- **Reopen a month:** its copy and the copies of its quarter and year are deleted, with their picture folders. Closing again saves fresh copies.
- **Which copy is used:** a closed month uses its copy. A quarter or year uses its copy when one exists. A custom range is always counted live. A copy whose `data.version` is not the current `ReportBuilder::VERSION` is ignored (`ReportSheetResolver::savedCopy()` returns nothing), and the report is counted live and says "Not final – no saved copy".
- **Why a copy exists:** a correction made after closing (for example a restored patient) must not change the submitted numbers.

### `ReportBuilder::VERSION`

It is `4` today. Raise it when the shape of the report array changes, so an old copy is never mistaken for a new one. What happens on a bump:

1. Remembered reports are ignored at once, because the version is in the cache key (`report:v4:...` becomes `report:v5:...`).
2. Every saved copy still holds the old number, so each closed period is counted live and shows "Not final – no saved copy", with no signature pictures, until it is rebuilt.
3. The fix is `php artisan census:rebuild-snapshots` (type `REBUILD`). It counts every saved month, quarter and year again with the new version in one transaction, holding the year locks, so nothing is closed or reopened meanwhile. It keeps each frozen signature block, picture folder, author and date. It writes the audit entry `snapshots.rebuilt` (count and version). It shows how many copies are in an older version first. All or none: one failure changes nothing.
4. The rebuild recounts from the visits as they are now. Visits of a closed month cannot be edited, deleted or restored, so the month's numbers can differ only through something added outside the rules.

A fresh server does not need the command. On a bump, also keep `tests/Feature/Reports/` green: a test compares saved copies, labels and numbers across formats.

## 6. The report data version and the report cache

`ReportCache` remembers a built report so that the screen, Print, PDF and Excel of the same period do not count it again. The key is:

```
report:v<ReportBuilder::VERSION>:<from>:<to>:<report data version>
```

and a remembered report is kept for at most one hour (`Cache::remember`, 3600 seconds). Closed periods do not use it (they use their saved copy).

The **report data version** is one number in the `settings` row `report_data_version` (`ReportDataVersion::current()` reads it with one primary-key query; `bump()` adds 1, creating the row on the first change). It goes up:

- by the trait `BumpsReportVersion` on every saved (only when something changed), deleted, restored and force-deleted of `Visit`, `Patient`, `Branch`, `Rank`, `Diagnosis`, `AgeBracket`, `MonthClosure`, `ReportSnapshot` and `ImportBatch`;
- by hand where a query changes rows without model events: reopen (it deletes snapshots with a query), saving a snapshot, "Delete month report" and its restore and permanent delete, and `census:restore`.

The increase happens inside the change's own transaction, so a rollback leaves the number alone. **Accepted cost:** a change made by hand in MySQL, outside the application, is not noticed until the hour is over. The nightly task `cache-purge-expired` (01:30) deletes expired rows of `cache` and `cache_locks`, because Laravel never removes them itself. After `census:restore` the cache is emptied and the number is bumped.

## 7. Soft delete and permanent delete

**Soft delete** (Trash). `SoftDeletes` sets `deleted_at`; `MovesToTrash::moveToTrash()` also sets `deleted_by` and `delete_reason`. Laravel hides these rows from every normal query. Restore clears the three columns (and `month_deletion_id` for a visit). It applies to visits, patients, users, diagnoses, ranks and age brackets. A visit that was moved by "Delete month report" is restored or deleted with the whole month report, not alone.

**Permanent delete** (`forceDelete()`) happens only from Trash, by Admin, after typing the confirm text, through `TrashService::forceDelete()`. `TrashPolicy::forceDelete()` refuses it when:

| Item | Blocked when |
|---|---|
| Visit, or a month report | Its month is closed (reopen first) |
| Patient | The patient still has visits, even visits in Trash |
| Diagnosis, rank | Any visit uses it, even a visit in Trash |
| User | The account has visits (`encoded_by`) or audit entries |
| Age range | Never blocked |

If a foreign key still stops the delete, the database error `23000` is turned into "This item is still linked to other records, so it can't be deleted permanently." and the item stays.

**Order.** A patient can go to Trash only after all their visits are in Trash, and a visit can be restored only after its patient is restored. Empty Trash deletes visits and month reports before patients, and patients, diagnoses, ranks and age ranges before users, so links are freed first.

**Audit.** Every move, restore and permanent delete writes an entry (`visit.deleted`, `visit.restored`, `visit.purged`, and the same for the other types). A month report is one entry (`month.report_deleted`, `month.report_restored`, `month.report_purged`). Permanent-delete entries keep only the id or name.

**Not soft deleted:** branches (switched off with `is_active`), months, snapshots, import batches, audit and backup tables.

**Audit retention.** Audit entries are the one kind of row that is removed on a schedule: `census:prune-audit` removes entries older than 365 days (`config('census.audit.retention_days')`) after writing them to `audit-archive_YYYY-MM-DD.csv.gz` in the backup folder. Nothing else deletes from `audit_logs`.

## 8. What a backup contains, and restore

A backup (`BackupService`) is **two files** with the same date stamp in `BACKUP_PATH`, and the run counts as a success only if both were written:

| File | Contents |
|---|---|
| `patient_census_YYYY-MM-DD_HHMMSS.sql` | A `mysqldump` of `patient_census` with `--single-transaction`, `--routines`, `--triggers`, character set utf8mb4. The rows of `cache`, `cache_locks` and `sessions` are left out (`--ignore-table`). A second small `mysqldump --no-data` of those three tables is appended to the same file, so a restore finds them, empty. Either dump failing fails the backup |
| `patient_census_files_YYYY-MM-DD_HHMMSS.zip` | The folder `storage/app/private`: the logo, the signature pictures and `frozen-signatures/`. The backup folder itself and `imports/` are left out |

Also in the backup folder, but not part of a run: `audit-archive_YYYY-MM-DD.csv.gz` files (from the audit clean-up). They are never removed by the 30-day backup cleanup, and Copy to USB copies the newest one.

**Not in a backup:** `.env` (so the database passwords and `APP_KEY`; keep a safe copy of it), log files, the program files.

**Counts range.** Just before and just after the dump, the patients, visits, users and closed months are counted (rows in Trash count, because the dump holds them). The lowest and highest of each are saved on the `backup_runs` row (`*_count` and `*_count_max`). `mysqldump --single-transaction` reads one snapshot somewhere in between, so one visit encoded during a backup can move a count only between those two numbers.

**Cleanup.** After a success, files named like `patient_census_*` older than 30 days (by the date in the name) are deleted. A restore's safety backup skips this cleanup, so it can never delete the file being restored.

**Test restore** (monthly at 03:00, or **Run test restore now**). The latest backup is checked (the dump ends with mysqldump's "-- Dump completed" line, the zip opens), loaded into `patient_census_restore_test` as the MySQL account `census_restore_test`, and the four counts are compared with the saved range; any number inside the range passes. The scratch database and the temp folder are always removed afterwards. A backup made before the counts existed says "run a new backup". A pass records the "Test restore" mark.

**Restore** (`php artisan census:restore <file>`, normally through `restore.bat`). In order: the file must be inside `BACKUP_PATH` and named like a backup; it is checked before anything is deleted (complete dump, the mysql program starts, the zip opens); the person types `RESTORE`; a safety backup of the current data is taken; the site goes into maintenance mode; the database is dropped, recreated and loaded; the pictures are unzipped into `storage/app/private`; the migrations run (so a backup from an older version is brought up to date); caches are rebuilt; `ANALYZE TABLE visits, patients` runs; all sessions, cache and locks are deleted (everyone logs in again, and an old backup lock or heartbeat cannot come back); the report data version is raised; `system.restored` is written to the audit log; the site comes back. Anything encoded after the backup was taken is gone and must be re-encoded from paper. If loading fails, the site stays in maintenance mode on purpose and the command prints the next steps.

## 9. Migrations in order

| Migration | What it did |
|---|---|
| `0001_01_01_000000_create_users_table` | `users` and `sessions` |
| `0001_01_01_000001_create_cache_table` | `cache` and `cache_locks` |
| `0001_01_01_000002_create_jobs_table` | `jobs`, `job_batches`, `failed_jobs` (unused) |
| `2026_10_08_000001` to `000012` | `branches`, `ranks`, `diagnoses`, `age_brackets`, `patients`, `month_deletions`, `visits`, `month_closures`, `report_snapshots`, `audit_logs`, `backup_runs`, `settings` |
| `2026_10_09_000001_drop_email_from_users_table` | Removed `users.email` |
| `2026_10_13_000001_add_must_change_password_to_users_table` | Temporary passwords |
| `2026_10_14_000001_widen_rank_name` | `ranks.name` to 60 characters |
| `2026_10_16_000001_add_audit_log_indexes` | Indexes `audit_logs.created_at` and (`user_id`, `created_at`) |
| `2026_10_17_000001_create_backup_marks_table` | `backup_marks` |
| `2026_10_18_000001_add_picture_zip_to_backup_runs` | `zip_name`, `zip_size_bytes` |
| `2026_10_18_000001_add_signature_block_to_report_snapshots_table` | `signature_block` |
| `2026_10_19_000001_add_backup_care` | Count columns on `backup_runs`; `test_restore_runs`; `backup_marks.marked_by` made nullable |
| `2026_10_19_000002_add_backup_count_ranges` | The `*_count_max` columns |
| `2026_10_20_000001_create_import_batches_table` | `import_batches`, `visits.written_by`, `visits.import_batch_id`, `patients.import_batch_id` |
| `2026_10_26_000001_create_audit_prune_runs_table` | `audit_prune_runs` |
| `2026_10_26_000002_add_performance_indexes` | Three indexes (see *visits*, *patients*, *audit_logs*) |
| `2026_12_20_000001_add_serial_numbers` | `patients.serial_no` and its index; `ranks.has_serial` (removed again on 2026-12-23) |
| `2026_12_23_000001_add_retired_branch` | The branches Retired Army, Navy, Air Force and Marines, each with a copy of its service's ranks, and plain Retired. The old type Retiree of Others becomes the one rank of plain Retired, and its visits move with it. Saved copies of closed months stay as they are |
| `2026_12_23_000002_drop_has_serial_from_ranks` | Drops `ranks.has_serial`: the branch decides |

Rules for a new migration: add a migration, never edit an old one. A new table that holds records people may delete follows the soft-delete rule (`MovesToTrash`) and needs delete reasons, Trash rows, audit entries and a Policy block. A new model that can change a report number must use `BumpsReportVersion`. A new model that can turn an Admin warning bar on or off must use `ClearsAdminAlerts`. Add the model to the morph map before it is written to the audit log. `census:update` runs migrations as the MySQL root login, because the `census_app` account has no right to alter tables.
