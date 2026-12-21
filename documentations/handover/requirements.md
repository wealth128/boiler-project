# Requirements: what to install first

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | Part 1: the technician who installs the system on the hospital server PC (no programming tools needed). Part 2: the developer who builds the ready-to-install folder. |

This page has two parts.

- **Part 1: the server PC.** What to install, in which order, and what goes on the handover USB.
- **Part 2: the developer PC.** How to build the ready-to-install folder.

Next steps after this page: [deployment-steps.md](deployment-steps.md) (install on the server), and the first run on a spare PC: [spare-pc-test.md](spare-pc-test.md). Day-to-day care of the server is in [../custodian/operations-guide.md](../custodian/operations-guide.md).

---

## Part 1: The server PC

### What the server does NOT need

**Composer, Node.js and Git are NOT needed on the server.** The ready-to-install folder already contains everything the system needs to run: the `vendor` folder (the PHP parts) and `public\build` (the screens). You only copy the folder and run `install.bat`.

The server has **no internet**. Every installer below is copied onto the **handover USB** beforehand. Nothing is downloaded on the server.

### Minimum PC

| Item | Minimum | Better |
|---|---|---|
| Windows | Windows 10 or 11, **64-bit** | Windows 11 Pro, all updates installed |
| Memory | 4 GB | 8 GB |
| Free disk space | 10 GB on the drive that holds the system folder | 50 GB |
| Network | Cable to the hospital network, a **fixed IP address** | |
| Power | Never sleeps. On a UPS. | |
| Port 80 | **Free.** No other web server on this PC (IIS, Skype, another Apache, XAMPP). It only sends browsers on to `https://`. | |
| Port 443 (HTTPS) | **Free.** The system itself. VMware Workstation and some remote-access programs use it: stop them or move them. | |

`install.bat` opens ports 80 and 443 in the Windows Firewall to the hospital network only (the server's own subnet), and blocks MySQL's port 3306 from outside.

The backups go to a shared folder on a **second PC**, not to the server's own disk.

### What to install, in this order

All files are on the handover USB. The file names below are the ones expected from each vendor's download page. **The "Version tested" column is filled in during the spare-PC test** (see [spare-pc-test.md](spare-pc-test.md), section 0). It is empty until that test is done.

| # | Installer | Expected file name | Version tested | Why |
|---|---|---|---|---|
| 1 | Microsoft Visual C++ Redistributable 2015-2022, **x64** | `vc_redist.x64.exe` | [fill in at the spare-PC test] | PHP, Apache and MySQL will not start without it. |
| 2 | Laragon, **Full** edition (includes Apache, MySQL 8 and PHP) | `laragon-wamp.exe` | [fill in at the spare-PC test] | Gives the server PHP, Apache and MySQL. |
| 3 | Only if Laragon's PHP is older than 8.4.1: PHP, **Thread Safe**, x64 zip | `php-8.4.<n>-Win32-vs17-x64.zip` (or newer) | [fill in at the spare-PC test] | The locked system packages need PHP 8.4.1 or newer. |
| 4 | The ready-to-install folder | `census-system-<date>.zip` | system v1.0.0 (`config/census.php`) | The system itself, with `vendor` and `public\build` inside. |

Do **not** use the "Lite" or "portable" Laragon editions unless you checked that they include MySQL 8 and Apache. `install.bat` checks and tells you.

**HTTPS needs nothing extra.** `install.bat` makes the certificates with PHP's `openssl` extension (one of the seven extensions below), and Apache's HTTPS part (`mod_ssl`) comes with Laragon Full. No internet, no new program.

### What goes on the handover USB

Tick each line when the file is on the USB. Bring a second, empty USB drive for the weekly backup copies (it stays at the hospital, see [../custodian/operations-guide.md](../custodian/operations-guide.md)).

| ☐ | Item | Notes |
|---|---|---|
| ☐ | `vc_redist.x64.exe` | From Microsoft. Write the version in the table above. |
| ☐ | `laragon-wamp.exe` (Laragon **Full**) | Write the version in the table above. |
| ☐ | PHP 8.4 Thread Safe x64 zip | Only if the Laragon PHP is older than 8.4.1. |
| ☐ | `census-system-<date>.zip` | Built in Part 2. Contains `system\` with `vendor\` and `public\build\`. No `.env`. |
| ☐ | Source code: a ZIP copy of the whole project | `planning\`, `documentations\`, `prototype\`, `system\`. The repository access is handed over separately (see [acceptance-form.md](acceptance-form.md)). |
| ☐ | Documents as PDF (and Markdown) | Everything in the `documentations\` folder. Printed copies are handed over on paper. |
| ☐ | Blank [acceptance-form.md](acceptance-form.md), [training-plan.md](training-plan.md) attendance sheet and [maintenance-calendar.md](maintenance-calendar.md) | Print on A4. |
| ☐ | The sealed envelope sheet | **Empty.** Filled in on the server during the install. Never put a password on the USB. |
| ☐ | A small USB stick for the office PCs (labelled "for-office-pcs") | **Empty** at first. After the install, copy `system\for-office-pcs` from the server onto it: `trust-certificate.bat`, the hospital certificate `census-ca.crt` and the server's addresses. Each office PC runs `trust-certificate.bat` once, so the browser shows a lock and not "Not secure". Nothing secret is on it. |

### Step by step

1. **Prepare Windows.** Install all Windows updates. Set the PC name (for example `CENSUS-SERVER`). Set a fixed IP address. Set "never sleep". Turn on the screen lock after 5 minutes. Set the power plan to **High performance** (see "Power plan" below).

   ![Windows Settings, System, Power: Sleep set to Never](../screenshots/custodian-windows-power-sleep-never.png)

   ![Network adapter properties with the fixed IP address](../screenshots/custodian-network-fixed-ip.png)

2. **Install the Visual C++ Redistributable.** Double-click `vc_redist.x64.exe`. Tick the licence box. Click **Install**. Click **Yes** when Windows asks. Restart the PC if it asks.

   ![Visual C++ installer finished](../screenshots/custodian-vcredist-finished.png)

3. **Install Laragon Full.** Double-click `laragon-wamp.exe`. Keep the folder `C:\laragon`. If the installer has an option to start Laragon or run it with Windows, **untick it**. The system will start by itself later through Windows services.

   ![Laragon installer: folder C:\laragon, start-up options unticked](../screenshots/custodian-laragon-installer.png)

4. **Open Laragon once and check PHP.** Open Laragon. Right-click its window (or use the **Menu**), choose **PHP**, then **Version**. The ticked version must be **8.4.1 or newer**. If it is older, follow "Adding PHP to Laragon" below first.

   ![Laragon menu: PHP, Version](../screenshots/custodian-laragon-php-version.png)

5. **Check the PHP extensions.** Menu, PHP, **Extensions**. These must be ticked: `gd`, `intl`, `zip`, `mbstring`, `pdo_mysql`, `fileinfo`, `openssl`.

   ![Laragon PHP extensions list with the seven ticked](../screenshots/custodian-laragon-php-extensions.png)

6. **Turn on OPcache** (see "OPcache (php.ini)" below).
7. **Check that Laragon starts.** Click **Start All**. Apache and MySQL must both show as running. Leave it running: `install.bat` will tell you when to stop it. **After the install you never click Start All on this server again.**

   ![Laragon with Apache and MySQL running](../screenshots/custodian-laragon-running.png)

8. **Copy the system.** Copy the ready-to-install folder from the USB to the server, for example to `C:\census\`. Unzip it so that `C:\census\system\artisan` exists. Use a folder name without spaces.

   ![File Explorer showing C:\census\system](../screenshots/custodian-census-folder.png)

9. **Choose and check the backup folder** (see "Where the backups go" below). If it is a shared folder, open it from the server (for example `\\BACKUP-PC\census-backups`). Make a new empty text file inside it, then delete it. Write down the Windows account that can write there.

   ![Backup PC shared folder opened from the server](../screenshots/custodian-backup-share-open.png)

10. **Run the install.** Follow [deployment-steps.md](deployment-steps.md) (Part D) or section 1 of [../custodian/operations-guide.md](../custodian/operations-guide.md) ("First install"). Right-click `system\scripts\windows\install.bat` and choose **Run as administrator**.

    ![install.bat requirements check, all OK](../screenshots/custodian-install-requirements-ok.png)

### Where the backups go (BACKUP_PATH)

The system saves a backup every night at 02:00. The install asks where to save them. The answer is stored as `BACKUP_PATH` in the settings file (`.env`). Choose one of these:

- **A shared folder on a second PC**, for example `//BACKUP-PC/census-backups`. This is the best choice.
- **A second disk inside the server**, for example `D:/census-backups`.

**Never use only the server's main disk (C:).** If that disk breaks, the system and its backups are lost together. Type the folder with **forward slashes** (`/`), not backslashes. For a shared folder on another PC, the install asks for a Windows account that can write to it (see [deployment-steps.md](deployment-steps.md), Part D).

The backup folder also holds the folder `https-ca`: a copy of the hospital certificate and its **secret key**, written once by `install.bat`. A new server takes it from there, so the office PCs need nothing again. Share the backup folder with the server's backup account only (it holds all patient data anyway).

### MySQL root password

Laragon's MySQL starts with the user `root` and **no password**. Anyone who can sit at the server could open the whole database.

- **At install:** `install.bat` (through `census:install`) detects this and makes you set a new password before anything else. It asks twice, nothing shows on the screen, and it must be at least 12 characters. It then says "Write this in the sealed envelope." Write it on the accounts sheet. It is never saved on the PC.
- **After install:** System health has a check called **MySQL root password**. It tries one login as root with an empty password and stores nothing. If MySQL lets it in, the check shows a **Problem**. A bad answer here means a PC where root still has no password.
- **If System health shows that Problem on an existing server:** open Command Prompt as administrator, go to the `bin` folder of Laragon's MySQL (for example `C:\laragon\bin\mysql\mysql-8.0.30\bin`) and type `mysqladmin -u root password`. It asks for the new password. Choose at least 12 characters and write it in the sealed envelope.
- **On a developer PC** the same Problem shows if root has no password. That is accurate and harmless on a PC with no real data.

### What `install.bat` checks before it changes anything

It stops, changes nothing, and says what to do for each line that says **FIX**.

| Check | If it says FIX |
|---|---|
| Windows 10 or 11, 64-bit | Use another PC. |
| Memory at least 4 GB | Add memory, or use another PC. |
| At least 10 GB free disk space | Free space, or move the system folder to a bigger drive. |
| Visual C++ Redistributable (x64) installed | Install `vc_redist.x64.exe` from the USB, restart, run again. |
| Laragon found, with MySQL 8 and Apache | Install Laragon **Full** from the USB. |
| PHP starts and is 8.4.1 or newer | See "Adding PHP to Laragon". |
| PHP is the Thread Safe build | Apache cannot use the Non Thread Safe build. Use the Thread Safe zip. |
| Port 80 is free | Stop the program that uses it. The message names it. |
| Port 443 is free | The same: stop the program that uses it (often VMware Workstation). The message names it. |

The next lines come from `php artisan census:install`, which runs right after: the seven PHP extensions, OPcache, the writable folders, the upload limits (2 MB or more) and that MySQL can be reached. Each one also says FIX with one line on what to do.

The Visual C++ check reads the Windows registry. If `php.exe` does not start at all and the registry says it is installed, `install.bat` says so and asks you to choose another PHP in Laragon.

### Adding PHP to Laragon

Do this only if Laragon's own PHP is older than 8.4.1.

1. On a PC with internet, download the **Thread Safe** x64 zip of PHP 8.4 (or newer) from windows.php.net. Its name looks like `php-8.4.<n>-Win32-vs17-x64.zip`. Put it on the handover USB.
2. On the server, unzip it into a new folder inside `C:\laragon\bin\php\`, for example `C:\laragon\bin\php\php-8.4.<n>-Win32-vs17-x64`. The file `php.exe` must sit **directly** in that folder.
3. In Laragon: Menu, PHP, Version. Choose the new folder.
4. Laragon makes its `php.ini` from the template. Open Menu, PHP, Extensions and tick the seven extensions in step 5 above.
5. Run `install.bat`. It uses the newest `php-*` folder in `C:\laragon\bin\php`. If Apache still points to another version, it warns you and tells you to choose the right one in Laragon.

### OPcache (php.ini)

OPcache keeps the compiled PHP files in memory, so the system does not read and compile about 1,500 files on every click. `census:install` shows **OPcache is on** as FIX when it is off, and **System health > Speed settings** shows a Warning. Open Laragon's `php.ini` (Menu, PHP, php.ini) and make sure these lines are there. With PHP 8.4 the line `zend_extension=opcache` must have no `;` in front of it; PHP 8.5 and newer have OPcache built in, so that line is not needed.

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

Then restart the web server (the **CensusApache** service, or restart the PC). Keep `validate_timestamps=1`: after an update the new files are used within 2 seconds, with no restart. Keep `opcache.save_comments=1`: some libraries read the comments of the code. After `php artisan optimize` (done by `install.bat` and `update.bat`) the server is in its fastest setting; see "Speed settings" in [../custodian/operations-guide.md](../custodian/operations-guide.md).

### Power plan

Set Windows to **High performance** (Settings, System, Power). On "Balanced", Windows moves background programs such as the web server to the slow power-saving cores of newer processors, which made pages 2 to 4 times slower on the developer's laptop.

---

## Part 2: The developer PC

For the person who changes the system and builds the ready-to-install folder.

### What to install

| Tool | Version | Why |
|---|---|---|
| PHP | 8.4.1 or newer, Thread Safe (8.5.5 is what the project is built with) | Runs the code. `composer.json` requires `^8.4.1`, because the locked packages need it. |
| Composer | 2.x (2.9.7 in use) | PHP packages. |
| Node.js | The version in use is **24.15.0** with npm **11.12.1** (`package.json` has no `engines` setting) | Builds the screens. |
| MySQL | 8 | The database for development and for the tests (`patient_census` and `patient_census_test`). |
| Git | Any recent version (2.53.0 in use) | The code history. |
| VS Code | Any recent version | The editor. |
| Claude Code | Latest | The assistant used to build the system. |

PHP extensions needed on the developer PC are the same seven as on the server: `gd`, `intl`, `zip`, `mbstring`, `pdo_mysql`, `fileinfo`, `openssl`.

### Build the ready-to-install folder

Always build in a **clean copy**, never in your working folder. `--no-dev` removes the test tools from `vendor`, which you need while developing. The build below was run on a clean copy of the code to check these steps.

1. All steps merged and pushed, the full tests pass. Tag the version (`git tag v1.0.0`, then `git push origin v1.0.0`).
2. Make a clean copy of the committed code in a new empty folder, for example `C:\build\census`:

   ```
   git clone <the repository> C:\build\census
   cd C:\build\census\system
   ```

3. Install the PHP packages for production. Do this **before** step 4: the screen build runs `php artisan` to make its route files.

   ```
   composer install --no-dev --optimize-autoloader
   ```

4. Install the screen tools exactly as locked, then build:

   ```
   npm ci
   npm run build
   ```

5. Clean up what the server must not have. Delete the `node_modules` folder (the server does not need it). Make sure there is **no `.env` file** and no `.git` folder in the folder you will ship. The install makes a new `.env`.
6. Check that the folder holds none of these: `.env`, `_private\`, `storage\app\backups`, anything in `storage\app\private`, anything in `storage\logs`, `node_modules\`, any `.sql` or `.zip` backup, test data from `prototype\`. (A clean clone has none of them.)
7. Check the result: `vendor` is about 70 MB, `public\build` is about 1.3 MB, and `vendor\composer\platform_check.php` exists.
8. Zip the folder as `census-system-<date>.zip` and put it on the handover USB with the installers from Part 1.

The server must run the same PHP minimum that `vendor\composer\platform_check.php` states (now 8.4.1). If a package update raises it, update this page, `install.bat`'s requirements check and the handover USB list in the same step.

### Run the tests on the developer PC

Tests run **only** on `patient_census_test`, never on `patient_census`. See `CLAUDE.md` and [../developer/developer-guide.md](../developer/developer-guide.md).
