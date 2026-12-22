# Operations Guide

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The System custodian (an Admin-office person, no IT knowledge needed) and the technician who helps them |

Other custodian documents: [Start here](start-here.md) · [Custodian card](custodian-card.md) · [Troubleshooting](troubleshooting.md) · [Recovery guide](recovery-guide.md) · [Downtime procedure](downtime-procedure.md) · [Requirements](../handover/requirements.md)

## How to use this guide

This guide tells you how to look after the server PC. You do not need to type commands. Almost everything is a file you double-click, or a button in the system.

**Words used in this guide** (each is explained once, here):

| Word | Meaning |
|---|---|
| **Server PC** | The one computer that holds the system and the patient data. It stays switched on in a locked room. |
| **Office PC** | Any other computer. It opens the system in a browser. |
| **Backup PC** | The second computer that keeps the backup files. Its shared folder is the backup folder. |
| **Custodian** | You: the person in the Admin office who looks after the system every day. |
| **Technician** | A computer technician (hospital IT or the developer). They can open the Windows tools and type commands. |
| **Red bar / yellow bar** | A coloured bar at the top of every page that the Admin sees. Red means something failed. Yellow means a reminder. See *The Admin warning bars*. |

**Who does what.** Steps marked **(Custodian)** need no IT knowledge. Steps marked **(Technician)** are for the technician. If you are the custodian and a step says **(Technician)**, write down what you see and call them.

**Where the details are.**
- A problem to solve: [Troubleshooting](troubleshooting.md).
- The server PC died: [Recovery guide](recovery-guide.md).
- One page to stick next to the server: [Custodian card](custodian-card.md).

---

## The double-click files

They are in the folder `system\scripts\windows\` on the **server PC**. Always use them on the server PC itself, never on an office PC.

![The folder system\scripts\windows on the server PC, with the double-click files](../screenshots/custodian-server-bat-files.png)

| File | What it does | When to use it | Who |
|---|---|---|---|
| `install.bat` | Sets up the system on a new server PC. Run again on a server that already works, it only re-checks and repairs. It never deletes data and never makes new accounts. | First install, a replacement server, after the Windows password of the backup account changed, after `uninstall-tasks.bat`, or when [Troubleshooting](troubleshooting.md) says so. | Technician (custodian with the technician at hand) |
| `health.bat` | Checks that everything works. It prints the same list as the **System health** page. | **First thing to do when "the system is not working".** Also once a week if you like. | Custodian |
| `update.bat` | Puts a new version of the system in place. It takes a backup first. | Only when the developer gives you a new `system` folder. | Custodian with the technician at hand |
| `restore.bat` | Puts a backup back. **Everything encoded after that backup is lost.** | After a broken server, or to practise. | Technician |
| `reset-admin-password.bat` | Gives the Admin a new temporary password. | The Admin forgot their password. | Custodian |
| `uninstall-tasks.bat` | Removes the automatic task, the two Windows services and the firewall rules. The system stops working until `install.bat` is run again. It never touches your data. | **Only when the technician tells you to.** | Technician |
| `renew-cert.bat` | Makes a new server certificate for HTTPS and restarts the web server. The office PCs need nothing. | System health says the certificate ends soon or expired, or the server's name or IP address changed (see *HTTPS*). | Custodian |
| `trust-certificate.bat` | Makes **an office PC** trust the hospital certificate and puts a shortcut to the system on its desktop. It is **not** in this folder: `install.bat` puts it in `system\for-office-pcs`, which you copy to a USB stick. | Once on every office PC, and on every new office PC (see *HTTPS*). | Custodian |

Three more files are in the same folder (`_common.bat`, `_services.bat`, `run-scheduler.bat`, plus some `.ps1` files and the folder `office-pc`, from which `install.bat` makes `for-office-pcs`). **Do not open them.** The other files and the Windows task use them.

### How to run a file

1. On the server PC, open the folder `system\scripts\windows\`.
2. Right-click the file. Choose **Run as administrator**.
3. Windows asks "Do you want to allow this app to make changes?". Click **Yes**.
4. A black window opens and writes lines. Read them. Do not click inside the window while it is working.

If you only double-click, the window says:

"THIS FILE MUST BE RUN AS ADMINISTRATOR."

and tells you to close it, right-click the file and choose "Run as administrator". Nothing was changed. Do it again with a right-click.

### What the window means when it ends

The last lines are always:

"Finished." (it went well) or "Something needs attention (code 1). Read the messages above." followed by "Details are saved in storage\logs\scripts.log"

and then:

"Press any key to close..."

**"Press any key to close..." means the work is over and the window is only waiting for you.** It waits so you have time to read. Press any key (the space bar is fine) and the window closes. Nothing else happens after that. Do not close the window with the X before you read it. If it said "Something needs attention", take a photo of the screen first (see *What to write down before you call*).

During some files the window also stops earlier and says "Press any key when ..." (for example during the first install, when you must start or stop Laragon). That is a different wait: do what the line asks, then press a key.

**Where the record is.** Every file writes a line when it starts and when it ends to `system\storage\logs\scripts.log`. Passwords are never written there.

### install.bat (first install, or repair)

The steps are in *First install* below. What you see, in order:

1. The window checks this PC. Every line is " OK   ..." or " FIX  ...". A FIX line has a "What to do:" line under it. Nothing is changed while there is a FIX. The window says "N item(s) need attention. Nothing was changed on this PC." Fix it, run the file again. (The window names `documentations\handover\requirements.md`. That is the document [Requirements](../handover/requirements.md).)
2. When everything is fine it says "This PC has everything the install needs."
3. It asks you to start Laragon once, then to close it. Then it makes the HTTPS certificates ("Making the HTTPS certificates..."), sets up the Windows services, the scheduler task, the firewall rules, and runs one real backup.
4. At the end it prints the address for the office PCs. It starts with `https://`. Under it, the window says where the folder `for-office-pcs` is: each office PC runs `trust-certificate.bat` from it once (see *HTTPS*).

### health.bat (the check)

It prints one line for each check:

| What you see at the start of the line | Meaning |
|---|---|
| "OK" | Fine. |
| "WARNING" | The system works, but something needs attention soon. A line "What to do: ..." follows. |
| "PROBLEM" | Something is wrong. A line "What to do: ..." follows. |

If there is at least one Problem, the last line says "There is at least one problem. Fix it, then run this again." and the window ends with "Something needs attention (code 1)." Each check is explained in [Troubleshooting](troubleshooting.md), part *System health: every check*.

![health.bat: the list of checks, all OK](../screenshots/custodian-health-bat.png)

### update.bat

The steps are in *Update to a new version* below.

### restore.bat

The steps are in *Restore after a broken server* below.

### reset-admin-password.bat

The steps are in *The Admin forgot their password* below.

### uninstall-tasks.bat

It lists what it will remove and asks you to type YES. Anything else cancels ("Cancelled. Nothing was removed."). After it, **there is no database service, no web server, no automatic backup and no 8 PM sign-out.** Run `install.bat` to put them back.

---

## What runs by itself

Once the install is done, you do not start or stop anything.

| What | How it runs | What you may see |
|---|---|---|
| **Database (MySQL)** | Windows service **CensusMySQL** | Starts with Windows, with nobody logged in. Windows restarts it by itself after a crash (3 tries, one minute apart). |
| **Web server (Apache)** | Windows service **CensusApache** | The same. It shows the system to the office PCs. |
| **Scheduler** | Windows task **Census - Scheduler**, every minute, with nobody logged in | It starts the jobs in the next table. If it stops, the red bar "Automatic tasks are not running" appears. |
| **Firewall rules** | **Census - Web (local network only)** and **Census - Block MySQL from outside** | The web ports are open to the hospital network only: 443 (HTTPS) and 80 (it only sends the browser on to `https://`). The database port is blocked from outside. |

> **Never click Start All in Laragon on this server. The system starts by itself.**
> Laragon is only used once, at the first install. If someone clicks Start All, Laragon tries to start its own copy of MySQL and Apache and they fight with the services for the same ports. If that happened: in Laragon click **Stop All**, then **Exit**, then see *After a restart the site does not open* in [Troubleshooting](troubleshooting.md).

**The jobs the scheduler runs** (all times are Philippine time, Asia/Manila):

| When | Job | What it does |
|---|---|---|
| Every minute | Heartbeat | Saves "I am running". If this is more than 5 minutes old, the red scheduler bar shows. |
| Every 15 minutes | Import-files clean-up | Deletes uploaded downtime files that waited too long. |
| Every day 01:30 | Cache clean-up | Deletes expired remembered reports and locks. Nothing to do for you. |
| Every day 02:00 | **Backup** | Backs up the database and the pictures (*Backups* below). |
| Every day 04:30 | **Audit log clean-up** | Archives and removes audit entries older than 1 year (*Audit log: kept for 1 year* below). |
| 1st of every month, 03:00 | **Test restore** | Tests that the latest backup can really be loaded. |

**The 8:00 PM sign-out is not a scheduled job.** It happens at the next click of each person (see *The 8:00 PM sign-out*).

**To see the services (Technician or Custodian):**
1. Press the Windows key, type `Services`, press Enter.
2. Look for **CensusMySQL** and **CensusApache**. Both must say **Running** and **Automatic (Delayed Start)**.
3. If one is stopped, right-click it and choose **Start**. Start CensusMySQL first.

![The Windows Services app: CensusMySQL and CensusApache running](../screenshots/custodian-services-app.png)

**To see the scheduler task (Technician):** press the Windows key, type `Task Scheduler`, press Enter. Open **Task Scheduler Library**. The task **Census - Scheduler** must be enabled and its "Last Run Result" must be "The operation completed successfully. (0x0)".

![Task Scheduler: the task Census - Scheduler](../screenshots/custodian-task-scheduler.png)

**To restart the whole server:** restart Windows the normal way. Wait about 3 minutes (the services start "delayed"). Then open the system from an office PC. Nobody has to log in on the server PC.

**After a power failure:** see *Power failure or server restarted* in [Troubleshooting](troubleshooting.md).

---

## First install

You need: the server PC with everything in [Requirements](../handover/requirements.md) installed (Visual C++ Redistributable, Laragon Full with PHP 8.4.1 or newer and MySQL 8), the `system` folder copied onto it, the MySQL root password, and the backup folder on the backup PC.

1. On the server PC, open the `system\scripts\windows` folder.
2. Right-click `install.bat`. Choose **Run as administrator**. Click **Yes**.
3. If it says it cannot find Laragon's `php.exe`, open the Laragon folder, then `bin`, then `php`, then the newest `php` folder (`php-8.4` or newer). Copy the full path of `php.exe` and paste it in the window. PHP 8.4.1 or newer is needed.
4. The window first checks this PC against the requirements list and prints OK or FIX for each item. If anything says **FIX**, nothing has been changed yet. Do what the line says (details in [Requirements](../handover/requirements.md)), then run `install.bat` again.
5. Next the window asks you to open Laragon and click **Start All** (MySQL must run for the install). Do it, then press any key. This is the only time you use Start All.
6. Answer the questions. The MySQL root password is typed hidden. It is used once and never saved. If MySQL has no root password yet, you must set one now (see *About the MySQL root password* below). For the backup folder, see *About the backup folder* below.
7. If a line says **FIX**, do what the line says. Then run `install.bat` again.
8. When asked for the Admin and System Admin names, type them. The window then shows two **temporary passwords, once**. Write them down and put them in the sealed envelope. They cannot be shown again.
9. The window now asks you to **close Laragon**: click **Stop All**, then Exit. Do it, then press any key. The install then makes the HTTPS certificates (see *HTTPS*), makes MySQL and Apache Windows services, sets them to start with Windows and restart after a crash, makes the web server show the system over HTTPS (port 443, while port 80 only sends browsers on to `https://`), and checks that `https://localhost/` shows the login page and that `http://localhost/` jumps there. If a file Laragon should have made is missing, it says so and tells you what to do (usually: open Laragon once, click Start All, then Stop All, close it, and run `install.bat` again).
10. If the backups go to the backup PC, Windows asks for the Windows account that can write there, and its password. Type them. **Use an account whose password never expires**, made only for this job. If its password is changed later, backups stop until you run `install.bat` again and type the new password.
11. The install then runs one real backup through the automatic task and shows whether it worked. It must say "The task ran a real backup and it worked."
12. At the end the window prints the address for the office PCs, for example `https://CENSUS-SERVER/`. Write it on a card next to each office PC. It also prints the same address with the server's number (for example `https://192.168.1.20/`): use that one if the name does not work. Below them it prints where the folder `for-office-pcs` is (`system\for-office-pcs`).
13. Copy the folder `for-office-pcs` to a USB stick. On **each office PC**, run `trust-certificate.bat` from it once (see *HTTPS*, *A new office PC*). It makes the browser trust the server and puts the shortcut **Patient Encoding and Reports** on the desktop.
14. Double-click `health.bat` (as administrator). Every line must say OK. A Warning is fine for now (see *Right after the first install* below). A Problem needs fixing.
15. From one office PC, open the shortcut and log in with the Admin's temporary password. The browser shows a lock and no "Not secure". The system asks for a new password.

**Right after the first install,** System health shows these Warnings until the first night has passed:
- **Audit log clean-up** says "The clean-up of old audit entries has not run yet. It runs every day at 04:30." It turns OK after 04:30.
- **Test restore of backups** says "No test restore has been done yet." Open **Backups** and click **Run test restore now**.
- **Copy to USB** says "No backup has been copied to a USB drive yet." Do the first *Copy to USB*.

(The install writes `LOG_LEVEL=warning` itself, so **Speed settings** no longer says "The log level is debug." on a new server. A server installed before that: run `install.bat` again once.)

**About the backup folder.** The install asks for the backup folder. It is saved as `BACKUP_PATH` in the settings file (`.env`). Use one of these:
- **A shared folder on the backup PC**, for example `//BACKUP-PC/census-backups`. This is the best choice.
- **A second disk inside the server**, for example `D:/census-backups`.

**Never use only the server's main disk (C:).** If that disk breaks, the backups break with it. Type the folder with **forward slashes** (`/`), not backslashes. The install makes the folder if it can and checks that it can write a file there. A shared folder on another PC must be switched on and reachable, or the backup fails and a red bar shows.

**About the MySQL root password.** A new Laragon starts with no root password. The install notices this and makes you choose one before it goes on: type it twice (nothing shows), at least 12 characters. When it says "Write this in the sealed envelope.", write it down and put it in the sealed envelope. Nobody else needs it, and it is never saved on the PC. You will need it for `update.bat` and `restore.bat`. If it is ever missing, System health shows a Problem for "MySQL root password".

Running `install.bat` again on a server that already works is safe. It only re-checks and repairs. It never deletes data and never creates new accounts.

---

## Daily, weekly and monthly checks

**Every morning (Admin or custodian, 1 minute):**
1. Log in. Look for a red bar at the top. A red bar means the last backup or the test restore failed, the audit log clean-up failed, or automatic tasks are not running. Tell the technician the same day. A yellow bar means the weekly USB copy or the monthly test restore is overdue.

   **The x only hides a warning. It comes back tomorrow (yellow) or at your next sign-in (red) until the problem is fixed.** Closing a bar never fixes or marks anything. The **Backups** and **System health** pages always show the full status.
2. Open **System health** (left menu, under Administration). Every line should say OK. One line is **Audit log clean-up**: OK means it ran in the last 2 days. Another is **Speed settings** (see *Speed settings* below).

**The custodian's tasks in one place** (the one-page [Custodian card](custodian-card.md) copies this):

| How often | Task |
|---|---|
| Daily | Log in, look for a red bar, open **System health**. The x on a bar only hides it until tomorrow (yellow) or your next sign-in (red). |
| Weekly | Plug the USB into the **server PC**, click **Copy to USB** on **Backups**. |
| Monthly | Check that **Test restore** on **Backups** is green (Passed). |
| Every 3 months, and every time the lists change (a new rank, branch or diagnosis) | In **Patient Records > Import**, click **Download template**. Copy the new file to every office PC (replace the old one) and print a fresh copy for each office. See *When the system is down*. |

**Every week (Admin or custodian, 2 minutes):**
1. Go to the **server PC** and plug the USB drive into it. It must be the server, not your office PC.
2. On your own PC, open **Backups** and click **Copy to USB**. Choose the drive, click **Copy to USB** again.
3. Wait for the green message: "Copied ... to E: (... MB). Store the USB in another room." The weekly USB copy is marked as done by itself.
4. Unplug the drive and keep it in another room or a locked cabinet.

If it says "No USB drive found", the drive is in the wrong PC or is not ready. Plug it into the server, wait a few seconds and click **Look again**. Other messages are in [Troubleshooting](troubleshooting.md), entry *Copy to USB says it cannot copy*. The USB keeps the newest 8 backups. Nothing is downloaded to the office PC.

**Every month (Admin or custodian, 1 minute):** the system tests the latest backup **by itself** on the 1st at 03:00. Open **Backups**. Under **Backup care**, "Test restore" must say **Passed** with a date in the last month. A yellow reminder "The monthly test restore is overdue" means it has not passed for 35 days: click **Run test restore now**. A red bar "The automatic test restore failed. Tell IT." means call the technician and see [Troubleshooting](troubleshooting.md), entry *Red bar: the test restore failed*. The **System health** line "Test restore of backups" shows the same.

**Every month (Technician):** check free disk space on the server and the backup PC. A restore on a spare PC is now only needed to practise, for example once a year or after moving to a new server.

**After updating from an older version:** run `install.bat` once as administrator. It creates the MySQL account `census_restore_test` (rights on the scratch database `patient_census_restore_test` only) and saves its password in `.env`. It asks for the MySQL root password once. Until then, the test restore says "The test restore account is not set up".

---

## Backups

**What is backed up, and when.** Every day at **02:00** the system makes one backup. It is **two files** in the backup folder:

| File | Holds |
|---|---|
| `patient_census_YYYY-MM-DD_HHMMSS.sql` | All the data: patients, visits, users, lists, audit log, saved month reports. |
| `patient_census_files_YYYY-MM-DD_HHMMSS.zip` | The pictures: the hospital logo and the signature pictures. |

A backup counts only when **both** files were written. The system keeps **30 days** of backups. Older ones are deleted by themselves, by the date in the file name. It never deletes the audit archive files (see *Audit log: kept for 1 year*).

**Backup files hold all patient data.** They are never downloaded to an office PC. They stay in the backup folder and on the USB drive.

**The folder `https-ca` in the backup folder** holds a copy of the hospital certificate (`census-ca.crt`) and its secret key (`census-ca.key`). `install.bat` puts it there once. A new server takes it from there, so the office PCs need nothing (see *HTTPS*). **Do not delete it.** The 30-day clean-up never touches it, and **Copy to USB** never copies it (the key must not travel on a USB drive). Keep the backup folder shared with the server's backup account only, as it already must be for the patient data.

### The Backups page

**Backups** (left menu, under Administration) is for the Admin only.

![Backups page: Status, Backup care and the backup history](../screenshots/admin-backups.png)

| Part of the page | What it shows or does |
|---|---|
| **Status** | A red message if the last backup or the test restore failed. **Last successful backup** (date and both file names with sizes), **Next scheduled run** ("daily at 02:00"), **Backups kept** (30 days), **Backup folder**. |
| **USB copy** and **Test restore** lines under Status | "Last done <date> by <name>" and the button **Mark USB copy done** or **Mark test restore done**. Use these only if you did the job another way. **Copy to USB** and the test restore mark it for you. |
| **Backup care** | **Test restore** (last result and the button **Run test restore now**) and **Copy to USB** (the button **Copy to USB**). |
| **Backup history** | Every backup run, newest first: Started, Finished, Status (Success or Failed), Files, Size, Error. |
| Button **Run backup now** (top right) | Asks "Run a backup now? It may take a minute." Click **Run backup now** to confirm. When it works, a green message says "Backup finished: ..., and the pictures zip, ...". When it fails, a red message says "Backup failed: ...". |

**Run backup now** is safe to use any time, for example before a big change. Only one backup, test restore or USB copy can run at a time. If another one is running, the page says "A backup is already running." Run backup now, Run test restore now and Copy to USB together are limited to 6 clicks a minute.

### Copy to USB

![Copy to USB: choose the drive plugged into the server PC](../screenshots/admin-backups-usb-copy.png)

1. Plug the USB drive into the **server PC**.
2. On **Backups**, under **Backup care**, click **Copy to USB**. A window "Copy the latest backup to USB?" opens.
3. Wait for "Looking for USB drives…". Choose the drive under **USB drive**. (If it says "No USB drive found...", plug the drive into the server PC, wait a few seconds, click **Look again**.)
4. Click **Copy to USB**.
5. The server copies the latest backup (both files, and the newest audit archive file) into a folder `census-backups` on the drive, checks that the sizes match, and keeps only the newest 8 backups there.
6. The green message "Copied ... to E: (... MB). Store the USB in another room." means it is done and marked.

Only removable USB drives are listed. The server's own disk, network drives and the backup drive never are. Other files on the USB are never touched.

### Test restore

On the **1st of every month at 03:00**, and whenever the Admin clicks **Run test restore now**, the system loads the latest backup into a scratch database, `patient_census_restore_test`, and compares the number of patients, visits, users and closed months with the numbers saved when the backup was made. **Your real data is never touched.** The scratch database is deleted afterwards. A pass records "Test restore" as done ("System (automatic)" or the Admin's name). A failure shows a red bar until a later test passes.

Click **Run test restore now**, then **Run test restore now** again to confirm. It may take a few minutes and no backup can run meanwhile. When it works: "Test restore passed: the latest backup loads and the record counts match."

---

## The Admin warning bars

The Admin sees red and yellow bars at the top of every page. **Only the Admin sees them.** Encoders, the System Admin and the Viewer do not.

![The Admin's warning bars: a red bar and a yellow bar at the top of a page](../screenshots/admin-warning-bars.png)

| Colour | Text on the bar | Means | What to do |
|---|---|---|---|
| **Red** | "Automatic tasks are not running (no backup, no 8 PM sign-out). Tell IT." + link **Open System health** | The scheduler has not saved its "I am running" time for more than 5 minutes, or never did. There is no automatic backup. (The 8 PM sign-out itself still happens at the next click.) | [Troubleshooting](troubleshooting.md), entry *Red bar: Automatic tasks are not running* |
| **Red** | "The last backup failed. Tell IT." + link **Open Backups** | The latest backup run failed. | Entry *Red bar: the backup failed or is missing* |
| **Red** | "No successful backup has been recorded yet. Tell IT." | No backup has ever worked. | The same entry |
| **Red** | "No successful backup since 25-Oct-2026 02:00. Tell IT." (the date and time of the last good backup) | The last good backup is more than 26 hours old. | The same entry |
| **Red** | "The automatic test restore failed. Tell IT." (or "The test restore failed. Tell IT." when the Admin ran it) | The latest test restore failed. | Entry *Red bar: the test restore failed* |
| **Red** | "Audit log clean-up failed: ..." (then the reason) | The 04:30 clean-up could not write its archive file. Nothing was deleted. | Entry *Red bar: Audit log clean-up failed* |
| **Yellow** | "The weekly USB copy is overdue (last: 14-Oct-2026). Plug the USB into the server and click "Copy to USB" on Backups." | No USB copy for more than 8 days (or never: "last: never"). | Do the weekly *Copy to USB*. Entry *Yellow bar: the weekly USB copy is overdue* |
| **Yellow** | "The monthly test restore is overdue (last: 14-Sep-2026). Open Backups and click "Run test restore now"." | No passed test restore for more than 35 days (or never). | Click **Run test restore now**. Entry *Yellow bar: the monthly test restore is overdue* |
| **Yellow** | "The HTTPS certificate ends on 25-Mar-2029 (in 30 days). Tell IT to run renew-cert.bat on the server." + link **Open System health** | The server certificate ends within 30 days. | Run `renew-cert.bat` on the server (see *HTTPS*). |
| **Red** | "The HTTPS certificate expired on 25-Mar-2029. Browsers show a warning. Tell IT to run renew-cert.bat on the server." + link **Open System health** | The server certificate has ended. Browsers show "Your connection is not private". | Run `renew-cert.bat` now. Entry *The certificate expired* in [Troubleshooting](troubleshooting.md) |

**How the bars behave:**
- On the **Backups** page the backup bars are not repeated: the page shows the same messages in full under **Status**. The scheduler bar and the HTTPS certificate bar still show there.
- On the **System health** page the bars have no x.
- **The x hides a bar in your browser only. Nothing changes on the server.** A yellow bar comes back the next day. A red bar comes back the next time you sign in. Any bar comes back at once if its text changes. Closing a bar never fixes a problem and never marks a job as done.
- A bar can take up to **1 minute** to appear or to go away. It goes away at once after a backup, a test restore, a USB copy, a clean-up, or the scheduler running again.
- A fresh server shows the red "No successful backup has been recorded yet." bar and the two yellow bars until the first backup, the first USB copy and the first test restore are done.

---

## System health

**System health** (left menu, under Administration) lists 18 checks. Each is **OK**, **Warning** or **Problem**.

![System health: problems first, then warnings, then OK](../screenshots/admin-system-health.png)

- The top line says "N problems, N warnings" and one of: "Everything is working." / "The system works, but something needs attention soon." / "Something is wrong. Tell IT."
- Problems come first, then Warnings, then OK. The columns are **Check**, **Result**, **What we found** and **What to do**.
- The **Show** list (All, Problems, Warnings, OK) filters the list. **Check again** runs the checks again.
- The technician can run the same checks on the server with `health.bat`.

Every check, its Problem or Warning, and what to do is in [Troubleshooting](troubleshooting.md), part *System health: every check*.

---

## Audit log: kept for 1 year

Every day at 04:30 the system removes audit log entries older than 1 year. **Before it deletes anything, it writes them to a file** in the backup folder (`BACKUP_PATH`), named `audit-archive_YYYY-MM-DD.csv.gz`, and checks the file. Then it adds one entry, **Old audit entries archived and removed**, with the count and the dates. Nobody can delete audit entries by hand: there is no button for it.

- The archive files are small. **Keep them.** The 30-day backup cleanup never deletes them. **Copy to USB** also copies the newest one.
- Open an archive file with a program that reads `.csv.gz` (for example 7-Zip, then Excel). The details column holds the old and new values as JSON.
- If the archive cannot be written (backup folder missing, disk full), **nothing is deleted** and the Admin sees a red bar: "Audit log clean-up failed: ...". It tries again the next night and the bar goes away after a run that works. See [Troubleshooting](troubleshooting.md).
- The clean-up never runs while a backup, a test restore or a USB copy is running. It waits for the next night. That is not an error.
- **Data Privacy:** Confirm the 1-year audit retention with the hospital's Data Protection Officer; the archive files keep older entries if needed.

The **Audit Log** page says under its title "Entries older than 1 year are removed automatically (archived to the backup folder)." and its **From** date cannot go older than the retention date.

---

## The 8:00 PM sign-out

- **Everyone is signed out every day at 8:00 PM (Asia/Manila).** It happens at each person's **next click** after 8:00 PM, not at exactly 8:00. They see the login page with the message "Your session ended at 8:00 PM. Please log in again." and log in again.
- There is **no idle time-out**. A person stays signed in all day until they click **Log out** or until 8:00 PM.
- It does **not** need the scheduler. It works even if the red scheduler bar shows.
- A restart of the server **does not** sign people out. A restore does (everyone must log in again). So does a new password for that person.
- It is normal for a person who works past 8:00 PM to be asked to log in again. Their last saved work is not lost.
- The time is set by `SESSION_DAILY_CUTOFF` in `.env` (default 20:00). Do not change it without the Admin office's agreement.

---

## Logs

A log is a text file the system writes to explain a problem. It is for the technician. You never need to read it.

| File (in `system\storage\logs\`) | What it holds | How long |
|---|---|---|
| `laravel-YYYY-MM-DD.log` | The system's problems and errors, one file for each day. | 30 days. Older files are deleted by themselves (`LOG_DAILY_DAYS=30` in `.env`). |
| `scripts.log` | One line each time a double-click file starts and ends. | Kept. It grows very slowly. |
| `install.log` | What `install.bat` did. | Kept. |
| `backup-test.txt`, `backup-test.code` | Only present during the install's test backup. | Deleted right after. |

**What is never in a log:** passwords, password hashes, the application key (`APP_KEY`) and the database passwords. The system removes them from every line, even if an error message repeats them. Scripts never write passwords either.

**Other places** (Technician): Windows **Event Viewer**, Windows Logs, Application (for a service that will not start); Apache's own error log in the Laragon folder `bin\apache\...\logs\error.log` (when the login page does not show), and its request log `census-access.log` in the same folder: one line per page, with the address **without** the part after `?`, so no search text or patient name is ever written there (Step 7h-3).

**When you call for help,** do not copy a log file out of the hospital. Tell the technician the date, and they read it on the server.

---

## The theme (light or dark)

At the right end of the top bar there is a sun or moon button: **Switch to dark theme** / **Switch to light theme**. Click it to change the look of the system.

- The choice is kept **in that browser on that PC**, not in the person's account. Two people on the same PC and browser share it. It never changes the look for other people.
- **Settings > Appearance** has three choices: **Light**, **Dark** and **System** (follow the PC).
- **Print, PDF and Excel are always light**, whatever you chose.
- A PC that looks dark (or light) by mistake: click the sun or moon button.

---

## Update to a new version

**Prepare (Custodian, the day before):**
1. Ask the developer for the new `system` folder (on a USB drive). It must **not** contain a `.env` file or a `storage` folder with your data.
2. Choose a quiet time, outside encoding hours. The offices cannot use the system for a few minutes.
3. Tell the offices when it will happen.
4. Check that the backup PC is on and its shared folder opens. The update takes a backup first, and **stops without changing anything if the backup fails**.
5. Have the **sealed envelope** with the MySQL root password at hand.
6. Check that **System health** shows no Problem.

**Update:**
1. Copy the new files over the old ones on the server. **Keep** the `.env` file and the `storage` folder. Do not delete them or replace them.
2. Right-click `update.bat`. Choose **Run as administrator**.
3. The window says "Backing up first..." and then "Backup saved: ...". If the backup fails, it says "The backup failed, so the update was stopped: ..." and "Nothing was changed." Fix the backup first (see System health), then run it again.
4. It asks "MySQL root password (typed hidden, used only now, never saved)". Type it. Nothing shows while you type. Press Enter.
5. It says "The system is now in maintenance mode." The office PCs show "Under maintenance" and "The system is being updated. Please try again in a few minutes." Then "Migrations done (N run)." and "Caches rebuilt."
6. It ends with "Update finished. Version 1.0.0 is running ..." Press any key to close.
7. Double-click `health.bat`. Every line must be OK (or the same Warnings as before). **System version** shows the new version.
8. Log in from one office PC and open one report.

**If the update stops with an error.** The window says "The update failed: ..." and "The system is STILL IN MAINTENANCE MODE. Office PCs cannot use it." **This is on purpose**, so nobody works on a half-updated system. Then:
1. Take a photo of the screen. Do not run `update.bat` again.
2. Call the technician. The window already prints their two ways back, under "Next steps (tell IT):".
3. **(Technician)** Either fix the problem and bring the site back with `php artisan up`, or undo the update with `php artisan census:restore <backup file name>` (the file named in the window). Run both in the `system` folder. PHP is not on the Windows path on this server: the full path of `php.exe` is the one line in `system\scripts\windows\php-path.txt`.

If the update says "A backup is already running. Try again in a few minutes. Nothing was changed.", wait and run it again.

---

## Restore after a broken server

**Anything encoded after the last backup is lost. It must be encoded again from paper.** For the full step-by-step with a replacement PC, see the [Recovery guide](recovery-guide.md). In short:

1. **First copy the last good backup (the `.sql` and the `.zip`) to a second place**, for example a USB drive: the install's own backup deletes files older than 30 days from the backup folder. Then set up a replacement PC the same way as a first install (see *First install*). Give it the **same backup folder** as the old server.
2. Make sure the backup PC is on and the shared folder opens.
3. Right-click `restore.bat`. Choose **Run as administrator**.
4. It lists the backups, newest first, with numbers. Type the number of the newest backup **made before the old server died**. Press Enter. (Enter on its own cancels.) **On a replacement PC this is not number 1:** number 1 is the empty backup that `install.bat` just made. Choose by the date in the file name.
5. It shows the backup's date and size and checks that the files are complete. Type `RESTORE` to confirm.
6. It asks for the MySQL root password (hidden), takes a safety backup of what is there now, loads the backup and the pictures, and signs everyone out.
7. At the end it shows "Restore finished. Everyone must log in again." with the number of patients, visits and users, and the date of the last encoded visit. Check them with the Admin. They must match what the Admin expects.
8. Tell the office PCs the address again if it changed.

If there is no picture file for that backup, the window warns you. The logo and signature pictures then have to be added again in **Hospital settings**.

If the restore stops half-way, the site stays in maintenance mode on purpose and the window prints the way back (see *Update to a new version*, "If the update stops with an error": the same two ways).

The backup file does not hold the rows of three throwaway tables: remembered reports (`cache`), locks (`cache_locks`) and login sessions (`sessions`). Their structure is in the file, so after a restore the tables are there, empty. Everyone logs in again, and the first report of each period is counted again. Nothing of value is lost. This keeps the backup file from growing with old rows. Every night at 1:30 AM the system also deletes the expired rows of the `cache` and `cache_locks` tables by itself. There is nothing to do.

---

## "The system is not working"

1. Do not restart anything yet.
2. On the server PC, right-click `health.bat` and choose **Run as administrator**.
3. Read each line. A line that says PROBLEM has a "What to do:" line below it. Do exactly that.
4. Run `health.bat` again. Repeat until there is no Problem.

| If the health check says | Usually it means | Do this |
|---|---|---|
| Database not connected ("The system cannot reach the database.") | The MySQL service is stopped | Open the Windows Services app, right-click **CensusMySQL**, Start. **Do not use Start All in Laragon.** If it will not start, call the technician. |
| Automatic tasks are not running | The Windows task "Census - Scheduler" is missing or stopped | Run `install.bat` again. It re-creates the task. |
| Backup failed or too old | The backup PC is off, the shared folder is not reachable, or the disk is full | Switch the backup PC on, open its shared folder from the server, free some space. |
| Disk space low | The server disk is nearly full | Free space. Do not delete anything inside the `system` folder. |
| Everything is OK but offices cannot open the page | The Apache service is stopped or the firewall changed | Services app: right-click **CensusApache**, Start. Run `install.bat` again to re-create the site file and the firewall rules. |
| Backups fail after someone changed a Windows password | The task "Census - Scheduler" still has the old password | Run `install.bat` again and type the new password. |

If `health.bat` itself says "The system is not installed on this PC yet (there is no .env file).", you are on the wrong PC or the `.env` file is gone. Do not run `install.bat` on a server that has real data without calling the technician first.

If you still cannot fix it, see [Troubleshooting](troubleshooting.md). If that does not help either, write down what `health.bat` shows (take a photo of the screen) and call the technician.

### What to write down before you call

1. The **time** and what you clicked just before.
2. The **exact words** of the message or the bar (take a photo).
3. A photo of the **System health** page, or of the `health.bat` window.
4. Which PC it happens on (server or an office PC), and whether it happens on others.
5. What you already tried.

---

## The Admin forgot their password

1. Do this **on the server PC itself**, not from an office PC. Nobody else should watch the screen.
2. Right-click `reset-admin-password.bat`. Choose **Run as administrator**.
3. It shows the Admin account's name and username. It asks "Set a new password for this account?". Press Enter to confirm (or type `no` to stop).
4. It asks "New password" and then "Type the new password again". Nothing shows while you type. The password needs at least 8 characters, with letters and numbers.
5. It says "Password changed ... Give the new password to the Admin privately." Give the new password to the Admin **in person**, not by phone message or chat.
6. The new password is temporary. The Admin must choose their own right after logging in ("Choose your new password"). This also unlocks the account if it was locked, and signs the Admin out everywhere.

The System Admin can reset other people's passwords in the system. Only this file can reset the Admin's.

---

## Moving to a new server

For a server that died, use the [Recovery guide](recovery-guide.md). To move on purpose:

1. Keep the old server switched on until the new one works, if you can.
2. Prepare the new PC as in [Requirements](../handover/requirements.md) (fixed IP address, never sleeps, Windows updated, Visual C++ and Laragon Full installed). Open Laragon once, click Start All, then Stop All, so it makes its settings files.
3. Copy the `system` folder to the new PC. Do **not** copy the old `.env` file. The install makes a new one.
4. Run `install.bat` (see *First install*). Write down the two temporary passwords.
5. Run `restore.bat` with the last backup of the **old** server (see *Restore after a broken server*). It is not number 1 in the list: number 1 is the empty backup the install just made.
6. Run `health.bat`. Everything must be OK.
7. Give the new server the old server's fixed IP address, or tell every office PC the new address.
8. After one week with no problems, wipe the old server's disk. It holds patient data.

**HTTPS on the new server.** With the same backup folder, `install.bat` takes the hospital certificate from the folder `https-ca` there ("The hospital certificate authority was taken from the backup folder. Office PCs that trusted it before need nothing."), so the office PCs need nothing. It makes a server certificate with the new server's own name and IP addresses. If the new server has a **different name**, the desktop shortcuts on the office PCs still point to the old name: run `trust-certificate.bat` from the new `for-office-pcs` folder on each office PC once (it makes a new shortcut), or give the new server the old name. If you changed the name or IP address **after** the install, run `renew-cert.bat`.

---

## When the system is down

The printed, step-by-step version for the offices is the [Downtime procedure](downtime-procedure.md). This is what the Admin and the custodian must know.

**Do this NOW, while everything works. It cannot be done during the downtime.**
1. Log in as Admin. Open **Patient Records**, then the **Import** tab.
2. Click **Download template**. You get `census-downtime-template_YYYY-MM-DD.xlsx`.
3. Copy the file to **every office PC** that encodes (for example on the Desktop, in a folder called "Downtime"). Print the **Visits** sheet and the **How to fill** sheet on paper for each office.
4. Download it again every 3 months and whenever a list changes. The lists inside the file (branches, ranks, diagnoses) are copied from the system on the day you download it. An old file still works (unless a new version of the system changed the columns, then the import says so), but a rank added later is missing from its dropdowns. The office writes it under "Other (specify)" instead.

**During the downtime (the offices):**
1. Open the template on the office PC, or take the printed sheet. Write **one row for each patient seen**, with the real time the patient was seen.
2. Fill the columns marked *. Leave **Age** blank. For a returning patient write the Patient ID if known. Otherwise leave it blank.
3. Write your own name in **Written by**.
4. Do not change the column names, add columns or merge cells. If the sheet is on paper, someone types it into the **Visits** sheet afterwards.
5. Save the file with a clear name, for example `ER-2026-11-03.xlsx`, and give it to the Admin. Use a USB stick or the office PC, never e-mail. The file holds patient data.

**When the system is back (the Admin):**
1. **Patient Records > Import**. Under "2. Upload the filled file", choose the file and click **Upload and check**.
2. Read the preview. Every row is **OK**, **Warning** or **Error**, with the row number of the file and the reason in plain words.
   - **Error:** the row cannot be imported (a required value is missing, a bad date, a month that is closed, a name not on the list, a Patient ID that does not match...). Fix the file and upload it again. Rows with errors are never imported.
   - **Warning:** the row can be imported and you decide. "Will be linked to P-000012" means a patient with the same name and birthdate exists: tick **Save as a new patient instead** only if it is a different person. "Possible duplicate visit" is not ticked by default.
3. Click **Import N visits** and confirm. The chosen rows are saved together: all or none.
4. Open **Patient Records** to check the visits (they show **Imported** and **Written by**). They count in the reports like any other visit.
5. Delete the file copies from the office PCs and the USB stick.

**A month that is already closed** does not accept visits. Reopen it first (Reports), import, then close it again. The system says "<Month> is closed. Reopen <Month> first."

**Imported the wrong file?** Under **Past imports**, click **Undo import**. All its visits (and the patients only that import created) go to Trash. Undo is refused while one of its visits is in a closed month.

**Good to know:**
- Limits: 2 MB and 2,000 rows in one file. A file with more rows (even data far below the last filled row) is refused, never cut: split it. Visits before January 2016 are not accepted. Old records (from before the system) can be imported the same way, see the [User manual](../users/user-manual.md), Chapter 2.
- The uploaded file is kept on the server for **one hour at most** (until you confirm or cancel), then deleted. A scheduled cleanup runs every 15 minutes, so nothing stays more than about 75 minutes. It is never in a backup.
- A file can be imported **once**. A second click on **Import**, or a second tab, says "This file was already imported." and saves nothing.
- While a month is being closed or reopened, an import (or an undo) waits a few seconds and then asks you to try again. A month closed after the preview refuses the whole import.
- CSV files: in Excel choose **CSV UTF-8**. An ordinary Windows Excel "CSV" is also read correctly (PEÑA stays PEÑA), but `.xlsx` is best.
- Only visits written during a downtime can be imported. Old Google Sheets history is not imported.
- Problems with a file: [Troubleshooting](troubleshooting.md), entry *The import says no*.

---

## HTTPS

The system is opened with **https://** (for example `https://CENSUS-SERVER/`). The browser shows a **lock** next to the address. What is typed (also passwords and patient names) travels across the hospital network scrambled, so another PC on the network cannot read it. Port 80 (`http://`) only sends the browser on to `https://`, so an old `http://` shortcut still works.

![The Log in page over https: the lock next to the address, no "Not secure"](../screenshots/custodian-https-lock.png)

**How it works.** There are two certificates. Both are made by `install.bat` (with the command `php artisan census:certificate`), on the server, with no internet and no IT.

| Part | What it is | Where it is | How long it lasts |
|---|---|---|---|
| **The hospital certificate** (a "certificate authority") | The hospital's own stamp. Each office PC trusts it once, with `trust-certificate.bat`. | On the server: `system\storage\app\https\census-ca.crt` and its key `census-ca.key`. A copy in the backup folder, `https-ca`. | 10 years |
| **The server certificate** | Proves to the browsers that this is the real server. It carries the hospital's stamp, the server's name, `localhost` and the server's IP addresses. | `system\storage\app\https\server.crt` and its key `server.key` | 825 days (about 2 years and 3 months) |
| **The folder `for-office-pcs`** | `trust-certificate.bat`, the hospital certificate (`census-ca.crt`), `server-address.txt`, `find-server.ps1` (used by the .bat) and `READ-ME.txt`. **Nothing secret.** | `system\for-office-pcs` on the server. Made again by `install.bat` and `renew-cert.bat`. | |

**The two key files are secret.** With `census-ca.key` or `server.key` someone could pretend to be the server. Only Administrators and the web server can open the folder `storage\app\https` (`install.bat` sets this). Never copy the keys anywhere else, never e-mail them. The copy in the backup folder is protected like the backups.

### A new office PC (Custodian)

1. Copy `system\for-office-pcs` from the server to a USB stick once. Keep the stick with the custodian card.
2. On the office PC, open the folder on the USB stick. Right-click `trust-certificate.bat`. Choose **Run as administrator**. Click **Yes**.
3. The window says "OK  This PC trusts the hospital certificate (Chrome and Edge).", then "OK  https://census-server/ opens with no warning." and "OK  Desktop shortcut "Patient Encoding and Reports" opens https://census-server/". If Firefox is installed it also says "OK  Firefox uses the same list. Close Firefox and open it again once."
4. Press any key to close. Open the new desktop shortcut **Patient Encoding and Reports**. The Log in page shows a lock and no "Not secure".

Running it again is safe. If the window says "NOTE  The system did not answer just now.", the certificate is installed anyway: check that the server is on and the PC is on the hospital network, then try the shortcut. If the browser still says "Not secure", see [Troubleshooting](troubleshooting.md), entry 2.

![trust-certificate.bat on an office PC: three OK lines](../screenshots/custodian-trust-certificate.png)

### Renewing the server certificate (`renew-cert.bat`)

**You do not need to do anything for about 2 years** (the server certificate lasts 825 days, about 2 years and 3 months). There is no button for it in the system: it is a double-click file on the server PC.

**When:** System health shows a Warning on **HTTPS certificate** 60 days before the server certificate ends ("The server certificate ends on 25-Mar-2029, in 60 days."). From 30 days before, the Admin also sees a yellow bar. Once it has ended the bar is red and the browsers show a warning instead of the Log in page. Also after the server's **computer name or IP address changed** (System health then shows a Problem: "This server is now called ..." or "The certificate does not have this server's address ...").

1. On the **server PC**, open the folder `C:\census\system\scripts\windows\` (the folder of the other double-click files).
2. Right-click `renew-cert.bat`. Choose **Run as administrator**. Click **Yes**.
3. Wait about a minute. It says "OK  A new server certificate was made (you asked for a new one)." with the end date and the names, then "OK  CensusApache restarted" and "OK  https://localhost/ shows the login page with the new certificate". At the end it says "Finished." and "Press any key to close...". Press any key.
4. **The office PCs need nothing**: they trust the hospital certificate, and that stays the same.
5. Open **System health**: **HTTPS certificate** is OK again. The yellow bar goes away at once.

If the window says "Something needs attention", take a photo of the screen and see [Troubleshooting](troubleshooting.md), entry 38.

After a **new computer name**, the desktop shortcuts on the office PCs still point to the old name. Run `trust-certificate.bat` from the new `for-office-pcs` folder on each office PC once: it makes a new shortcut.

**Another name for the server (Technician).** If IT gives the server a second name on the network (for example `census-server`), add it to `.env` as `HTTPS_EXTRA_NAMES=census-server` (several names separated by commas), run `php artisan optimize`, then `renew-cert.bat`.

### A new server

With the same backup folder, `install.bat` takes the hospital certificate from the folder `https-ca` there: "OK  The hospital certificate authority was taken from the backup folder. Office PCs that trusted it before need nothing." Only when there is no copy does it make a new one: "NEW  A hospital certificate authority was made (valid 10 years). Every office PC must run trust-certificate.bat once." Then do exactly that, with the new `for-office-pcs` folder.

### Ten years after the first install

The hospital certificate itself lasts 10 years. A server certificate never lasts longer than the hospital certificate, so in its last years System health asks for `renew-cert.bat` sooner. In the hospital certificate's last month, `renew-cert.bat` makes a new hospital certificate ("NEW  A hospital certificate authority was made ...") and every office PC must run the new `trust-certificate.bat` once.

### What not to do

- **Never click "Advanced" and "Continue" (or "Proceed") on a certificate warning.** The warning means this PC does not trust the server yet, or the certificate is wrong or ended. See [Troubleshooting](troubleshooting.md), entries 2, *Wrong name or number in the certificate* and *The certificate expired*.
- Do not delete the folder `storage\app\https` on the server or `https-ca` in the backup folder.
- Do not give the office PCs anything but the `for-office-pcs` folder. The key files never leave the server and the backup folder.

---

## Security settings in the server file (`.env`)

These are set once at install and are checked by **System health** ("Safe settings"). **(Technician)** Change them only with the technician, then run `php artisan census:install --repair` to rebuild the caches.

| Setting | Value on the hospital server | What it does |
|---|---|---|
| `APP_ENV` | `production` | Turns off developer tools. With `production` the system has no `/storage/...` address and no developer pages at all. |
| `APP_DEBUG` | `false` | A server error shows the plain "Something went wrong" page. Never a stack trace, SQL or file path. If this is `true`, **System health** shows a red problem. |
| `SESSION_SECURE_COOKIE` | `true`. `install.bat` writes it (with HTTPS). `false` only on a development PC that runs on plain `http://`. | With `true` the browser sends the login cookie only over HTTPS. **Never set it to `true` on plain HTTP: nobody could log in.** If it is `false` on the server, System health shows a Warning on **HTTPS certificate**. |
| `APP_URL` | `https://` and the server's computer name, for example `https://census-server`. `install.bat` writes it. | The server's own address. Pages and redirects use the address the browser typed, so the name or the IP address both work. |
| `HTTPS_EXTRA_NAMES` | Empty, or other names IT gave the server, separated by commas (for example `census-server`) | They are added to the server certificate. After a change: `php artisan optimize`, then `renew-cert.bat`. |

Always on, not settable (so a wrong value in `.env` cannot weaken them):
- The login cookie is **HttpOnly** (page scripts cannot read it) and **SameSite=Lax** (other sites cannot use it).
- Every page carries the headers `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin` and a `Content-Security-Policy` that allows scripts, fonts and pictures from the system itself only. When a page is opened over HTTPS it also carries `Strict-Transport-Security` (one year, this server only). Over plain HTTP the header is not sent, because a browser ignores it there.
- The hospital logo on the login page is sent without a cookie or a session. Opening the login page of a signed-out visitor still starts the login session, but the logo picture itself does not.
- The log files (`storage/logs`) hide passwords, password hashes, the `APP_KEY` and the database passwords, even if an error message repeats them.

An account locks after **5 wrong passwords** and stays locked until the Admin or the System Admin unlocks it (**User Accounts > Unlock**). There is no "Forgot password" link: the Admin or System Admin sets a new temporary password (**Reset password**).

If an office PC shows a blank page after an update and the browser console mentions "Content Security Policy", **(Technician)** run `php artisan census:update` again (the page files and the server must be the same version) and tell the developer.

---

## After a report change: rebuild the saved copies

**You only need this when the developer tells you to.** It is not needed on a new server, where no month has been closed yet.

When a month, quarter or year is closed, the system saves its report as a copy, so the submitted numbers never change. If a later update changes how a report is made up (the developer will say so), the old copies are still in the old shape. The command `census:rebuild-snapshots` counts every saved copy again in the new shape. The names, titles and signature pictures that were saved with each period are kept exactly as they were.

**(Technician, or the custodian with the technician at hand)**
1. On the server PC, open a Command Prompt as administrator in the `system` folder. PHP is not on the Windows path on this server: use the full path of `php.exe`, which is the one line in `system\scripts\windows\php-path.txt`.
2. Type `php artisan census:rebuild-snapshots` and press Enter.
3. It shows how many saved copies there are and how many are in an older shape ("Saved copies: N (closed months, quarters and years). In an older report version: N."). It asks "Type REBUILD to continue". Type `REBUILD` and press Enter. Anything else changes nothing.
4. It says "Rebuilt N saved copies at report version N." The **Audit Log** shows one entry, **Saved report copies rebuilt**, with the number.

If it says a month is being closed or reopened, nothing was changed. Wait a minute and run it again. If it fails halfway, nothing is changed: all copies are rebuilt together or none.

---

## Speed settings

**System health** checks these on the line **Speed settings**. OK means all are in place. A Warning means the system works but is slower than it should be. `install.bat` and `update.bat` already do the server side; this section is for the technician when that line is not OK.

| What the line says | Result | Meaning |
|---|---|---|
| "OPcache on, caches built, log level warning." | OK | Everything is in place. |
| "OPcache is off." | Warning | PHP is slow because it reads every program file again on every click. |
| "The config cache is not built." ("config" is replaced by "route" or "event", or by a list such as "config, route", for the caches that are missing) | Warning | The Laravel caches are not built. |
| "The log level is debug." | Warning | The log writes many lines on every click. |
| "The Vite development file public/hot is present." | **Problem** | A developer file is on the server. Pages look for a developer server and **do not load**. |

For a Warning the page says "Tell IT: see "Speed settings" in the operations guide (OPcache in php.ini, then "php artisan optimize")." For the Problem it says "Tell IT: delete the file public\hot in the system folder (it is only for developers), then reload the page."

| Setting | On the hospital server | Why |
|---|---|---|
| OPcache | On, with the `php.ini` lines below | Without it PHP reads and compiles about 1,500 program files on every click. |
| Laravel caches | Built: `php artisan optimize` (config, routes, views and events) | `install.bat` and `update.bat` build them. Run `php artisan optimize` again after any change to `.env`. |
| `APP_DEBUG` | `false` | Also a safety setting (see *Security settings in the server file*). Debug mode is slower too. |
| `LOG_LEVEL` | `warning` (never `debug`) | `debug` writes many lines on every click. `install.bat` writes `warning`. On a server installed before it did, run `install.bat` again once: it changes `debug` to `warning`. |
| `public\hot` | Must **not** exist | It is a developer file. If it is there, pages look for a developer server and do not load. System health shows a **Problem**; delete the file. |
| Windows power plan | **High performance** (see below) | On "Balanced", Windows moves background programs such as the web server to the slow, power-saving cores of the processor. On the developer's laptop this made every page 2 to 4 times slower. |

### The High performance power plan

The web server and the database run as Windows services with no window. On the "Balanced" power plan, newer processors move such programs to their slow power-saving cores, and every page gets 2 to 4 times slower. System health cannot see this. **Set the server PC to High performance once:**

1. On the server PC, press the Windows key, type `Power Options`, press Enter. (In Windows 11 you can also open Settings > System > Power & battery.)
2. Choose **High performance**. If it is not listed, click **Show additional plans**. In Windows 11 Settings, set **Power mode** to **Best performance**.
3. Click **Change plan settings** and set **Put the computer to sleep** to **Never**. The server must never sleep.

![Power Options on the server PC: High performance selected](../screenshots/custodian-power-options.png)

Do this again after Windows is reinstalled or the PC is replaced. It is on the list in [Requirements](../handover/requirements.md).

**OPcache lines for `php.ini`** (Laragon: Menu > PHP > php.ini). With PHP 8.4 also make sure the line `zend_extension=opcache` has no `;` in front; PHP 8.5 has OPcache built in.

```ini
[opcache]
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
opcache.save_comments=1
```

Restart the web server after changing `php.ini` (restart the **CensusApache** service, or restart the PC). `validate_timestamps=1` keeps an update simple: new program files are picked up within 2 seconds, no restart needed.

**Kept on purpose:** sessions and the cache stay in the database (`SESSION_DRIVER=database`, `CACHE_STORE=database`). The nightly clean-up at **1:30 AM** deletes expired cache rows; expired sessions are deleted by Laravel itself now and then (about 1 in 50 clicks), using the index on the sessions table. Nothing to do.

**Built pages and pictures:** the scripts and styles in `public\build` have a new name with every update, so browsers keep them for a year (`public\.htaccess`) and download them only once per update. The hospital logo is kept for a day and downloaded again only when a new logo is uploaded.

**The Admin bars are remembered for 60 seconds** (one small query on every page instead of seven). A bar can therefore take up to a minute to appear or go away. See *The Admin warning bars*.

**Normal times** on the server (production mode): an ordinary page answers in well under 0.3 seconds. A month's Excel file takes about 0.3 seconds, its PDF about 1.4 seconds. If it is much slower, see [Troubleshooting](troubleshooting.md), entries *Every page is slow* and *Report files are slow*.
