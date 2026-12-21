# Learning path

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | Someone who wants to maintain this system and is new to one or more of its tools |

Learn in this order. After each part, read the named files and do the small exercise. Do the exercises on your own branch on a development PC, and throw the branch away afterwards. Paths are inside `system/`.

| # | Learn | Official page | Then read in this project | Exercise |
|---|---|---|---|---|
| 1 | **Using the system** | [User manual](../users/user-manual.md) | – | Log in as each role. Encode a patient, close a month, restore from Trash. |
| 2 | **Git**: clone, branch, commit, merge | <https://git-scm.com/book/en/v2> (chapters 1 to 3) | `CLAUDE.md` (in the main folder) | Make a branch and change one comment |
| 3 | **PHP**: classes, enums, closures, types | <https://www.php.net/manual/en/> | `app/Enums/Permission.php`, `app/Enums/Category.php` | Say which roles can see reports |
| 4 | **SQL and MySQL**: select, join, group by, index | <https://dev.mysql.com/doc/refman/8.4/en/> (Tutorial) | [database-guide.md](database-guide.md) | Count the ER patients of one month with SQL. Compare with **Reports**. |
| 5 | **Laravel basics**: routing, middleware | <https://laravel.com/docs/routing>, <https://laravel.com/docs/middleware> | `routes/web.php`, `bootstrap/app.php`, `app/Http/Middleware/` | Follow one click with [developer-guide.md](developer-guide.md), section 5 |
| 6 | **Laravel forms**: validation | <https://laravel.com/docs/validation> | `app/Http/Requests/Encode/`, `app/Services/VisitFields.php` | Find the rule that refuses a rank of another branch |
| 7 | **Eloquent**: models, relations, migrations | <https://laravel.com/docs/eloquent>, <https://laravel.com/docs/migrations> | `app/Models/Visit.php`, `database/migrations/` | Find how a Patient ID is made |
| 8 | **Who may do what**: Gates and Policies | <https://laravel.com/docs/authorization> | `app/Policies/VisitPolicy.php`, [security-notes.md](security-notes.md) | Say when an encoder cannot edit a visit |
| 9 | **JavaScript and TypeScript** | <https://developer.mozilla.org/en-US/docs/Learn_web_development>, <https://www.typescriptlang.org/docs/handbook/intro.html> | `resources/js/lib/dates.ts`, `resources/js/lib/age.ts` | Explain how the age is worked out |
| 10 | **React** | <https://react.dev/learn> | `resources/js/components/shared/`, then `resources/js/features/encode/visit-form.tsx` | Change the words of an empty table |
| 11 | **Inertia**: Laravel and React together | <https://inertiajs.com/> | `app/Http/Controllers/System/HealthController.php` with `resources/js/pages/system/health.tsx` | Add one value to the page and show it |
| 12 | **Tailwind CSS** | <https://tailwindcss.com/docs> | `resources/css/app.css` | Find the colours of OPD, ER and Admission |
| 13 | **Tests with Pest** | <https://pestphp.com/docs>, <https://laravel.com/docs/database-testing> | `tests/Feature/Encode/EncodeVisitTest.php` | Write the test of [how-to.md](how-to.md), recipe 6 |
| 14 | **Reports, Excel and PDF** | <https://docs.laravel-excel.com>, <https://github.com/barryvdh/laravel-dompdf> | `app/Services/ReportBuilder.php`, `app/Services/ReportSections.php`, `app/Exports/Reports/` | Explain "Patients" and "Visits" from the code |
| 15 | **Commands and the scheduler** | <https://laravel.com/docs/artisan>, <https://laravel.com/docs/scheduling> | `routes/console.php`, `app/Console/Commands/` | List what runs every night |
| 16 | **Running it on Windows** | <https://laravel.com/docs/deployment> | [../handover/deployment-steps.md](../handover/deployment-steps.md), `scripts/windows/` | Install it on a spare PC with [../handover/spare-pc-test.md](../handover/spare-pc-test.md) |
| 17 | **HTTPS and certificates** | <https://developer.mozilla.org/en-US/docs/Web/Security/Transport_Layer_Security>, <https://www.php.net/manual/en/book.openssl.php>, <https://httpd.apache.org/docs/2.4/ssl/> | `app/Services/HttpsCertificates.php`, `scripts/windows/write-vhost.ps1`, `scripts/windows/office-pc/trust-certificate.bat` | Say why `renew-cert.bat` needs nothing on the office PCs, and what a new hospital certificate authority would need |

Other tools in the code, when you meet them: Fortify (login) <https://laravel.com/docs/fortify>, Wayfinder (route helpers) <https://github.com/laravel/wayfinder>, shadcn/ui (the basic parts in `components/ui`) <https://ui.shadcn.com/docs>, Vite+ (the build) <https://viteplus.dev>.

## You are ready when you can

- set up a development PC from [developer-guide.md](developer-guide.md) alone;
- say where the three checks of a form are (route, Form Request, Policy);
- add a field with [how-to.md](how-to.md) and have all tests pass;
- explain why the total of patients can be less than OPD, ER and Admission added together;
- restore a backup on a spare PC with the [Recovery guide](../custodian/recovery-guide.md).
