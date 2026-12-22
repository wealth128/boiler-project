# Training plan

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-20 |
| **For** | The trainer (developer or Admin office), and everyone who will use the system |

Related documents: [acceptance-form.md](acceptance-form.md) (section 3, training done), [deployment-steps.md](deployment-steps.md), [../users/user-manual.md](../users/user-manual.md).

## Rules

1. **Train on the spare PC, never on the hospital server.** Practice patients must not get into the real records or the Audit Log.
2. Use made-up names only.
3. Each person does the tasks **alone, with the printed manual**, once. The trainer only watches.
4. Where someone gets stuck, write it in the last table. The manual is wrong there, not the person. Fix the manual.

## Who learns what

| Who | Use this document | How long |
|---|---|---|
| ER encoders | [User manual](../users/user-manual.md), Chapter 1; [Keyboard shortcuts](../users/keyboard-shortcuts.md); [Downtime procedure](../custodian/downtime-procedure.md), part B | 1 to 2 hours, then practice |
| Admin | [User manual](../users/user-manual.md), Chapter 2; [Downtime procedure](../custodian/downtime-procedure.md), parts A and C | Half a day |
| System Admin | [User manual](../users/user-manual.md), Chapter 3 | 30 minutes |
| CO / Viewer | [User manual](../users/user-manual.md), Chapter 4 | 30 minutes |
| System custodian | [Start here](../custodian/start-here.md), [Custodian card](../custodian/custodian-card.md), [Operations guide](../custodian/operations-guide.md), [Troubleshooting](../custodian/troubleshooting.md) | 2 hours, then each task once |

## Before the training

| ☐ | Prepare |
|---|---|
| ☐ | The system works on the spare PC ([spare-pc-test.md](spare-pc-test.md) is passed) |
| ☐ | One practice account for each role, each with a temporary password |
| ☐ | About 10 made-up patients and one closed past month, so the reports show numbers |
| ☐ | The printed manual chapter for each person |
| ☐ | A USB drive for the custodian's practice |

<!-- pagebreak -->

## Practice tasks

Tick a task only when the person did it without help.

### ER encoder

| ☐ | Task | Right when |
|---|---|---|
| ☐ | Log in with the temporary password and choose your own | **Encode Patient** opens |
| ☐ | Write in a new patient and click **Save & New** | A green message with the Patient ID |
| ☐ | Write in a dependent, a retiree, and a soldier whose serial number is not known yet | The dependent as **Civilian** with a **Type**; the retiree as **Personnel**, branch **Retired Army** (or the service they retired from), with a **Serial No.**; the soldier as **Personnel** with an empty **Serial No.** (never a made-up number) |
| ☐ | Find a returning patient and write in a new visit | The same Patient ID as before |
| ☐ | Write in a patient who already exists, as if new | You see "A patient with this name and birthdate already exists." and know which choice is right |
| ☐ | Write in a diagnosis that is not on the list | "Other (specify)" with the typed name |
| ☐ | Correct your own visit of today | The change shows in My entries today |
| ☐ | Save a whole visit with the keyboard only | No mouse used |
| ☐ | Write in a transfer from ER to Admission | A new visit with category Admission and a remark |
| ☐ | Fill one row of the downtime sheet | All columns marked * are filled, times in 24-hour form |
| ☐ | Say what to do after 5 wrong passwords, and after 8:00 PM | Ask the Admin or System Admin to unlock; log in again |

### Admin

| ☐ | Task | Right when |
|---|---|---|
| ☐ | Find a visit of last week in **Patient Records** and correct it | The change shows in **Audit Log** |
| ☐ | Move a visit to Trash with a reason, then restore it | The visit is back in **Patient Records** |
| ☐ | Add a diagnosis in **Dropdown Lists** | It shows in **Encode Patient** |
| ☐ | Make a monthly report. Print it, save the PDF and the Excel file | Three correct outputs |
| ☐ | Say the difference between Patients and Visits | Patients: each person once per category. Visits: every visit |
| ☐ | Close a past month, then reopen it | "Final" shows, then "Not final" |
| ☐ | Add a user, reset a password, unlock an account, deactivate an account | Each shows in **User Accounts** |
| ☐ | Import a filled downtime sheet, then undo the import | The visits show **Imported**, then are in **Trash** |
| ☐ | Change the name under **Noted by** in **Hospital settings** | The preview shows it |

### System Admin

| ☐ | Task | Right when |
|---|---|---|
| ☐ | Add a user and give the temporary password privately | The person must choose a new password |
| ☐ | Unlock an account and reset a password | The person can log in |
| ☐ | Deactivate an account | The person is signed out on the next click |
| ☐ | Say whose password you cannot reset | The Admin's |

### CO / Viewer

| ☐ | Task | Right when |
|---|---|---|
| ☐ | Open last month's report and read each tab | OPD, ER, Admission and Summary |
| ☐ | Say whether the report is final | "Final" or "Not final" under the title |
| ☐ | Print it and save it as PDF | A correct paper and file |

### System custodian

| ☐ | Task | Right when |
|---|---|---|
| ☐ | Do the daily check | You can say what each bar means |
| ☐ | Do a **Copy to USB** | The green "Copied ..." message |
| ☐ | Check the **Test restore** line, then click **Run test restore now** | "Passed on ..." |
| ☐ | Run `health.bat` as administrator and read it aloud | You can tell OK, WARNING and PROBLEM apart |
| ☐ | Run `reset-admin-password.bat` with the Admin | The Admin logs in and chooses a new password |
| ☐ | Download the downtime template and copy it to an office PC | The right file with today's date |
| ☐ | Solve 5 problems the trainer makes, using only [Troubleshooting](../custodian/troubleshooting.md) | All 5 solved, or called in with the right notes |
| ☐ | Say who you call, and what you write down first | Time, exact words, photo, `health.bat` |

**The 5 problems (trainer):** switch off the backup PC; stop the service **CensusMySQL**; lock an account with 5 wrong passwords; unplug the USB during **Copy to USB**; disable the task **Census - Scheduler**. Put everything back afterwards.

## Pass criteria

A person passes when **every task of their role** is ticked. Someone who does not pass practises and tries only the missing tasks again.

<!-- pagebreak -->

## Attendance sheet

| Date | Place |
|---|---|
| &nbsp; | |

| # | Name | Role in the system | Office | Passed | Signature |
|---|---|---|---|---|---|
| 1 | | | | ☐ | |
| 2 | | | | ☐ | |
| 3 | | | | ☐ | |
| 4 | | | | ☐ | |
| 5 | | | | ☐ | |
| 6 | | | | ☐ | |
| 7 | | | | ☐ | |
| 8 | | | | ☐ | |
| 9 | | | | ☐ | |
| 10 | | | | ☐ | |

**Trainer (name, signature):** ......................................................

## Where people got stuck

| Document and section | What was unclear | Fixed on (date) | Tried again |
|---|---|---|---|
| | | | ☐ |
| | | | ☐ |
| | | | ☐ |
| | | | ☐ |
