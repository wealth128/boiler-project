# Acceptance form: AFP Hospital Patient Encoding and Reporting System

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The Admin office head, the Commanding Officer (CO) and the developer. Print on A4, fill in by hand, sign on the last page. |

How to use this form: the developer fills in sections 1, 4 and 5 at the handover, the Admin office head fills in sections 2 and 3 after the parallel run and the training, and everybody signs section 8. Write on the lines. A tick box is filled with an X. Never write a password on this form.

Related documents: [deployment-steps.md](deployment-steps.md), [training-plan.md](training-plan.md) (attendance sheet), [spare-pc-test.md](spare-pc-test.md) (test sheet), [maintenance-calendar.md](maintenance-calendar.md), [../custodian/custodian-card.md](../custodian/custodian-card.md).

## 1. The system

| | |
|---|---|
| **Hospital** | |
| **System version** | v1.0.0 |
| **Server PC name and address** (for example `https://CENSUS-SERVER/`) | |
| **HTTPS server certificate valid until** (System health, line **HTTPS certificate**) | |
| **Backup folder** (`BACKUP_PATH`) | |
| **Installed on** (date) | |
| **Installed by** | |
| **System health on that day** (all lines OK: yes / no, date) | |

## 2. Parallel run: the system against the manual tally

One full month: ER encoded every visit in the system and the office kept its usual Google Sheets tally. Compare the **Monthly** report of **Reports** with the manual tally. Every number must match.

| | |
|---|---|
| **Month** (for example October 2026) | |
| **First and last day of the run** | |
| **Report used** (Monthly, the month closed on: date) | |

| What was compared | System report | Manual tally | Difference |
|---|---|---|---|
| Patients, OPD | | | |
| Patients, ER | | | |
| Patients, Admission | | | |
| Total visits, OPD | | | |
| Total visits, ER | | | |
| Total visits, Admission | | | |
| Total patients, Summary (each patient once) | | | |
| Male | | | |
| Female | | | |
| Age ranges (write each range that differs) | | | |
| Diagnoses (write each diagnosis that differs) | | | |
| Branch of service and rank (write each that differs) | | | |

**Every difference found, its cause and how it was fixed** (training, a list item, a code fix, or the manual tally was wrong):

| Difference | Cause | Fixed how / date |
|---|---|---|
| | | |
| | | |
| | | |

| | |
|---|---|
| **Final result: every number matches** | ☐ Yes  ☐ No (the run was repeated, see below) |
| **Accepted** | ☐ Yes  ☐ No |
| **Date the month was closed in the system** | |
| **Repeated run** (month, result) | |

<!-- pagebreak -->

## 3. Training done

Each person did their daily tasks from the manual without help, once ([training-plan.md](training-plan.md) has the attendance sheet and the pass criteria).

| Role | Who was trained (names) | Date | Trainer | Passed |
|---|---|---|---|---|
| ER encoders | | | | ☐ |
| Admin | | | | ☐ |
| System Admin | | | | ☐ |
| CO / Viewer | | | | ☐ |
| System custodian | | | | ☐ |

| | |
|---|---|
| **Attendance sheet attached** | ☐ Yes |
| **Places where someone got stuck, and the document change made** | |

## 4. Backup and test restore proven

| What was proven | Date | Result (Pass / Fail) | Done by |
|---|---|---|---|
| The automatic backup of 02:00 ran with nobody logged in (files in the backup folder) | | | |
| **Run backup now** on **Backups**: "Backup finished: ..." | | | |
| **Run test restore now**: "Test restore passed: the latest backup loads and the record counts match." | | | |
| **Copy to USB**: "Copied ... Store the USB in another room." The USB is kept in (room): | | | |
| A restore on a spare PC with `restore.bat`: the counts matched ([spare-pc-test.md](spare-pc-test.md), section 6) | | | |
| A server rebuilt from [../custodian/recovery-guide.md](../custodian/recovery-guide.md) on a spare PC: the counts matched | | | |
| **System health**: no Problem, **Speed settings** OK | | | |

## 5. What was handed over

| ☐ | Item | Received by (name) | Date |
|---|---|---|---|
| ☐ | The running server PC, in its locked room, on its UPS | | |
| ☐ | The address cards (one beside each office PC) | | |
| ☐ | The handover USB: the installers (`vc_redist.x64.exe`, `laragon-wamp.exe`, PHP zip if needed) | | |
| ☐ | The handover USB: `census-system-<date>.zip` (the ready-to-install copy) | | |
| ☐ | The project ZIP (source code copy: `planning`, `documentations`, `prototype`, `system`) | | |
| ☐ | The weekly-backup USB drive | | |
| ☐ | The printed documents: user manual, keyboard shortcuts, custodian card (beside the server), operations guide, troubleshooting, recovery guide | | |
| ☐ | The documents as PDF (on the USB) | | |
| ☐ | The downtime template on every office PC and 2 printed blanks in each office | | |
| ☐ | The sealed envelope with the passwords: MySQL root password, server Windows login, backup-PC account, the first temporary passwords of the Admin and System Admin | | |
| ☐ | Optional: a printed copy of `system\.env` sealed in the same envelope (the file stays on the server and is not in the backups; a restore on a new server makes a new one) | | |
| ☐ | Repository access: ☐ ownership transferred ☐ a hospital account added with admin rights. Developer's personal access removed on (date): | | |
| ☐ | A written agreement: who owns the code and who maintains it | | |

**Passwords:**

| What | Done | Date | By |
|---|---|---|---|
| The Admin and the System Admin changed their temporary passwords at first login | ☐ | | |
| Every developer and test account removed (**User Accounts** shows only real, named staff) | ☐ | | |
| Server Windows password and MySQL root password changed by hospital IT, new ones in the sealed envelope | ☐ | | |
| The custodian holds the sealed envelope (or: the CO / hospital IT head holds it, name:) | ☐ | | |
| The developer knows no password | ☐ | | |

**HTTPS:**

| What | Done | Date | By |
|---|---|---|---|
| The USB stick with the `for-office-pcs` folder (`trust-certificate.bat`, no `.key` file) handed to the custodian | ☐ | | |
| Every office PC ran `trust-certificate.bat` and opens the Log in page with a lock and no warning (list the PCs on the back) | ☐ | | |
| The backup folder holds `https-ca` (the copy of the hospital certificate, for a new server) | ☐ | | |
| The custodian ran `renew-cert.bat` once with the technician and knows when to run it again (System health warns 60 days before) | ☐ | | |

<!-- pagebreak -->

## 6. Support after handover

| | Name | Telephone / e-mail | Hours |
|---|---|---|---|
| **First call: hospital IT** | | | |
| **System custodian** | | | |
| **Developer** | | | |

| | |
|---|---|
| **Developer's support period** (from, to) | |
| **What the developer supports** (for example: fixes to the system, help with a restore) | |
| **What to have ready when calling** (see [../custodian/troubleshooting.md](../custodian/troubleshooting.md)) | The **System health** screen or the `health.bat` result, the time, the exact message |

## 7. Open items

Everything that is not finished or not as agreed (for example BitLocker not available, a Warning left in **System health**, a test visit left in the Audit Log).

| # | Open item | Who | By when |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |
| 4 | | | |
| 5 | | | |

## 8. Signatures

We confirm that the system was installed, that the parallel run result in section 2 is accepted, that the training in section 3 is done, that the backup and the test restore in section 4 are proven, and that the items in section 5 were handed over.

| | Name | Title | Date | Signature |
|---|---|---|---|---|
| **Admin office head** | | | | |
| **Noted by: Commanding Officer (CO)** | | | | |
| **Handed over by: developer** | | | | |

&nbsp;

Form kept by: ______________________________  Place: ______________________________
