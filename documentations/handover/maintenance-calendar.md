# Maintenance calendar

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The System custodian, the Admin, the System Admin and the technician, after the handover |

How to do each task is in the [Operations guide](../custodian/operations-guide.md). The custodian's own tasks are also on the one-page [Custodian card](../custodian/custodian-card.md).

## What the system does by itself

| When | What |
|---|---|
| Every day 01:30 | Clears expired temporary data |
| Every day 02:00 | Backup to the backup folder, kept 30 days |
| Every day 04:30 | Archives and removes Audit Log entries older than 1 year |
| 1st of the month, 03:00 | Test restore of the latest backup |
| Every day 8:00 PM | Everyone is signed out on their next click |

The server PC and the backup PC must be **switched on day and night** for this.

## What people do

| When | Task | Who |
|---|---|---|
| **Every day** | Look for a red bar. Open **System health**. | Admin / custodian |
| **Every week** | **Backups** > **Copy to USB**. Keep the USB in another room. | Admin / custodian |
| **Every month** | **Backups**: **Test restore** says "Passed on ..." with a date in this month | Admin / custodian |
| | Close last month in **Reports** when the report is checked | Admin |
| | Look through **User Accounts**: deactivate people who left | Admin / System Admin |
| | Look through the **Audit Log** for unusual deletes | Admin |
| | Check the free disk space of the server and the backup PC | Technician |
| **Every 3 months** | Download the downtime template again. Copy it to every office PC, print 2 blanks for each office. | Admin / custodian |
| | Run **Run backup now**, then install the Windows updates on the server and restart it. Open the system from an office PC afterwards. | Technician |
| | Test the UPS | Technician |
| **Every year** | Practise the [Recovery guide](../custodian/recovery-guide.md) on a spare PC | Technician with custodian |
| | Go through **Dropdown Lists** with the office | Admin |
| | Check that the names and phone numbers on the [Custodian card](../custodian/custodian-card.md) and in [Start here](../custodian/start-here.md) are right | Custodian |
| | Check that the sealed envelope is complete and up to date | CO or hospital IT head |

## When something changes

| What happens | Do this | Who |
|---|---|---|
| A person leaves or moves | Deactivate the account **the same day** | Admin / System Admin |
| A new person starts | Make an account. Never share one. Give the manual chapter. | Admin / System Admin |
| The Admin, the Commanding Officer or a title changes | Change **Prepared by** or **Noted by** in **Hospital settings**. Closed months keep the old names. | Admin |
| A dropdown list changes | Download the downtime template again | Admin / custodian |
| The Windows password of the backup account changes | Run `install.bat` again and type the new password | Technician |
| The server's name or IP address changes | [Recovery guide](../custodian/recovery-guide.md), Part 8 (it includes `renew-cert.bat` and `trust-certificate.bat` on the office PCs) | Technician |
| System health warns about the **HTTPS certificate** (60 days before it ends; a yellow bar from 30 days before) | Run `renew-cert.bat` on the server. The office PCs need nothing. About every 2 years and 3 months. | Custodian or technician |
| A new office PC, or Windows reinstalled on one | Run `trust-certificate.bat` on it once, from the `for-office-pcs` USB stick | Custodian |
| The developer brings a new version | [Operations guide](../custodian/operations-guide.md), *Update to a new version* | Custodian with technician |

<!-- pagebreak -->

## Record sheet

Print one for each quarter. Write the date and your initials.

| Week | Copy to USB done | Any red bar this week? What was done |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |
| 4 | | |
| 5 | | |
| 6 | | |
| 7 | | |
| 8 | | |
| 9 | | |
| 10 | | |
| 11 | | |
| 12 | | |
| 13 | | |

| Month | Test restore passed on | Users checked | Audit Log checked | Disk space checked |
|---|---|---|---|---|
| 1 | | | | |
| 2 | | | | |
| 3 | | | | |

| Once this quarter | Date | By |
|---|---|---|
| New downtime template on every office PC | | |
| Windows updates on the server | | |
| UPS tested | | |
