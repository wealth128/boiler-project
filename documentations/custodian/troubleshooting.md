# Troubleshooting

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The System custodian first (no IT knowledge needed), then a technician |

Other custodian documents: [Start here](start-here.md) · [Custodian card](custodian-card.md) · [Operations guide](operations-guide.md) · [Recovery guide](recovery-guide.md) · [Downtime procedure](downtime-procedure.md) · [Requirements](../handover/requirements.md)

## How to use this document

Every entry has the same parts:

**Symptom** (what you see) → **Check** (find out why) → **Fix** (what to do) → **If still broken** (what next).

Each entry also says **who** can do it:
- **Custodian:** the Admin-office person. No IT knowledge needed.
- **Technician:** a computer technician (hospital IT or the developer). The word "IT" on a bar or on the System health page means the technician.

**Before you call for help, write down (the usual list):**
1. The **time**, and what you clicked just before.
2. The **exact words** of the message or the bar. Take a photo of the screen.
3. A photo of the **System health** page, or of the `health.bat` window (right-click `health.bat`, **Run as administrator**).
4. Which PC it happens on (the server or an office PC), and whether it happens on the other PCs too.
5. What you already tried.

Some entries add more to write down.

**For the technician: running a command.** On the server PC, PHP is not on the Windows path. Open a Command Prompt **as administrator**, go to the `system` folder (`cd /d` and the folder path), and put the full path of `php.exe` in place of `php`. That path is the one line in `system\scripts\windows\php-path.txt`. Example: `"<path from php-path.txt>" artisan census:health`. In this document a command is written as `php artisan ...`.

**The address starts with `https://`** (for example `https://CENSUS-SERVER/`), and the browser shows a lock. An old `http://` address still works: the server sends the browser on to `https://`. Certificate warnings in the browser are entries 36 to 38.

---

## Quick index: symptom → entry

| What you see or say | Entry |
|---|---|
| "No office PC can open the system" | 1 |
| "My PC cannot open it, others can" | 2 |
| "Under maintenance" / Error 503 | 3 |
| A blank page, or a page that looks broken | 4 |
| "This account is locked after 5 wrong passwords." | 5 |
| "Wrong username or password." / "This account is deactivated." | 6 |
| The Admin forgot their password | 7 |
| "Choose your new password" / a temporary password | 8 |
| Everyone was logged out / "Your session ended at 8:00 PM." | 9 |
| "Too many requests" / "Too many searches, wait a minute." / "Too many saves in one minute. Wait a moment and try again." | 10 |
| "The page expired. Please try again." | 11 |
| "... is closed. The Admin must reopen it first." / I cannot edit or delete a visit | 12 |
| Red bar: "Automatic tasks are not running ..." | 13 |
| Red bar: "The last backup failed." / "No successful backup ..." | 14 |
| The backup PC or its shared folder cannot be reached | 15 |
| Backups failed after someone changed a Windows password | 16 |
| Yellow bar: "The weekly USB copy is overdue ..." | 17 |
| **Copy to USB** says it cannot copy | 18 |
| Yellow bar: "The monthly test restore is overdue ..." | 19 |
| Red bar: "The automatic test restore failed. Tell IT." | 20 |
| Red bar: "Audit log clean-up failed: ..." | 21 |
| Disk space low / disk almost full | 22 |
| I closed a bar with the x and it came back | 23 |
| **System health** shows a Warning or a Problem (any check by its name) | *System health: every check* |
| Error 500 "Something went wrong" | 24 |
| Error 500 with "Unknown column ..." after an update | 25 |
| An update or a restore stopped half-way | 26 |
| After a restart the site does not open | 27 |
| Power failure / the server restarted | 28 |
| Every page is slow | 29 |
| Excel, PDF or Print is slow, or a chart is missing | 30 |
| Report numbers look wrong | 31 |
| PDF or Print: blank page, missing logo or signature | 32 |
| The downtime import says no | 33 |
| The server PC died | 34 |
| Still stuck | 35 |
| "Not secure" or "Your connection is not private" on one PC | 36 |
| The warning says the certificate is for another name, or System health: "This server is now called ..." | 37 |
| The warning says the certificate expired, or a red bar "The HTTPS certificate expired ..." | 38 |
| Yellow bar: "The HTTPS certificate ends on ..." | 38 |
| A white page with only "This address is not one of this server's names. ..." | 39 |
| "This change was sent from another site, so it was refused." | 40 |

---

# Part A: I cannot open the system or log in

## 1. No office PC can open the system

**Who:** Custodian first, then technician.

**Symptom:** every office PC shows "This site can't be reached", or the page never loads.

**Check:**
1. Is the server PC switched on? Is the screen on the login of Windows or a normal Windows desktop? (Nobody has to be logged in on the server. The system runs anyway.)
2. On the server PC, right-click `health.bat` and choose **Run as administrator**. Read the first lines.
3. A PROBLEM on "Database" or a stopped service means the services are down. Open the Windows **Services** app (Windows key, type `Services`, Enter). **CensusMySQL** and **CensusApache** must both say **Running**.
4. On the server PC, open a browser and type `https://localhost/`. Does the login page show?

**Fix:**
1. A service is stopped: right-click it, **Start**. Start **CensusMySQL** first, then **CensusApache**. **Never click Start All in Laragon.**
2. `https://localhost/` works on the server but not from the offices: **(Technician)** check the address the offices use (the server's name, or its number `https://<number>/`; run `ipconfig` on the server to see the number). The server's number must not have changed: it needs a fixed IP address. Check the Windows Firewall rule **Census - Web (local network only)** exists, is enabled and lists the ports 80 and 443. If not, run `install.bat` again.
3. `https://localhost/` does not work on the server either: see entry 27. If it shows a certificate warning on the server itself, see entries 37 and 38.
4. If the services and the rule are fine and the offices still cannot open it: **(Technician)** check the network between the offices and the server (cable, switch, the server's network adapter).

**If still broken:** write down the usual list plus the result of `https://localhost/` on the server and the server's `ipconfig` lines. Call the technician. If the server cannot be repaired, see entry 34.

## 2. One office PC cannot open the system, the others can

**Who:** Custodian, then technician.

**Symptom:** one PC shows "This site can't be reached" or the login page never loads. Other PCs work.

**Check:**
1. Is that PC's network cable plugged in, or its Wi-Fi connected to the hospital network?
2. Which address is typed? It must be exactly the one on the card beside the PC (for example `https://CENSUS-SERVER/`). Is "https://" at the start? Is there a typing mistake?
3. Does the other address work (the one with the server's number, for example `https://192.168.1.20/`)? If the number works but the name does not, the PC has a name problem, not a server problem.
4. Does another browser (Chrome, Edge) work on that PC?

**Fix:**
1. Use the address with the number, or ask the technician to fix the name on that PC.
2. Fix the typing. Replace the desktop shortcut with a new one: run `trust-certificate.bat` on that PC (it makes the shortcut **Patient Encoding and Reports**).
3. **(Technician)** The firewall rule **Census - Web (local network only)** lets in only PCs on the server's own network (the same subnet). A PC on another network or a separate Wi-Fi cannot open the system. Move the PC to the right network, or change the rule on purpose (hospital IT's decision, since it opens the system to more PCs).
4. **(Technician)** A browser set to use a proxy can fail for a local address. Turn the proxy off for the server address.

**If still broken:** write down the usual list, the address typed, and what the other address and the other browser did.

If the page opens but the browser says **"Not secure"** or **"Your connection is not private"**, it is a certificate warning, not a network problem: see entry 36.

## 3. The page says "Under maintenance" (Error 503)

**Who:** Custodian, then technician.

**Symptom:** every PC shows the title "Under maintenance" and the text "The system is being updated. Please try again in a few minutes."

**Check:**
1. Is an update (`update.bat`) or a restore (`restore.bat`) running right now? Look at the server PC. If a black window is still writing lines, **wait**. It is normal for a few minutes.
2. If nothing is running, look at the window or ask who ran it last. A window that says "The system is STILL IN MAINTENANCE MODE. Office PCs cannot use it." means an update or a restore stopped half-way.

**Fix:** see entry 26.

**If still broken:** write down the usual list and the last lines of the window.

## 4. A page is blank or looks broken

**Who:** Custodian first, then technician.

**Symptom:** the page is white, or has no colours or buttons, or only one PC shows it.

**Check:**
1. Press **Ctrl + F5** (reloads the page without the browser's old copy).
2. Does it also happen in another browser or on another PC?
3. **(Technician)** Open **System health** and look at **Speed settings**. A Problem "The Vite development file public/hot is present." means a developer file is on the server and pages do not load (entry 29).
4. **(Technician)** After an update, press F12 in the browser and open **Console**. A line with "Content Security Policy" means the page files and the server are not the same version.

**Fix:**
1. **(Technician)** For `public/hot`: delete the file `public\hot` in the `system` folder, then reload.
2. **(Technician)** For "Content Security Policy": run `php artisan census:update` again, then tell the developer.
3. Only one PC: clear that browser's saved files, or use another browser.

**If still broken:** write down the usual list, the browser, and the text in the Console.

## 5. "This account is locked after 5 wrong passwords. Ask the Admin or System Admin to unlock it."

**Who:** Admin or System Admin.

**Symptom:** the login page says: "This account is locked after 5 wrong passwords. Ask the Admin or System Admin to unlock it."

**Check:** the person typed a wrong password 5 times. The account stays locked until someone unlocks it. Waiting does not help.

**Fix:**
1. The Admin (or the System Admin) opens **User Accounts**.
2. Find the person. Click **Unlock** in their row.
3. The person logs in again with their password. If they forgot it, the Admin or System Admin clicks **Reset password** (they type their own password first, then a temporary password) and gives the temporary password to the person **in person**.
4. **The Admin's own account is locked:** the System Admin can click **Unlock**. If the System Admin is not available, or the Admin forgot the password: entry 7.

**If still broken:** write down the username (never the password) and the time.

**Good to know:** after each wrong password the login page says "Wrong username or password. N attempts left before the account locks." (the last one says "1 attempt left"). Nobody has to wait: unlocking is immediate.

## 6. "Wrong username or password." or "This account is deactivated."

**Who:** Custodian, Admin, System Admin.

**Symptom:** the login page says "Wrong username or password." or "This account is deactivated. Ask the Admin or System Admin."

**Check:**
1. The username is typed in lower case, without spaces. The system turns capitals into small letters, so "ENCODER1" works too.
2. Is Caps Lock on? Passwords are case sensitive.
3. "Deactivated": the account was switched off, for example when the person left or changed office.

**Fix:**
1. Wrong password: try again. Count: 5 wrong passwords lock the account (entry 5).
2. Forgot it: the Admin or System Admin clicks **Reset password** in **User Accounts**.
3. Deactivated and it should not be: the Admin or System Admin opens **User Accounts** and clicks **Activate** in the row.
4. A person who left must stay deactivated.

**If still broken:** write down the username (never the password).

## 7. The Admin forgot their password

**Who:** Custodian, on the server PC.

**Symptom:** the Admin cannot log in and does not remember the password. No "Forgot password" link exists on purpose.

**Check:** you are on the **server PC** itself, not an office PC.

**Fix:**
1. Right-click `system\scripts\windows\reset-admin-password.bat`. Choose **Run as administrator**. Click **Yes**.
2. It shows the Admin account's name. Press Enter to confirm "Set a new password for this account?".
3. Type a new password (at least 8 characters, letters and numbers), then type it again. Nothing shows while you type.
4. Give the password to the Admin **in person**.
5. The Admin logs in and must choose their own password right away (entry 8). This also unlocks the account.

**If still broken:** if the window says "There is more than one Admin account" or "There is no Admin account", call the technician: write down the exact words. (The system allows only one active Admin.)

## 8. "Choose your new password" (temporary password)

**Who:** The person who got a temporary password.

**Symptom:** after logging in, the page is "Choose your new password" and nothing else opens.

**Check:** this is normal. A password set by the Admin, the System Admin or `reset-admin-password.bat` is **temporary**. The person must choose their own before they can use the system. Until then they can only open that page or **Log out**.

**Fix:**
1. Type the temporary password the Admin gave you, then your new password twice. The new password must not be the same as the temporary one, and needs at least 8 characters with letters and numbers.
2. Save. The system opens your home page.

**If still broken:** if the temporary password is not accepted, ask the Admin or System Admin to click **Reset password** again.

## 9. Everyone was logged out / "Your session ended at 8:00 PM. Please log in again."

**Who:** Custodian.

**Symptom:** people land on the login page with "Your session ended at 8:00 PM. Please log in again."

**Check and what it means:**
1. **It is after 8:00 PM, or the next morning.** This is **normal**. Everyone is signed out every day at 8:00 PM, at their next click. They log in again. Nothing is lost.
2. It is the middle of the day and only one person was logged out: the Admin reset that person's password, deactivated the account, or moved it to Trash. The login page then says so.
3. It is the middle of the day and **everyone** was logged out: a restore was done (`restore.bat` signs everyone out), or the application key was replaced by an install over a live system. Ask who ran a file on the server.
4. A **restart of the server does not** sign people out.

**Fix:** log in again. Nothing else to do.

**If still broken:** if people are logged out again and again in the middle of the day, write down the times and call the technician (check the PC clock, entry 13).

## 10. "Too many requests", "Too many searches, wait a minute." or "Too many saves in one minute."

**Who:** Custodian or the person.

**Symptom:** the page "Too many requests" says "Please wait a minute, then try again. Nothing was lost." On Encode, the search box says "Too many searches, wait a minute. You can also fill in the form below." In Reports a message says "Too many requests, wait a minute and try again."

**Check:** the system limits how fast one person can click, to stop a stuck button or a script. The limits, each for one person for one minute:

| What | Limit |
|---|---|
| Login attempts (for one username from one PC) | 10 |
| Print, Export PDF and Export Excel together | 20 |
| Run backup now, Run test restore now and Copy to USB together | 6 |
| Downtime import: template, upload, confirm, undo | 10 |
| Opening the Import page and its past imports | 60 |
| The patient search on Encode | 60 |
| Every save and delete together (Save, Save & New, Delete, Restore, Close month, list changes ...) | 60 |

Over the save limit the person stays on the form and a red message says "Too many saves in one minute. Wait a moment and try again." What was typed is still in the form.

**Fix:** wait one minute, then try again. Nothing was lost. Normal work never reaches these limits.

**If still broken:** if it keeps happening after waiting, a button may be stuck: reload the page (F5). Write down which screen and what was clicked.

## 11. "The page expired. Please try again."

**Who:** The person.

**Symptom:** after clicking Save or a button, a red message says "The page expired. Please try again." and the form comes back.

**Check:** the page was opened a long time ago, or the person was signed out and in again (for example at 8:00 PM) while the page stayed open. The page's safety token is old.

**Fix:**
1. Press **F5** to reload the page.
2. Do the action again.
3. If the form was long, copy the text first. A reload may empty it.

**If still broken:** write down the screen, the action and the time. If the message returns every time, log out and in again, then call the technician.

## 12. "... is closed. The Admin must reopen it first." or "You can only edit ..."

**Who:** Admin.

**Symptom:** a person cannot edit or delete a visit. The message says one of:
- "<Month Year> is closed. The Admin must reopen it first." (for example "September 2026 is closed. The Admin must reopen it first.")
- "You can only edit visits you encoded. Ask the Admin to correct this one."
- "You can only edit your own visits on the day you encoded them. Ask the Admin to correct this one."

**Check:** who can change a visit:
- **Nobody** can edit or delete a visit while its **month is closed**.
- An **Encoder** can edit only a visit they encoded, and only on the day they encoded it. An Encoder cannot delete.
- The **Admin** can edit any visit and move it to Trash (a reason is asked).
- The System Admin and the Viewer never can.

**Fix:**
1. Closed month: the Admin opens **Reports**, chooses that month, and clicks **Reopen month**. Confirm "Reopen <Month>?".
2. The Admin (or an Encoder, on the same day) makes the correction.
3. The Admin clicks **Close month** again. Closing saves a new copy of the report.
4. The other two messages: the Admin makes the correction in **Patient Records**.

**If still broken:** write down the visit number, the month and the exact message.

---

# Part B: Red and yellow bars

The bars are at the top of every page the **Admin** opens. The exact words of every bar are in the table in the Operations guide, *The Admin warning bars*. Remember: **a bar can take up to 1 minute to appear or to go away**, and the x only hides it in that browser (entry 23).

## 13. Red bar: "Automatic tasks are not running (no backup, no 8 PM sign-out). Tell IT."

**Who:** Technician (the custodian can try steps 1 to 3).

**Symptom:** a red bar with that text and the link **Open System health**. On **System health**, the check **Automatic tasks (scheduler)** is a Problem: "The scheduler has never run." or "The scheduler last ran on <date>. There is no automatic backup or 8 PM sign-out until it runs."

**Why:** the Windows task **Census - Scheduler** saves an "I am running" time every minute. The bar shows when it is more than 5 minutes old or has never run. Without it there is **no 02:00 backup** and no audit clean-up or monthly test restore. (The 8 PM sign-out itself does not need it and still happens at the next click.)

**Check:**
1. **(Custodian)** Is the server PC on, and is the time and date of the server right? A wrong clock makes the time look old.
2. **(Custodian)** Wait 2 minutes and reload the page (F5). The bar can be a minute late.
3. **(Custodian)** Right-click `health.bat`, **Run as administrator**. Look at the line "Automatic tasks (scheduler)". When it works it says "Ran at <time>." with a time in the last 5 minutes.
4. **(Technician)** Open **Task Scheduler** (Windows key, type `Task Scheduler`). Does the task **Census - Scheduler** exist? Is it **Enabled**? Is its "Last Run Result" **0x0** ("The operation completed successfully")?
5. **(Technician)** Open the Windows **Services** app: **CensusMySQL** must be Running (the "last ran" time is saved in the database).

**Fix:**
1. **(Custodian)** The task is missing, disabled, or its result is not 0x0: right-click `install.bat`, **Run as administrator**. It re-creates the task and changes no data. At the question about the Windows account, type the same account and its **current** password (see entry 16).
2. **(Technician)** Make sure the Windows account that runs the task can write to the `system\storage` folder.
3. **(Technician)** Run the task once: right-click it in Task Scheduler, **Run**. After a minute, reload **System health**.
4. **(Technician)** Run `php artisan schedule:run` by hand in the `system` folder, then `php artisan census:health`. The scheduler line should be OK.

**If still broken:** write down the usual list, the task's "Last Run Result" and "Last Run Time", and the last lines of `system\storage\logs\scripts.log`.

**On a developer PC** (not on the hospital server) nothing starts the scheduler, so the bar shows. This is normal. Run `php artisan schedule:work` in a terminal and leave it open.

## 14. Red bar: "The last backup failed." or "No successful backup ..."

**Who:** Custodian first, then technician.

**Symptom:** one of these red bars (with the link **Open Backups**):
- "The last backup failed. Tell IT."
- "No successful backup has been recorded yet. Tell IT."
- "No successful backup since 25-Oct-2026 02:00. Tell IT." (the time of the last good backup: more than 26 hours ago)

On **System health**, the check **Last backup** is a Problem. On **Backups**, the full text is under **Status**: "The last backup failed on <date time>: <reason>. Tell IT."

**Check:**
1. Open **Backups**. Read the red message under **Status** and the **Error** column of the first row of **Backup history**.
2. Is the backup PC switched on? Open its shared folder from the server PC (entry 15).
3. Is the disk full (entry 22)?
4. Is the scheduler running (entry 13)? "No successful backup since ..." with a missed night often means the scheduler or the server was off.

**Fix:**
1. Fix the cause (see the table below).
2. On **Backups**, click **Run backup now**, then **Run backup now** again to confirm. Wait for the green message "Backup finished: ...".
3. The red bar goes away when a later backup works.

| The error says | Why | Do this |
|---|---|---|
| "The backup folder ... does not exist and could not be created." | The backup PC is off, the share name changed, or the Windows account cannot write there | Entry 15. |
| "mysqldump finished, but the backup file is missing or empty." | Disk full, or the folder cannot be written | Entries 15 and 22. |
| "The picture backup (zip) is missing or empty." | The picture zip could not be written. A backup counts only when **both** files were written | Entries 15 and 22. |
| "mysqldump stopped with exit code N." | The backup program failed | **(Technician)** Check `MYSQLDUMP_PATH` in `.env` points to a file that exists, and that MySQL is running. Read `storage\logs\laravel-<date>.log`. |
| "A backup is already running." (message when you click) | Another backup, test restore or USB copy is running | Wait a few minutes. After a power cut during a backup it can stay for up to 2 hours: see entry 28. |

**If still broken:** write down the usual list and the **Error** text from **Backup history**. Call the technician.

## 15. The backup PC or its shared folder cannot be reached

**Who:** Custodian, then technician.

**Symptom:** the backup fails with "The backup folder ... does not exist and could not be created.", or **System health** says "The backup folder cannot be reached or written to." (check **Backup folder**: "Tell IT: check that the backup PC is on and the shared folder is available."). The restore says "The backup folder cannot be reached".

**Check:**
1. **(Custodian)** Is the backup PC switched on, and is it awake (not sleeping)?
2. **(Custodian)** On the **server PC**, open File Explorer and type the backup folder, for example `\\BACKUP-PC\census-backups`. Does it open? Can you make a new text file in it?
3. **(Technician)** The automatic task does **not** use your login. It runs as the Windows account typed at the install (or as SYSTEM for a folder on the server itself). A folder that opens for you can still be closed for that account. Check that account has **write** permission on the shared folder and on the share.
4. **(Technician)** Has the backup PC's name or number changed? The folder is written in `BACKUP_PATH` in the `.env` file with forward slashes (for example `//BACKUP-PC/census-backups`).

**Fix:**
1. Switch the backup PC on. Set it to never sleep.
2. **(Technician)** Give the account write permission. If the name no longer works, correct `BACKUP_PATH` in `.env` and run `php artisan census:install --repair` (it checks that the folder can be written).
3. Click **Run backup now** on **Backups** to prove it works.

**If still broken:** write down the usual list and the exact folder path. Do not use only the server's C: disk as the backup folder: if that disk fails, the backups fail with it. If the backup PC is lost, use a second disk in the server as an interim folder (technician) and tell the Admin.

## 16. Backups fail after someone changed a Windows password

**Who:** Custodian (or technician).

**Symptom:** the red bar "The last backup failed. Tell IT." starts on the day someone changed the password of the Windows account that runs the task **Census - Scheduler**. The backup folder is usually on another PC. `health.bat` shows the backup as a Problem. The scheduler bar may show too (entry 13).

**Why:** the task **Census - Scheduler** runs as a Windows account so it can write to the backup PC. Windows saved the old password inside the task. After the password changes, the task can no longer sign in, so no backup (and no clean-up) runs. The same happens when that account is disabled or its password expired.

**Fix (on the server PC):**
1. Right-click `system\scripts\windows\install.bat`. Choose **Run as administrator**.
2. It re-checks the system and changes no data. When it asks for the Windows account, type the same account and the **new password**.
3. At the end it runs one real backup through the task. It must say "The task ran a real backup and it worked."

**To avoid it:** use an account whose password never expires, made only for this job.

**If still broken:** write down the usual list and the last lines of the window. The window says what failed: "FAILED: the backup did not work when run by the task."

## 17. Yellow bar: "The weekly USB copy is overdue ..."

**Who:** Custodian.

**Symptom:** a yellow bar: "The weekly USB copy is overdue (last: 14-Oct-2026). Plug the USB into the server and click "Copy to USB" on Backups." ("last: never" on a new server.) On **System health**, the check **Copy to USB** is a Warning.

**Check:** the last USB copy is more than 8 days ago.

**Fix:**
1. Plug the USB drive into the **server PC** (not your office PC).
2. On **Backups**, under **Backup care**, click **Copy to USB**, choose the drive, click **Copy to USB**.
3. Wait for "Copied ... to E: (... MB). Store the USB in another room."
4. Unplug the drive and keep it in another room or a locked cabinet.

**If still broken:** if it will not copy, see entry 18. **Mark USB copy done** (on **Backups**) only marks the reminder as done: use it **only** if you really copied the files another way. It does not copy anything.

## 18. Copy to USB says it cannot copy

**Who:** Custodian.

**Symptom:** a red message after **Copy to USB**, or the window shows "No USB drive found. Plug the USB drive into the server PC, wait a few seconds, then click “Look again”."

**Check:** the **Copy to USB** button makes the **server** copy the latest backup into a folder `census-backups` on a USB drive. **The USB drive must be plugged into the server PC**, not into the office PC where you are clicking. Only removable drives are listed.

| The message says | Why | Do this |
|---|---|---|
| "No USB drive found" / "Drive E: is not a removable USB drive plugged into the server. Plug the USB into the server PC and try again." | The drive is in the wrong PC, not ready yet, or Windows calls it a fixed disk | Plug it into the server PC, wait a few seconds, click **Look again**. Some external hard disks and a few sticks show up as fixed disks and are never listed: use an ordinary USB stick. |
| "There is no successful backup to copy yet. Run a backup first." | No backup has worked yet | Click **Run backup now** first (entry 14). |
| "The USB drive is full. Free some space or use another drive." | Not enough free space for the files | Delete old files you no longer need from the stick, or use a bigger one. Only files in `census-backups` named like a census backup are ever deleted by the system. |
| "The copy of ... on the USB drive is not the same size as the original. Nothing was kept. Try again." | The stick is faulty or was pulled out | Try again. If it repeats, use another stick. |
| "Copying ... to the USB drive failed. Is the drive full or removed?" or "The copy to the USB drive failed. Check the drive and try again." | The stick was pulled out or is faulty | Plug it in again and try again, or use another stick. |
| "The folder census-backups could not be created on the USB drive. Is it write-protected?" | The stick is write-protected | Slide the write-protect switch, or use another stick. |
| "The latest backup files are missing from the backup folder. Run a new backup first." or "The latest backup is damaged, so it was not copied. Run a new backup first." | The backup folder changed or the last backup is bad | Click **Run backup now**, then **Copy to USB** again. |
| "A backup or a test restore is running. Try again in a few minutes." | Only one of these runs at a time | Wait a few minutes and try again. |

**If still broken:** a failed copy does not mark the weekly USB copy as done, so the yellow reminder stays. Write down the exact message and the drive letter. The stick keeps the newest 8 backups.

## 19. Yellow bar: "The monthly test restore is overdue ..."

**Who:** Custodian.

**Symptom:** a yellow bar: "The monthly test restore is overdue (last: 14-Sep-2026). Open Backups and click "Run test restore now"." On **System health**, the check **Test restore of backups** is a Warning: "No test restore has been done yet." or "The last good test restore was on <date>, more than 35 days ago."

**Check:** no test restore has passed for 35 days. The system tests by itself on the 1st of each month at 03:00, so this means the 03:00 test did not run (the scheduler was off, entry 13) or a backup held the lock.

**Fix:**
1. Open **Backups**. Under **Backup care**, click **Run test restore now**, then **Run test restore now** again to confirm.
2. Wait. It may take a few minutes. The green message is "Test restore passed: the latest backup loads and the record counts match."
3. If it fails, see entry 20.

**If still broken:** write down the message and the **Test restore** line under **Backup care**. If the scheduler bar is also red, start with entry 13.

## 20. Red bar: "The automatic test restore failed. Tell IT."

**Who:** Custodian first, then technician.

**Symptom:** a red bar "The automatic test restore failed. Tell IT." (or "The test restore failed. Tell IT." when the Admin ran it). On **Backups** the full text is under **Status**: "The automatic test restore failed on <date time>: <reason>. Tell IT / see the operations guide." **System health** shows a Problem on **Test restore of backups**.

**What it is:** on the 1st of every month at 03:00 (and when the Admin clicks **Run test restore now**) the server loads the latest backup into a scratch database, `patient_census_restore_test`, and compares the number of patients, visits, users and closed months with the numbers saved when the backup was made. The live database is never touched. The red bar stays until a later test restore passes.

**Check and fix:** read the reason in the red text, then use the table.

| The message says | Why | Do this |
|---|---|---|
| "There is no successful backup to test." | No backup has worked yet | Click **Run backup now**, then **Run test restore now**. |
| "The latest backup has no saved record counts (it was made by an older version). Run a new backup, then test again." | The latest backup was made before this feature existed | Click **Run backup now**, then **Run test restore now**. |
| "The test restore account is not set up. Tell IT to run "php artisan census:install --repair"." | An older server has no `census_restore_test` account | Right-click `install.bat`, **Run as administrator**. It repairs the settings and asks for the MySQL root password once. Then click **Run test restore now**. |
| "The backup file ... is missing from the backup folder." or "The picture zip of the latest backup is missing from the backup folder." | Someone removed a file, or the folder changed | Click **Run backup now**, then **Run test restore now**. |
| "This backup file is incomplete" or "The picture zip ... cannot be opened" | The backup file is damaged (disk full, copy stopped) | Click **Run backup now**, check free space on the backup PC (entry 22), then **Run test restore now**. |
| "The restored copy does not match the backup (visits: backup 40, restored 39 ...)" | A real difference, or someone encoded while the backup was being made (the test allows for that) | Click **Run test restore now** once more. If it fails again, **do not ignore it**: tell the technician and the developer. The backups may not be good. |
| "A backup was still running at the scheduled time" | The 02:00 backup took more than an hour | Click **Run test restore now** later in the day. |
| Anything about "Access denied" or a MySQL error | The `census_restore_test` account or its password in `.env` is wrong | **(Technician)** Run `php artisan census:install --repair` (or `install.bat`). If `RESTORE_TEST_PASSWORD` in `.env` is wrong, empty it first and run the repair again. |

If a test restore was stopped by a power cut, the scratch database may still exist. It is dropped at the start of the next test. It never holds anything the live system needs.

**If still broken:** write down the exact message from **Backups** and the date. Do not delete anything.

## 21. Red bar: "Audit log clean-up failed: ..."

**Who:** Custodian first, then technician.

**Symptom:** a red bar "Audit log clean-up failed: <reason>" with the link **Open Backups**. On **System health**, the check **Audit log clean-up** is a Problem: "The last clean-up failed on <date time>: <reason>. Old entries stay in the audit log until it works."

**What it is:** every day at 04:30 the system archives audit entries older than 1 year to the backup folder (`audit-archive_YYYY-MM-DD.csv.gz`) before removing them. This bar means it could not write that file, so **nothing was removed** and no entry was lost.

**Check:**
1. Read the reason after the colon. Usually the backup folder is not reachable (the backup PC is off, the share name changed) or the disk is full.
2. **System health**: look at **Backup folder** and **Backup folder** free space.

**Fix:**
1. Fix the backup folder as in entry 15, and free some disk space if needed (entry 22).
2. Wait for the next run at 04:30. Or **(Technician)** run `php artisan census:prune-audit` on the server. When it works, the bar goes away and **System health > Audit log clean-up** says OK ("Last ran on <date time>.").

**If still broken:** the clean-up never runs while a backup, a test restore or a USB copy is running ("A backup or test restore is running. The clean-up will try again tomorrow."). That is not an error. Other states of the same check: "The clean-up of old audit entries has not run yet. It runs every day at 04:30." (Warning on a new server: wait for tomorrow) and "The last clean-up ran on <date>, more than 2 days ago." (Warning: check that the scheduler is running, entry 13). Write down the usual list and the reason text.

## 22. Disk space low or disk almost full

**Who:** Custodian first, then technician.

**Symptom:** on **System health**, **Server disk space** or **Backup folder** is a Warning (less than 10 GB free) or a Problem (less than 2 GB free). The page says "<size> free." and "Tell IT: free some space on the server disk." or "...on the backup PC." Backups, the audit clean-up and logs start to fail when the disk is full.

**Check:**
1. Which one is it: the server disk or the backup PC?
2. Open File Explorer, right-click the disk, **Properties**, and see what is free.
3. **(Technician)** Which folders are big? (Windows Disk Cleanup, or a folder size tool.)

**Fix, safe things to clean:**
1. Old files you put on the server yourself (downloads, the Desktop, old installers, copies of the `system` folder).
2. The Windows Recycle Bin and **Disk Cleanup** (Windows key, type `Disk Cleanup`).
3. On the backup PC, anything that is not the backup folder.
4. Move big non-system files to the USB drive.

**Never delete:** the `system` folder or anything inside it (the database files, `.env`, `storage\app\private`), the backup files (`patient_census_...sql` and `patient_census_files_...zip`: the system deletes backups older than 30 days by itself), and the `audit-archive_...csv.gz` files (they are small and must be kept).

**If still broken:** the backups grow slowly (text only). If the disk is nearly full even after cleaning, **(Technician)** move the backup folder to a bigger disk, or replace the disk. Write down the free space shown on **System health** and the date.

## 23. I closed a bar with the x and it came back

**Who:** Custodian.

**Symptom:** a red or yellow bar disappears when you click the x, and shows again later.

**Why:** the x only hides the bar **in your browser** to keep the page tidy. It does not fix the problem and does not mark anything as done. A yellow bar comes back the next day. A red bar comes back the next time you sign in. Any bar comes back at once if its text changes. The bar is always shown in full on **Backups** and **System health**.

**Fix:** solve the problem named on the bar (see the entry for it). When the problem is fixed, the bar is gone for good.

**If still broken:** if a bar stays after the problem is fixed, wait 1 minute and reload (F5): the bars are remembered for 60 seconds.

---

# System health: every check

**System health** (left menu, under Administration) lists **18 checks**. The same list is printed by `health.bat` (lines start with "OK", "WARNING" or "PROBLEM", and a line "What to do: ..." follows). **Problems** come first, then **Warnings**, then OK. The page's words "Tell IT" mean: tell the technician.

![System health: a Problem and a Warning at the top, with their What to do text](../screenshots/admin-system-health-problem.png)

In the table, **Problem** and **Warning** are the result shown. Texts in "quotes" are copied from the page. A word in <angle brackets> is replaced by the real value.

| # | Check | Result and what it says | What the page says to do | What you do |
|---|---|---|---|---|
| 1 | **Database** | **Problem:** "The system cannot reach the database." | "Tell IT: check that MySQL is running on the server." | Open the Windows **Services** app, start **CensusMySQL** (never Start All in Laragon). See entry 27. |
| 2 | **Last backup** | **Problem:** "No successful backup has been recorded." or "The last good backup was on <date>, more than 26 hours ago." | "Open Backups and click "Run backup now". If it fails, tell IT." | Entry 14. |
| 3 | **Backup of pictures** | **Warning:** "No backup to check yet." or "The last backup has no picture zip (it was made by an older version)." **Problem:** "The picture zip of the last backup is missing from the backup folder." | "Run a backup first." / "Run a new backup now." / "Tell IT: someone removed it. Run a new backup now." | Click **Run backup now**. If the zip goes missing again, **(Technician)** find out who deletes files in the backup folder. |
| 4 | **Backup folder** | **Problem:** "The backup folder cannot be reached or written to." **Warning / Problem:** "<size> free." (under 10 GB / under 2 GB), or **Warning:** "The free space could not be read." | "Tell IT: check that the backup PC is on and the shared folder is available." / "Tell IT: free some space on the backup PC." / "Tell IT to check the disk." | Entries 15 and 22. |
| 5 | **Server disk space** | **Warning / Problem:** "<size> free." (under 10 GB / under 2 GB), or **Warning:** "The free space could not be read." | "Tell IT: free some space on the server disk." / "Tell IT to check the disk." | Entry 22. |
| 6 | **Automatic tasks (scheduler)** | **Problem:** "The scheduler has never run." or "The scheduler last ran on <date>. There is no automatic backup or 8 PM sign-out until it runs." | "Tell IT: set up the Windows Task Scheduler task that runs "php artisan schedule:run" every minute." / "Tell IT: check the Windows Task Scheduler task (it runs every minute)." | Entry 13. |
| 7 | **Safe settings** | **Problem:** "APP_ENV is not "production" and APP_DEBUG is on." (one part or both) | "Tell IT: set APP_ENV=production and APP_DEBUG=false in the server settings file (.env), then rebuild the caches." | **(Technician)** Edit `.env`, then run `php artisan census:install --repair`. See *Security settings in the server file* in the [Operations guide](operations-guide.md). |
| 8 | **HTTPS certificate** | **Warning:** "The server certificate ends on <date>, in <N> days." (from 60 days before), "The address <IP> is not in the certificate. A browser that opens https://<IP>/ shows a warning.", "The certificate is good, but the login cookie may still travel over plain http:// (SESSION_SECURE_COOKIE is off)." or "HTTPS is not set up. The system runs on plain http://, so what is typed (also passwords) crosses the network unprotected." **Problem:** "The server certificate expired on <date>. Browsers show a warning instead of the Log in page.", "This server is now called <name>, but the certificate is for <names>. Browsers show a warning.", "The certificate does not have this server's address (<IP>). A browser that opens the address shows a warning.", "The server certificate was not made by the hospital certificate authority, so the office PCs do not trust it.", "HTTPS is switched on, but the server certificate file is missing." or "The server certificate cannot be read." | "Tell IT: run renew-cert.bat on the server before then. The office PCs need nothing." / "Tell IT: run renew-cert.bat on the server. The office PCs need nothing." / "Tell IT: run install.bat on the server again. It writes the HTTPS settings." / "Tell IT: run install.bat on the server again. It sets up HTTPS (operations guide, "HTTPS")." | Run `renew-cert.bat` on the server (or `install.bat` when the page says so). Entries 37 and 38, and *HTTPS* in the [Operations guide](operations-guide.md). |
| 9 | **Speed settings** | **Warning:** "OPcache is off." / "The config cache is not built." (route, event, or a list of them) / "The log level is debug." **Problem:** "The Vite development file public/hot is present." | Warning: "Tell IT: see "Speed settings" in the operations guide (OPcache in php.ini, then "php artisan optimize")." Problem: "Tell IT: delete the file public\hot in the system folder (it is only for developers), then reload the page." | Entry 29. |
| 10 | **Storage folders** | **Problem:** "The system cannot write to its storage folders." | "Tell IT: give the server account write access to the storage and bootstrap/cache folders." | **(Technician)** Give the Windows account that runs the web server and the task write access to `system\storage` and `system\bootstrap\cache`. Without it every page can fail. |
| 11 | **Upload limits** | **Problem:** "The upload limit is under 2 MB, so the logo and signature pictures cannot be uploaded." | "Tell IT: set upload_max_filesize and post_max_size to at least 2M in php.ini, then restart the web server." | **(Technician)** Laragon: Menu > PHP > php.ini. Set both lines to `2M` or more. Restart the **CensusApache** service. |
| 12 | **PHP version** | **Problem:** "PHP <version> is too old." | "Tell IT: install PHP 8.4.1 or newer." | **(Technician)** See [Requirements](../handover/requirements.md), "Adding PHP to Laragon". |
| 13 | **MySQL program (for restore)** | **Warning:** "The mysql program was not found, or it does not start." | "Tell IT: set MYSQL_PATH in the server settings file (.env) to the full path of mysql.exe, then run "php artisan census:install --repair"." | **(Technician)** `mysql.exe` is in the same folder as `mysqldump.exe` (for example `C:/laragon/bin/mysql/mysql-8.0.30/bin/mysql.exe`). Put the path in `MYSQL_PATH`, then run the repair. Backups and everything else still work. If it is not fixed, `restore.bat` asks for the path. |
| 14 | **MySQL root password** | **Problem:** "MySQL lets root in with no password, so anyone on this PC can open the database." | "Tell IT: set a MySQL root password of at least 12 characters and write it in the sealed envelope (documentations/handover/requirements.md, "MySQL root password")." | **(Technician)** Run `install.bat` again: it makes you choose the password. Put it in the sealed envelope. |
| 15 | **Test restore of backups** | **Problem:** "The last test restore failed on <date>: <reason>." **Warning:** "No test restore has been done yet." or "The last good test restore was on <date>, more than 35 days ago." | Problem: "Tell IT: see the operations guide, then open Backups and click "Run test restore now"." Warning: "Open Backups and click "Run test restore now". It also runs by itself on the 1st of each month." | Entries 19 and 20. |
| 16 | **Copy to USB** | **Warning:** "No backup has been copied to a USB drive yet." or "The last copy to USB was on <date>, more than 8 days ago." | "Plug the USB drive into the server PC, open Backups and click "Copy to USB"." | Entries 17 and 18. |
| 17 | **Audit log clean-up** | **Warning:** "The clean-up of old audit entries has not run yet. It runs every day at 04:30." or "The last clean-up ran on <date>, more than 2 days ago." **Problem:** "The last clean-up failed on <date>: <reason>. Old entries stay in the audit log until it works." | "Nothing to do yet. If this stays after tomorrow, check the Automatic tasks line." / "Tell IT: check that no backup is stuck and the scheduler is running." / "Tell IT: check that the backup folder is reachable and has free space. The clean-up tries again at 04:30." | Entry 21. |
| 18 | **System version** | Always **OK:** the version, for example "1.0.0." | "Nothing to do." | Write the version on the usual list when you call for help. |

From 30 days before the server certificate ends, the Admin also sees a yellow bar "The HTTPS certificate ends on <date> (in <N> days). Tell IT to run renew-cert.bat on the server."; once it has ended the bar is red (entry 38).

**What OK says** (so you know a healthy page): Database "Connected."; Last backup "Last good backup: <date>."; Backup of pictures "The picture zip of the last backup is in the backup folder."; Backup folder and Server disk space "<size> free."; Automatic tasks (scheduler) "Ran at <time>."; Safe settings "Production mode, debug off."; HTTPS certificate "Valid until <date>, for <the server's names and addresses>."; Speed settings "OPcache on, caches built, log level warning."; Storage folders "Writable."; Upload limits "At least 2 MB."; PHP version "PHP <version>."; MySQL program (for restore) "Found."; MySQL root password "Root needs a password."; Test restore of backups "Last good test restore: <date>."; Copy to USB "Last copy to USB: <date>."; Audit log clean-up "Last ran on <date>."; System version "1.0.0."

**Right after a first install** you will see Warnings on **Audit log clean-up**, **Test restore of backups** and **Copy to USB**. They are normal until the first night, the first test restore and the first USB copy are done.

---

# Part C: Errors and updates

## 24. Error 500 "Something went wrong"

**Who:** Custodian first, then technician.

**Symptom:** a page "Error 500 - Something went wrong". The text says: "The system ran into a problem and could not finish. Nothing was saved from this last step. Please try again, and tell the Admin if it keeps happening."

**Check:**
1. Press **F5** and try again. Does it happen every time?
2. **(Custodian)** Run `health.bat`: is there a Problem (Database, Storage folders, Server disk space)?
3. **(Technician)** Read `system\storage\logs\laravel-<date>.log` for the date and time. No passwords are written there.
4. Did it start right after an update? Entry 25 ("Unknown column").

**Fix:** fix the Problem that `health.bat` shows. Most often it is the database being stopped (entry 27), a full disk (entry 22) or a missing change after an update (entry 25).

**If still broken:** write down the usual list, the screen and the action, and the date for the log. Call the technician or the developer. Nothing was saved from the failed step: do it again once the problem is fixed.

## 25. Error 500 with "Unknown column ..." or "Base table or view not found"

**Who:** Technician.

**Symptom:** a page like "Internal Server Error" (when debug is on) with `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'zip_name'` (or another column name). On the hospital server, debug is off, so people see entry 24 instead, usually **right after new files were copied**.

**Why:** the new code needs a change in the database (a *migration*), and that change has not been run on this database yet.

**Fix on the hospital server:** do not use plain `migrate`. The daily account `census_app` is not allowed to change tables. Right-click `update.bat`, **Run as administrator**. It takes a backup first (and stops if that fails), asks for the MySQL root password, runs the migrations, rebuilds the caches and brings the site back. (The same command is `php artisan census:update`.)

**Fix on a dev PC:**
```
php artisan migrate:status --pending
php artisan migrate
php artisan migrate:status --pending
```
The first command lists what is waiting. The last one must say "No pending migrations."

**After it:**
- If you pressed **Run backup now** while it failed, the files may have been written but the run was not recorded. Run `php artisan backup:run` once so the Backups page shows a good run.
- Never run `migrate:fresh` or `migrate:reset` on `patient_census`. They erase every table. Tests run only on `patient_census_test`.

**To avoid it:** on a dev PC run `php artisan migrate` after every `git pull` or merge. On the server always finish an update with `update.bat`.

**If still broken:** write down the exact SQL text and call the developer.

## 26. An update or a restore stopped half-way (the site stays "Under maintenance")

**Who:** Custodian first (write down), then technician.

**Symptom:** the window of `update.bat` or `restore.bat` says "The update failed: ..." or "The restore failed: ..." and then "The system is STILL IN MAINTENANCE MODE. Office PCs cannot use it." The offices see "Under maintenance" (entry 3).

**Why:** the site is left in maintenance mode **on purpose**, so nobody works on a half-finished system. The window prints the next steps.

**Check:**
1. **(Custodian)** Take a photo of the whole window. Do **not** run the file again.
2. **(Technician)** Read the message after "The update failed:" or "The restore failed:".

**Fix (Technician), in the `system` folder:**
1. Fix the problem named in the message, then bring the site back with `php artisan up`.
2. Or undo it with the backup taken just before: `php artisan census:restore <backup file name>`. The window prints the exact name. For an update it is the backup taken at its start; for a restore it is the "Safety backup" line. The file is in the backup folder (`BACKUP_PATH`), named like `patient_census_2026-10-19_110711.sql`.
3. Open **System health** and fix any Problem. Log in and open one report.

**If still broken:** call the developer with the photo and the text. Anything encoded after the backup that was restored must be encoded again from paper.

## 27. After a restart the site does not open (database or web server service)

**Who:** Custodian, then technician.

**Symptom:** after the server restarted (or after a crash), the offices see "This site can't be reached", or an Apache error page, and `https://localhost/` on the server does not show the login page.

**Why:** MySQL and Apache are Windows services made by `install.bat`: **CensusMySQL** and **CensusApache**. They start by themselves when Windows starts, with nobody logged in. They start "delayed", so wait about **3 minutes** after a restart. Windows restarts them by itself after a crash (3 tries, one minute apart).

**Never click "Start All" in Laragon on this server.** Laragon would try to start its own copy and fight with the services for the same ports. If someone did, click **Stop All**, close Laragon (Exit), then restart the services below.

**Check:**
1. Wait 3 minutes after the restart.
2. Double-click `health.bat` (Run as administrator).
3. Open the Windows **Services** app. Look for **CensusMySQL** and **CensusApache**. Both must say Running and Automatic (Delayed Start).

**Fix:**
1. If one is stopped, right-click it and choose **Start**. Start **CensusMySQL** first. If it stops again, **(Technician)** open Windows Event Viewer, Windows Logs, Application.
2. Another program uses port 80 or 443 (IIS, Skype, VMware, another web server), so Apache cannot start: **(Technician)** stop that program. `install.bat` says "Another program may be using port 80 or 443 (IIS, Skype, VMware, another web server)."
3. The services are missing (someone ran `uninstall-tasks.bat`): run `install.bat` again. It is safe and changes no data.
4. The page shows an Apache error and not the login page: run `install.bat` again. It rewrites the site file and checks that `https://localhost/` shows the login page.
5. **(Technician)** Apache does not start and its error log (`<Laragon>\bin\apache\httpd-...\logs\error.log`) mentions the certificate or `server.key`: run `renew-cert.bat`. It makes the certificate again and restarts Apache.

**If still broken:** write down the usual list, the state of both services, and the last lines of `install.bat` if you ran it. See entry 34 if the server cannot be repaired.

## 28. Power failure, or the server restarted

**Who:** Custodian, then technician.

**Symptom:** the power went off, or the server PC restarted (or was restarted by Windows Update).

**What happens by itself:** Windows starts, and the services **CensusMySQL** and **CensusApache** and the task **Census - Scheduler** start without anyone logging in (wait about 3 minutes). Nobody is signed out (sessions are kept in the database). A restart never loses saved data.

**Check, in this order, when the power is back:**
1. Wait 3 minutes. From an office PC, open the system and log in.
2. Right-click `health.bat` on the server, **Run as administrator**. Every line should be OK. A Problem on "Database" means a service is stopped (entry 27).
3. Open **Backups**. Was the night's backup made? **If the power was out at 02:00, the backup is not made later by itself.** The red bar "No successful backup since ..." comes after 26 hours. Click **Run backup now** to catch up.
4. If the power failed **during** a backup, the page may say "A backup is already running." for up to 2 hours. Wait, then click **Run backup now**.
5. If the power failed during a test restore, the scratch database may still exist. It is dropped at the start of the next test. It holds nothing the live system needs.
6. Ask the offices whether the last visits they encoded are there. A visit saved before the power failed is not lost.

**Fix:** entries 13, 14 and 27 cover everything above.

**To avoid it (Technician):** put the server on a UPS. In the BIOS or UEFI of the server, set "Restore on AC power loss" (or "Power on after power failure") to on, so the server starts by itself when the power returns. Windows must also be set to never sleep.

**If still broken:** write down the usual list and the time of the power failure.

---

# Part D: Slow, reports and files

## 29. Every page is slow

**Who:** Custodian (power plan), technician (the rest).

**Symptom:** every click takes several seconds. Or **System health** shows a **Speed settings** Warning or Problem.

**Normal times** on the server (production mode): an ordinary page answers in well under 0.3 seconds, the patient search in under 0.1 seconds, a month's report in under 0.3 seconds (the first time) and a year's in about 1.3 seconds.

**Check:**
1. Open **System health** and read **Speed settings**. If it is a Warning or a Problem, do what its line says (entry below).
2. Is the server PC on the **High performance** power plan?
3. Does one PC feel slow and the others fast? Then it is that PC or its network (entry 2).
4. Is the server's disk almost full (entry 22) or very busy (a Windows update, an antivirus scan)?

**Fix:**
1. **(Custodian) Set the server's Windows power plan to High performance.** On the "Balanced" plan, newer processors move programs that have no window (the web server and the database are such programs) to their slow power-saving cores, and every page gets **2 to 4 times slower**. This is a Windows setting that **System health cannot see**. On the server PC: Windows key, type `Power Options`, Enter, choose **High performance** (click **Show additional plans** if it is not listed; in Windows 11 Settings > System > Power & battery set **Power mode** to **Best performance**). Also set sleep to **Never**. See *The High performance power plan* in the [Operations guide](operations-guide.md).
2. **(Technician)** Speed settings messages:

| The Speed settings line says | Do this |
|---|---|
| "OPcache is off." | In Laragon: Menu > PHP > php.ini. Add or fix the `[opcache]` lines in the Operations guide (*Speed settings*) and make sure `zend_extension=opcache` has no `;` in front (PHP 8.4). Restart the **CensusApache** service. |
| "The config cache is not built." (route, event) | Run `php artisan optimize` in the `system` folder. `install.bat` and `update.bat` do this by themselves: run `php artisan optimize` again after **any** change to `.env`. |
| "The log level is debug." | Run `install.bat` again: it changes `LOG_LEVEL=debug` to `warning` (servers installed before it did so). Or open `.env`, set `LOG_LEVEL=warning` and run `php artisan optimize`. |
| **Problem:** "The Vite development file public/hot is present." | Delete the file `public\hot` in the `system` folder. It is a developer file. While it exists, pages look for a developer server that does not run on the server, and **they do not load** (entry 4). Reload. |

3. **(Technician)** Antivirus scanning of the `system\storage` folder can double the time of a PDF. Ask IT to exclude that folder.
4. **(Technician)** Make sure `APP_DEBUG=false` (System health, **Safe settings**). Debug mode is slower too.
5. On a **developer PC** in dev mode (`composer run dev`), pages are 2 to 5 times slower than on the server: no caches, debug on, the Vite development server, and Windows power throttling of the background `php` window. That is expected. Measure speed with the steps in the [Developer guide](../developer/developer-guide.md) ("Performance"), not by feel.

**If still broken:** write down the usual list, the time a click takes, and the System health page. Do not restart anything just because it is slow.

## 30. Excel, PDF or Print is slow, or a chart is missing

**Who:** Custodian first, then technician.

**Normal times** with a year of busy ER data (about 60 visits a day), measured in production mode (step 7g): a month's Excel file about 0.3 seconds, its PDF (every tab, about 23 pages) about 1.2 to 1.5 seconds, a year's PDF about 1.6 seconds. Most of a PDF's time is the PDF library laying out the pages. The button says **Preparing the file…** while it works, and the buttons cannot be clicked twice. On a developer PC in dev mode Excel feels slower (about 1 second): that is **Windows power throttling** of the background `php` window, not the code. Set the PC's power plan to High performance and see entry 29.

**A period you just looked at is not counted again.** The figures of an open period are kept for up to one hour, and thrown away as soon as any visit, patient, list or month changes. Nothing to clear. A change made by hand in MySQL, outside the system, is not noticed until the hour is over. To force a fresh count, **(Technician)** run `php artisan cache:clear`.

**Still slow (more than 10 seconds for a month)? (Technician)**
1. Check that the folder `system\storage\fonts` exists and is writable (it is in the update). The PDF keeps its font data there.
2. Check the MySQL version. The report needs **MySQL 8** (it uses one query for each patient's latest visit). With MySQL 5.7 the report stops with a database error.
3. Antivirus scanning of `system\storage` can double the time of a PDF. Ask IT to exclude it.
4. Right after a very large load of visits (for example a bulk import of a whole year), the first report can take much longer, because MySQL has not yet gathered fresh statistics about the table. Run `ANALYZE TABLE visits, patients;` once in MySQL (or wait a few minutes). `restore.bat` and a confirmed import do this by themselves.
5. Every page is slow too: entry 29.

**A chart is missing.** On a category tab, a chart appears only with its table. A category with no patients shows "No visits encoded for ... in this period." instead of tables and charts. A period with nothing to chart says **No visits in this period**. The **This period vs previous** chart is left out when the period before it has no visits from before the system (January 2026), because the old records are not in the system.

**The chart is blank in the PDF.** The PDF draws charts with its own drawing library. If one chart is missing in the PDF but shows on the screen, write down the report, the tab and the time, and send `storage\logs\laravel-<date>.log` to the developer.

**If still broken:** write down the usual list, the report, the tab, the file type (**Export PDF**, **Export Excel** or **Print**) and how many seconds it took. If you see "Too many requests, wait a minute and try again.", see entry 10.

## 31. Report numbers look wrong

**Who:** Admin (custodian).

**Symptom:** a number on **Reports** is not what the office expects.

**Check, in this order:**
1. **The period and the tab.** The tabs are **OPD**, **ER**, **Admission** and **Summary**. The numbers on each tab are for that category only. Click **Generate** after you change the period.
2. **Open or closed month.** A closed month shows the saved copy and never changes. An open month can change when a visit is corrected. Under the title, **Not final – month still open**, **Not final – custom range** or **Not final – no saved copy** means the report is not final.
3. **The Summary counts each patient once**, using their latest visit in any category. So the Summary total can be **lower** than the three categories added together. The page says so.
4. **Visits in Trash** are never counted. Open **Trash** to see whether a visit was moved there.
5. **A correction to a patient's name or birthdate** changes all their visits.
6. **Compare with Records:** open **Patient Records**, use the same dates, and count the same category.
7. Each patient is counted **once for each category in a period**, however many visits they had.

**Fix:** correct the visit (or restore it from Trash). For a closed month, **Reopen month**, correct, **Close month** (entry 12).

**If still broken:** write down the period, the tab and one example (the Patient ID and visit date, never real names in an e-mail), and call the technician or developer.

## 32. PDF or Print: blank page, missing logo or signature

**Who:** Admin (custodian), then technician.

**Symptom:** the PDF is blank, the logo is missing, the signature pictures are missing, or the print preview is empty.

**Check:**
1. **Signature pictures show only on a final report:** a closed month, or a quarter or year when every month in it is closed. An open month or a custom range shows the names and titles over a blank signature line with the note "Not final – month still open" or "Not final – custom range". This is not a fault.
2. **Excel never has pictures.** Only names and titles.
3. The logo comes from **Hospital settings**. Is a logo uploaded there?
4. **Print** opens a new browser tab and starts the Print dialog there. A pop-up blocker can stop the tab. Allow pop-ups for the system's address.
5. Printed pages: in the browser's Print dialog check the paper size (A4) and turn **Background graphics** on if the colours of a chart are missing.
6. Print, PDF and Excel are always light, even when the screen is dark.

**Fix:** upload the logo or signatures in **Hospital settings** (a PNG or JPG, 1 MB at most). For a blank PDF, see entry 30 and **(Technician)** check that `system\storage\fonts` exists and is writable.

**If still broken:** write down the report, the tab, **Print** or **Export PDF**, the browser and the time.

## 33. The downtime import says no

**Who:** Admin.

**While the system is down:** the offices write the visits in the downtime template (a copy on every office PC and on paper). The Admin imports the file when the system is back. The steps are in the [Downtime procedure](downtime-procedure.md) and, for the Admin, in *When the system is down* in the [Operations guide](operations-guide.md). **Download the template now**, before you need it: **Patient Records > Import > Download template**. It cannot be downloaded while the system is down.

If the template is missing on every PC and the system is down, use any spreadsheet with these columns in this exact order, one row for each visit, and save it as `.xlsx` or `.csv` (UTF-8, comma): Visit Date, Visit Time, Patient ID, Last Name, First Name, M.I., Sex, Birthdate, Age, Branch, Rank / Type, Rank Other (specify), Serial No., Diagnosis, Diagnosis Other (specify), Category, Remarks, Written by. Write the names exactly as in the lists.

**What the import says, and what to do:**

| Message | Why | Do this |
|---|---|---|
| "The first row must be the column names of the downtime template ... Column 4 should be ..." | The header row was changed, a column was added or removed, or it is a different file | Copy the rows into a fresh template (download it again) and upload again. |
| "This file can't be read." | It is not a real Excel or CSV file, or it is damaged | Open it in Excel, **Save As** `.xlsx`, upload that. |
| "This file has more than 2,000 rows. Split it into smaller files." or "bigger than 2 MB" | Too big for one import | Split the file and import the parts one at a time. |
| "Visit Date “03/11/2026” is not a date" | The date is written in another way | Write dates as `2026-11-03`, or use a real Excel date cell. |
| "Visit Time ... is not a time" | AM / PM or a typo | Write the time as 24-hour `14:05`. |
| "September 2026 is closed. Reopen September 2026 first." | The month was closed in Reports | Reopen the month, import, close it again. |
| "Visit Date is before January 2016" | The system takes old records back to January 2016 | Check the year. Older visits cannot be imported. |
| "Serial No. is only for AFP personnel and retirees" | The row has a serial number, but the type is Dependent, Civilian or another type without one | Clear the serial number, or correct the branch or type. A retiree has a **Retired** branch, for example **Retired Army** with the last rank, or **Retired** when the service is not known. |
| "Serial No. ... is already on file for P-..." or "is also in row N for a different person" | One number for two people | Check the number. If it is the same person, write the name and birthdate as they are on file. |
| Warning "Serial No. is different from P-... on file" | The patient has another number | The visit is imported, the number on file stays. Correct the patient in **Patient Records** if the file is right. |
| "Branch “X” is not on the list" or "Rank / Type “X” is not on the Army list" | Misspelled, or a rank of another branch | Pick it from the dropdown. If it is not on the list, choose **Other (specify)** and write the name in the next column. |
| "... is turned off" or "was removed from the list" | A list item was switched off or sent to Trash after the template was made | Pick another item, or restore it in **Dropdown Lists** or **Trash**. |
| "Patient ID P-000012 does not match this row" | The ID belongs to another person, or the name or birthdate was mistyped | Correct the ID or the name and birthdate. Leave the ID blank for a new patient. |
| "Patient ID ... was not found" or "is in Trash" | A wrong ID, or the patient was moved to Trash | Correct the ID, or restore the patient in **Trash**. |
| Warning "Will be linked to P-..." | A patient with the same name and birthdate exists | Fine if it is the same person. If not, tick **Save as a new patient instead**. |
| Warning "Possible duplicate visit" | The patient already has a visit in the same category at the same minute | Leave it unticked unless it really is a second visit. |
| Warning "Same patient, date and time as row N" | The same patient is written twice | Leave one of them unticked. |
| "That file is no longer available. Upload it again." | The file waited more than one hour, or it was cancelled | Upload it again. |
| "This file was already imported." | The same file was confirmed twice (double click or two tabs) | Nothing to do: the first import is saved. Check **Past imports**. |
| "Not imported: row N now looks like a possible duplicate..." | A visit for that patient at the same date and time was saved after the preview (for example on the Encode screen) | The other rows were imported. The file stays: read the preview again and tick the row only if it is a real second visit. |
| "... is closed. Reopen ... first. Nothing was imported." | A month was closed after the preview | Reopen the month (Reports), then import again. |
| "Row N: the branch ... was turned off or removed after the preview" | A branch, rank or diagnosis in the file was changed in Lists while you were importing | Check the preview again and import again. |
| "This file is too large to read." | The sheet is formatted far below the last row (for example down to row 1,000,000) | Copy your rows into a new copy of the downtime template and upload that. |
| "A month is being closed or reopened right now." | Someone is closing a month at the same moment | Wait a minute and try again. |
| "The import could not be saved, so nothing was imported." | A database problem. Nothing was saved | Wait a minute and click **Import** again. If it repeats, run `health.bat` and read `storage/logs/laravel-<date>.log`. |

**Imported the wrong file:** **Past imports > Undo import**. It moves the visits to Trash with the reason "Wrong import". Restore single visits from **Trash** if needed (restore the patient first).

**Why a file disappears:** an uploaded file waits in `storage/app/private/imports` for one hour at most and is deleted after the import or when cancelled. A cleanup runs every 15 minutes. It is not included in backups.

**Letters like Ñ show as ? or odd symbols:** save the CSV as **CSV UTF-8** (or use `.xlsx`). A plain Windows "CSV" is converted automatically, but another encoding may not be.

**If still broken:** write down the exact message and the row number.

---

# Part E: The big ones

## 34. The server PC died

**Who:** Technician, with the custodian.

**Symptom:** the server PC will not start, or its disk is broken, or it was stolen or lost. Nobody can open the system.

**Check:** do **not** try to reinstall over the old data. First find out whether the backups are safe: is the backup PC on and does its backup folder open? Is the weekly USB drive in the other room?

**Fix:** follow the [Recovery guide](recovery-guide.md), step by step. In short: prepare a new PC (see [Requirements](../handover/requirements.md)), copy the `system` folder, run `install.bat`, then run `restore.bat` with the newest backup **made before the server died** (from the backup PC, or from the USB drive's `census-backups` folder), and check the record counts with the Admin. **Do not pick number 1 in the list:** on a new PC that is the empty backup `install.bat` just made.

**Everything encoded after the last backup is lost. It must be encoded again from paper.** While the system is down the offices use the [Downtime procedure](downtime-procedure.md).

**If still broken:** write down what the backup folder holds (the newest `patient_census_...sql` and `patient_census_files_...zip` names) and call the developer.

## 35. Still stuck

Write down the usual list (the time, the exact words, a photo of **System health** or `health.bat`, which PC, what you tried). Then tell the technician or the developer.

**For the technician:**
- `system\storage\logs\laravel-<date>.log` has the system's errors (no passwords are written there). `system\storage\logs\scripts.log` has one line each time a double-click file started and ended. `system\storage\logs\install.log` has what the install did.
- Run `php artisan census:health` for the same list as the **System health** page. Exit code 1 means there is at least one Problem.
- Never run `migrate:fresh`, `migrate:reset`, `census:install --force` or a restore on a server with real data without a fresh backup and the developer's agreement.

---

# Part F: Certificate warnings in the browser (HTTPS)

The system is opened with `https://`. The browser checks the server's certificate each time. When the check fails it shows a full-page warning instead of the Log in page. **Never click "Advanced" and then "Continue" or "Proceed".** Find out which entry below fits: the warning page names the reason in small grey text (Chrome and Edge show a code such as `NET::ERR_CERT_AUTHORITY_INVALID`; Firefox shows "Warning: Potential Security Risk Ahead" and a code such as `SEC_ERROR_UNKNOWN_ISSUER` under **Advanced**).

## 36. "Not secure" or "Your connection is not private" on one office PC

**Who:** Custodian.

**Symptom:** on one office PC, Chrome or Edge shows "Your connection is not private" with `NET::ERR_CERT_AUTHORITY_INVALID`, or Firefox shows "Warning: Potential Security Risk Ahead" with `SEC_ERROR_UNKNOWN_ISSUER`. Or the address bar says **"Not secure"**. Other PCs open the system with a lock.

**Why:** that PC does not trust the hospital certificate yet. Every office PC must run `trust-certificate.bat` once (a new PC, a PC with Windows reinstalled, or a PC that was set up before a **new** hospital certificate was made).

**Check:**
1. Is it only this PC? If **every** PC shows a warning, see entries 37 and 38 instead.
2. Was `trust-certificate.bat` ever run on this PC (as administrator)?
3. Does the address start with `https://`? A desktop shortcut made before HTTPS may still say `http://`. The server sends it on to `https://` anyway.

**Fix:**
1. Take the `for-office-pcs` folder (USB stick, from `system\for-office-pcs` on the server). On this PC, right-click `trust-certificate.bat`, **Run as administrator**, **Yes**. Wait for "OK  This PC trusts the hospital certificate (Chrome and Edge)." Press any key.
2. Close **all** browser windows and open the new desktop shortcut **Patient Encoding and Reports**.
3. Firefox: the window says "OK  Firefox uses the same list. Close Firefox and open it again once." Do that.
4. Use the `for-office-pcs` folder that `install.bat` or `renew-cert.bat` made **last** on the server: an old copy from before a new hospital certificate does not help.

**If still broken:** **(Technician)** on that PC, press the Windows key, type `certlm.msc`, Enter. Under **Trusted Root Certification Authorities > Certificates** there must be **Patient Census Hospital CA**. If it is there and the browser still warns, compare its dates with `census-ca.crt` on the server (a newer hospital certificate replaces the old one). Write down the warning code and call the technician.

## 37. The certificate is for another name or number

**Who:** Custodian, then technician.

**Symptom:** every PC (or every PC that uses one address) shows "Your connection is not private" with `NET::ERR_CERT_COMMON_NAME_INVALID` ("This server could not prove that it is ..."), or Firefox `SSL_ERROR_BAD_CERT_DOMAIN`. **System health** shows a Problem on **HTTPS certificate**: "This server is now called <name>, but the certificate is for ..." or "The certificate does not have this server's address (<IP>)...", or a Warning "The address <IP> is not in the certificate."

**Why:** the server certificate holds the server's name and IP addresses as they were when it was made. The server was renamed, got a new IP address (it should have a fixed one), or the PC uses a name IT added on the network that is not in the certificate.

**Check:** on the server, run `health.bat` and read **HTTPS certificate**. Run `ipconfig` and compare the IPv4 address with the one on the card next to the office PCs.

**Fix:**
1. On the server, right-click `renew-cert.bat`, **Run as administrator**. It makes a new server certificate with the server's name and addresses **now**, and restarts the web server. The office PCs need nothing for the certificate.
2. If the server got a **new name**, run `trust-certificate.bat` from the new `for-office-pcs` folder on each office PC once: it makes a new desktop shortcut with the new name. Update the cards next to the office PCs.
3. **(Technician)** A second name that IT gave the server (for example `census-server`): add `HTTPS_EXTRA_NAMES=census-server` to `.env`, run `php artisan optimize`, then `renew-cert.bat`.
4. **(Technician)** Give the server back its fixed IP address if it lost it.

**If still broken:** write down the usual list, the warning code, the address typed and the server's `ipconfig` lines.

## 38. The certificate expired, or ends soon

**Who:** Custodian.

**Symptom:** a yellow Admin bar "The HTTPS certificate ends on <date> (in <N> days). Tell IT to run renew-cert.bat on the server.", or a red one "The HTTPS certificate expired on <date>. Browsers show a warning. Tell IT to run renew-cert.bat on the server." Or every PC shows "Your connection is not private" with `NET::ERR_CERT_DATE_INVALID` ("its security certificate expired"), Firefox `SEC_ERROR_EXPIRED_CERTIFICATE`. **System health**, **HTTPS certificate**: Warning "The server certificate ends on <date>, in <N> days." or Problem "The server certificate expired on <date>. ..."

**Why:** the server certificate lasts 825 days (about 2 years and 3 months). System health warns 60 days before.

**Check:**
1. Does **every** PC show it, or only one? If only one PC says the certificate expired, look at **that PC's date and time** (bottom right of the screen). A PC with a wrong date (often a dead clock battery, the date shows a year long ago) shows this warning for a good certificate.
2. On the server, run `health.bat` and read **HTTPS certificate**.

**Fix:**
1. On the server PC, open `C:\census\system\scripts\windows\`, right-click `renew-cert.bat`, **Run as administrator**, **Yes**. Wait about a minute for "OK  https://localhost/ shows the login page with the new certificate", then press any key. The office PCs need nothing.
2. One PC with a wrong date: set the right date and time on that PC (**(Technician)** if its clock battery is dead, replace it).
3. Open **System health**: **HTTPS certificate** is OK again and the bar is gone.

**If still broken:** if `renew-cert.bat` says "No new certificate was made.", write down its message (for example "The hospital certificate authority is missing or no longer valid. Run install.bat on the server.") and run `install.bat` again, or call the technician.

## 39. "This address is not one of this server's names"

**Who:** Custodian, then technician.

**Symptom:** a white page with only the text "This address is not one of this server's names. Use the address or desktop shortcut the custodian gave you." (the browser may show "Error 421").

**Why:** since Step 7h-3 the server answers only to the names and addresses in its certificate (the computer name, its full and short Windows names, `HTTPS_EXTRA_NAMES`, its IP addresses, `localhost`). Someone typed another name, or IT gave the server a new name on the network that is not in the certificate yet.

**Check:** compare the address in the browser with the card next to the office PCs, and with the desktop shortcut **Patient Encoding and Reports**.

**Fix:**
1. Use the desktop shortcut or the address on the card.
2. **(Technician)** If the new name must work: add it to `HTTPS_EXTRA_NAMES` in `.env` (for example `HTTPS_EXTRA_NAMES=census-server`), run `php artisan optimize`, then `renew-cert.bat` (entry 37). The new name works as soon as the new certificate is made.
3. **(Technician)** The server got a new IP address: give it back its fixed address, or run `renew-cert.bat`.

**If still broken:** write down the address typed, the server's `ipconfig` lines and the names on the **HTTPS certificate** line of System health.

## 40. "This change was sent from another site, so it was refused."

**Who:** Technician.

**Symptom:** the page "Not allowed" (Error 403) with "This change was sent from another site, so it was refused." after clicking a save button.

**Why:** since Step 7h-3 a save or delete is accepted only from the system's own pages. The browser said the click came from another site: a link or form on another web page, an e-mail, or a saved page opened from a file. This protects the patients' data if a person is tricked into clicking such a link.

**Check:** was the form opened from the system's own address (the desktop shortcut), or from a link somewhere else? `system\storage\logs\laravel-<date>.log` has a line "Refused a change sent from another site." with the page and the other site's address.

**Fix:** close that page, open the system with the desktop shortcut and do the change again there. Nothing was saved from the refused click.

**If still broken:** if it happens on the system's own pages, write down the browser and its version, the address in the address bar and the log line, and call the developer.
