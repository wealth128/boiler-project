# How to add something

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-20 |
| **For** | A developer who wants a safe recipe for a common change |

Before you start: make a branch, and read [security-notes.md](security-notes.md), section 3. At the end of every recipe, run:

```
npm run build
npm run types:check
php artisan test
```

Every path is inside `system/` unless it starts with `planning/` or `documentations/`.

## Recipes

1. [Add a field to the visit](#1-add-a-field-to-the-visit)
2. [Change or add a dropdown list](#2-change-or-add-a-dropdown-list)
3. [Add a screen](#3-add-a-screen)
4. [Add a permission](#4-add-a-permission)
5. [Add a table to the report](#5-add-a-table-to-the-report)
6. [Write a test](#6-write-a-test)
7. [Build for production](#7-build-for-production)
8. [Change a text on a screen](#8-change-a-text-on-a-screen)

## 1. Add a field to the visit

**Ask the project owner first.** Every new field is more patient data to protect and more work for the encoder.

Follow an existing field through the code. `remarks` is the simplest: `git grep -n remarks -- app resources database tests` shows every place.

| # | Where | What to do |
|---|---|---|
| 1 | `database/migrations/` | `php artisan make:migration add_x_to_visits_table`. **Make the column nullable** (or give it a default), so old visits stay valid. Never edit an old migration. |
| 2 | `app/Models/Visit.php` | Add it to `$fillable`, and to the casts if it is a date or a number |
| 3 | `app/Services/VisitFields.php` | The rule, the message, and `visitAttributes()`. Encode and the import both use it. |
| 4 | `app/Http/Controllers/Encode/EncodeController.php` | Send the value when a visit is edited |
| 5 | `resources/js/features/encode/` | `types.ts`, `visit-form.tsx` (the field, `blankForm`, `formFromVisit`), `validate.ts` |
| 6 | `app/Http/Controllers/Records/VisitRecordController.php`, `resources/js/features/records/types.ts`, `resources/js/pages/records/visits.tsx` | If it must show in Patient Records |
| 7 | `resources/js/types/models.ts` | The type of the model |
| 8 | `app/Http/Controllers/Audit/AuditRows.php` | A readable name in `FIELDS` |
| 9 | `app/Services/Import/ImportColumns.php`, `app/Services/Import/ImportAnalyzer.php`, `app/Services/Import/ImportRowResult.php`, `app/Exports/Import/` | The downtime template and the import. Old printed templates no longer match: tell every office to download a new one. |
| 10 | `database/factories/VisitFactory.php` and the tests | A value for tests; a test for right, missing and too long |
| 11 | Documents | User manual, downtime procedure, database guide |

A field of the **patient** (not the visit) goes the same way with `app/Models/Patient.php`. `serial_no` is the example: `git grep -n serial_no`. It also needs a decision: what happens when a returning patient has an old value?

If the field must be counted in a report, also do recipe 5.

## 2. Change or add a dropdown list

**A new item in a list** needs no code: the Admin adds it in **Dropdown Lists**.

**A new kind of list** (like diagnoses, ranks and age brackets):

1. A migration and a model. Copy `app/Models/Diagnosis.php`: it has `SoftDeletes`, `MovesToTrash` and `BumpsReportVersion`.
2. Add the model to the list in `AppServiceProvider::configureAuditEvents()`, so changes are in the Audit Log. Add readable names in `app/Services/AuditActions.php`.
3. Add its address name to `Route::whereIn('list', [...])` in `routes/web.php`.
4. Add it to each `match` in `app/Http/Controllers/Settings/ListController.php` and `app/Http/Requests/Settings/ListItemRequest.php`. Put the rules in `app/Services/ListItemRules.php`.
5. Trash: `app/Services/TrashService.php` and `app/Policies/TrashPolicy.php` (an item that a visit uses cannot be deleted permanently).
6. The screen: `resources/js/features/lists/` and `resources/js/pages/lists/index.tsx`.
7. Starting items in a seeder. Tests in `tests/Feature/Lists/DropdownListsTest.php` and in `tests/Feature/Trash/`.

## 3. Add a screen

The best example is **System health**: one route, one controller, one page.

| # | What | Example |
|---|---|---|
| 1 | Permission: use one from `app/Enums/Permission.php`, or do recipe 4 | `view-health` |
| 2 | Route, inside the group with the right `role:` in `routes/web.php` | `system.health` |
| 3 | Controller, first line `Gate::authorize(...)` | `app/Http/Controllers/System/HealthController.php` |
| 4 | A Form Request, if the screen saves something | `app/Http/Requests/Settings/ListItemRequest.php` |
| 5 | The page. Use `PageHeader`, `DataTable` and `Pagination` from `components/shared`. | `resources/js/pages/system/health.tsx` |
| 6 | The menu | `resources/js/layouts/app/nav-items.ts` |
| 7 | The route map test | `tests/Feature/RouteMapTest.php` |
| 8 | Every role against the route. **The tests fail until you add this.** | `tests/Feature/Security/RouteAccessMatrixTest.php`, `tests/Feature/Rbac/RoleAccessTest.php` |
| 9 | Documents: the chapter of that role in the user manual, [feature-notes.md](feature-notes.md), and each new shortcut in [../users/keyboard-shortcuts.md](../users/keyboard-shortcuts.md) | |

More rules:

- A list that can grow uses `TablePaging`. Copy `HealthController` for a short list and `VisitRecordController` for a long one.
- A button that makes a file, or a search while typing, gets a limit in `AppServiceProvider::configureRateLimits()`.
- Colours come from the theme in `resources/css/app.css` (`bg-navy`, `text-ok`), never a raw colour. Look at the screen in light and dark.
- Use the route helpers in `@/routes/...`. The build makes them; do not type an address by hand.

## 4. Add a permission

1. Add a `case` in `app/Enums/Permission.php` and its roles in `roles()`.
2. Add the **same name and roles** in `resources/js/lib/permissions.ts`. `tests/Feature/Rbac/GateTest.php` fails if they differ.
3. Use it: `role:` on the route, `Gate::authorize(Permission::YourCase->value)` in the controller, `permission:` in the menu.
4. Update the table in `planning/rbac.md` (ask the project owner) and in [feature-notes.md](feature-notes.md), section 2.

The list in `permissions.ts` only hides menu items. The server is what blocks.

A rule about **one record** ("only your own visit", "not in a closed month") is not a permission. It goes in a Policy in `app/Policies/`.

## 5. Add a table to the report

The screen, Print, the PDF and the Excel file draw the same tables. You add it in one place.

1. Count it in `app/Services/ReportBuilder.php`. Read [database-guide.md](database-guide.md), section 4 first: **each patient counts once per category**.
2. **Add 1 to `ReportBuilder::VERSION`.** Older saved copies do not have the new table.
3. Add the table in `app/Services/ReportSections.php` (key, title, columns, rows). It must also work for an old saved copy without those numbers: show nothing, not an error.
4. Look at the four outputs: screen, Print, PDF and Excel.
5. Tests: `tests/Feature/Reports/ReportContentTest.php`, `tests/Feature/Reports/ReportExportsTest.php` and `tests/Feature/Reports/SnapshotKeysTest.php`.
6. Saved copies of closed months keep the old form. `php artisan census:rebuild-snapshots` makes them again. Read [database-guide.md](database-guide.md), section 5 before you run it, and make a backup first.

## 6. Write a test

Tests are in `tests/Feature/<Feature>/` and use Pest. A small one:

```php
<?php

use App\Enums\Role;

it('lets only the Admin open System health', function (Role $role, int $status) {
    $this->actingAs(userWithRole($role))
        ->get(route('system.health'))
        ->assertStatus($status);
})->with([
    'admin' => [Role::Admin, 200],
    'encoder' => [Role::Encoder, 403],
]);
```

- `userWithRole()` is in `tests/Pest.php`.
- Make records with factories: `Visit::factory()->create()`.
- Set the time with `$this->travelTo(...)`. Many rules depend on the day or the month.
- Check the database too, not only the answer of the page.
- Functions you write in a test file are shared by all test files. Give them a name nobody else uses.
- Run only yours: `php artisan test --filter="System health"`.

Tests use `patient_census_test` only ([developer-guide.md](developer-guide.md), section 1).

## 7. Build for production

- **To check that it builds:** `npm run build`.
- **For the server:** always in a clean copy, with the steps in [requirements.md, Part 2](../handover/requirements.md). Then follow the release steps in [developer-guide.md](developer-guide.md), section 8.

Do not run `php artisan optimize` on your development PC. If you did, run `php artisan optimize:clear` before you run any test.

## 8. Change a text on a screen

1. Find the exact text: `git grep -n "the text" -- app resources`.
2. Some words exist twice: in the browser (`resources/js`) and on the server (`app`). Change both.
3. Find it in the documents: `git grep -n "the text" -- ../documentations`. The manuals quote screens word for word.
4. Run the tests. Many of them check the exact message.
