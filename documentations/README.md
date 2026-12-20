# Documentation: start here

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-20 |
| **For** | Everyone. Find your row, open that document. |

## Which document do I need?

| I am ... | Read this | When |
|---|---|---|
| **An encoder** | [User manual](users/user-manual.md), Chapter 1 | Before your first day |
| **The Admin** | [User manual](users/user-manual.md), Chapter 2 | Before your first day |
| **The System Admin** | [User manual](users/user-manual.md), Chapter 3 | Before your first day |
| **The CO / Viewer** | [User manual](users/user-manual.md), Chapter 4 | Before your first report |
| **The System custodian** | [Start here](custodian/start-here.md), then the [Custodian card](custodian/custodian-card.md) | Today |
| **The technician who installs it** | [Requirements](handover/requirements.md), then [Deployment steps](handover/deployment-steps.md) | Before the installation day |
| **A new developer** | [Learning path](developer/learning-path.md), then the [Developer guide](developer/developer-guide.md) | When you take over |

**Something is broken?** [Troubleshooting](custodian/troubleshooting.md). **The server PC died?** [Recovery guide](custodian/recovery-guide.md). **The system is down and patients are coming?** [Downtime procedure](custodian/downtime-procedure.md).

## All documents

| Folder | Document | What it is for |
|---|---|---|
| `users/` | [user-manual.md](users/user-manual.md) | Every daily task, one chapter for each role |
| | [keyboard-shortcuts.md](users/keyboard-shortcuts.md) | Every shortcut, screen by screen |
| `custodian/` | [start-here.md](custodian/start-here.md) | One page: what the system is and what to open |
| | [custodian-card.md](custodian/custodian-card.md) | One page for the wall beside the server PC |
| | [operations-guide.md](custodian/operations-guide.md) | Daily, weekly and monthly work; backup; update; restore |
| | [troubleshooting.md](custodian/troubleshooting.md) | What you see, why, and what to do |
| | [downtime-procedure.md](custodian/downtime-procedure.md) | Writing visits on a sheet while the system is down |
| | [recovery-guide.md](custodian/recovery-guide.md) | A dead server PC, step by step |
| `handover/` | [requirements.md](handover/requirements.md) | What the server PC needs; how to build the folder to install |
| | [deployment-steps.md](handover/deployment-steps.md) | The installation day |
| | [spare-pc-test.md](handover/spare-pc-test.md) | The full test on a spare PC before the hospital gets it |
| | [training-plan.md](handover/training-plan.md) | Who learns what, practice tasks, attendance |
| | [acceptance-form.md](handover/acceptance-form.md) | The signed handover |
| | [maintenance-calendar.md](handover/maintenance-calendar.md) | Who does what, and when, after the handover |
| `developer/` | [learning-path.md](developer/learning-path.md) | What to learn, in order |
| | [developer-guide.md](developer/developer-guide.md) | Set up a PC, folder map, release a version |
| | [feature-notes.md](developer/feature-notes.md) | Each feature: files and rules |
| | [database-guide.md](developer/database-guide.md) | The tables, and how patients are counted |
| | [security-notes.md](developer/security-notes.md) | What must stay safe |
| | [how-to.md](developer/how-to.md) | Recipes: a field, a list, a screen, a test |
| | [performance.md](developer/performance.md) | Speed: results and how to measure again |
| `reports/` | [security-review-2026-10.md](reports/security-review-2026-10.md) | The security check of October 2026 |
| `samples/` | Excel, PDF, downtime template and old records examples | Made-up data only |
| `print/` | Ready-to-print PDF files | Made with `php documentations/print/build-pdfs.php` |
| `screenshots/` | Pictures of the screens | See *Screenshots to take* |

**To print:** use the PDF files in `print/`. Make them again after you change a document.

## Not finished yet

| What | Who | When |
|---|---|---|
| The screenshots (list below). Until then a page shows the name of the picture. | Developer | Before the handover |
| The HTTPS parts (list below) | Developer | Step 7h |
| The Recovery guide and the deployment steps, tried on a real spare PC ([spare-pc-test.md](handover/spare-pc-test.md)) | Developer or technician | Before go-live |
| One real encoder and one real custodian do their tasks with only these documents | Encoder, custodian | Before go-live |

## Waiting for 7h

The system has no HTTPS yet. Every place that changes has a box that starts with "HTTPS – added in step 7h". Step 7h fills them in and removes them from this list.

| Document | Section with a box |
|---|---|
| [user-manual.md](users/user-manual.md) (6) | Before you start; 1.2, 2.2, 3.2 and 4.2 The three basics; 2.14 System health |
| [custodian-card.md](custodian/custodian-card.md) (1) | When you see red or yellow, do this |
| [operations-guide.md](custodian/operations-guide.md) (7) | The double-click files; install.bat; What runs by itself; First install; Backups; Moving to a new server; Security settings |
| [troubleshooting.md](custodian/troubleshooting.md) (3) | How to use this document; entry 2; System health: every check |
| [recovery-guide.md](custodian/recovery-guide.md) (2) | Parts 6 and 8 |
| [requirements.md](handover/requirements.md) (5) | Minimum PC; What to install; The handover USB; Where the backups go; What `install.bat` checks |
| [deployment-steps.md](handover/deployment-steps.md) (6) | Top of the page; Part B; Part C (two); Part F; Rollback |
| [spare-pc-test.md](handover/spare-pc-test.md) (5) | Tester and PC; tests 1, 10, 11 and 18 |
| [acceptance-form.md](handover/acceptance-form.md) (1) | 5. What was handed over |
| [maintenance-calendar.md](handover/maintenance-calendar.md) (1) | When something changes |
| [developer-guide.md](developer/developer-guide.md) (1) | 2. Set up a new development PC |
| [feature-notes.md](developer/feature-notes.md) (5) | 1 Login; 11 Backups; 14 System health; 16 Windows scripts; 18 Security headers |
| [learning-path.md](developer/learning-path.md) (1) | Under the table |
| [performance.md](developer/performance.md) (1) | 3. What keeps it fast |
| [security-notes.md](developer/security-notes.md) (1) | 1. What we protect |

## Screenshots to take

Save each one as a PNG in `documentations/screenshots/` with exactly this file name. Then run `php documentations/print/build-pdfs.php` again.

**Rules:** made-up patients only, never a real name. Light theme, window 1366 pixels wide, zoom 100%, unless the table says otherwise. Crop away the browser's own bars, except for the login page.

### Screens of the system

| File name | Role | Screen | What must show |
|---|---|---|---|
| `all-login.png` | – | Login page | Address bar, hospital logo, username, password, **Log in** |
| `all-choose-password.png` | New user | Choose your new password | Both password boxes and the rule |
| `all-top-bar.png` | Encoder | Any page | Top bar with name, role and theme button; left menu |
| `all-settings-security.png` | Encoder | Settings, Password | The three password boxes |
| `all-settings-appearance.png` | Encoder | Settings, Appearance | The light and dark choice |
| `encoder-encode.png` | Encoder | Encode Patient | The empty form, **Personnel** chosen, so **Serial No.** shows |
| `encoder-encode-found.png` | Encoder | Encode Patient | A returning patient picked, the form filled |
| `encoder-encode-duplicate.png` | Encoder | Encode Patient | "A patient with this name and birthdate already exists." and its buttons |
| `encoder-today-entries.png` | Encoder | Encode Patient | My entries today with 3 visits |
| `admin-top-bar.png` | Admin | Any page | The full Admin menu |
| `admin-warning-bars.png` | Admin | Any page | One red and one yellow bar |
| `admin-records-visits.png` | Admin | Patient Records, Visits | Filters and 5 or more rows |
| `admin-records-patients.png` | Admin | Patient Records, Patients | 5 or more rows |
| `admin-records-import.png` | Admin | Patient Records, Import | A preview with an OK, a Warning and an Error row |
| `admin-lists.png` | Admin | Dropdown Lists | All three lists |
| `admin-reports-monthly.png` | Admin | Reports | A monthly report, Summary tab, "Not final" |
| `admin-reports-closed.png` | Admin | Reports | A closed month with its saved copy note |
| `admin-users.png` | Admin | User Accounts | One locked and one inactive account in the list |
| `admin-trash.png` | Admin | Trash | One item that can and one that can't be deleted permanently |
| `admin-audit-log.png` | Admin | Audit Log | One row with **Details** open |
| `admin-backups.png` | Admin | Backups | Status, Backup care and the history |
| `admin-backups-usb-copy.png` | Admin | Backups, Copy to USB | The choice of a USB drive |
| `admin-system-health.png` | Admin | System health | "Everything is working." |
| `admin-system-health-problem.png` | Admin | System health | A Problem and a Warning at the top with "What to do" |
| `admin-hospital-settings.png` | Admin | Hospital settings | The form and the preview |
| `sysadmin-top-bar.png` | System Admin | Any page | The short menu |
| `sysadmin-users.png` | System Admin | User Accounts | The list with the Admin's row |
| `viewer-top-bar.png` | Viewer | Any page | The short menu |
| `viewer-reports.png` | Viewer | Reports | A monthly report |
| `viewer-reports-final.png` | Viewer | Reports | A final report with its signatures (made-up signatures) |

### Windows (during the spare PC test)

No role or theme. Crop to the window.

| File name | What must show |
|---|---|
| `custodian-network-fixed-ip.png` | Network adapter properties with the fixed IP address |
| `custodian-windows-power-sleep-never.png` | Windows Settings, Power: Sleep set to Never |
| `custodian-power-options.png` | Power Options: High performance selected |
| `custodian-backup-share-open.png` | The backup PC's shared folder, opened from the server |
| `custodian-vcredist-finished.png` | The Visual C++ installer, finished |
| `custodian-laragon-installer.png` | Folder `C:\laragon`, the start-up choices not ticked |
| `custodian-laragon-php-version.png` | Laragon menu: PHP, Version |
| `custodian-laragon-php-extensions.png` | Laragon's PHP extensions list with the seven ticked |
| `custodian-laragon-running.png` | Laragon with Apache and MySQL running |
| `custodian-census-folder.png` | File Explorer showing `C:\census\system` |
| `custodian-server-bat-files.png` | The folder `system\scripts\windows` with the double-click files |
| `custodian-install-requirements-ok.png` | `install.bat`: the requirements check, all OK |
| `custodian-health-bat.png` | `health.bat`: the list of checks, all OK |
| `custodian-services-app.png` | Services: CensusMySQL and CensusApache running |
| `custodian-task-scheduler.png` | Task Scheduler: the task Census - Scheduler |

## Accuracy check

Done on 2026-12-20 by comparing the documents with the code by script, then looking at every difference.

| Checked | Result |
|---|---|
| Links between the documents | All work |
| File and folder names in the developer documents | All exist (except files that the system makes while it runs, such as `storage\logs\scripts.log`) |
| The 60 addresses (routes) | All covered by at least one document |
| The 10 menu items | All covered, spelled the same |
| The 12 permissions | Covered in [feature-notes.md](developer/feature-notes.md), section 2 |
| The 9 commands and the files in `scripts\windows` | All covered |
| The 17 checks of System health | All covered, spelled the same |
| Button names | All covered, spelled the same |
| Messages quoted in the documents | All found in the code. Names, dates and numbers in them are examples. |
| Messages of the system that no document explains | Two small ones: "Only items in Trash can be deleted permanently." and "This item is not in Trash." They only show when two people change the same item at once. |

**In the system, but not described word for word:** the 62 action names in the Audit Log (for example "Visit edited"). The manual describes the groups; the names explain themselves.

**Not checked by this comparison:** whether a person can follow the steps. That is proven by the spare PC test and by a real encoder and custodian (see *Not finished yet*).
