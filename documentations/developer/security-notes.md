# Security notes

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | A developer who changes the system. A short form of `planning/security.md`, which has the full text. |

## 1. What we protect, and from what

The system holds patient names, birthdates and diagnoses (Data Privacy Act of 2012). It runs on the hospital's own network, without internet. The likely dangers are:

- someone uses another person's account;
- a user sees data that is not for their role;
- a record is changed or deleted and nobody can see who did it;
- the server PC breaks and the data is gone;
- the server PC, a backup or a USB drive is stolen;
- someone on the same network reads what is sent, also passwords. **HTTPS closes this** (Step 7h): every page travels over TLS 1.2 or newer, port 80 only redirects, and the login cookie is sent only over HTTPS;
- a web page or e-mail on another site makes the signed-in person's browser send a save or delete to the system (cross-site request). **Step 7h-3:** such a change is refused even with a valid CSRF token;
- someone reaches the system by a made-up or wrong server name, or learns the PHP and Apache versions to look for known weaknesses. **Step 7h-3:** on the server the system answers only to the names in its certificate, and no version is told;
- the next person at a shared office PC presses the browser's **Back** button after Log out and sees the previous user's pages (Inertia keeps each page's data in the tab's history). **Step 7h-2 closes this**: the history is stored encrypted, every way a session ends drops the key, and the browser keeps no copy of a page (`Cache-Control: no-store`). Back then asks the server again and gets the Log in page, with `/login` in the address bar. A patient's name typed in a Records search is also never readable in the address or the browser's history list: it is there only encrypted.

## 2. The protections, and where they are

| Protection | Where in the code |
|---|---|
| Login by username. 5 wrong passwords lock the account. At most 10 tries a minute. | `app/Actions/Fortify/AuthenticateUser.php`, `app/Providers/FortifyServiceProvider.php` |
| No sign-up page, no "remember me" | `config/fortify.php`, `app/Actions/Fortify/AuthenticateUser.php` |
| A temporary password must be changed at the first login | `app/Http/Middleware/RequirePasswordChange.php` |
| A locked, deactivated or deleted user is signed out on the next click | `app/Http/Middleware/EndSessionWhenAccessRemoved.php` |
| Everyone is signed out at 8:00 PM | `app/Http/Middleware/EndSessionAtDailyCutoff.php` |
| A new password ends the other sessions | `app/Services/UserSessions.php` |
| Back after Log out shows the Log in page: page data in the browser history is encrypted (only where the browser can: https, or localhost / 127.0.0.1 on a developer PC); Log out, the 8:00 PM sign-out, removed access and every Log in page drop the key | `HandleInertiaRequests::handle()` and `::browserCanEncryptHistory()`; `Inertia::clearHistory()` in the `LogoutResponse` and the login view of `app/Providers/FortifyServiceProvider.php`, in `EndSessionAtDailyCutoff.php` and `EndSessionWhenAccessRemoved.php` |
| The browser keeps no copy of a page or data answer, on disk or in its back/forward cache (`Cache-Control: no-store, private`; a response that chose `max-age` or `public`, like the hospital logo, keeps its own) | `app/Http/Middleware/SecurityHeaders.php` |
| Search text typed in a list (a patient's name) is only encrypted in the address a page shows (`?s=`, `APP_KEY`), never readable in the browser's history list or suggestions | `app/Services/PageAddress.php`, `AppServiceProvider::configurePageAddress()` |
| The role is checked twice: on the route and again in the code | `role:` in `routes/web.php`; Gates from `app/Enums/Permission.php`; `app/Policies/` |
| Closed months cannot be changed | `app/Policies/VisitPolicy.php`, `app/Policies/TrashPolicy.php`, `app/Services/MonthService.php` |
| Every change is in the Audit Log, and no screen can edit it | `app/Observers/AuditObserver.php`, `app/Services/AuditLogger.php` |
| Delete goes to Trash first, with a reason | `app/Services/TrashService.php` |
| Limits per minute for exports, backups, import and search; at most 60 saves and deletes a minute per user (`saves`, Step 7h-3) | `AppServiceProvider::configureRateLimits()`, `throttle:saves` in the `web` group (`bootstrap/app.php`) |
| A save or delete sent from another site is refused (Sec-Fetch-Site, Origin), on top of the CSRF token | `app/Http/Middleware/RefuseCrossSiteWrites.php` (first in the `web` group) |
| On the server, only the names and addresses in the server certificate are answered (421 for any other) | `app/Http/Middleware/AnswerOnlyToServerNames.php`, `HttpsCertificates::serverHosts()` |
| No PHP or Apache version is told (no `X-Powered-By`; `ServerTokens Prod`, `ServerSignature Off`) | `SecurityHeaders`, `scripts/windows/write-vhost.ps1` |
| The patient search answers only the Encode screen's JSON request, 2 to 121 characters of letters, digits, spaces and `. , ' - /`; Apache's request log has no query (no search text) | `PatientSearchController`, `write-vhost.ps1` (`census_no_query`) |
| Safety headers on every answer | `app/Http/Middleware/SecurityHeaders.php` |
| Passwords and keys are removed from the log files | `app/Services/RedactSecretsInLogs.php` |
| Backups, signatures and uploads are never in `public/` | `storage/app/private`, the backup folder |
| The test restore can only touch its own scratch database | `app/Services/TestRestoreService.php` |
| HTTPS with the hospital's own certificate authority; the private keys stay in `storage/app/https` (Administrators and SYSTEM only) and `BACKUP_PATH/https-ca`; the login cookie is `Secure` | `app/Services/HttpsCertificates.php`, `app/Console/Commands/CertificateCommand.php`, `scripts/windows/write-vhost.ps1`, `config/session.php` |

The last full check, with every finding, is in [../reports/security-review-2026-10.md](../reports/security-review-2026-10.md).

## 3. Rules that must never change

1. **Never trust the browser.** Every rule in a form is checked again on the server: role, Policy or Gate, and Form Request.
2. Use Eloquent or bound values. **Never put user input into SQL text.**
3. Let React show text. Never use `dangerouslySetInnerHTML`.
4. Keep the CSRF protection on. Models use `$fillable`, never `$guarded = []`.
5. Redirect only to known pages of this system.
6. Errors are friendly. Never a stack trace, SQL or file path on screen.
7. An export needs the same permission as its screen. In Excel, a text that starts with `=`, `+`, `-` or `@` is written as text.
8. Files with data are never in `public/`. They are sent by a controller that checks the role.
9. No passwords and no patient lists in logs.
10. Every new route is tested with every role.
11. No new package without asking the project owner.
12. Delete reasons come from a fixed list. "Other" needs at least 10 characters.
13. A new or reset password ends the old sessions (`UserSessions`) and changes the `remember_token`.
14. What can be pressed twice at once takes a lock, and checks the rule again inside the lock.
15. Locks for related records use the same key (`month-close:YYYY` for months).
16. **The HTTPS keys** (`census-ca.key`, `server.key`) never leave `storage/app/https` and the backup folder's `https-ca`: never in git, a log, the audit log, the picture zip, the USB copy or `for-office-pcs`. Never set `SESSION_SECURE_COOKIE=false` on the server.
17. **A new way to end a session** (anything that calls `invalidate()` or signs a user out) calls `Inertia::clearHistory()` after the session has ended. History encryption and `no-store` stay on. Otherwise Back shows the previous user's pages on a shared PC.
18. **No patient name or other personal text in an address a page shows.** A new search box uses `?q=` and gets the encrypted `?s=` from `PageAddress`, like Patient Records; a new link carries `?s=`, never the text.
19. **Requests (Step 7h-3).** Changes use POST, PUT, PATCH or DELETE, never GET: only those are checked for another site and counted by the `saves` limit. A new JSON answer is given only to JSON requests (`expectsJson()`). Apache's request log stays without the query (`%U`, never `%r` or `%q`).

Also fixed by decision: there is only **one active Admin and one active System Admin**, and the System Admin sees **no patient data**. The **AFP serial number** is collected for personnel and retirees only (the project owner decided this on 2026-12-20); it is patient data like the name, so it never goes in a log file, a report or an export.

## 4. Before you merge a change

| ☐ | Check |
|---|---|
| ☐ | A new route has a `role:` rule, a Gate or Policy check, and an entry in `tests/Feature/Security/RouteAccessMatrixTest.php` |
| ☐ | A new form is tested with wrong, missing, too long and extra values (the `Tamper` tests in `tests/Feature/Security/` show how) |
| ☐ | Every new change to data writes an Audit Log entry, without passwords |
| ☐ | Nothing new in the data every page gets (`HandleInertiaRequests`) that a role should not see |
| ☐ | A new way to sign someone out calls `Inertia::clearHistory()` (rule 17), and `tests/Feature/Auth/HistoryPrivacyTest.php` passes |
| ☐ | No secret in a committed file |
| ☐ | `php artisan test tests/Feature/Security` passes |
| ☐ | `composer audit` and `npm audit` show nothing new |

## 5. If you think something went wrong

1. Do not delete anything. The Audit Log, the log files and the backups are the proof.
2. Deactivate the account that was misused (**User Accounts**). The person is signed out on the next click.
3. Run **Run backup now** and copy it to a USB drive.
4. Write down the time, what was seen and by whom.
5. Tell the Admin, the CO and the hospital's data protection officer. They decide if it must be reported, and the law gives them little time. Tell them the same day.

## 6. Secrets

| Secret | Where it is | Never |
|---|---|---|
| Database password, `APP_KEY`, test restore password | `system\.env` on the server | in Git, in an email, in a photo |
| MySQL `root` password | In the sealed envelope only | in `.env` or in a file |
| First passwords of Admin and System Admin | On paper, for one login | kept after the first login |

A backup file can be opened and read without any of these. **Treat every backup and USB drive like a paper patient record.**
