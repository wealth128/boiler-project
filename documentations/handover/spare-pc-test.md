# Spare-PC test sheet: the Windows scripts and the server care

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The developer or technician who proves the install, update, restore, reboot, backup and USB steps on a spare PC before the real server |

Pest cannot test `.bat` files, a real Laragon, a real restore or a real USB drive. Do this on a **spare PC or VM** with Windows. **Never use the real server, and never your own development PC** (a restore deletes the database). Print this sheet on A4 and fill in the **Result** column by hand.

**What to write in Result:** `Pass`, or `Fail`, then the **date**, your **initials** and the **exact text on the screen** when something fails. Example: `Fail 27-10 EA "FAILED to start CensusApache"`.

The `.bat` files and the commands `census:install`, `census:update` and `census:restore` were only tested with fakes, away from a real Laragon. **Expect to find small problems in sections 1, 2, 8 and 9.** Fix each one, then repeat the lines that failed. The test is done when every line passes.

Related documents: [requirements.md](requirements.md) (what to install first), [deployment-steps.md](deployment-steps.md) (the same steps on the real server), [../custodian/operations-guide.md](../custodian/operations-guide.md), [../custodian/troubleshooting.md](../custodian/troubleshooting.md), [../custodian/recovery-guide.md](../custodian/recovery-guide.md).

## Tester and PC

| Tester | |
|---|---|
| **Name** | |
| **Date started / finished** | |
| **System version tested** (zip name or commit) | |

| PC | |
|---|---|
| **PC type** (real PC or VM, make and model) | |
| **PC name** | |
| **Windows version** | |
| **Laragon version** | |
| **PHP version / MySQL version** | |
| **IP address of the spare PC** | |
| **Office PC** (name, IP address) | |
| **Backup folder** (for example `\\BACKUP-PC\census-backups`) | |
| **Windows account for the backup task** (name only, never the password) | |
| **USB drive** (make, size, letter) | |
| **Certificate made on this PC** (yes / no, and the "Valid until" date it printed) | |
| **Office PC trusts the certificate** (yes / no, browser and version) | |

<!-- pagebreak -->

## Prepare

You need a second PC (an "office PC") on the same network, a place for backups (for example `\\BACKUP-PC\census-backups`) and a real USB drive.

| # | Do | Expect | Result |
|---|---|---|---|
| P1 | Also do section 0 (fresh Windows PC) once, before the rest. | Section 0 finished. | |
| P2 | Spare PC with Laragon installed. **Open Laragon once, Start All, Stop All, Exit.** | Laragon made `my.ini` and `httpd.conf`. | |
| P3 | Copy the built `system` folder to the spare PC (with `vendor` and `public\build`, no `.env`). | `system\artisan` exists. No `.env` file. | |
| P4 | Know the MySQL root password (Laragon's default is empty). | Known. | |
| P5 | A local Windows account for the backup task (password never expires) and the shared backup folder. | Account and folder ready. | |
| P6 | A real USB drive (a USB stick or USB disk, not a memory card in the PC). | Ready. | |

## 0. Fresh Windows PC with only the items from requirements.md installed

Use a clean Windows 10 or 11 64-bit PC or VM (a snapshot you can go back to is best). Install **only** what [requirements.md](requirements.md) Part 1 lists, in that order, from the handover USB. **No** Composer, Node.js or Git, and no internet.

| # | Do | Expect | Result |
|---|---|---|---|
| 0.1 | Fill in the "Version tested" column in [requirements.md](requirements.md) with the exact file names and versions you used (Visual C++ Redistributable, Laragon, PHP zip if you needed it). | Column filled in. | |
| 0.2 | Follow the "Step by step" list in [requirements.md](requirements.md) word for word. Write down each place you got stuck and each step that was unclear. Take the screenshots named in that page as you go (folder `documentations\screenshots`). | Every step worked as written. Notes: | |
| 0.3 | Copy the ready-to-install folder from the USB (built as in [requirements.md](requirements.md) Part 2). | It has `vendor\` and `public\build\`, and no `.env`, `node_modules` or `.git`. | |
| 0.4 | **Before installing Visual C++:** run `install.bat` as administrator. | FIX for the Visual C++ Redistributable ("Install vc_redist.x64.exe from the handover USB ..."), and **nothing changed** (no `.env`, no database, no services). Then install it, restart. | |
| 0.5 | With Laragon's PHP older than 8.4.1 (if it is): run `install.bat`. | FIX with "PHP is x.y.z. PHP 8.4.1 or newer is needed." and the pointer to "Adding PHP to Laragon". Follow that section, run again. | |
| 0.6 | Start another web server (or IIS) on port 80 and run `install.bat`. | FIX naming the program. Stop it. | |
| 0.7 | Turn off one PHP extension (for example `gd`) in Laragon and run `install.bat`. | After the requirements list, `census:install` says FIX for that extension. Turn it back on. | |
| 0.8 | With everything right, run `install.bat`. | The requirements list says OK for every item, ends with "This PC has everything the install needs." and the install goes on (continue with section 1). | |
| 0.9 | **No internet needed at any point.** | The PC was offline, and the install worked. | |
| 0.10 | Turn OPcache off in `php.ini` and run `install.bat`. | `census:install` says FIX "OPcache is on (opcache.enable)". Turn it on again. | |

<!-- pagebreak -->

## 1. Fresh install

| # | Do | Expect | Result |
|---|---|---|---|
| 1.1 | Double-click `install.bat` **without** administrator. | Plain message "THIS FILE MUST BE RUN AS ADMINISTRATOR". The window waits. A line in `storage\logs\scripts.log`. | |
| 1.2 | Right-click, Run as administrator. If Laragon is not on `C:`, the question for the `php.exe` path comes. Type a wrong path first, then the right one. | Wrong path: "That file does not exist. Try again." Right path: goes on. | |
| 1.3 | Read what the window says before the questions. | "Before you continue: MySQL must be running for the install." / "Open Laragon and click Start All". Do it, press a key. | |
| 1.4 | Answer the install questions (root password, backup folder, usernames). | The two temporary passwords are shown once, in a table. | |
| 1.5 | When the window asks to close Laragon (Stop All, Exit): leave Laragon open on purpose and press a key. | "Laragon is still running". Close it, press a key. | |
| 1.6 | Read the lines after that. | `bind-address=127.0.0.1` OK, the certificate lines (see 1.18), `00-census.conf` OK "(https on port 443, port 80 only sends browsers on to https://)", both services OK and started, "OK  https://localhost/ shows the login page" and "OK  http://localhost:80/ jumps to https://". | |
| 1.7 | Open `Laragon\bin\mysql\...\my.ini`. | It has `bind-address=127.0.0.1`. If the line was added, `my.ini.bak` exists. | |
| 1.8 | Open `Laragon\etc\apache2\sites-enabled\00-census.conf`. | It points to `...\system\public`. | |
| 1.9 | Windows **Services** app. | **CensusMySQL** and **CensusApache** are Running, Automatic (Delayed Start). Right-click, Properties, Recovery: first, second and subsequent failures say "Restart the Service". | |
| 1.10 | Open Laragon. Tick **nothing** back on. Do **not** click Start All. | Its auto-start options are off (Menu, Preferences: "Run Laragon when Windows starts" and "Start All automatically" unticked). | |
| 1.11 | Backup question: type the Windows account and password. | "OK  The task ran a real backup and it worked." A new `.sql` and `.zip` in the backup folder. | |
| 1.12 | Task Scheduler. | A task **Census - Scheduler**, every 1 minute, "Run whether user is logged on or not". | |
| 1.13 | Wait 3 minutes. Run `health.bat`. | The scheduler line (Automatic tasks (scheduler)) is OK. | |
| 1.14 | Firewall, Inbound rules. | **Census - Web (local network only)** (allow, ports 80 and 443, remote = local subnet) and **Census - Block MySQL from outside** (block, port 3306). | |
| 1.15 | Read the end of the window. | It ends with `https://<server name>/` and the IP addresses (all `https://`), the folder `...\system\for-office-pcs`, then "Finished." | |
| 1.16 | Open `storage\logs\scripts.log` and `install.log`. | They contain **no passwords**. | |
| 1.17 | Read the line `census:install` prints after the passwords ("Next: set up the Windows Task Scheduler task..."). | Note it: `install.bat` makes the task itself a minute later, so this line is misleading here. | |
| 1.18 | HTTPS: read the lines after "Making the HTTPS certificates...". | "NEW  A hospital certificate authority was made (valid 10 years)...", "OK  A new server certificate was made (there is none yet)." with "Valid until" about 825 days from today and the PC name, `localhost`, `127.0.0.1` and its IP addresses, "OK  A copy of the hospital certificate authority is in the backup folder (https-ca)...", "OK  The folder for the office PCs is ready: ...", "OK  Only Administrators and the web server can open ...\storage\app\https", "OK  This server trusts the hospital certificate." | |
| 1.19 | `.env` (open it, do not copy it anywhere). | `APP_URL=https://<pc name in small letters>`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`. | |
| 1.20 | Right-click `system\storage\app\https`, Properties, Security. | Only **Administrators** and **SYSTEM** are listed (no Users, no Everyone). The folder holds `census-ca.crt`, `census-ca.key`, `server.crt`, `server.key`. | |
| 1.21 | Open `system\for-office-pcs`. | `trust-certificate.bat`, `census-ca.crt`, `server-address.txt` (the PC name first, then the IP addresses), `find-server.ps1`, `READ-ME.txt`. **No `.key` file.** | |
| 1.22 | Open the backup folder. | A folder `https-ca` with `census-ca.crt` and `census-ca.key`. | |
| 1.23 | Open `00-census.conf` again. | A `<VirtualHost *:443>` with `SSLEngine on`, the two certificate files from `storage\app\https`, `SSLProtocol all -SSLv3 -TLSv1 -TLSv1.1`; a `<VirtualHost *:80>` with only the `RewriteRule` to `https://`. | |
| 1.24 | On the spare PC, open Chrome or Edge at `https://localhost/` and at `https://<pc name>/`. | The Log in page with a lock, no warning. Click the lock: the certificate is issued by **Patient Census Hospital CA**. | |
| 1.25 | Run `install.bat` a second time. | It says the server certificate "is still good until ... It was kept." and "The backup folder already has the copy ...". Everything still works. | |

**Failure paths (do once):**

| # | Do | Expect | Result |
|---|---|---|---|
| 1.F1 | Rename `my.ini` and run `install.bat` on a spare copy. | "A file that Laragon makes was not found" with "Open Laragon once, click Start All, then Stop All...". Rename it back. | |
| 1.F2 | Start another program on port 80 (or stop CensusApache and run IIS or another server) and run `install.bat`. | "FAILED to start CensusApache" and "Another program may be using port 80". | |
| 1.F3 | Type a backup folder that does not exist and cannot be made (for example `Z:/nothing`). | "Could not create or write to that folder. Check the path and the permissions, then try again." | |
| 1.F4 | At the root password, type a wrong password (when root has one). | An error from MySQL and the install stops with nothing changed. | |

<!-- pagebreak -->

## 2. Run again

| # | Do | Expect | Result |
|---|---|---|---|
| 2.1 | Run `install.bat` as administrator again. | "The system is already installed on this PC.", the safe re-check (`--repair`), **no** "Start All" prompt, no new accounts, no data change. | |
| 2.2 | Look at the services. | Services keep running (not recreated). The step "Checking that MySQL listens..." says OK. | |
| 2.3 | Count the task, the rules and the site file. | Task Scheduler still has exactly one Census - Scheduler task. Firewall has exactly one of each rule. `sites-enabled` still has one `00-census.conf`. | |
| 2.4 | Read the backup line. | The real backup through the task runs again and works. | |
| 2.5 | Run `install.bat` on a PC where `.env` has an `APP_KEY` and the database was dropped by hand. | It still says "already installed" and only repairs. It never makes a second set of accounts. | |

## 3. A real backup running as census_app (not root)

| # | Do | Expect | Result |
|---|---|---|---|
| 3.1 | Log in at `https://localhost/` as Admin (new password at first login), encode two test visits (made-up data only). | Both visits saved. | |
| 3.2 | Admin: **Backups**, **Run backup now**, confirm. | "Backup finished: ..." Success, a `.sql` and a `.zip` in `BACKUP_PATH`, both sizes shown. | |
| 3.3 | Check it ran as `census_app`: open `.env`. | `DB_USERNAME=census_app`. No root password was asked. | |
| 3.4 | Stop the backup PC (or rename the shared folder), **Run backup now**. | A failed run ("Backup failed: ...") and the red bar "The last backup failed ...". Put it back. | |
| 3.5 | Log off (do not shut down). Next morning look at the backup folder. | The 02:00 backup exists, made by the task with no one logged in. | |
| 3.6 | Click **Run backup now** and, while it runs, click it again in a second browser. | "A backup is already running." | |

<!-- pagebreak -->

## 4. Backups fail after a Windows password change

| # | Do | Expect | Result |
|---|---|---|---|
| 4.1 | Change the password of the Windows account the task uses. | Changed. | |
| 4.2 | Wait 2 minutes. Run `health.bat`, or click **Run backup now**. | `health.bat` shows a Problem for the scheduler or the backup, or the next Run backup now fails. (Task Scheduler shows a last result other than 0x0.) | |
| 4.3 | Run `install.bat` as administrator, type the account and the **new** password. | "OK  The task ran a real backup and it worked." | |
| 4.4 | Run `health.bat`. | All OK again. | |

## 5. Update

| # | Do | Expect | Result |
|---|---|---|---|
| 5.1 | Note the patient, visit and user counts. | Counts: patients ___ visits ___ users ___ | |
| 5.2 | Copy the same `system` files over the install (keep `.env` and `storage`). | Copied. | |
| 5.3 | Run `update.bat` as administrator. | A backup first ("Backing up first..."), maintenance mode, root password asked (hidden), site back. "Update finished. Version 1.0.0 is running ...". | |
| 5.4 | Compare the counts. Open the site and log in. | Counts are the same. | |
| 5.5 | Break the backup folder (rename it), run `update.bat`. | It stops before changing anything: "The backup failed, so the update was stopped: ..." and "Nothing was changed." Rename it back. | |
| 5.6 | Run `update.bat` with a wrong MySQL root password. | An error from MySQL, "Nothing was changed.", and the site is **not** in maintenance mode. | |

<!-- pagebreak -->

## 6. Restore of that backup (counts match)

| # | Do | Expect | Result |
|---|---|---|---|
| 6.1 | Note the counts and the date of the last visit. Run **Backups**, **Run backup now**. | Counts: patients ___ visits ___ users ___ last visit ___ | |
| 6.2 | Encode one more test visit (so the counts differ). | Saved. | |
| 6.3 | Run `restore.bat` as administrator. | A numbered list of backups, newest first, with sizes. | |
| 6.4 | Type `abc`, then a number that does not exist. | `"abc" is not a number. Nothing was changed.` and "There is no backup number N. Nothing was changed." | |
| 6.5 | Type the number of the backup from step 6.1. It shows the file's date and size. Type `RESTORE`. Give the root password. | "The backup files are complete and the mysql program works." Then the safety backup, maintenance mode, the database loads, "Pictures restored (N files).", caches rebuilt. | |
| 6.6 | Read the counts printed at the end. | They equal the counts from 6.1 (not the extra visit). The logo and signature pictures are back. | |
| 6.7 | Log in again (everyone was signed out). | The extra visit is gone. | |
| 6.8 | Open **Audit Log**. | An entry "System restored from a backup". | |

## 7. reset-admin-password.bat

| # | Do | Expect | Result |
|---|---|---|---|
| 7.1 | Run it as administrator on the spare PC. It shows the Admin account and asks "Set a new password for this account?". Answer yes. Type two different passwords. | "The two passwords do not match." Nothing changed. | |
| 7.2 | Run it again with a good password. | "Password changed ... Give the new password to the Admin privately." | |
| 7.3 | Log in as Admin with it. | The forced "Choose your new password" step. | |
| 7.4 | Lock the Admin with 5 wrong passwords first, then run the file. | The account is unlocked ("Password changed and account unlocked"). | |
| 7.5 | Open **Audit Log**, then open `scripts.log`. | The Audit Log shows "Password reset", and `scripts.log` has no password. | |

<!-- pagebreak -->

## 8. Reboot with no one logged in (auto-start)

| # | Do | Expect | Result |
|---|---|---|---|
| 8.1 | Restart the PC. **Do not log in on it.** | Restarted. | |
| 8.2 | After 3 to 5 minutes, from the office PC open `https://<server name>/`. | The login page. (Delayed start can take a few minutes.) | |
| 8.3 | Log in at the office PC, encode a visit. Then log in on the spare PC and run `health.bat`. | `health.bat` is all OK (no Problem), and the scheduler line is fresh. Laragon is **not** running (check the tray). | |
| 8.4 | Cut the power (VM: power off), switch on, repeat 8.2 and 8.3. | Same as 8.2 and 8.3. | |
| 8.5 | Wait until the next 02:00, or check the day after a reboot. | The backup exists (the task also works with no one logged in). | |

## 9. Crash: a service restarts by itself

| # | Do | Expect | Result |
|---|---|---|---|
| 9.1 | Task Manager, Details, right-click **mysqld.exe**, End task. (Or in an administrator Command Prompt: `taskkill /F /IM mysqld.exe`.) | Ended. | |
| 9.2 | Wait and reload the site. | The site shows an error at first. Within about 1 to 2 minutes `mysqld.exe` is back and the Services app shows CensusMySQL Running. `https://<server name>/` works again. | |
| 9.3 | Do the same with **httpd.exe** (there are two processes: end both). | CensusApache comes back within about 1 to 2 minutes. | |
| 9.4 | Look at the test records. | Test records are still there (a crash can lose the last seconds of work: note anything encoded just before). | |

<!-- pagebreak -->

## 10. Office PC access

| # | Do | Expect | Result |
|---|---|---|---|
| 10.1 | On the office PC, **before** `trust-certificate.bat`, open `https://<server name>/`. | Chrome and Edge: "Your connection is not private" (`NET::ERR_CERT_AUTHORITY_INVALID`). Do **not** continue. | |
| 10.2 | Copy `for-office-pcs` to a USB stick. On the office PC double-click `trust-certificate.bat` **without** administrator. | "THIS FILE MUST BE RUN AS ADMINISTRATOR." Nothing changed. | |
| 10.3 | Right-click it, Run as administrator. | "OK  This PC trusts the hospital certificate (Chrome and Edge).", "OK  https://<server name>/ opens with no warning.", "OK  Desktop shortcut "Patient Encoding and Reports" opens https://<server name>/". With Firefox installed also "OK  Firefox uses the same list...". | |
| 10.4 | Close all browser windows. Open the desktop shortcut. | The Log in page with a lock, no "Not secure", in Chrome and in Edge (and Firefox after closing and opening it once). | |
| 10.5 | Type `http://<server name>/` in the address bar. | It changes by itself to `https://<server name>/`. | |
| 10.6 | Open `https://<server IP>/`. | The same page with a lock (the IP address is in the certificate). | |
| 10.7 | Run `trust-certificate.bat` a second time. | The same OK lines. Still one shortcut. Nothing breaks. | |
| 10.8 | Switch the server off (or pull the office PC's cable), run `trust-certificate.bat` again. | "NOTE  The system did not answer just now..." and the shortcut is still made. Put it back. | |
| 10.9 | Log in as each role, encode a visit, run a report, export PDF and Excel, open Print. | Each role sees only its own menu. The report, PDF, Excel and Print work over `https://`. | |
| 10.10 | Log in as the Admin. Open **Patient Records**, then a patient, then **Reports**. Click **Log out**. Press the browser's **Back** button five times. Do it in Chrome, Edge and Firefox (Step 7h-2). | Every time the Log in page with `/login` in the address bar, never an earlier page, a patient's name or a report. | |
| 10.11 | Log in as the Admin. In **Patient Records**, type a patient's last name in **Search**. Look at the address bar. Press **Refresh** (F5). Click **Log out**, press **Ctrl + H** (the browser's history list) and search it for that name (Step 7h-2). | The address shows `s=` and a long code, never the name. After Refresh the search box still has the name and the same rows. The history list has no entry with the name. | |
| 10.12 | On the office PC, in PowerShell: `curl.exe -skI https://<server name>/login` (Step 7h-3). | A line `Server: Apache` with no version and no `PHP`, and **no** line `X-Powered-By`. | |
| 10.13 | `curl.exe -sk -H "Host: made-up-name" https://<server IP>/login` | Only the text "This address is not one of this server's names. Use the address or desktop shortcut the custodian gave you." | |
| 10.14 | Log in as the Admin. Search a patient's last name on **Encode** and in **Patient Records**. Then on the server open `<Laragon>\bin\apache\httpd-...\logs\census-access.log` in Notepad and search it for that name (Step 7h-3). | Lines with `/patients/search` and `/records/visits`, but nothing after them: no `?q=`, no name. | |

## 11. Firewall: ports 3306, 80 and 443, and the certificate dates

| # | Do | Expect | Result |
|---|---|---|---|
| 11.1 | From the office PC, in PowerShell: `Test-NetConnection <server IP> -Port 3306`. | `TcpTestSucceeded : False`. | |
| 11.2 | `Test-NetConnection <server IP> -Port 443`, then `-Port 80`. | Both `True`. | |
| 11.3 | From a phone on mobile data, or a PC on another network, open the address. | Ports 80 and 443 do not answer. | |
| 11.4 | On the server, open the site. | The system still works (it reaches MySQL on its own PC). | |
| 11.5 | Temporarily delete the block rule only. From the office PC test 3306 again. | 3306 from the office PC still fails, because MySQL listens on `127.0.0.1` only (the second layer). Run `install.bat` to put the rule back. | |
| 11.6 | From the office PC, in PowerShell: `Invoke-WebRequest http://<server name>/ -MaximumRedirection 0 -UseBasicParsing`. | An error that names a redirect (`301`) to `https://<server name>/`. Port 80 shows no page of its own. | |

**The certificate dates (do this test last: moving the date makes backups and sign-ins act strangely; set it back at the end).** Read the "Valid until" date on **System health**, line **HTTPS certificate**. Turn off "Set the time automatically" in Windows date settings on the spare PC.

| # | Do | Expect | Result |
|---|---|---|---|
| 11.7 | Set the spare PC's date to **70 days** before "Valid until". On the spare PC, open **System health**. | **HTTPS certificate** OK. No HTTPS bar. | |
| 11.8 | Set the date to **50 days** before. **Check again**. | **Warning:** "The server certificate ends on <date>, in 50 days." `health.bat` shows the same line as WARNING. | |
| 11.9 | Set the date to **20 days** before. Wait 1 minute, reload any Admin page. | A yellow bar "The HTTPS certificate ends on <date> (in 20 days). Tell IT to run renew-cert.bat on the server." with **Open System health**. | |
| 11.10 | Set the date to **1 day after** "Valid until". On the spare PC, open `https://localhost/` and reload an Admin page. | The spare PC's own browser shows `NET::ERR_CERT_DATE_INVALID` (each PC checks the dates with **its own** clock, so the office PC with the right date still opens it). A red bar "The HTTPS certificate expired on <date>...". System health **Problem**. | |
| 11.11 | Set the date back (turn "Set the time automatically" on again). Run `renew-cert.bat`. | "OK  A new server certificate was made (you asked for a new one).", "OK  CensusApache restarted", "OK  https://localhost/ shows the login page with the new certificate". | |
| 11.12 | On the office PC, **without** running anything, reload the page. | The Log in page with a lock. **The office PC needed nothing.** System health: HTTPS certificate OK with the new date. The **Audit Log** has **HTTPS certificate made**. | |
| 11.13 | Rename the spare PC (Windows Settings, About, Rename this PC), restart. Open **System health**. | **Problem:** "This server is now called <new name>, but the certificate is for ...". Run `renew-cert.bat`: OK again. Then run `trust-certificate.bat` from the new `for-office-pcs` on the office PC: the new shortcut opens `https://<new name>/` with a lock. | |

<!-- pagebreak -->

## 12. uninstall-tasks.bat (no data touched)

| # | Do | Expect | Result |
|---|---|---|---|
| 12.1 | Run it as administrator. At "Type YES to continue:" type `NO`. | "Cancelled. Nothing was removed." | |
| 12.2 | Run it, type `YES`. | The task, both services and both firewall rules removed. The Apache site file and `my.ini.bak` stay. | |
| 12.3 | Look at the Services app and the site. | The Services app no longer lists CensusMySQL and CensusApache. The site is down (expected). | |
| 12.4 | Run `install.bat` again. | No data loss: the install says "already installed", repairs, recreates services, task and rules. Log in: all test data is still there. | |

## 13. health.bat

| # | Do | Expect | Result |
|---|---|---|---|
| 13.1 | Run it as administrator. | 17 lines, all OK or Warning. Read each Warning: on a new install "Test restore of backups", "Copy to USB" and "Audit log clean-up" may be Warnings until sections 14 and 15 are done and 04:30 has passed. | |
| 13.2 | Stop the CensusMySQL service. Run `health.bat`. | A `PROBLEM` line for Database with a "What to do" line, and the window waits ("Press any key to close..."). Start the service again. | |
| 13.3 | In System health (browser), look at **Speed settings**. | OK. Turn OPcache off, restart CensusApache: Warning "OPcache is off." Turn it on again. | |

<!-- pagebreak -->

## 14. The automatic test restore (Step 6i-3)

Needs a real MySQL with the account `census_restore_test` (made by `install.bat`). Log in as Admin.

| # | Do | Expect | Result |
|---|---|---|---|
| 14.1 | Open **Backups**, look at **Backup care**, **Test restore**, before any run. | "Never run yet." | |
| 14.2 | Click **Run test restore now**. | The window "Run a test restore now?" ("... Your live data is not touched. It may take a few minutes, and no backup can run meanwhile."). | |
| 14.3 | Click **Run test restore now** in that window. Wait. | "Test restore passed: the latest backup loads and the record counts match." Backup care says "Passed on ... (run by Admin)." | |
| 14.4 | While it runs, in MySQL as root, type `SHOW DATABASES;`. After it ends, type it again. | During (if you are quick): `patient_census_restore_test` is there. After: it is **gone**. | |
| 14.5 | In MySQL as root: `SHOW GRANTS FOR 'census_restore_test'@'localhost';` | ALL on `patient_census_restore_test` only. Nothing on `patient_census`. | |
| 14.6 | While a test restore runs, click **Run backup now** in a second browser. | "A backup is already running." | |
| 14.7 | Open **System health**. | "Test restore of backups" is OK: "Last good test restore: DD-Mon-YYYY." | |
| 14.8 | Open **Audit Log**. | An entry "Test restore of a backup". | |
| 14.9 | Make it fail: rename the backup folder, click **Run test restore now**. | A red message "Test restore failed: ..." and a red bar "The test restore failed. Tell IT." on every Admin page. Put the folder back. | |
| 14.10 | Click **Run test restore now** again. | It passes and the red bar goes away. | |
| 14.11 | In an administrator Command Prompt in the `system` folder: `php artisan backup:test-restore`. | "Test restore passed: the latest backup loads and the counts match." Backup care says "Passed on ... (automatic)." | |
| 14.12 | Same command with `--database=patient_census`. | "The test restore only uses the database patient_census_restore_test. It refuses "patient_census"." Live data untouched. | |
| 14.13 | Click **Run backup now**, and encode one visit while that backup runs. Then click **Run test restore now**. | Still passes: the record counts of that backup may differ by the one visit, and a number in between is accepted. | |

## 15. Copy to USB with a real removable drive (Step 6i-3)

Plug a real USB drive into the **spare PC** (the server side). Log in as Admin on the office PC.

| # | Do | Expect | Result |
|---|---|---|---|
| 15.1 | With no USB plugged in, open **Backups**, **Copy to USB**. | "No USB drive found. Plug the USB drive into the server PC, wait a few seconds, then click "Look again"." | |
| 15.2 | Plug in the USB. Click **Look again**. | The drive is listed: letter, name, "X GB free of Y GB". The system drive `C:` and the backup drive are **not** listed. | |
| 15.3 | Choose the drive. Click **Copy to USB**. | "Copied patient_census_....sql and patient_census_files_....zip to E: (X MB). Store the USB in another room." (the newest `audit-archive_...csv.gz` is named too, if one exists). | |
| 15.4 | Open the drive in File Explorer. | A folder `census-backups` with the `.sql` and the `.zip`, the same sizes as in the backup folder. No `.part` files. | |
| 15.5 | Open **Backups** (status) and **System health**. | The "USB copy" mark is today, by the Admin's name. "Copy to USB" is OK: "Last copy to USB: DD-Mon-YYYY." | |
| 15.6 | Open **Audit Log**. | An entry "Backup copied to USB". | |
| 15.7 | Copy again to the same drive. | Same message, still one `.sql` and one `.zip` per backup (no duplicates), no `.part` file. | |
| 15.8 | Pull the USB out while the dialog is open and click **Copy to USB**. | "Drive E: is not a removable USB drive plugged into the server. Plug the USB into the server PC and try again." | |
| 15.9 | Write-protect the USB (or use a full one) and copy. | A plain red message ("The USB drive is full. Free some space or use another drive." or "The folder census-backups could not be created on the USB drive. Is it write-protected?"). The old copy is still there. No `.part` file. | |
| 15.10 | Make 9 different backups (**Run backup now**), copying each to the USB. | The USB keeps the newest 8 backups (each with its zip). The oldest was removed. Other files on the USB were not touched. | |
| 15.11 | Plug the same USB into the **office PC**. Try **Copy to USB** from the office PC's browser. | The list shows only drives of the **server** (spare PC). Nothing is copied to the office PC. | |
| 15.12 | Restore from the USB copy: copy the `.sql` and `.zip` from the USB to the backup folder, run `restore.bat`. | The backup shows in the list and restores (as section 6). | |

<!-- pagebreak -->

## 16. census:update from a command line (Step 6i-1)

In an administrator Command Prompt in the `system` folder (the PHP path is in `php-path.txt`). `update.bat` is the same command (section 5).

| # | Do | Expect | Result |
|---|---|---|---|
| 16.1 | `php artisan census:update` with the same files. | "Backing up first...", "Backup saved: ... and ...", the root password question, "The system is now in maintenance mode.", "Migrations done (0 run).", "Caches rebuilt.", then "Update finished. Version 1.0.0 is running (no database changes were needed)." | |
| 16.2 | Open **Audit Log**. | An entry "System updated". | |
| 16.3 | Add a new migration file (a copy of a small test migration from the build PC) and run the update. | "Migrations done (1 run)." and "Update finished. Version 1.0.0 is running (1 database changes applied)." | |
| 16.4 | Make the new migration fail on purpose (a broken file), run the update. | "The update failed: ..." and "The system is STILL IN MAINTENANCE MODE." with "php artisan up" and "php artisan census:restore <file>" printed. The office PC shows the "back soon" page. | |
| 16.5 | Run `php artisan up`, then the site is back. Remove the broken migration. | The login page shows again. | |
| 16.6 | Run `php artisan census:update` while a backup is running. | "A backup is already running. Try again in a few minutes. Nothing was changed." | |

## 17. census:restore from a command line (Step 6i-1)

`restore.bat` is the same command with a list (section 6). Take a fresh backup first and keep the file name.

| # | Do | Expect | Result |
|---|---|---|---|
| 17.1 | `php artisan census:restore notabackup.sql`. | "That is not a backup file name. It must look like patient_census_2026-10-09_020000.sql." Nothing changed. | |
| 17.2 | `php artisan census:restore patient_census_2020-01-01_000000.sql`. | "That backup file was not found." Nothing changed. | |
| 17.3 | Copy a good `.sql` to a file with a cut-off end (delete the last lines), keep the right name pattern, and restore it. | "This backup file is incomplete. Choose another one." "Nothing was changed. The system is still running." | |
| 17.4 | Restore a good file: type `RESTORE`, give the root password. | The date, size and "Pictures" lines, the safety backup file name, maintenance mode, "The database is loaded.", "Pictures restored (N files).", then "Restore finished. Everyone must log in again." and a table of Patients, Visits, Users and "Last encoded visit". | |
| 17.5 | Type anything but `RESTORE` at the question. | "Nothing was changed." | |
| 17.6 | Restore a backup **without** its zip (move the `.zip` away). | A warning "There is no matching picture zip, so the logo and signature pictures were NOT restored. Add them again in Hospital settings." | |
| 17.7 | Make the load fail (stop CensusMySQL during the load). | "The restore failed: ..." and "The system is STILL IN MAINTENANCE MODE." with the `census:restore` line for the safety backup. | |
| 17.8 | Run the safety backup it names with `restore.bat` (undo). | The counts from before the restore are back. | |
| 17.9 | Open a report for a month after any restore. | It opens in a normal time (the restore refreshes the table statistics). | |

<!-- pagebreak -->

## 18. The documents work on this PC

Someone who did **not** write the documents does these, using only the documents.

| # | Do | Expect | Result |
|---|---|---|---|
| 18.1 | Follow [../custodian/recovery-guide.md](../custodian/recovery-guide.md) on a second spare PC, with a real backup from this test. | A working server again. Patients, visits and users counts match section 6.1. Write each place the document was unclear: | |
| 18.2 | Follow [deployment-steps.md](deployment-steps.md) Parts A to E on the same spare PC (up to the backups). | Every check in the document is true. Notes: | |
| 18.3 | The custodian does the daily, weekly and monthly tasks from [../custodian/custodian-card.md](../custodian/custodian-card.md) and [../custodian/operations-guide.md](../custodian/operations-guide.md). | Done without help. Notes: | |
| 18.4 | Cause five problems on purpose and solve them with [../custodian/troubleshooting.md](../custodian/troubleshooting.md) only (for example: stop CensusMySQL, rename the backup folder, change the backup account password, unplug the USB, stop the scheduler task). | Each solved from the document. Entries used: | |
| 18.5 | Compare the screen text in your Fail lines with the documents. | Every label and message in the documents is the same as on screen. Differences: | |
| 18.6 | Follow the HTTPS part of [../custodian/recovery-guide.md](../custodian/recovery-guide.md) on the second spare PC, with the **same backup folder**. | `install.bat` says "OK  The hospital certificate authority was taken from the backup folder. Office PCs that trusted it before need nothing." The office PC from section 10 opens the second spare PC (by its name or IP) **with a lock and without running anything**. | |

<!-- pagebreak -->

## Summary

| | |
|---|---|
| **Sections finished** (0 to 18) | |
| **Lines passed / lines failed** | |
| **Lines still open** | |
| **Overall result** (all lines Pass: yes / no) | |
| **Installer versions written into requirements.md** (yes / no) | |
| **Date of the last re-test** | |

**Problems found** (copy the exact screen text, then fix and re-test):

| Line | Exact text on screen | What was wrong | Fixed by / date | Re-test result |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |
| | | | | |
| | | | | |

**Ready for the real server?** Yes / No. If No, what is still open:

&nbsp;

| | Name | Date | Signature |
|---|---|---|---|
| **Tester** | | | |
| **Checked by** | | | |
