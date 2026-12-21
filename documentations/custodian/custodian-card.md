# Custodian Card

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The System custodian. Print on one A4 page and keep it beside the server PC. |

| When | What to do |
|---|---|
| **Every day** | Log in as **Admin** (only the Admin sees the warning bars). **No red bar** at the top. **System health** says "Everything is working." |
| **Every week** | USB into the **server PC**. **Backups** > **Copy to USB**. Wait for the green "Copied ..." message. USB to another room. |
| **Every month** | **Backups** > **Backup care**: **Test restore** says "Passed on ..." (it runs by itself on the 1st, 03:00). |
| **Every 3 months** and after a list change | **Patient Records** > **Import** > **Download template**. Copy to every office PC and print ([Downtime procedure](downtime-procedure.md)). |

## When you see red or yellow, do this

| The bar says | Do this. Then call |
|---|---|
| **Red:** "Automatic tasks are not running (no backup, no 8 PM sign-out). Tell IT." | Wait 5 minutes, press F5. Still red: run `health.bat` on the server PC (as administrator) and photograph it. **Then call IT** the same day. |
| **Red:** "The last backup failed. Tell IT." | Check the backup PC is on. **Backups** > **Run backup now**. **Then call IT** if it fails again. |
| **Red:** "No successful backup has been recorded yet. Tell IT." | **Backups** > **Run backup now**. **Then call IT** if it fails. |
| **Red:** "No successful backup since ... Tell IT." | Check the backup PC is on. **Backups** > **Run backup now**. **Then call IT** if it fails. |
| **Red:** "The automatic test restore failed. Tell IT." (or "The test restore failed. Tell IT.") | **Backups** > **Run backup now**, then **Run test restore now**. **Then call IT** (the developer if it says "does not match"). |
| **Red:** "Audit log clean-up failed: ..." | Check the backup PC is on and has free space. It tries again at 04:30. **Then call IT** if red after 2 nights. |
| **Yellow:** "The weekly USB copy is overdue ..." | Do the weekly job above. **Then call IT** if it says "No USB drive found". |
| **Yellow:** "The monthly test restore is overdue ..." | **Backups** > **Run test restore now**. **Then call IT** if it fails. |
| **Yellow** or **red:** "The HTTPS certificate ends on ..." / "... expired ..." | On the server PC, in `system\scripts\windows`, right-click `renew-cert.bat` > **Run as administrator**. Wait for "Finished.". The office PCs need nothing. |
| An office PC says **"Not secure"** or **"Your connection is not private"** | On that PC run `trust-certificate.bat` from the `for-office-pcs` USB stick (as administrator). Never click "Advanced" > "Continue". **Then call IT** if every PC says it. |
| **System health** shows a **Problem**, or no office PC can open the system | Run `health.bat` on the server PC (as administrator). Read "What to do". Photograph it. **Then call IT** at once. |

The **x** on a bar only hides it (yellow: until tomorrow, red: until your next sign-in).

**IT / technician:** ....................................... phone ................... **Developer:** ....................................... phone ...................

**The server PC is in:** ....................................... **Office PCs open:** `https://....................../`

**Everyone is signed out every day at 8:00 PM.** This is normal. Log in again. **Admin forgot the password:** run `reset-admin-password.bat` on the server PC. **The server PC died:** give the [Recovery guide](recovery-guide.md) and the backups to IT.
