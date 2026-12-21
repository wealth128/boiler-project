# Recovery guide: the server PC died

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | Any computer technician. You do not need to know this system or write code. The custodian stays with you. |

> **Not yet tried on a real PC.** The steps come from the install and restore programs and their messages. They must be proven once on a spare PC ([spare-PC test](../handover/spare-pc-test.md), line 18.1) before the hospital depends on them.

Use this guide when the server PC will not start, its disk is broken, or it was stolen. The result is a new server with all the data up to the last backup.

| Your case | Go to |
|---|---|
| The server PC is dead | Parts 1 to 6 |
| The server works, you want to move to a new PC | Part 7 |
| The server's name or IP address changed | Part 8 |
| The PC works but the system does not | Not this guide. Run `health.bat` and see [Troubleshooting](troubleshooting.md). |

**What is lost:** every visit written in after the last backup (made every night at 02:00). The offices write those again from paper.

---

## Part 1. Before you touch anything

1. Tell the offices to start the [Downtime procedure](downtime-procedure.md), part B.
2. **Do not erase, format or reinstall the old server.** Its disk may still hold data from after the last backup. If the PC starts, or the disk can be read in another PC, call the developer before you go on.
3. Collect these things:

| ☐ | You need | Where |
|---|---|---|
| ☐ | A replacement PC: Windows 10 or 11 64-bit, 4 GB memory or more, 10 GB free disk or more, a network cable | |
| ☐ | The **handover USB** with the installers and `census-system-<date>.zip` | CO or hospital IT head |
| ☐ | The **sealed envelope** (Windows account of the backup folder, and other passwords) | See [Start here](start-here.md) |
| ☐ | The **backups**: the backup PC's shared folder, or the weekly USB drive, folder `census-backups` | |
| ☐ | The old server's name and IP address | The address card beside an office PC |
| ☐ | [Requirements](../handover/requirements.md) and [Deployment steps](../handover/deployment-steps.md), printed | |

If the system was updated after the handover, use the **newest** `census-system-<date>.zip`. An older one may not fit the data.

---

## Part 2. Make the backup safe

**This part protects the only copy of the data. Do not skip it.**

A backup is two files with the same date and time in the name:

| File | Holds |
|---|---|
| `patient_census_YYYY-MM-DD_HHMMSS.sql` | All the data |
| `patient_census_files_YYYY-MM-DD_HHMMSS.zip` | The logo and the signature pictures |

1. Open the backup folder on the backup PC. If it is gone too, use the weekly USB drive.
2. Find the **newest** pair made **before** the server died. Write it down:

| | |
|---|---|
| **Backup to restore** (the `.sql` name) | `patient_census_____________________.sql` |
| Size of the `.sql` (it must not be 0) | |

3. **Copy that pair to a second place**: another USB drive, or another folder that is **not** `census-backups`. Check that the sizes are the same.

> **Why this matters.** The install in Part 4 makes a new backup in the backup folder. Each nightly or install backup also **deletes backup files older than 30 days** from that folder. If the server was dead for a month, or you use an old USB copy, the file you need could be deleted. Your second copy cannot.

---

## Part 3. Prepare the new PC

Follow [Requirements](../handover/requirements.md), Part 1, "Step by step", steps 1 to 9. In short:

1. Windows updates, never sleep, **High performance** power plan.
2. Set the **correct date and time**. A wrong date can make the system delete good backups.
3. If you can, give the new PC the **same name and the same IP address** as the old server. Then the office PCs need no change. The old server must be off.
4. Install the Visual C++ Redistributable, then Laragon **Full**. Check PHP 8.4.1 or newer, the seven extensions and OPcache.
5. Open Laragon once and click **Start All**. Leave it running.
6. Unzip `census-system-<date>.zip` so that `C:\census\system\artisan` exists. There must be **no** `.env` file in `C:\census\system`.
7. From the new PC, open the backup folder (for example `\\BACKUP-PC\census-backups`). Make an empty text file in it, then delete it.

![Backup PC shared folder opened from the server](../screenshots/custodian-backup-share-open.png)

If the backup PC is gone too, use a second disk in the new PC, for example `D:\census-backups`. Copy the backup pair from Part 2 into it.

---

## Part 4. Install the empty system

Follow [Deployment steps](../handover/deployment-steps.md), Part B (steps 10 to 32). It shows every question and the right answer. For a recovery, note these:

1. Right-click `C:\census\system\scripts\windows\install.bat`. Choose **Run as administrator**.
2. **MySQL root password:** this is a new MySQL, so the old password does not work here. Press Enter at the first question, then choose a new password (at least 12 characters). Write it on a new sheet for the sealed envelope.
3. **Backup folder:** type the same folder as before, with forward slashes, for example `//BACKUP-PC/census-backups`.
4. **Admin and System Admin usernames:** press Enter for both. These two accounts are temporary. The restore brings the real accounts back.
5. The two **temporary passwords**: write them down, but you will not need them after Part 5.
6. Wait for "OK  The task ran a real backup and it worked."
7. **HTTPS:** read the lines after "Making the HTTPS certificates...". With the same backup folder it says "OK  The hospital certificate authority was taken from the backup folder. Office PCs that trusted it before need nothing." Good: the office PCs keep working with no warning. If it says "NEW  A hospital certificate authority was made ..." instead, the copy in the backup folder (`https-ca`) was not found: every office PC must run the new `trust-certificate.bat` once (Part 8).

![install.bat requirements check, all OK](../screenshots/custodian-install-requirements-ok.png)

**Check:** `https://localhost/` on the new PC shows the **Log in** page with a lock. Do not let anyone use it yet: it is empty.

---

## Part 5. Put the data back

> **Do not just pick number 1.** The list shows the newest backup first. **Number 1 is now the empty backup that the install made a few minutes ago.** Pick the file name you wrote down in Part 2.

1. Check that your backup pair is still in the backup folder. If not, copy it back from your second copy.
2. Right-click `restore.bat`. Choose **Run as administrator**.
3. Read the list. Find the **file name from Part 2**. Check its date. Type its number. Press Enter.
4. The window shows "Backup file", "Taken", "Size" and "Pictures". **Check the date again.** It must say "The backup files are complete and the mysql program works."
   - "This backup file is incomplete. Choose another one.": nothing was changed. Start again at step 2 with the next older backup.
5. Type `RESTORE` (capital letters). Press Enter.
6. Type the new MySQL root password from Part 4.
7. Wait. It makes a safety backup, loads the data, puts the pictures back and signs everyone out.
8. At the end it says "Restore finished. Everyone must log in again." and shows a small table. Write it down:

| | Shown by `restore.bat` | What the Admin expects |
|---|---|---|
| Patients | | |
| Visits | | |
| Users | | |
| Last encoded visit | | |

**Check:** "Last encoded visit" is shortly before the date of the backup. **If Patients and Visits are 0, you restored the empty backup.** Nothing is lost: do Part 5 again and pick the right file.

**If the restore stops with an error,** the system stays closed ("Under maintenance") on purpose. Take a photo. The window prints the next steps. See [Troubleshooting](troubleshooting.md), entry 26.

---

## Part 6. Check, then open the system again

1. Right-click `health.bat`, **Run as administrator**. No line may say `PROBLEM`, except **Last backup**: the restored data only knows the old server's backups, so that line can be a Problem until step 7.
2. On the new PC open `https://localhost/`. The Admin logs in with their **own old password**, the one from before the server died. The temporary passwords from Part 4 no longer work.
   - If the Admin forgot it: [Troubleshooting](troubleshooting.md), entry 7.
3. The Admin opens **Patient Records** and looks at the last visits, then one closed month in **Reports**. The numbers must match the printed report of that month.
4. The Admin opens **Hospital settings**. The logo and the signatures must be there.
5. Open the system from **each office PC**. If the address changed, do Part 8.
6. Restart the new server. Do not log in on it. After 5 minutes open the system from an office PC again.
7. In **Backups**: click **Run backup now**, then **Run test restore now**, then **Copy to USB**. The red or yellow bars that came back with the old data go away. Run `health.bat` again: now no line may say `PROBLEM`.
8. The offices write the visits **from after the last backup** and the visits from the downtime on the downtime sheet. The Admin imports them ([Downtime procedure](downtime-procedure.md), part C).
9. Put the new MySQL root password in the sealed envelope. Destroy the old sheet.
10. Keep the second copy from Part 2 for one month, in a locked place. Then delete it.
11. The old server's disk holds patient data. When everything works for a week, have it wiped or destroyed. Write down who did it and when.

**HTTPS.** The new server uses the hospital certificate from the backup folder, so the office PCs need nothing and show no warning. If an office PC shows "Your connection is not private", see [Troubleshooting](troubleshooting.md), entries 36 and 37. If the new server has a different name or IP address than the old one, do Part 8.

| Recovery record | |
|---|---|
| Date and time the old server died | |
| Backup restored (file name) | |
| Date and time the system was open again | |
| Technician (name, signature) | |
| Admin checked the numbers (name, signature) | |

---

## Part 7. Moving to a new server on purpose

The old server still works, so nothing needs to be lost.

1. Choose a time when no office writes in visits. Tell everyone.
2. Do Parts 3 and 4 on the new PC while the offices still use the old one. Give the new PC another name and IP address for now.
3. Ask everyone to log out. On the old server's system, the Admin clicks **Backups** > **Run backup now**. Wait for the green message and **write down the file name**. This is the backup to restore.
4. On the old server, run `uninstall-tasks.bat` (type `YES`). The old system stops, so nobody can write a visit into it by mistake. The data stays on its disk.
5. Do Part 5 on the new PC with the file name from step 3, then Part 6.
6. Switch the old server off. Give the new PC the old IP address, or do Part 8.
7. Keep the old PC for one week without using it. Then have its disk wiped: it holds patient data.

---

## Part 8. The server's name or IP address changed

The system works with any name or address, but the server certificate (HTTPS) holds the name and the addresses, and the shortcuts on the office PCs hold the name.

1. On the server, open a Command Prompt and type `ipconfig`. Write down the **IPv4 Address**. Type `hostname` and write down the name.
2. On the server, right-click `renew-cert.bat`, **Run as administrator**. It makes a new server certificate with the new name and addresses and restarts the web server. Wait for "OK  https://localhost/ shows the login page with the new certificate". (Without it the browsers show a certificate warning, [Troubleshooting](troubleshooting.md) entry 37.)
3. Copy the new `system\for-office-pcs` folder to the USB stick. On **every** office PC run `trust-certificate.bat` from it once (as administrator). It makes a new desktop shortcut **Patient Encoding and Reports** with the new name. (If the installation said "NEW  A hospital certificate authority was made", this step is needed on every office PC anyway.)
4. On one office PC open the new shortcut, or `https://<server name>/`. If it does not open, try `https://<IP address>/`.
5. Change the address card beside each PC, the [Custodian card](custodian-card.md) and [Start here](start-here.md).
6. Ask the network person to keep this IP address fixed for the server.

If the **backup PC** has a new name or address, the backups fail: see [Troubleshooting](troubleshooting.md), entry 15.
