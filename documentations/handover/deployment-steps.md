# Deployment steps: from the built folder to a live system

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The developer or technician who installs the system on the hospital server PC |

Use this page on the **hospital server**. Do the same list first on a spare PC ([spare-pc-test.md](spare-pc-test.md)): the server must never be the first place these steps run.

**How the steps work.** Each step is one action. Under each step, **Check** says what you must see before you go on. If you do not see it, stop and read "If it does not look like that" under the step, or the troubleshooting list in [../custodian/troubleshooting.md](../custodian/troubleshooting.md). Do not go on with a failed check.

**You need in hand:**

| ☐ | Item |
|---|---|
| ☐ | The server PC, switched on, with everything in [requirements.md](requirements.md) Part 1 ready (Part A below checks it) |
| ☐ | The handover USB (see "What goes on the handover USB" in [requirements.md](requirements.md)) |
| ☐ | The backup PC with a shared folder, switched on |
| ☐ | A Windows account that can write to that shared folder, and its password (only if backups go to another PC) |
| ☐ | The sealed-envelope sheet (empty) and a pen. **Passwords go on paper only, never in a file or a message.** |
| ☐ | One office PC on the same network, for the checks from the office side |
| ☐ | A small empty USB stick for the `for-office-pcs` folder (`trust-certificate.bat`, made by the install) |
| ☐ | The printed documents ([../users/user-manual.md](../users/user-manual.md), [../users/keyboard-shortcuts.md](../users/keyboard-shortcuts.md), [../custodian/custodian-card.md](../custodian/custodian-card.md), [../custodian/operations-guide.md](../custodian/operations-guide.md), [../custodian/recovery-guide.md](../custodian/recovery-guide.md)) |

**HTTPS.** The system runs over `https://` (decided 2026-10-26). `install.bat` makes the hospital certificate (10 years) and the server certificate (825 days) itself, opens port 443, and lets port 80 only send browsers on to `https://`. Each office PC runs `trust-certificate.bat` once (Part F). Background: *HTTPS* in [../custodian/operations-guide.md](../custodian/operations-guide.md).

---

## Part A. The server is ready

1. **Put the server PC in its place:** a locked room, on a UPS, network cable plugged in. Do nothing else with this PC.
   **Check:** nobody but the custodian and IT can reach it.

2. **Set Windows to never sleep, and the screen lock to 5 minutes.** Settings, System, Power.
   **Check:** "Sleep" says Never.

3. **Set the power plan to High performance.** Settings, System, Power.
   **Check:** the plan says High performance (on "Balanced" the pages are 2 to 4 times slower).

4. **Install all Windows updates, then restart.** Leave antivirus on.
   **Check:** Windows Update says "You're up to date".

5. **Give the PC a fixed IP address or a fixed name** (for example `CENSUS-SERVER`). Write the address on a card.
   **Check:** type `ipconfig` in a Command Prompt. The address on screen is the one on your card.

6. **Turn on BitLocker** on the server and the backup PC, if Windows has it.
   **Check:** BitLocker says On for the drive that holds `C:\census`. If it is not available, write that on the [acceptance-form.md](acceptance-form.md) under open items.

7. **On the backup PC, make the folder `census-backups` and share it.** Only the Windows account for backups may write there.
   **Check:** from the server, open `\\BACKUP-PC\census-backups` (use the real name). Make a new empty text file in it. Delete the file.
   **If it does not look like that:** the backup PC is off, the share name is wrong, or the account has no write access. Fix this before you go on.

8. **Install the requirements in order,** following steps 1 to 7 of "Step by step" in [requirements.md](requirements.md): Visual C++ Redistributable, Laragon Full, PHP 8.4.1 or newer, the seven PHP extensions, OPcache, **Start All** once.
   **Check:** Laragon shows Apache and MySQL running. Menu, PHP, Version shows 8.4.1 or newer. The seven extensions are ticked. Fill in the "Version tested" column in [requirements.md](requirements.md).

9. **Copy the system folder from the USB** to `C:\census\` and unzip it.
   **Check:** the file `C:\census\system\artisan` exists. The folder `C:\census\system\vendor` exists. The folder `C:\census\system\public\build` exists. There is **no** `.env` file in `C:\census\system`.

---

## Part B. Run the install

10. **Open the folder** `C:\census\system\scripts\windows`.
    **Check:** you see `install.bat`, `update.bat`, `restore.bat`, `health.bat`, `reset-admin-password.bat` and `uninstall-tasks.bat`.

11. **Right-click `install.bat`. Choose Run as administrator. Click Yes.**
    **Check:** a black window opens and says "Checking this PC against documentations\handover\requirements.md ...".
    **If it does not look like that:** if the window says "THIS FILE MUST BE RUN AS ADMINISTRATOR.", close it and do this step again with a right-click.

12. **If the window asks "Full path to php.exe (or press Enter to stop):"** open `C:\laragon\bin\php`, open the newest `php-8.4` (or newer) folder, copy the full path of `php.exe`, paste it, press Enter.
    **Check:** the questions go on. The path is remembered in `php-path.txt` next to the scripts.

13. **Read the requirements list.** Every line must start with `OK`.
    **Check:** the last line says "This PC has everything the install needs."
    **If it does not look like that:** a line that starts with `FIX` says what to do. The window says "N item(s) need attention. Nothing was changed on this PC." Do what each FIX line says (the table "What `install.bat` checks before it changes anything" in [requirements.md](requirements.md) explains each one). Then do step 11 again.

14. **If the window says "Before you continue: MySQL must be running for the install."** switch to Laragon, click **Start All**, then press any key in the black window.
    **Check:** Laragon shows MySQL and Apache running. This is the only time you click Start All.

15. **At "MySQL root password (typed hidden, used only now, never saved)" press Enter** if this is a new Laragon (root has no password). If someone already set a root password, type it.
    **Check:** the window does not show what you type. If root had no password, it says "MySQL has no root password, so anyone on this PC could open the database. A new one must be set now, before the install goes on."
    **If it does not look like that:** an error from MySQL means the password is wrong or MySQL is not running. Start again at step 11.

16. **Only if step 15 said a new password must be set:** at "New MySQL root password (at least 12 characters, typed hidden)" type a new password. At "Type the new MySQL root password again" type it again.
    **Check:** "The MySQL root password is set. Write this in the sealed envelope."
    **If it does not look like that:** "The two passwords do not match." or "The password must be at least 12 characters." You have three tries.

17. **Write the new MySQL root password on the sealed-envelope sheet now.**
    **Check:** read it back letter by letter against the screen. It is not saved anywhere else.

18. **Check the program lines.** The window prints "Found mysqldump: ..." and "Found mysql: ...".
    **If it does not look like that:** it asks "Full path to mysqldump.exe" (or "Full path to mysql.exe"). They are in `C:\laragon\bin\mysql\mysql-8...\bin`. Type the full path with `/`.

19. **At "Backup folder" type the shared folder with forward slashes,** for example `//BACKUP-PC/census-backups`. Press Enter.
    **Check:** "The backup folder works: //BACKUP-PC/census-backups".
    **If it does not look like that:** "Could not create or write to that folder. Check the path and the permissions, then try again." Check step 7, then type it again.

20. **At "Username for the Admin account" and "Username for the System Admin account"** type the usernames the hospital chose, or press Enter for `admin` and `sysadmin`. The two must be different.
    **Check:** no red text. Write both usernames on the sheet.

21. **Wait.** Do not close the window. This takes a minute or two.
    **Check:** these lines appear, in this order:
    - "Database patient_census and the user census_app are ready."
    - "The test restore account census_restore_test is ready (rights on patient_census_restore_test only)."
    - "HTTPS is on: APP_URL=https://census-server and the login cookie travels only over HTTPS." (with the server's name)
    - "The .env file is written (production settings, new application key)."
    - "Migrations done (N run)."
    - "Dropdown lists and settings are filled in."
    - "Caches rebuilt (config, routes, views)."

22. **Write down the two temporary passwords.** The window shows a table "Account / Username / Temporary password" and says "Write these down and put them in the sealed envelope. They are not shown again."
    **Check:** the sheet has, for **Admin** and **System Admin**, the username and the temporary password. Read each one back against the screen. Do not close or clear the window until you have.
    **If you lost them:** the Admin password is given again with `reset-admin-password.bat`. The System Admin password is reset by the Admin in the system (see [../users/user-manual.md](../users/user-manual.md)).

23. **Ignore the line that starts "Next: set up the Windows Task Scheduler task".** `install.bat` does that itself in steps 27 to 29.

24. **If the window says "Laragon is still running" (or "MySQL is still running", "Apache is still running"):** in Laragon click **Stop All**, then close Laragon (**Exit**). Press any key in the black window.
    **Check:** the messages stop. If it still says it after 4 tries, close Laragon from the system tray, then do step 11 again.

25. **Check the Windows parts.** Read the lines the window prints.
    **Check:** you see these lines:
    - "OK  bind-address=127.0.0.1" (or "bind-address=127.0.0.1 was added to my.ini.")
    - "Making the HTTPS certificates...", then "NEW  A hospital certificate authority was made (valid 10 years). Every office PC must run trust-certificate.bat once." (on a **replacement** server it says instead "OK  The hospital certificate authority was taken from the backup folder. Office PCs that trusted it before need nothing.")
    - "OK  A new server certificate was made (there is none yet)." with "Valid until <date>, for:" and the server's name, `localhost`, `127.0.0.1` and its IP addresses
    - "OK  A copy of the hospital certificate authority is in the backup folder (https-ca), for a new server."
    - "OK  The folder for the office PCs is ready: C:\census\system\for-office-pcs"
    - "OK  Only Administrators and the web server can open C:\census\system\storage\app\https"
    - "OK  This server trusts the hospital certificate."
    - "OK  C:\laragon\etc\apache2\sites-enabled\00-census.conf (https on port 443, port 80 only sends browsers on to https://)" (the path may differ)
    - "OK  CensusMySQL and CensusApache: start with Windows, restart after a crash"
    - "OK  CensusMySQL started" and "OK  CensusApache started with the HTTPS site"
    - "OK  https://localhost/ shows the login page" and "OK  http://localhost:80/ jumps to https://"
    **If it does not look like that:**
    - "FAILED to start CensusApache" with "Another program may be using port 80 or 443": find and stop that program (IIS, Skype, VMware, another web server), then do step 11 again. If it also says "The old site file was put back", HTTPS is not on yet: the window then says "Turning the HTTPS settings in .env off again, so people can log in over http:// for now..." Fix the program on the port and run `install.bat` again.
    - "FAILED: the Apache site file was not changed. Read the reason above." Apache refused the new site file and the old one was kept. The reason Apache gave is printed above it. The window also turns the HTTPS settings in `.env` off again, so the old `http://` site still lets people log in.
    - "Stopped: the rights on ... could not be limited to Administrators, so no key was written." `install.bat` was not run as administrator: right-click it, **Run as administrator**.
    - "FAILED: the certificates could not be made." Read the line "Stopped: ..." above it.
    - "A file that Laragon makes was not found" (also "Apache's HTTPS part, ...\modules\mod_ssl.so"): open Laragon once, click **Start All**, then **Stop All**, close it, and do step 11 again. `mod_ssl.so` missing means a Laragon edition without HTTPS: use Laragon Full.
    - "WARNING  The backup folder ... could not be reached, so the certificate authority was not copied there.": check the backup folder, then run `install.bat` again (it copies it then).
    - "FAILED: the web page did not show the login page over HTTPS.": read Apache's error log (the window names it).

26. **Read the line "NEVER click "Start All" in Laragon on this server."** From now on MySQL and Apache start by themselves with Windows, even when nobody is logged in.
    **Check:** in Laragon Menu, Preferences, the options to start Laragon with Windows are off. Leave them off.

27. **If the backups go to another PC,** at "Windows account (example SERVER\census, or press Enter to use SYSTEM):" type the Windows account for backups. Windows then asks for its password. Type it.
    **Check:** use an account whose **password never expires**. If you press Enter with a shared-folder path, the task runs as SYSTEM and the backup will fail, because SYSTEM cannot sign in to another PC.
    **If the backup folder is on this PC (for example `D:/census-backups`):** the window does not ask. The task runs as SYSTEM.

28. **Wait for the task to be created.**
    **Check:** Windows prints a line that says the task "Census - Scheduler" was created (in English Windows: `SUCCESS: The scheduled task "Census - Scheduler" has successfully been created.`).
    **If it does not look like that:** "The task could not be created. Read the message above." Check the account name and password, then do step 11 again.

29. **Wait for the proof backup.** The window says "Running one real backup through the task, to prove it works (this can take a minute)...".
    **Check:** "OK  The task ran a real backup and it worked."
    **If it does not look like that:** "FAILED: the backup did not work when run by the task." Check that the backup PC is on, the folder is shared, and the account can write there. Then do step 11 again. It is safe to run again.

30. **Check the firewall lines.**
    **Check:** "OK  Ports 443 (HTTPS) and 80 (only sends browsers on to https://) are open to the local network only." and "OK  Port 3306 (MySQL) is blocked from outside. The system on this PC still works."

31. **Write the address on a card.** The window prints "Office PCs open this address in their browser:" with `https://<server name>/` and one `https://<IP address>/` for each network card, then the folder `C:\census\system\for-office-pcs`.
    **Check:** the card has the name address and the IP address, and the line "If the browser says Not secure, run trust-certificate.bat (as administrator)."

31a. **Copy the folder `C:\census\system\for-office-pcs` to the small USB stick.** Label it "for-office-pcs".
    **Check:** the stick holds `trust-certificate.bat`, `census-ca.crt`, `server-address.txt`, `find-server.ps1` and `READ-ME.txt`. **No file ending in `.key`**: the keys never leave the server.

32. **Press any key to close the window.**
    **Check:** the last lines say "Finished." If they say "Something needs attention (code 1)", read the lines above and the file `C:\census\system\storage\logs\scripts.log` (it never holds passwords), fix, and run `install.bat` again. Running it again is safe.

---

## Part C. Check the install

33. **Wait 2 minutes.** The scheduler task writes its first "last ran" time every minute.

34. **Right-click `health.bat`. Choose Run as administrator.**
    **Check:** the window prints 18 lines, one for each check. Read them with the table below. **No line may start with `PROBLEM`.**

    | Check name | Expected today |
    |---|---|
    | Database | OK, "Connected." |
    | Last backup | OK |
    | Backup of pictures | OK |
    | Backup folder | OK, with free space |
    | Server disk space | OK (Warning under 10 GB free, Problem under 2 GB) |
    | Automatic tasks (scheduler) | OK, "Ran at HH:MM." |
    | Safe settings | OK, "Production mode, debug off." |
    | HTTPS certificate | OK, "Valid until <date about 2 years and 3 months from today>, for <server name>, localhost, 127.0.0.1, <IP address>." |
    | Speed settings | OK, "OPcache on, caches built, log level warning." (the install writes `LOG_LEVEL=warning`) |
    | Storage folders | OK, "Writable." |
    | Upload limits | OK, "At least 2 MB." |
    | PHP version | OK |
    | MySQL program (for restore) | OK, "Found." |
    | MySQL root password | OK, "Root needs a password." |
    | Test restore of backups | Warning, "No test restore has been done yet." (until step 47) |
    | Copy to USB | Warning, "No backup has been copied to a USB drive yet." (until step 48) |
    | Audit log clean-up | Warning, "...has not run yet. It runs every day at 04:30." (until the next 04:30) |
    | System version | OK, "1.0.0." |

    **If it does not look like that:** every line that is not OK has a "What to do" line under it. Do that. Run `health.bat` again. For "Speed settings": "OPcache is off." means step 8 (OPcache lines in `php.ini`), then restart the **CensusApache** service. "The ... cache is not built." means run `php artisan optimize` in `C:\census\system`. "The Vite development file public/hot is present." (a Problem) means delete `public\hot`.

35. **Open Services** (press the Windows key, type `services`, press Enter).
    **Check:** **CensusMySQL** and **CensusApache** both say Running and Automatic (Delayed Start). Right-click one, Properties, Recovery: first, second and subsequent failures say "Restart the Service".

36. **Open Task Scheduler** (press the Windows key, type `task scheduler`, press Enter). Click Task Scheduler Library.
    **Check:** one task **Census - Scheduler**, trigger every 1 minute, "Run whether user is logged on or not".

37. **Open Windows Defender Firewall with Advanced Security, Inbound Rules.**
    **Check:** the rule **Census - Web (local network only)** (Allow, ports 80 and 443, remote address Local subnet) and the rule **Census - Block MySQL from outside** (Block, port 3306). Port 80 only sends browsers on to `https://`.

38. **On the office PC, run `trust-certificate.bat` from the USB stick** (right-click, **Run as administrator**, **Yes**). Then open the new desktop shortcut **Patient Encoding and Reports**.
    **Check:** the window said "OK  This PC trusts the hospital certificate (Chrome and Edge)." and "OK  https://<server name>/ opens with no warning.". The **Log in** page shows, with a **lock** next to the address (no "Not secure") and a **Username** box.
    **If it does not look like that:** try the IP address from the card. If the IP works and the name does not, the name is not known on this network: use the IP, or ask the network person to add the name. If neither works, see "No office PC can open the system" in [../custodian/troubleshooting.md](../custodian/troubleshooting.md).

39. **From the office PC, open PowerShell and type** `Test-NetConnection <server IP> -Port 3306`.
    **Check:** the result says `TcpTestSucceeded : False`. Then type `Test-NetConnection <server IP> -Port 443`. It says `True`. Then `Test-NetConnection <server IP> -Port 80`: `True` too.

39a. **In the office PC's browser, type `http://<server name>/`** (with `http`, not `https`).
    **Check:** the address changes by itself to `https://<server name>/` and the **Log in** page shows with a lock.

40. **Restart the server PC. Do not log in on it.** Wait 5 minutes.
    **Check:** from the office PC, the **Log in** page shows. MySQL and Apache started by themselves. (Delayed start can take a few minutes.)

---

## Part D. First sign-in and settings

Do this from the **office PC**, with the Admin's owner at the keyboard. The Admin chooses a password nobody else sees.

41. **Log in as Admin** with the username and temporary password from the sheet.
    **Check:** the page "Choose your new password" shows. (A temporary password must be changed at first login.)

42. **Choose the new password.** Only the Admin's owner types it. Nobody writes it down for the developer.
    **Check:** the Admin landing page shows and the left menu has **Encode Patient**, **Patient Records**, **Reports**, and under ADMINISTRATION: **User Accounts**, **Dropdown Lists**, **Audit Log**, **Trash**, **Backups**, **System health**, **Hospital settings**.

43. **Open Hospital settings.** Fill in **Hospital name**, **Office line**, **Logo**, and for **Prepared by** and **Noted by** the **Name**, **Title** and **Signature picture**. Click **Save settings**.
    **Check:** the **Preview** on the right shows the name, logo and signature lines as they will print.

44. **Open Dropdown Lists** with the Admin office. Review **Diagnosis list**, **Age brackets** and **Ranks by branch**. Add, rename or remove items now, before anybody encodes.
    **Check:** the Admin office says the lists are right.

45. **Log out. Log in as System Admin** with its temporary password. Choose a new password at the prompt. Open **User Accounts**. Click **Add user** for each real person: **Name**, **Username**, **Role**, **Office**, **Temporary password**. Write each temporary password on a paper for that person only.
    **Check:** each person is in the list. Only one Admin and one System Admin are active. There are no developer or test accounts.

---

## Part E. Prove the backups

Log in as Admin for this part.

46. **Open Backups. Click Run backup now. Click Run backup now again to confirm.**
    **Check:** a green message "Backup finished: patient_census_YYYY-MM-DD_HHMMSS.sql, ... MB, and the pictures zip, ... MB". In the backup folder there are two files with the same date stamp, `.sql` and `.zip`. **Backup history** has a new row.

47. **Under Backup care click Run test restore now. Confirm "Run a test restore now?"** This can take a few minutes. Do not click anything else.
    **Check:** a green message "Test restore passed: the latest backup loads and the record counts match." Under Backup care, **Test restore** says "Passed on ... (run by Admin)."

48. **Plug the USB drive into the server PC** (not the office PC). On the office PC, under Backup care click **Copy to USB**. Choose the drive. Click **Copy to USB**.
    **Check:** a green message "Copied ... to E: (... MB). Store the USB in another room." On the USB, the folder `census-backups` holds the `.sql` and the `.zip`.
    **If it does not look like that:** "No USB drive found. Plug the USB drive into the server PC, wait a few seconds, then click "Look again"."

49. **Unplug the USB and put it in another room.**

50. **Open System health.**
    **Check:** the top line says "0 problems". **Test restore of backups** and **Copy to USB** are OK. **Speed settings** and **HTTPS certificate** are OK. Only **Audit log clean-up** may still be a Warning until 04:30 tomorrow. After tomorrow 04:30, run `health.bat` once more: all 18 must be OK.

---

## Part F. The office PCs

For **each** office PC that will use the system:

51. **Run `trust-certificate.bat`** from the `for-office-pcs` USB stick once (right-click, **Run as administrator**, **Yes**). It makes the PC trust the hospital certificate (Chrome, Edge, and Firefox if installed) and makes the desktop shortcut **Patient Encoding and Reports** to `https://<server name>/`.
    **Check:** double-clicking the shortcut shows the **Log in** page with a lock and no "Not secure". Never click "Advanced" > "Continue" on a certificate warning: see [../custodian/troubleshooting.md](../custodian/troubleshooting.md), entry 36.

52. **Print [../users/keyboard-shortcuts.md](../users/keyboard-shortcuts.md)** and put it beside each PC.
    **Check:** one sheet beside every PC that encodes.

53. **Save the downtime template.** The Admin opens **Patient Records**, tab **Import**, clicks **Download template**, copies the file to each office PC, and prints 2 blank copies of its **Visits** sheet and **How to fill** sheet for each office.
    **Check:** each PC has `census-downtime-template_YYYY-MM-DD.xlsx`. Each office has 2 printed blanks. (The custodian renews them every 3 months: see [maintenance-calendar.md](maintenance-calendar.md).)

54. **Check what each role sees,** when each real person logs in for the first time with their own account (do not make test accounts: an account that has audit entries can never be deleted for good). The Encoder sees only **Encode Patient**; the Viewer sees only **Reports**; the System Admin sees only **User Accounts**; the Admin sees everything.
    **Check:** each role sees only its own menu, after they chose their own password.

> **Test data rule.** The hospital starts with **no test patients and no test visits**. Do not encode a test visit on the live server: the Audit Log would keep it for a year (nobody can delete audit entries). The encoding test is done on the spare PC ([spare-pc-test.md](spare-pc-test.md), section 3). If the hospital still wants one on the live server, move the visit to Trash with the reason "Test / training entry", then delete it permanently from Trash (the Admin types the ID), and write the leftover Audit Log entries on the [acceptance-form.md](acceptance-form.md) under open items.

---

## Part G. The fresh-start check

55. **Check that the server is fresh.**
    - **Patient Records**, tabs **Patients** and **Visits** show 0 records (or only real data from the parallel run).
    - **User Accounts** lists only real, named staff.
    - **Audit Log** holds only install, settings and real-user entries.
    - **System health**, line **Safe settings**, says "Production mode, debug off."
    - On the server there is no `_private` folder, no `prototype` folder and no backup file inside `C:\census`.
    **Check:** every point is true. If test data got onto the server, see "Rollback" below (clean reinstall).

---

## Part H. Hand over

56. **Hand over, one by one,** and tick each on [acceptance-form.md](acceptance-form.md):

    | ☐ | Item | Who receives it |
    |---|---|---|
    | ☐ | The running system and the address card | Admin office head |
    | ☐ | The handover USB (installers, `census-system-<date>.zip`, project ZIP, PDFs) | CO or hospital IT head |
    | ☐ | The printed documents | Admin office head and custodian |
    | ☐ | The sealed envelope (Admin and System Admin usernames and temporary passwords as first given, MySQL root password, server Windows login, backup-PC account) | CO or hospital IT head |
    | ☐ | The weekly-backup USB drive | Custodian |
    | ☐ | GitHub repository: ownership transferred, or a hospital account added with admin rights | Hospital IT head |
    | ☐ | A written agreement: who owns the code and who maintains it | CO |

57. **Change the passwords the developer knew.** Hospital IT changes the server's Windows password and the MySQL root password in front of the custodian, and writes the new ones in the sealed envelope. To change the MySQL root password: open a Command Prompt as administrator, go to the `bin` folder of Laragon's MySQL, type `mysqladmin -u root -p password`, type the old password, then the new one twice.
    **Check:** the developer no longer knows any password. `health.bat` still has no Problem. If the backup account's Windows password changed, run `install.bat` again and type the new one.

58. **Remove developer and test accounts.** In **User Accounts**, nobody is left that is not a real, named person.
    **Check:** the list matches the staff list. Remove personal access to the repository when it is agreed.

59. **Give the custodian the card** [../custodian/custodian-card.md](../custodian/custodian-card.md) (printed, beside the server) and walk through [../custodian/start-here.md](../custodian/start-here.md).
    **Check:** the custodian has done each of the daily, weekly and monthly tasks once ([training-plan.md](training-plan.md)).

60. **Fill in and sign** [acceptance-form.md](acceptance-form.md) after the parallel run and the training.
    **Check:** signed by the **Admin office head** and noted by the **CO**.

---

## Rollback

| If | Do this |
|---|---|
| The requirements list says FIX (step 13) | Nothing was changed. Fix the line and run `install.bat` again. |
| `install.bat` stops before "Database patient_census and the user census_app are ready." | Nothing was changed. Fix what it says and run `install.bat` again. |
| `install.bat` stops after the database was made (steps 21 to 22) and the window says the install stopped | A half-made install must be redone clean. First, if anything real is in the database, take a backup and keep it. Then: open Command Prompt as administrator, run `mysql -u root -p` from Laragon's MySQL `bin` folder, type `DROP DATABASE patient_census;` and `exit`. Delete `C:\census\system\.env`. Run `install.bat` again. (Running `install.bat` again without this only repairs `.env` keys: it does not rebuild tables or accounts.) |
| The Windows parts fail (steps 24 to 30) | Run `install.bat` again: it never touches data and only makes what is missing. A bad Apache site file is rolled back by the install itself. |
| You want to remove the services, task and firewall rules | Right-click `uninstall-tasks.bat`, Run as administrator, type `YES`. **Data, backups and system files are not touched.** The system stops working until `install.bat` is run again. The Apache site file and the `my.ini.bak` copy stay. |
| Test data got onto the server before go-live | Clean reinstall. Take a backup and keep it. Drop `patient_census` as in the row above (while MySQL still runs). Run `uninstall-tasks.bat` (type `YES`). Delete `C:\census\system\.env` and the contents of `C:\census\system\storage\app\private`. Run `install.bat`. There is deliberately no "delete all data" button in the system. |
| The certificate is wrong or expired, or the server's name or IP address changed | Run `renew-cert.bat` (as administrator). It makes a new server certificate from the same hospital certificate and restarts Apache. The office PCs need nothing. See [../custodian/troubleshooting.md](../custodian/troubleshooting.md), entries 37 and 38. |
| HTTPS cannot be made to work at all (Apache refuses the site file or will not start on 443) | `install.bat` keeps the old site file and turns the HTTPS settings in `.env` off again (`census:install --repair --plain-http`), so people can still log in over `http://`. Fix what it says and run `install.bat` again; it switches HTTPS on. If the window says "That did not work either", set `SESSION_SECURE_COOKIE=false` in `.env` and run `php artisan optimize`. Call the developer. |
| A later update breaks the system | `update.bat` leaves the site in maintenance mode on purpose and prints the way back: `php artisan up`, or `php artisan census:restore <the backup it took first>`. See "Update to a new version" in [../custodian/operations-guide.md](../custodian/operations-guide.md). |
| The server dies after go-live | [../custodian/recovery-guide.md](../custodian/recovery-guide.md). |
| The whole go-live must be undone | The offices go back to their Google Sheets tally (they keep it until [acceptance-form.md](acceptance-form.md) is signed). Keep the last backup. |

---

## Where each thing is explained

| Topic | Document |
|---|---|
| What to install first | [requirements.md](requirements.md) |
| The test on a spare PC | [spare-pc-test.md](spare-pc-test.md) |
| Training | [training-plan.md](training-plan.md) |
| Regular care | [maintenance-calendar.md](maintenance-calendar.md) |
| Sign-off | [acceptance-form.md](acceptance-form.md) |
| Daily care and the double-click files | [../custodian/operations-guide.md](../custodian/operations-guide.md) |
| Problems | [../custodian/troubleshooting.md](../custodian/troubleshooting.md) |
| A dead server | [../custodian/recovery-guide.md](../custodian/recovery-guide.md) |
| Using the screens | [../users/user-manual.md](../users/user-manual.md) |
