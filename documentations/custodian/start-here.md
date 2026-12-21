# Start here

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | The System custodian (Admin office, no IT knowledge needed). Read this page first. |

**What the system is.** The hospital's own program for patient visits and census reports. The offices write in each visit. The Admin makes the reports. It works only inside the hospital network and needs no internet.

**Where it is.** Everything is on one computer, the **server PC**. The office PCs only show it in a browser. A second computer, the **backup PC**, keeps a copy of the data made every night at 02:00. A USB drive in another room keeps a third copy.

| Fill in by hand | |
|---|---|
| The server PC is in (room) | |
| The backup PC is in (room) | |
| The weekly USB drive is kept in (room) | |
| The sealed envelope with the passwords is with | |
| The office PCs open this address | `https://` |
| The USB stick with the `for-office-pcs` folder (`trust-certificate.bat`) is kept in | |
| Technician / IT (name, phone) | |
| Developer (name, phone) | |

## Your job

| When | What | Where it is explained |
|---|---|---|
| Every day | No red bar at the top, **System health** is fine | [Custodian card](custodian-card.md) |
| Every week | **Copy to USB** | [Custodian card](custodian-card.md) |
| Every month | **Test restore** says Passed | [Custodian card](custodian-card.md) |
| Every 3 months | New downtime template on every office PC | [Downtime procedure](downtime-procedure.md), part A |

You need the **Admin** login for these, because only the Admin sees the bars, **Backups** and **System health**. If you are not the Admin, do them together with the Admin. Never share a password.

## What is the problem?

| What happened | Open this |
|---|---|
| A red or yellow bar | [Custodian card](custodian-card.md), then [Troubleshooting](troubleshooting.md), Part B |
| Nobody can open the system | [Troubleshooting](troubleshooting.md), entry 1. Tell the offices to start the [Downtime procedure](downtime-procedure.md), part B |
| One PC cannot open the system | [Troubleshooting](troubleshooting.md), entry 2 |
| Someone cannot log in | [Troubleshooting](troubleshooting.md), entries 5 to 9 |
| The Admin forgot the password | [Troubleshooting](troubleshooting.md), entry 7 |
| The power went out, or the server restarted | [Troubleshooting](troubleshooting.md), entry 28 |
| The server PC is broken, stolen or will not start | Call the technician and give them the [Recovery guide](recovery-guide.md) |
| The system is back after a downtime | [Downtime procedure](downtime-procedure.md), part C |
| A report number looks wrong | [Troubleshooting](troubleshooting.md), entry 31 |
| How do I use a screen? | [User manual](../users/user-manual.md), the chapter of your role |
| The developer brought a new version | [Operations guide](operations-guide.md), *Update to a new version* |
| Anything else | [Troubleshooting](troubleshooting.md), *Quick index* |

## Three rules

1. **Never click Start All in Laragon on the server PC.** The system starts by itself.
2. **Never run `restore.bat`, `install.bat` or `uninstall-tasks.bat` alone.** Call the technician first. `health.bat` is always safe.
3. **Before you call for help,** write down the time, the exact words on the screen (take a photo), and what `health.bat` shows.
