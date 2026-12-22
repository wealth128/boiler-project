# Downtime procedure

| | |
|---|---|
| **Version** | Document 1.0 · for system v1.0.0 |
| **Date** | 2026-12-20 |
| **For** | Part A: the custodian and the Admin. Part B: the offices that write in visits (print this part for them). Part C: the Admin. |

"Downtime" means the system cannot be opened. Patients still come, so the offices write the visits on a sheet. When the system is back, the Admin imports the sheet. No visit is lost and the reports are complete.

| Part | When | Who |
|---|---|---|
| A. Prepare | **Now**, and again every 3 months | Admin and custodian |
| B. Write the visits | While the system is down | The offices |
| C. Import the visits | When the system is back | Admin |

---

## A. Prepare (while the system works)

**The template cannot be downloaded while the system is down.** Do this now.

1. Log in as **Admin**.
2. Click **Patient Records**, then the **Import** tab.
3. Under "1. Download the template" click **Download template**. You get `census-downtime-template_YYYY-MM-DD.xlsx`.
4. Copy the file to every office PC that writes in visits, for example into a folder "Downtime" on the Desktop. Delete the older copy.
5. Open the file and print the **Visits** sheet and the **How to fill** sheet. Put 2 blank copies of each in every office, for a day with no electricity.
6. Print part B of this page and put it with the blank copies.

Do it again **every 3 months** and **after any change in Dropdown Lists**. The lists inside the file are copied from the system on the day of the download.

| Date of the template | Copied to these PCs | Printed copies placed | By |
|---|---|---|---|
| &nbsp; | | | |
| &nbsp; | | | |
| &nbsp; | | | |
| &nbsp; | | | |

<!-- pagebreak -->

## B. While the system is down (the offices)

**First:** tell the custodian. Start the sheet when the custodian says so, or after 15 minutes without the system.

1. Open the downtime template on your PC. If there is no electricity, use the printed **Visits** sheet.
2. Write **one row for each visit**. Use the time the patient was **actually seen**, not the time you write it.
3. Fill every column marked **\***.
4. At the end of your shift, save the file with your office and the date in its name, for example `ER-2026-11-03.xlsx`.
5. Give the file (USB drive) or the paper to the **Admin**. Never send it by e-mail or chat: it holds patient data.

| Column | What to write |
|---|---|
| **Visit Date \*** | Year-month-day: `2026-11-03` |
| **Visit Time \*** | 24-hour time: `14:05` |
| **Patient ID** | Only if you know it, for example `P-000012`. If not, leave it blank. |
| **Last Name \***, **First Name \*** | As on the patient's ID |
| **M.I.** | One or two letters, or blank |
| **Sex \*** | Male or Female |
| **Birthdate \*** | Year-month-day: `1988-05-14` |
| **Age** | Leave blank. The system works it out. |
| **Branch \***, **Rank / Type \*** | Pick from the list. The **Lists** sheet shows which ranks belong to each branch. |
| **Rank Other (specify)** | Only when you picked "Other (specify)" for Rank / Type |
| **Serial No.** | Only for AFP personnel and retirees (the **Retired** branches), if you know it. Blank for everyone else |
| **Diagnosis \*** | Pick from the list |
| **Diagnosis Other (specify)** | Only when you picked "Other (specify)" for Diagnosis |
| **Category \*** | OPD, ER or Admission |
| **Remarks** | Optional |
| **Written by \*** | Your own name |

**Do not** change the column names, add columns or merge cells.

**On paper:** write the same columns, in clear letters. Someone types the paper into the **Visits** sheet later, before the import.

**When the system is back,** stop using the sheet. Write new visits in the system as usual. **Do not** type the visits from the sheet into **Encode Patient**: the Admin imports them, and they would count twice.

<!-- pagebreak -->

## C. When the system is back (the Admin)

**Before you import**

1. Log in. Check that there is no red bar and that **System health** shows no Problem.
2. Collect the file or paper of **every** office and shift. Tick them off:

| Office | Shift / date | File or paper | Received | Imported |
|---|---|---|---|---|
| | | | ☐ | ☐ |
| | | | ☐ | ☐ |
| | | | ☐ | ☐ |
| | | | ☐ | ☐ |

3. Have the paper sheets typed into the **Visits** sheet of a template.
4. If the server was **restored from a backup**, the visits written in after that backup are gone too. Ask each office to write those on the sheet from their paper records, before you import.

**Import each file**

5. Click **Patient Records**, then the **Import** tab.
6. Under "2. Upload the filled file" click **Choose file**, pick the file, then click **Upload and check**. Nothing is saved yet.
7. Read the preview. Each row is **OK**, **Warning** or **Error**, with the reason.
   - **Error:** this row cannot be imported. Correct it in the file and upload the file again.
   - **Warning:** you decide. For "Will be linked to P-...", check that it is the same person. If it is a different person, tick **Save as a new patient instead**. "Possible duplicate visit" is not ticked: leave it so, unless it is a real second visit.
8. Click **Import N visits**, then **Import**. The ticked rows are saved together: all or none.
9. Do the same for the next file. Up to 2 MB and 2,000 rows in one file.

**After the import**

10. Open **Patient Records**, **Visits**. The imported visits show **Imported** and **Written by**. Compare the number with the sheets.
11. Delete the files from the office PCs and the USB drive. Keep or shred the paper as the hospital's records rules say.

| If | Do this |
|---|---|
| "... is closed. Reopen ... first." | In **Reports**, reopen that month, import, then close the month again. |
| You imported the wrong file | **Past imports** > **Undo import**. The visits go to **Trash**. |
| "This file was already imported." | Nothing to do. The first import is saved. |
| Any other message | [Troubleshooting](troubleshooting.md), entry 33 |
