# User Manual

| | |
|---|---|
| **Version** | Document 1.1 · for system v1.0.0 |
| **Date** | 2026-12-21 |
| **For** | Everyone who uses the system: Encoder (ER), Admin, System Admin and Viewer (Commanding Officer). No IT knowledge needed. |

## Before you start

**What the system is.** It is the hospital's own program for writing down patient visits and for making the census reports. Offices **encode** (write in) each visit. The Admin makes the monthly, quarterly and annual reports from those visits. Nobody counts by hand any more. It works only inside the hospital network. It does not need the internet.

**Which chapter is yours.** Each chapter is complete on its own, so you can print only your chapter.

| Your role | Your chapter | What you do |
|---|---|---|
| Encoder (ER) | Chapter 1 | Write in the patient visits |
| Admin | Chapter 2 | Everything: records, reports, lists, Trash, backups, accounts |
| System Admin | Chapter 3 | Make and look after user accounts only |
| Viewer (Commanding Officer) | Chapter 4 | Read, print and save the reports |

The top bar shows your role next to your name, for example "Encoder · Emergency Room".

**Open the system.**

1. Open the web browser on your PC (Chrome or Edge).
2. Click the address bar at the top, type the server address your custodian gave you, and press **Enter**.
3. The login page opens. Always use this same address. Do not make a second address for it.

**The lock.** The address starts with `https://` (for example `https://census-server/`), and the browser shows a small **lock** next to it. The lock means two things: you are on the real hospital server, and what you type (also your password and the patient's name) travels across the network scrambled, so no other PC can read it. The custodian sets up each office PC once so the lock shows. Use the desktop shortcut **Patient Encoding and Reports** that it makes.

**If the browser says "Not secure" or "Your connection is not private",** do **not** click **Advanced** or **Continue**. Close the page and tell the custodian. The PC is not set up yet, or something is wrong with the server's certificate. Nothing is lost: the other PCs still work.

**If the page shows only "This address is not one of this server's names."**, the address you typed is not one the server uses. Use the desktop shortcut **Patient Encoding and Reports** or the address on the card next to the PC.

![The Log in page over https: the lock next to the address](../screenshots/custodian-https-lock.png)

**Log in.** You log in with your **username** (not an email) and your password. There is no sign-up page. The Admin or the System Admin makes your account. There is no "Forgot password" link: ask the Admin or the System Admin.

**The first time.** The password you were given is a temporary one. Right after you log in, the system asks you to choose your own password. You cannot use the system until you do. Your own password needs at least 8 characters, with letters and numbers.

**Wrong password.** After **5 wrong passwords** the account is locked. Ask the Admin or the System Admin to unlock it.

**The 8:00 PM sign-out.** Every day at 8:00 PM everybody is signed out by the system. This is on purpose. On your next click you see the login page with the message "Your session ended at 8:00 PM. Please log in again." Log in again and carry on. Anything you already saved is safe. There is no timeout during the day: the system never signs you out because you were quiet for a while.

**Light or dark screen.** The sun or moon button at the right end of the top bar switches the screen between Light and Dark. The system remembers your choice **in that browser on that PC**. Settings > Appearance also has **System**, which follows the PC. Printed paper, PDF and Excel are always light. See *Common to everyone* at the end for how to open Settings.

**Phone or tablet.** Every screen fits a phone. On a screen narrower than 1024 px the left menu hides behind the **menu button** (three lines, top left). Tap it to open the menu.

**Print.** On the Reports screen press **Ctrl + P**, or click **Print**, to print the report. See your chapter.

**Keyboard.** You can do everything with the keyboard. The shortcuts are in the *Keyboard Shortcuts* sheet (`keyboard-shortcuts.md`, also printed).

**If something looks different from this manual**, or a message is not in the tables at the end of your chapter, write down the message exactly and tell the Admin.

<!-- pagebreak -->

## Chapter 1 – Encoder

You work in the Emergency Room (ER). You write in each patient visit, and you can fix your own entries on the day you made them.

### 1.1 What you can and cannot do

| You can | You cannot |
|---|---|
| Find a returning patient and write in a new visit | See Patient Records, reports, lists, Trash, the audit log or other users' entries |
| Write in a new patient | Delete a visit or a patient (ask the Admin) |
| Choose any category (OPD, ER or Admission) | Fix a visit written by someone else |
| Fix your own visits, **on the same day** | Fix your own visit on another day, or in a month the Admin has closed |
| See **My entries today** | Change your username or role (ask the Admin or System Admin) |
| Change your own password and your screen colors | |

When you need something that is not on your list, ask the Admin.

### 1.2 The three basics (log in, the top bar, sign out)

**Log in**

1. Open the browser and type the server address your custodian gave you. Press **Enter**.

   The address starts with `https://`, and a **lock** shows next to it. If the browser says **"Not secure"** or **"Your connection is not private"**, do not go on: tell the custodian (this PC needs `trust-certificate.bat` once).

2. Click **Username** and type your username (small letters, for example `encoder1`).
3. Click **Password** and type your password. The eye button in the box shows or hides it.
4. Click **Log in**.
5. You land on **Encode Patient**.

![Login page: username, password and the Log in button](../screenshots/all-login.png)

If the page says "Wrong username or password. 3 attempts left before the account locks.", check the username and try again carefully. See *What the messages mean* below.

**The top bar.** The blue bar across the top shows the hospital name and the system name on the left. On the right it shows your name, your role and your office (for example "Encoder · Emergency Room"), and the sun or moon button. The left menu shows only **Encode Patient** for you.

![The top bar and the left menu of an Encoder](../screenshots/all-top-bar.png)

**Sign out.** Click **Log out** at the bottom of the left menu. On a phone, tap the menu button first. Always sign out when you leave the PC, so nobody writes in visits under your name. After **Log out**, the browser's **Back** button shows only the Log in page, not the patients you opened.

### 1.3 The first time: choose your own password

1. Log in with the temporary password the Admin or System Admin gave you.
2. The page **Choose your new password** opens. It says your password was set by the Admin or System Admin and that you must choose your own.
3. Type your new password in **New password**. Use at least 8 characters, with letters and numbers.
4. Type it again in **Type it again**.
5. Click **Save new password**.
6. A green message at the bottom says "Password changed." You are now on **Encode Patient**.

![Choose your new password page](../screenshots/all-choose-password.png)

Until you save a new password you can only use this page and **Log out**. The new password cannot be the same as the temporary one. If you are signed in on another PC, that PC is signed out.

### 1.4 Write in a patient visit

Open **Encode Patient** in the left menu. The page has the form on the left and **My entries today** on the right (under the form on a smaller screen).

![Encode Patient screen with an empty form](../screenshots/encoder-encode.png)

At the top of the form, one line is filled by the system: **Patient ID** (shows the next number, for example P-000013), **Date & time** ("Set on save") and **Status** (**New patient** or **Returning patient**). You cannot type in it.

Boxes with a red star are required.

#### Step A. Always look for the patient first

Every patient has one Patient ID for life. If you skip this step and write a returning patient as a new one, the patient is counted twice. So search first.

1. Click **Find returning patient** (the cursor is already there when the page opens).
2. Type at least 2 letters of the last name, for example `Dela`. You can also type the Patient ID, for example `P-000012` or just `12`, or the serial number (at least 3 numbers of it). You can type "Dela Cruz Juan" too.
3. A list opens under the box: name, sex, birthdate, serial number (if there is one) and Patient ID of each match. Up to 10 are shown. Patients in Trash are never shown.
4. Click the right person. Check the birthdate to be sure it is the same person.
5. The form fills in: **Personnel** or **Civilian**, last name, first name, M.I., sex, birthdate, age, serial number, and the branch and rank from the last visit. **Status** says **Returning patient**. The cursor goes to the first box that is still empty, usually **Diagnosis**.
6. If you picked the wrong person, click **Not this patient** (red button). The form clears.

![Encode screen after a returning patient was picked](../screenshots/encoder-encode-found.png)

If the list says "No match. Fill in the form below as a new patient." the patient is not in the system yet. Continue with Step B.

If it says "Too many searches, wait a minute. You can also fill in the form below." wait a minute. You can write the patient in as new, and the system warns you if the patient already exists (see *The warning for a patient who already exists*).

#### Step B. A new patient: fill in the person

| Box | What to do |
|---|---|
| **Patient is** | Click **Personnel** for someone in the AFP, and for a retiree. Click **Civilian** for everyone else: a dependent, a civilian employee or another civilian. Choose this first. |
| **Last name** | Type it. Up to 60 characters. |
| **First name** | Type it. Up to 60 characters. |
| **M.I.** | Optional. Up to 2 letters. The system makes capitals and drops the dot ("j." becomes "J"). |
| **Sex** | Click **Male** or **Female**. |
| **Birthdate** | Click the box and type the numbers (month, day, year) or pick from the calendar. It cannot be in the future. |
| **Age** | Filled by the system from the birthdate. You can change it (0 to 120). |

**Birthdate and age.** When you type the birthdate, **Age** fills itself, counted to today. Above the Age box it says "Auto from birthdate". If the patient does not know the birthdate, still give your best guess for the birthdate, then change **Age** to the age the patient tells you. Reports use the age you save.

#### Step C. Branch, rank and serial number

**Personnel**

1. Click **Branch of service** and choose Army, Navy, Air Force or Marines. For a retiree choose the service they retired from: **Retired Army**, **Retired Navy**, **Retired Air Force** or **Retired Marines**. If the service is not known, choose **Retired**: **Rank** then fills itself in as **Retired**.
2. Click **Rank** and choose. The list shows only the ranks of the branch you chose. For a retiree choose the last rank they held.
3. **Serial No.**: type the AFP serial number, for example `812345` or `O-12345`. It is not required. Beside the name of the box it says "Blank if not known". Never make one up. You can add it on the next visit.

**Civilian**

1. **Branch of service** is already **Others** (grey).
2. Click **Type** and choose: Dependent, Civilian Employee, Civilian or Other. A civilian has no **Serial No.** box.

If you choose **Other (specify)**, a box **Specify** opens. Type the rank or type there. If you change the branch, or change between **Personnel** and **Civilian**, the rank is cleared. Choose it again.

#### Step D. Diagnosis

1. Click **Diagnosis** and choose from the list.
2. If the right one is not on the list, choose **Other (specify)** (last in the list). A box **Specify diagnosis** opens. Type the diagnosis there (up to 120 characters).

Use the list whenever you can. "Other" visits are counted under the words you type, so type them carefully.

#### Step E. Category

**Category** is already **ER** for you. You can choose **OPD**, **ER** or **Admission**. The note above it says "ER can encode for any category." The category decides which report the visit is counted in.

#### Step F. Remarks

Optional. Use it for a short note, for example "Transferred from ER to Admission". Up to 1,000 characters. Press **Enter** for a new line.

#### Step G. Save

1. Click **Save & New**. You can also press **Enter** in any box, or **Ctrl + Enter** while you are in **Remarks**.
2. A message at the bottom says, for example, "Saved P-000012 · Dela Cruz, Juan A. · ER".
3. The form is empty again and the cursor is back in **Find returning patient**, ready for the next patient.
4. The visit appears at the top of **My entries today** with the time.

The date and time of the visit are the time you click **Save & New**. You cannot change them.

If a box is missing or wrong, a red message appears under it and the cursor goes to the first one. Fix it and save again. **Clear** empties the whole form.

#### The warning for a patient who already exists

If you write in a new patient and the system already has a patient with the same last name, first name and birthdate, an orange box appears: "A patient with this name and birthdate already exists." Nothing is saved yet.

1. Read the person or people listed in the box (Patient ID, name, sex, birthdate).
2. If it is the same person, click **Use this patient**. The visit goes to the Patient ID already on file. Then click **Save & New**.
3. If it is a different person who just has the same name and birthdate, click **No, save as a new patient**.

![The warning for a patient who already exists](../screenshots/encoder-encode-duplicate.png)

#### A transfer is a new visit

The system has no "transfer" button. If a patient goes from one place to another (for example from ER to Admission), write a **new visit**:

1. Search for the patient (Step A) and pick the person.
2. Change **Category** to the new one.
3. In **Remarks** write where the patient came from, for example "From ER, admitted to ward".
4. Click **Save & New**.

Each visit is counted in its own category and its own month. The patient keeps the same Patient ID.

### 1.5 My entries today, and fixing your own visit

The panel **My entries today** lists the visits **you** saved today, newest first: time, patient name, category, diagnosis, and a number showing how many.

![My entries today](../screenshots/encoder-today-entries.png)

To fix a visit:

1. In **My entries today**, click **Edit** next to the visit.
2. The form opens with the title **Edit Visit** and an orange bar "Editing V-000123 · Dela Cruz, Juan A.". The search box is gone.
3. Change what is wrong.
4. Click **Save changes**. A message says "Changes saved to V-000123".
5. To stop without saving, click **Cancel edit** in the orange bar.

Things to know:

- You can fix a visit only if **you** wrote it and **today** is the day you wrote it. After midnight the **Edit** link is gone. Ask the Admin.
- There is no **Edit** link when the Admin has closed that month.
- If you change the name, M.I., sex, birthdate or serial number of the patient, it changes on the patient's record, so it shows on all their visits.
- You cannot delete a visit. If you wrote one by mistake, tell the Admin the visit number (for example V-000123) and the reason.

### 1.6 Your own settings

You can change your password and your screen colors. The **Settings** pages are not in the left menu. To open them:

1. Click the address bar at the top of the browser.
2. Click at the very end of the address, type `/settings/security` and press **Enter**. (For colors type `/settings/appearance`. For your name type `/settings/profile`.)
3. **Update password:** type your password in **Current password**, your new one in **New password**, again in **Confirm password**, and click **Save**. A message says "Password updated."
4. **Appearance settings:** click **Light**, **Dark** or **System**.
5. **Profile:** you can change your **Name**. The **Username** is greyed out. Only the Admin or System Admin can change it.

![Settings: Update password](../screenshots/all-settings-security.png)

The sun or moon button in the top bar changes between Light and Dark at any time.

### 1.7 What the messages mean

| Message | What it means | What to do |
|---|---|---|
| "Wrong username or password." | The username or password is wrong, or the account does not exist. | Check the username (small letters) and try again. |
| "Wrong username or password. 3 attempts left before the account locks." | One try was wrong. The number is how many you have left. | Type carefully. After the last try the account locks. |
| "This account is locked after 5 wrong passwords. Ask the Admin or System Admin to unlock it." | Too many wrong passwords. | Ask the Admin or System Admin to unlock it. You then log in with your normal password. |
| "This account is deactivated. Ask the Admin or System Admin." | Your account was switched off. | Ask the Admin or System Admin. |
| "This account was removed. Ask the Admin or System Admin." | Your account was deleted while you were signed in. | Ask the Admin or System Admin. |
| "Too many login attempts. Please try again in 45 seconds." | Too many tries in one minute. | Wait for the time shown, then try once more. |
| "Your session ended at 8:00 PM. Please log in again." | The daily sign-out. | Log in again. |
| "The password field must be at least 8 characters." | The new password is too short. | Use at least 8 characters. |
| "The password field must contain at least one letter." / "The password field must contain at least one number." | The new password needs both letters and numbers. | Add what is missing. |
| "The password field confirmation does not match." | The two new passwords are not the same. | Type both again. |
| "Your new password can't be the same as the temporary one." | You typed the temporary password again. | Choose a different one. |
| "The password is incorrect." | **Current password** is wrong (in **Update password**). | Type your current password again. |
| "Password changed." / "Password updated." / "Profile updated." | It worked. | Nothing. |
| "Choose Personnel or Civilian." | You have not chosen one at **Patient is**. | Click **Personnel** or **Civilian**. |
| "Enter the last name." / "Enter the first name." | The box is empty. | Fill it in. |
| "Use at most 60 characters." | The name is too long. | Shorten it. |
| "Enter up to 2 letters." | **M.I.** has more than 2 letters or other characters. | Use 1 or 2 letters. |
| "Choose Male or Female." | **Sex** is not chosen. | Click **Male** or **Female**. |
| "Enter the birthdate." / "Enter a valid birthdate." | The birthdate is empty or not a real date. | Type it again. |
| "The birthdate can't be in the future." | The date is after today. | Check the year. |
| "Enter an age from 0 to 120." | **Age** is empty or outside 0 to 120. | Type a whole number. |
| "Choose the branch of service." | **Branch of service** is empty. | Choose one. |
| "Choose the rank." / "Choose the patient type." | **Rank** or **Type** is empty. | Choose one. |
| "Type the rank." / "Type the patient type." | You chose **Other (specify)** but left **Specify** empty. | Type it. |
| "Use letters, numbers and dashes only, up to 20." | **Serial No.** has other signs, or is too long. | Type it again, or leave it blank. |
| "This serial number is already on file for P-000012. Find that patient, or check the number." | Another patient has this number. | Look at the number again. If it is right, it is the same person: click **Clear** and find P-000012. If that record is wrong, tell the Admin. |
| "Choose a diagnosis." | **Diagnosis** is empty. | Choose one. |
| "Type the diagnosis." | You chose **Other (specify)** but left the box empty. | Type the diagnosis. |
| "Choose a rank from the Army list." | The rank does not belong to the branch you chose. | Choose the branch first, then the rank. |
| "This rank was removed from the list. Choose another." / "This diagnosis was removed from the list. Choose another." | The Admin removed it while you were writing. | Choose another one. |
| "This branch is turned off. Choose another." | The branch is not used now. | Choose another branch. |
| "The category is set by your office (OPD)." | Your account cannot choose the category. | Use the category shown, or ask the Admin. |
| "Use at most 1,000 characters." | **Remarks** is too long. | Shorten it. |
| "A patient with this name and birthdate already exists." | The patient is already in the system. | Click **Use this patient**, or **No, save as a new patient** if it is a different person. |
| "This patient is no longer available. Search again, or clear the form to encode a new patient." | The patient was moved to Trash after you picked them. | Click **Clear** and search again. Tell the Admin if it happens again. |
| "No match. Fill in the form below as a new patient." | The search found nobody. | Check the spelling, or write in a new patient. |
| "Too many searches, wait a minute. You can also fill in the form below." | You searched very many times in a minute. | Wait a minute. |
| "Search isn't working right now. Try again, or fill in the form below." | The search could not reach the server. | Try again. Tell the Admin if it continues. |
| "You can only edit visits you encoded. Ask the Admin to correct this one." | The visit was written by someone else. | Ask the Admin. |
| "You can only edit your own visits on the day you encoded them. Ask the Admin to correct this one." | It is not the same day any more. | Ask the Admin. |
| "September 2026 is closed. The Admin must reopen it first." | That month is closed and locked. | Ask the Admin. |
| "The page expired. Please try again." | The page was open too long, or you signed in elsewhere. | Do the action again. |
| "Too many saves in one minute. Wait a moment and try again." | More than 60 saves in one minute (a stuck key, or a program). | Wait a minute, then save again. What you typed is still in the form. |
| Page "Not allowed" (Error 403) | Your role does not have that page or action. | Click **Go to my home page**. |
| Page "Page not found" (Error 404) | The address is wrong, or the record is in Trash. | Click **Go to my home page**. |
| Page "Too many requests" (Error 429) | Too many clicks in one minute. | Wait a minute and try again. Nothing was lost. |
| Page "Something went wrong" (Error 500) | The system had a problem. Nothing was saved from the last step. | Try again. If it keeps happening, tell the Admin the time and what you did. |
| Page "Under maintenance" (Error 503) | The system is being updated. | Wait a few minutes. |

### 1.8 Questions and answers

**I saved a visit and then saw a mistake. What now?** Click **Edit** next to it in **My entries today**, fix it and click **Save changes**. This works only on the same day.

**I forgot to write a visit yesterday. Can I enter it now?** The visit gets today's date and time when you save it. Write a clear note in **Remarks** and tell the Admin.

**The patient has no birthdate.** Give your best guess for the birthdate, and set **Age** to what the patient says.

**I can't find a patient who was here before.** Try the Patient ID or fewer letters. Names are searched from the start of the last name. If the person is truly not found, write in a new patient.

**I wrote the wrong person.** Tell the Admin the visit number (V-…) and say "Wrong patient selected". Only the Admin can delete.

**The system signed me out at 8 PM while I was working.** This is normal. Log in again. Visits you already saved are safe.

**Can I use my phone?** Yes. The form shows in one column. **Save & New** and **Clear** are full width.

<!-- pagebreak -->

## Chapter 2 – Admin

You own the data and the reports. There is only **one** active Admin account. You also write in visits.

### 2.1 What you can and cannot do

| You can | You cannot |
|---|---|
| Write in visits, in any category (see Chapter 1 steps, repeated in 2.4) | Create a second active Admin account |
| See, fix and delete any visit that is not in a closed month | Delete your own account or change your own role |
| Import visits written during a downtime (**Import** tab) | Fix or delete a visit in a closed month (reopen it first) |
| Keep the dropdown lists (diagnoses, ranks, age brackets) | Delete audit log entries (they leave by themselves after 1 year) |
| Make, read, print and save reports; close and reopen months | Download backup files (they hold all patient data) |
| Set the report header, logo and signatures (**Hospital settings**) | |
| Restore from **Trash**, delete for good, **Empty Trash** | |
| Read the **Audit Log** | |
| Run backups, copy to USB, test a restore | |
| Look at **System health** | |
| Make, unlock, reset and deactivate user accounts | |

The left menu shows: **Encode Patient**, **Patient Records**, **Reports**, and under **ADMINISTRATION**: **User Accounts**, **Dropdown Lists**, **Audit Log**, **Trash**, **Backups**, **System health**, **Hospital settings**. Click **ADMINISTRATION** to hide or show that part. At the bottom is **Log out**.

### 2.2 The three basics (log in, the top bar, sign out)

**Log in**

1. Open the browser and type the server address your custodian gave you. Press **Enter**.

   The address starts with `https://`, and a **lock** shows next to it. If the browser says **"Not secure"** or **"Your connection is not private"**, do not go on: tell the custodian (this PC needs `trust-certificate.bat` once).

2. Type your **Username** and **Password**, then click **Log in**.
3. You land on **Encode Patient**.

![Login page](../screenshots/all-login.png)

**The top bar** shows the hospital name (and logo if one is set), your name and role ("Admin · Admin Office"), and the sun or moon button. Under it, yellow or red bars can appear on every page. They are warnings for you only: for example "The weekly USB copy is overdue ..." (button **Open Backups**) or "Automatic tasks are not running ..." (button **Open System health**), or "The HTTPS certificate ends on ..." (button **Open System health**). The x on a bar hides it for now.

![The Admin top bar and menu](../screenshots/admin-top-bar.png)

**Sign out:** click **Log out** at the bottom of the left menu (on a phone, tap the menu button first). After that, the browser's **Back** button shows only the Log in page.

### 2.3 The first time: choose your own password

If IT gave you a temporary password, the page **Choose your new password** opens after you log in.

1. Type a new password in **New password** (at least 8 characters, letters and numbers).
2. Type it again in **Type it again**.
3. Click **Save new password**. A message says "Password changed."

![Choose your new password page](../screenshots/all-choose-password.png)

Until you do, you can only use this page and **Log out**. If you forget your own password, the System Admin cannot reset it. IT resets it on the server.

### 2.4 Write in a visit

You write in visits like an Encoder. The screen is **Encode Patient**.

![Encode Patient screen](../screenshots/encoder-encode.png)

1. **Search first.** Click **Find returning patient**, type 2 or more letters of the last name (or the Patient ID, like `P-000012`, or the serial number) and click the right person. If nobody is found, fill in the form as a new patient. If you picked the wrong person, click **Not this patient**.
2. Click **Personnel** (AFP, and retirees) or **Civilian** (dependent, civilian employee and others). Fill in **Last name**, **First name**, **M.I.** (up to 2 letters), **Sex** (**Male** or **Female**), **Birthdate** and **Age**. **Age** fills itself from the birthdate ("Auto from birthdate") and you can change it (0 to 120).
3. **Personnel:** choose **Branch of service** (for a retiree the service they retired from, like **Retired Army**, or **Retired** if it is not known) and **Rank**, and type the **Serial No.** (leave it blank if it is not known yet). **Civilian:** the branch is already **Others**; choose **Type**. If you choose **Other (specify)**, type it in the **Specify** box.
4. Choose **Diagnosis**. For **Other (specify)** type it in **Specify diagnosis**.
5. **Category** can be **OPD**, **ER** or **Admission**. For you it starts on **ER**.
6. **Remarks** is optional.
7. Click **Save & New** (or press **Enter**; in **Remarks** press **Ctrl + Enter**). A message says "Saved P-000012 · Dela Cruz, Juan A. · ER". The form clears.

**The warning for a patient who already exists.** If the name and birthdate are already in the system you see "A patient with this name and birthdate already exists." Click **Use this patient** (same person) and then **Save & New**, or **No, save as a new patient** (a different person).

**A transfer is a new visit.** There is no transfer button. Search the patient, change **Category**, write the origin in **Remarks**, and save.

**Fix a visit.** Click **Edit** next to it in **My entries today** (your own entries of today), or use **Patient Records** (below) to fix any visit. The form shows "Editing V-000123 · name". Click **Save changes**. **Cancel edit** goes back without saving.

### 2.5 Patient Records: Visits and Patients

Click **Patient Records** in the left menu. It has three tabs: **Visits**, **Patients** and **Import**.

![Patient Records, Visits tab](../screenshots/admin-records-visits.png)

#### The Visits tab

The top line says how many visits match, for example "1,234 visits match. Deleted visits go to Trash and are left out of reports."

**Filters.** They apply by themselves after a moment. They stay in the web address, so **Refresh** and the **Back** button keep them. The **Search** text is kept there only as a long code after `s=`, so a patient's name never shows in the address or in the browser's history.

| Filter | Use |
|---|---|
| **From** and **To** | The dates. At first they show the first day of last month up to today. Empty **From** or **To** means no limit. |
| **Category** | **All categories**, **OPD**, **ER** or **Admission** |
| **Branch** | **All branches** or one branch |
| **Search** | A name, a Patient ID, a Visit ID or a serial number ("Name, ID or serial number") |

The table columns are **Date & time**, **Visit** (V-…), **Patient ID**, **Name**, **Sex**, **Age**, **Branch / Rank**, **Diagnosis** (with remarks under it), **Category** and **Encoded by**. A visit that came from a downtime import shows the label **Imported** and "Written by" with a name. On a phone each visit is a card.

**Fix a visit**

1. Click **Edit** at the end of the row.
2. The visit opens on the Encode screen as **Edit Visit**.
3. Change it and click **Save changes**. You go back to Patient Records with the same filters and page.

**Delete a visit (move it to Trash)**

1. Click **Delete** at the end of the row.
2. A red row opens: "Move to Trash? Reason (required):" with a list **Choose a reason**.
3. Choose a reason: **Duplicate entry**, **Wrong patient selected**, **Encoded by mistake**, **Test / training entry**, **Wrong import** or **Other (specify)**.
4. If you chose **Other (specify)**, type the reason in the box (10 to 200 characters).
5. Click **Move to Trash**. A message says "Moved V-000123 to Trash". Click **Cancel** (or press **Esc**) to stop.

The visit is no longer counted in reports. You can bring it back from **Trash**.

If a visit is in a **closed month** the row shows "Month closed" instead of **Edit** and **Delete**. Reopen the month first (see 2.9).

#### The Patients tab

![Patient Records, Patients tab](../screenshots/admin-records-patients.png)

Columns: **Patient ID**, **Name**, **Sex**, **Birthdate**, **Serial No.** (empty for who has none, and when it is not known yet), **Visits**. Use **Search** ("Name, Patient ID or serial number"). The list is in order of last name.

To delete a patient: move **all** their visits to Trash first, then click **Delete** on the patient, choose a reason (**Duplicate patient record**, **Encoded by mistake**, **Test / training entry** or **Other (specify)**) and click **Move to Trash**. If the patient still has visits you see "Move this patient's visits to Trash first."

### 2.6 The Import tab: visits written during a downtime

Use this only after the system was down and the offices wrote their visits on the downtime template (or on paper). It is not for old Google Sheets history. The full step by step procedure for the downtime itself is in `../custodian/downtime-procedure.md`. This is the short version for the Admin.

![Patient Records, Import tab](../screenshots/admin-records-import.png)

**Before a downtime (do it every 3 months)**

1. Click **Patient Records**, then the **Import** tab.
2. Under "1. Download the template" click **Download template**.
3. Copy the file to every office PC and print the **Visits** and **How to fill** sheets. The file name shows the date. Do this again after you change any dropdown list.

**After the downtime**

1. Under "2. Upload the filled file" click **Choose file**, pick the `.xlsx` or `.csv` file, then click **Upload and check**. Up to 2 MB and 2,000 rows. Nothing is saved yet.
2. Read the preview. The top line says how many rows are OK, have warnings or have errors. Each row shows its result and the reason.

| Result | Meaning | What you do |
|---|---|---|
| **OK** | Nothing to say. | Nothing. The row is ticked. |
| **Warning** | It can be imported, you decide. | Read the note. Untick the row if it is wrong. |
| **Error** | It cannot be imported. | Fix the file and upload it again. The row has no tick box. |

3. A **ticked** row (a check mark in its box) is imported. An unticked row is left out. **Show** lets you look only at warnings or errors. **Tick the usual rows** puts the ticks back as they were. **Untick all** removes every tick.
4. Click **Import N visits**, then confirm with **Import**. The ticked rows are saved together: all or none.
5. Check in **Patient Records > Visits**: the visits show **Imported** and **Written by**.

The uploaded file waits for one hour, then it is deleted. A file can be imported only once. Under **Past imports** every import is listed with **File**, **By**, **Rows in file**, **Imported** and **Skipped**. **Undo import** moves the whole import to Trash with the reason "Wrong import".

**Old records.** You can also import visits from before the system, back to January 2016. Copy them into the **Visits** sheet of the template: every column with a star is needed, also the time, the birthdate and **Written by**. Start with one month, look at the report of that month, then do the rest. See `documentations/samples/old-records-EXAMPLE.xlsx` for a small example. A patient who is already in the system is linked by name and birthdate.

### 2.7 Dropdown Lists

Click **Dropdown Lists** under **ADMINISTRATION**. It has three panels: **Diagnosis list**, **Age brackets** and **Ranks by branch**. The page says "Deleted items move to Trash. They disappear from encoding but past visits and reports keep them. Restore them from Trash."

![Dropdown Lists](../screenshots/admin-lists.png)

**Add a diagnosis**

1. In **Diagnosis list**, click the box "Add a diagnosis" and type the name (2 to 120 characters).
2. Click **Add** (or press **Enter**). A message says "Added “Acute fever”".

**Add a rank or patient type**

1. In **Ranks by branch**, click the branch button (for example **Army**, or **Others (patient types)**).
2. Type the name in the "Add to Army" box (2 to 60 characters) and click **Add to Army**.
3. Put it in the right place with the up and down arrows (**Move up**, **Move down**). Highest rank first. Encode and the report use this order. **Army** and **Retired Army** have separate lists: add a new rank to both if both need it.

**Add an age bracket.** In **Age brackets** type **From age** and **To age** and click **Add**. Leave **To age** empty for "and above" (for example "60 & above"). Brackets cannot overlap and ages run from 0 to 120.

**Fix a spelling.** Click **Edit** next to an item, type the corrected name and save. Use **Edit** only for spelling: the new name shows on all past visits. To use a different item, add a new one.

**Delete an item.** Click **Delete**, choose a reason (**Duplicate item**, **Misspelled, replaced with a corrected one**, **No longer used** or **Other (specify)**) and click **Move to Trash**. The item disappears from encoding. Old visits and reports keep it.

"Other (specify)" rows show **Fixed**: they cannot be edited, moved or deleted. The ranks panel still shows the note "Draft from AFP standard ranks. Verify before go-live." Check the ranks with the hospital before go-live.

### 2.8 Reports

Click **Reports** in the left menu. The page counts each patient once per category in the period. Deleted visits (in Trash) are excluded.

![Reports screen, monthly report](../screenshots/admin-reports-monthly.png)

**Make a report**

1. Choose **Period type**: **Monthly**, **Quarterly**, **Annual** or **Custom range**.
2. Choose the period: **Month** and **Year**; or **Quarter** (Q1 to Q4) and **Year**; or **Year**; or **From** and **To** dates.
3. Click **Generate**. At first the screen shows last month, in the **ER** tab. The lists go back to January 2016. A month before the system was used is empty until its old records are imported.
4. Click a tab: **OPD**, **ER**, **Admission** or **Summary**. The period stays.

For a custom range both dates are needed. If you forget you see "Choose both a From date and a To date." If **To** is before **From** you see "To can’t be before From." The dates can go from January 2016 to December of this year. Outside that you see "Choose dates from January 2016 to December 2026." (with the current year).

**Read the page.** The header shows the hospital name, the report title (for example "Monthly Patient Census Report"), the period and the category. Then come tables, each with a chart above it where there is one. Click a table's title (or press **Enter** or **Space** on it) to fold or open it. Folding is only for the screen: printing always shows every table.

| Tab | What is in it |
|---|---|
| **Summary** | All categories together: patients and visits, sex, age range by sex, Top 20 diagnoses, branch of service, ranks by branch, new and returning patients, daily census, and a comparison with the previous period. A patient seen in two categories counts once, so the total can be less than the three categories added up. |
| **OPD**, **ER**, **Admission** | One category: sex, age range by sex, every diagnosis (highest first, with percent), branch of service and rank, new and returning patients, and the daily census. |

**How patients are counted.** A patient counts once in each category in the period, using their latest visit there for age, branch and rank. **Visits** counts every visit. Diagnoses are counted per visit. A category with no visits shows "No visits encoded for ER in this period." A chart with nothing to show says "No visits in this period."

**Final or not final.** Under the signatures the report says why it is not final: "Not final – month still open", "Not final – custom range" or "Not final – no saved copy". A closed month has a saved copy and is final. Signature pictures print only on a final report. Until then the names and titles print over a blank line.

**Charts.** Each chart is made from the numbers of the table under it. Colors never change: OPD light blue, ER dark navy, Admission green, Male dark blue, Female amber. Point at a bar to see its number.

**Print, PDF and Excel**

1. Under **Print / PDF:** choose **This category (ER)** (or **This page (Summary)**) or **All categories**.
2. Click **Print** to open the print view in a new tab. The browser's print window opens by itself. Choose your printer and print. Click **Close** to close that tab. You can also press **Ctrl + P** on the Reports screen.
3. Click **Export PDF** to save a PDF. While it is made the button says "Preparing the file…". The file is saved to your Downloads folder.
4. Click **Export Excel** to save an Excel file. It always has every category: sheets **Summary**, **OPD**, **ER** and **Admission**, and a hidden sheet **Chart data** that you must not delete.

With **All categories** the order is Summary, OPD, ER, Admission, each on a new sheet with its own header and signatures. Each sheet ends with **Prepared by** and **Noted by**, with the names and titles from **Hospital settings** and a line for the signature.

**A closed month shows its saved copy.** A blue note says "Saved copy, taken when September 2026 was closed on ... Later changes to lists or records don’t affect it."

![A closed month with its saved copy](../screenshots/admin-reports-closed.png)

### 2.9 Close, reopen and delete a month

For a **Monthly** report a bar under the choices shows the month's status: **Month open** or "Month closed · locked for editing".

**Close a month** (after the report is final)

1. Make the monthly report for that month.
2. Check it. Fix any wrong visit first.
3. Click **Close month**.
4. The question "Close September 2026?" says: "The report is saved as it is now, and visits in this month can’t be added, edited or deleted until it is reopened."
5. Click **Close month** again. A message says "September 2026 closed. The report was saved."

A month can be closed only from the 1st of the next month. If you try earlier you see "October 2026 hasn't ended yet. A month can be closed from the 1st of the next month." When the last month of a quarter or a year is closed, the quarter or year gets its saved copy too.

**Reopen a month**

1. Make the monthly report for the closed month.
2. Click **Reopen month**.
3. The question says: "The saved copy is removed and the report is counted live again."
4. Click **Reopen month** again. A message says "September 2026 reopened. The report is counted live again."

You can now fix and delete visits of that month again.

**Delete a month report (all its visits)**

1. In an **open** month click **Delete month report** (red). It is not offered for a closed month: "Reopen to delete this month".
2. The row says "Move all 120 visits of September 2026 to Trash?"
3. Choose a reason: **Encoded in the wrong month**, **Test / training data** or **Other (specify)**.
4. Click **Move to Trash**. The whole month can be restored from **Trash** in one click.

### 2.10 Hospital settings

Click **Hospital settings** under **ADMINISTRATION**. What you set here shows on every report (screen, Print, PDF and Excel).

![Hospital settings with the preview](../screenshots/admin-hospital-settings.png)

1. **Hospital name**: required (2 to 150 characters).
2. **Office line**: optional, shown under the name on reports.
3. **Logo**: click **Choose file** (PNG or JPG). A window "Crop the logo" opens. Drag the picture to move it, use **Zoom**, **Rotate 90°** if needed, and click **Save**. The page says "New logo ready. Press Save settings to keep it." The picture must be at most 1 MB and 1000 × 1000 pixels after the crop. **Remove logo** takes it away.
4. **Signatures**: under **Prepared by** and **Noted by** type the **Name** and the **Title** (up to 100 characters each). If you have a signature picture, click **Choose file** under **Signature picture**, crop it, and tick **Remove white background (saved as PNG)** if you want the white to go. **Remove signature** takes it away.
5. Click **Save settings**. A message says "Settings saved."

The **Preview** shows the report header and the signature block on a sheet of A4, as it will print. What you type and a picture you just chose show in it at once, before you save. On a wide screen the form is on the left and the preview stays in view on the right. On a smaller screen the preview is under the form. The title and the month in the preview are a sample.

The logo also shows in the top bar on every page, above the login form and as the small picture in the browser tab (press **F5** once to see a new one there).

### 2.11 Trash

Click **Trash**. Everything you deleted waits here until you restore it or delete it for good. Nothing is emptied automatically. Columns: **Type**, **Item**, **Reason**, **Deleted by**, **When**.

![Trash](../screenshots/admin-trash.png)

**Restore**: click **Restore** on the row. A message says "Restored V-000123". Restore a patient before their visits. A visit cannot come back without its patient ("Restore the patient first."). A month report asks for its patients first ("Restore patient P-000012 first."). A month that is closed blocks restoring its visits.

**Delete permanently**

1. Click **Delete permanently** on the row.
2. The row says: "Delete permanently? This can't be undone. Type V-000123 to confirm:" and shows the ID to type. For a patient it is the Patient ID, for a user the username, for a list item its name, for a month report the month (for example 2026-09).
3. Type exactly what is shown. Click **Delete permanently**.
4. A message says "V-000123 permanently deleted".

If you type something else you see "Type V-000123 exactly to confirm."

**Blocked.** Instead of **Delete permanently** you may see "Can't delete permanently" with the reason under it. The system blocks it when the visit's month is closed; a patient still has visits; a diagnosis or rank is used by a visit; or a user account has visits or audit entries. These stay in Trash so old records and reports stay correct.

**Empty Trash** deletes everything that may be deleted. Type `EMPTY TRASH` to confirm. Blocked items stay, and the message says how many ("1 item stays in Trash because it's still needed.").

Permanently deleted data still exists in backups until the backups are replaced by newer ones.

### 2.12 Audit Log

Click **Audit Log**. It lists who did what and when. You cannot change or delete it. Entries older than 1 year are removed automatically (they are first saved to the backup folder).

![Audit Log](../screenshots/admin-audit-log.png)

Filters: **From** and **To** (at first the first day of last month to today; **From** cannot go back more than 1 year), **User**, **Action** (grouped: for example visits, patients, months, lists, users, backups, settings, Trash) and **Record** ("Visit No., Patient ID or username"). Columns: **When**, **User**, **Action**, **Record**, **PC**. Click **Details** on a row to see each changed field as "Field: old → new". "System" in **User** means the system did it by itself.

If the clean-up ever fails a red bar says "Audit log clean-up failed: ..." and nothing is removed. Tell IT.

### 2.13 Backups

Click **Backups**. The database is backed up automatically **every day at 02:00**. Backup files hold all patient data, so you cannot download them here.

![Backups](../screenshots/admin-backups.png)

**Status** shows **Last successful backup**, **Next scheduled run**, **Backups kept**, **Backup folder**, and two reminders: **USB copy** and **Test restore**, each with "Last done ..." and a button **Mark USB copy done** or **Mark test restore done**. A red bar means something failed: tell IT.

**Run backup now**

1. Click **Run backup now** (top right).
2. The question says "Run a backup now? It may take a minute." Click **Run backup now**.
3. A message says "Backup finished: ... and the pictures zip, ...".

**Copy to USB (every week)**

1. Plug the USB drive into the **server PC**, not your own PC.
2. Click **Copy to USB**.
3. In the window, choose the **USB drive** (it shows the letter, name and free space). If you see "No USB drive found.", plug it in, wait a few seconds and click **Look again**.
4. Click **Copy to USB**.
5. A message says "Copied ... to E: (...). Store the USB in another room." It marks the weekly copy as done.

**Run test restore now (every month)**

1. Click **Run test restore now**.
2. The question says the latest backup is loaded into a scratch database and checked, that your live data is not touched, and that it may take a few minutes.
3. Click **Run test restore now**. A message says "Test restore passed: the latest backup loads and the record counts match."

The system also runs a test restore by itself on the 1st of every month at 03:00. **Test restore** shows "Passed on ..." or "Failed on ...".

**Marks.** **Mark USB copy done** and **Mark test restore done** are only for when you did the work another way. The buttons above already mark it for you. The weekly USB copy is overdue after 8 days and the monthly test restore after 35 days. Then a yellow bar appears on every page: "The weekly USB copy is overdue (...). Plug the USB into the server and click "Copy to USB" on Backups."

**Backup history** lists every run: **Started**, **Finished**, **Status** (**Success** or **Failed**), **Files**, **Size**, **Error**.

### 2.14 System health

Click **System health**. The top line says how many problems and warnings there are, for example "1 problem, 2 warnings", and "Everything is working.", "The system works, but something needs attention soon." or "Something is wrong. Tell IT."

![System health](../screenshots/admin-system-health.png)

The table has **Check**, **Result** (**OK**, **Warning** or **Problem**), **What we found** and **What to do**. Problems come first. **Show** lets you look at **All**, **Problems**, **Warnings** or **OK**. **Check again** checks now. The checks include: **Database**, **Last backup**, **Backup folder**, **Backup of pictures**, **Test restore of backups**, **Copy to USB**, **Audit log clean-up**, **Automatic tasks (scheduler)**, **Storage folders**, **Upload limits**, **Safe settings**, **HTTPS certificate**, **Speed settings**, **PHP version**, **System version**.

**HTTPS certificate** is the server's proof for the browsers (the lock). **OK** says until when it is valid. A **Warning** says "The server certificate ends on <date>, in <N> days.": it lasts about 2 years and 3 months, and the warning comes 60 days before the end. From 30 days before, a yellow bar shows on every page too. Tell the custodian or IT: they run `renew-cert.bat` on the server, and nothing is needed on the office PCs. A **Problem** says it expired, or that the server's name or address changed: the browsers then show a warning instead of the Log in page. Tell IT at once.

For a **Warning** or **Problem**, read **What to do**. Most of them say "Tell IT". Do not try to fix them yourself.

### 2.15 User Accounts

Click **User Accounts**. You and the System Admin both can do everything on this page, except that the System Admin cannot touch your account.

![User Accounts](../screenshots/admin-users.png)

The list shows **Name**, **Username**, **Role**, **Office** and **Status**: **Active**, **Off**, **Locked** (with "5 wrong passwords") and **Temporary password**. Only one Admin and one System Admin account are allowed.

**Add a user**

1. Click **Add user**.
2. Type **Name** and **Username** (small letters, numbers, dots, dashes or underscores; 3 to 50 characters; for example `er.cruz`).
3. Choose **Role**: Encoder, Admin, System Admin or Viewer (CO). The **Office** is chosen by the role. For an Encoder choose **ER**. OPD and Admission show "(off in v1.0)" and cannot be used now.
4. Type a **Temporary password** (at least 8 characters, letters and numbers) and type it again in **Type it again**. The note says the user must choose their own right after logging in.
5. Click **Add user**. A message says "Account er.cruz added. Give the temporary password to the user privately."

Give the temporary password to the person privately (not by a group chat). Never write it on the monitor. You can never see anyone's password later.

**Edit**: click **Edit**, change name, username, role or office and click **Save**. You cannot change your own role.

**Reset a password** (the user forgot it)

1. Click **Reset password** on their row.
2. Type a **Temporary password** and **Type it again**.
3. Type **Your own password, to confirm**.
4. Click **Reset password**. A message says "Password of er.cruz reset and account unlocked. Give it to the user privately. They must choose their own when they log in." (it says "and account unlocked" only if it was locked). The user is signed out everywhere.

To change your own password use the Settings page (see 2.16), not **Reset password**.

**Unlock**: click **Unlock** on a locked row. A message says "er.cruz unlocked."

**Deactivate**: click **Deactivate**, and in the question "Deactivate er.cruz?" click **Deactivate**. The person cannot log in until you click **Activate**. If they are signed in, they are signed out on their next click.

**Delete (move to Trash)**: click **Delete**. A window "Move to Trash?" asks for a **Reason**: **Resigned / separated**, **Transferred out**, **Created by mistake** or **Other (specify)** (10 to 200 characters). Click **Move to Trash**. A message says "Account er.cruz moved to Trash." You can restore it from **Trash**. You cannot delete your own account, and the Admin account cannot be deleted.

### 2.16 Your own settings, and long lists

**Settings** are not in the menu. To open them click the address bar, click at the end of the address, type `/settings/security` (password), `/settings/appearance` (colors) or `/settings/profile` (name) and press **Enter**.

- **Update password**: **Current password**, **New password**, **Confirm password**, then **Save**.
- **Appearance settings**: **Light**, **Dark** or **System**.
- **Profile**: **Name**. The **Username** cannot be changed here.

![Settings: Appearance](../screenshots/all-settings-appearance.png)

**Long lists** (Visits, Patients, Past imports, User Accounts, Trash, Audit Log, Backup history, System health) share one footer. **Showing 41–50 of 1,234** tells you where you are. **« First**, **‹ Prev**, **Next ›** and **Last »** move. **Page [ ] of N** jumps to a page. **Rows per page** shows 10, 20 or 50. The footer hides when there are 10 rows or fewer.

### 2.17 What the messages mean

Messages about logging in, passwords and encoding are the same as in Chapter 1. The rest:

| Message | What it means | What to do |
|---|---|---|
| "Wrong username or password. 3 attempts left before the account locks." / "This account is locked after 5 wrong passwords. Ask the Admin or System Admin to unlock it." | Login problems. | If you are locked, the System Admin unlocks you. If there is none, IT resets it. |
| "Your session ended at 8:00 PM. Please log in again." | The daily sign-out. | Log in again. |
| "A patient with this name and birthdate already exists." | The patient is already in the system. | **Use this patient**, or **No, save as a new patient**. |
| "Moved V-000123 to Trash" / "Moved P-000012 to Trash" | The visit or patient is in Trash. | Nothing. Restore it from **Trash** if needed. |
| "Move this patient's visits to Trash first." | The patient still has visits. | Delete the visits first. |
| "Choose a reason from the list." | The reason is empty or not on the list. | Choose one from the list. |
| "Describe the reason in 10 to 200 characters." | **Other (specify)** text is too short or too long. | Write 10 to 200 characters. |
| "September 2026 is closed. The Admin must reopen it first." | The visit is in a closed month. | Reopen the month (2.9), then try again. |
| "This item is already in Trash." | You clicked twice. | Nothing. |
| "“Fever” is already in the list." / "“Fever” is in Trash. Restore it from Trash instead." | The name is used. | Do not add it again. Restore it from **Trash** if it is there. |
| "Use 2 to 120 characters." (ranks: 2 to 60) | The name is too short or long. | Fix the length. |
| "Type the diagnosis to add." / "Type the rank or patient type to add." | The add box is empty. | Type a name. |
| "Enter a starting age from 0 to 120." / "Enter an ending age from 0 to 120, or leave it blank for "and above"." | The ages are wrong. | Fix them. |
| "The ending age must be the same as or higher than the starting age." | **To age** is lower than **From age**. | Fix it. |
| "Overlaps 18–25. Adjust the ages." | The bracket overlaps another. | Adjust the ages. |
| ""Other (specify)" is a fixed entry and can't be removed." | You cannot delete that row. | Nothing. |
| "Choose both a From date and a To date." / "To can’t be before From." / "Choose dates from January 2016 to December 2026." | The custom report dates are wrong. | Fix the dates. |
| "The file could not be made. Check your connection and try again." | PDF or Excel was not made. | Click again. Tell IT if it continues. |
| "Too many requests, wait a minute and try again." | More than 20 Print, PDF or Excel files in one minute. | Wait a minute. |
| "October 2026 hasn't ended yet. A month can be closed from the 1st of the next month." | You tried to close a month too early. | Close it from the 1st of next month. |
| "September 2026 is already closed." / "September 2026 is not closed." | The month is already in that state. | Nothing. |
| "September 2026 is being closed right now. Wait a moment and look at the report again." | Another close is running. | Wait a moment. |
| "This month has no visits to delete." | The month is empty. | Nothing. |
| "Restore the patient first." / "Restore patient P-000012 first." | A visit or month report needs its patient. | Restore the patient first. |
| "Can't restore “Fever”: ... Rename or delete that one first." | An active list item has the same name. | Rename or delete the active one first. |
| "Can't restore P-000012: serial number 812345 is already on file for P-000045. If that number is wrong there, correct it first." | Another patient now has this serial number. | Check who owns the number. If it is wrong on the other patient, edit it there, then restore. If both are the same person, leave this one in Trash. |
| "Type V-000123 exactly to confirm." / "Type EMPTY TRASH exactly to confirm." | The typed text does not match. | Type it exactly as shown. |
| "This patient still has visits, so the record can't be deleted permanently." / "This diagnosis is used by visits, so it can't be deleted permanently." / "This rank is used by visits, so it can't be deleted permanently." / "This account has visits or audit log entries, so it can't be deleted permanently." | Permanent delete is blocked. | Leave it in Trash. |
| "Import undone: 118 visits moved to Trash. They can be restored from Trash one by one." | The import was taken back. | Nothing. |
| "That item is no longer in Trash." | Someone else already restored or deleted it. | Refresh the page. |
| "Settings saved." / "Logo removed." / "Signature removed." | Hospital settings changed. | Nothing. |
| "The logo must be a PNG or JPG picture." / "The signature must be 1 MB or smaller." / "The logo must be at most 1000 × 1000 pixels." | The picture is not accepted. | Use a smaller PNG or JPG. |
| Page "File too large" (Error 413) | A file is bigger than the server accepts. | Choose a smaller picture or file. |
| "A backup is already running." | A backup is running. | Wait a few minutes. |
| "A backup or a test restore is already running." | You clicked twice, or it runs by itself now. | Wait a few minutes. |
| "A backup or a test restore is running. Try again in a few minutes." | Something else is using the backup. | Wait. |
| "There is no successful backup to copy yet. Run a backup first." | Nothing to copy. | Click **Run backup now**. |
| "The copy to the USB drive failed. Check the drive and try again." / "The USB drive is full. Free some space or use another drive." | The copy did not work. | Try another USB drive. Tell IT if it continues. |
| "No USB drive found. Plug the USB drive into the server PC, wait a few seconds, then click “Look again”." | The server cannot see a USB drive. | Plug it into the **server PC**, then click **Look again**. |
| "Backup failed: ..." / "Test restore failed: ..." / "The last backup failed on ... Tell IT." | A backup or test did not work. | Tell IT. |
| "Automatic tasks are not running (no backup, no 8 PM sign-out). Tell IT." | The system's timer stopped. | Tell IT at once. |
| "The HTTPS certificate ends on ... (in ... days). Tell IT to run renew-cert.bat on the server." (yellow bar) / "The HTTPS certificate expired on ... Browsers show a warning. Tell IT to run renew-cert.bat on the server." (red bar) | The server's certificate (the lock) ends soon, or ended. | Tell the custodian or IT. They run `renew-cert.bat` on the server. |
| The browser says "Not secure" or "Your connection is not private" | This PC does not trust the server yet, or the certificate ended. | Do not continue. Tell the custodian. |
| "Imported 118 visits, skipped 2." | The import worked. | Check **Patient Records > Visits**. |
| "This file was already imported." / "That file is no longer available. Upload it again." | The file was used, or waited more than an hour. | Upload it again if needed. |
| "Choose the file to import." / "The file is bigger than 2 MB. Split it into smaller files." | The upload was not accepted. | Choose a file up to 2 MB. |
| "September 2026 is closed. Reopen September 2026 first." | An import row is in a closed month. | Reopen the month. |
| "Account er.cruz added. ..." / "er.cruz unlocked." / "er.cruz deactivated. If signed in, they are signed out on their next click." | The account changed. | Nothing. |
| "This username is already used (accounts in Trash count too)." | The username exists. | Choose another username. |
| "Use only lowercase letters, numbers, dots, dashes or underscores." | The username has other characters. | Fix it. |
| "Choose ER. OPD and Admission encoding is off in v1.0." | You chose an Encoder office that is switched off. | Choose **ER**. |
| "There is already an active Admin account. Only one is allowed." / "There is already an active System Admin account. Only one is allowed." | Only one of each. | Deactivate the old one first, or use another role. |
| "You can't change your own role." / "You can't delete your own account." / "You can't deactivate your own account." / "The Admin account can't be deleted." | Safety rule. | Nothing. |
| "To change your own password, use Settings > Password." | **Reset password** is not for your own account. | Use `/settings/security` (see 2.16). |
| "Enter your own password to confirm." / "Your own password is wrong." | The confirm box is empty or wrong. | Type your own current password. |
| "The page expired. Please try again." | The page was open too long. | Do the action again. |
| "Too many saves in one minute. Wait a moment and try again." | More than 60 saves or deletes in one minute. | Wait a minute, then do it again. |
| Pages "Not allowed" (403), "Page not found" (404), "Too many requests" (429), "Something went wrong" (500), "Under maintenance" (503) | See Chapter 1 table. | Same actions. |

### 2.18 Questions and answers

**Who corrects a visit after the month is closed?** You. Reopen the month (**Reports**, **Reopen month**), fix the visit, make the report again and close the month again.

**An encoder wrote a visit by mistake.** Find it in **Patient Records > Visits**, click **Delete**, choose the reason. It goes to Trash and is no longer counted.

**The same patient has two Patient IDs.** Open **Patient Records > Patients**. Move the visits of the wrong record to Trash is not possible without losing them, so ask IT before deleting. The wrong record counts the patient twice in reports.

**A user forgot their password.** **User Accounts**, **Reset password**. Give the temporary password privately.

**I forgot my own password.** The System Admin cannot reset it. IT resets it on the server, and you choose a new one at your next login.

**Why does the Summary total differ from OPD + ER + Admission?** On the Summary a patient seen in several categories counts once.

**How often should I do backups?** The system backs up by itself every day. Every week copy to USB. Every month check that **Test restore** is green. The yellow bars remind you.

<!-- pagebreak -->

## Chapter 3 – System Admin

You look after user accounts only. You do not see patient records, reports or the audit log. There is only **one** active System Admin account.

### 3.1 What you can and cannot do

| You can | You cannot |
|---|---|
| Add user accounts | See patient data, Patient Records, reports, lists, Trash, the audit log or backups |
| Edit name, username, role and office | Change, reset, deactivate or delete the **Admin** account |
| Reset a user's password (you type your own password to confirm) | Reset your own password with **Reset password** (use Settings) |
| Unlock an account (also the Admin's) | Change your own role or delete your own account |
| Deactivate and activate accounts | Restore or delete permanently (the Admin does that in **Trash**) |
| Move accounts to Trash, with a reason | Make a second active Admin or System Admin |
| Change your own password and screen colors | |

The left menu shows **User Accounts** under **ADMINISTRATION**, and **Log out**.

### 3.2 The three basics (log in, the top bar, sign out)

**Log in**

1. Open the browser and type the server address your custodian gave you. Press **Enter**.

   The address starts with `https://`, and a **lock** shows next to it. If the browser says **"Not secure"** or **"Your connection is not private"**, do not go on: tell the custodian (this PC needs `trust-certificate.bat` once).

2. Type your **Username** and **Password**, then click **Log in**.
3. You land on **User Accounts**.

![Login page](../screenshots/all-login.png)

**The top bar** shows the hospital name, your name and role ("System Admin · IT") and the sun or moon button.

![The System Admin top bar and menu](../screenshots/sysadmin-top-bar.png)

**Sign out:** click **Log out** at the bottom of the left menu (on a phone, tap the menu button first). After that, the browser's **Back** button shows only the Log in page.

### 3.3 The first time: choose your own password

1. Log in with the temporary password IT gave you.
2. On **Choose your new password** type **New password** (at least 8 characters, letters and numbers) and **Type it again**.
3. Click **Save new password**. A message says "Password changed."

![Choose your new password page](../screenshots/all-choose-password.png)

### 3.4 User Accounts

![User Accounts (System Admin)](../screenshots/sysadmin-users.png)

The page says "System Admin manages accounts only. No access to patient data or reports." The list shows **Name**, **Username**, **Role**, **Office** and **Status**: **Active**, **Off**, **Locked** (with "5 wrong passwords") and **Temporary password**. Only one Admin and one System Admin account are allowed. The list is paged, 10 accounts per page.

**Add a user**

1. Click **Add user**.
2. Type **Name** and **Username** (small letters, numbers, dots, dashes or underscores; 3 to 50 characters).
3. Choose **Role**: Encoder, Admin, System Admin or Viewer (CO). The **Office** follows the role. For an Encoder choose **ER**. OPD and Admission show "(off in v1.0)".
4. Type a **Temporary password** (at least 8 characters, letters and numbers) and type it again in **Type it again**.
5. Click **Add user**. A message says "Account er.cruz added. Give the temporary password to the user privately."

Give the temporary password to the person privately. You can never see anyone's password afterwards.

**Edit.** Click **Edit**, change the name, username, role or office, and click **Save**. To change a password use **Reset password**.

**Reset a password**

1. Click **Reset password** on the row.
2. Type a **Temporary password** and **Type it again**.
3. Type **Your own password, to confirm**.
4. Click **Reset password**. The user must choose their own at the next login and is signed out everywhere. If the account was locked it is unlocked too.

**Unlock.** A locked account shows **Locked**. Click **Unlock**. A message says "er.cruz unlocked."

**Deactivate and activate.** Click **Deactivate**, then **Deactivate** in the question. The person cannot log in until you click **Activate**.

**Delete (move to Trash).** Click **Delete**. In the window "Move to Trash?" choose a **Reason**: **Resigned / separated**, **Transferred out**, **Created by mistake** or **Other (specify)** (10 to 200 characters). Click **Move to Trash**. The Admin can restore or delete it for good.

**The Admin account.** You can see it but you can only **Unlock** it. **Edit**, **Reset password**, **Deactivate** and **Delete** are not offered for it. If the Admin forgot the password, IT resets it on the server.

### 3.5 Your own settings

**Settings** are not in the menu. Click the address bar, click at the end of the address, type `/settings/security` (password), `/settings/appearance` (colors) or `/settings/profile` (name) and press **Enter**.

- **Update password**: **Current password**, **New password**, **Confirm password**, **Save**. A message says "Password updated."
- **Appearance settings**: **Light**, **Dark** or **System**.
- **Profile**: **Name**.

The sun or moon button in the top bar switches Light and Dark.

### 3.6 What the messages mean

| Message | What it means | What to do |
|---|---|---|
| "Wrong username or password. 3 attempts left before the account locks." | A wrong try. | Type carefully. |
| "This account is locked after 5 wrong passwords. Ask the Admin or System Admin to unlock it." | Locked. | Ask the Admin to unlock you. |
| "This account is deactivated. Ask the Admin or System Admin." | Your account is off. | Ask the Admin. |
| "Your session ended at 8:00 PM. Please log in again." | The daily sign-out. | Log in again. |
| "Too many login attempts. Please try again in 45 seconds." | Too many tries. | Wait. |
| "The password field must be at least 8 characters." / "...must contain at least one letter." / "...must contain at least one number." | The password is too weak. | Use at least 8 characters with letters and numbers. |
| "The password field confirmation does not match." | The two passwords differ. | Type both again. |
| "Your new password can't be the same as the temporary one." | Same as the temporary one. | Choose another. |
| "The password is incorrect." | **Current password** is wrong. | Type it again. |
| "Account er.cruz added. Give the temporary password to the user privately." | The account is made. | Tell the user privately. |
| "Account er.cruz saved." | The change is saved. | Nothing. |
| "This username is already used (accounts in Trash count too)." | The username exists. | Choose another. |
| "Use only lowercase letters, numbers, dots, dashes or underscores." | The username has other characters. | Fix it. |
| "Choose ER. OPD and Admission encoding is off in v1.0." | That office is switched off. | Choose **ER**. |
| "There is already an active Admin account. Only one is allowed." / "There is already an active System Admin account. Only one is allowed." | Only one of each role is allowed. | Deactivate the old one first, or choose another role. |
| "You can't change your own role." / "You can't delete your own account." / "You can't deactivate your own account." | Safety rule. | Ask the Admin. |
| "The System Admin can't change the Admin account." / "The System Admin can't reset the Admin's password. If the Admin forgot it, IT resets it on the server." | You may not touch the Admin account. | Ask IT. |
| "The Admin account can't be deleted." | Safety rule. | Nothing. |
| "Enter your own password to confirm." / "Your own password is wrong." | The last box of **Reset password** is empty or wrong. | Type your own current password. |
| "Password of er.cruz reset and account unlocked. Give it to the user privately. They must choose their own when they log in." | The reset worked. | Give the temporary password privately. |
| "er.cruz unlocked." / "er.cruz is not locked." | Unlock done, or it was not locked. | Nothing. |
| "er.cruz deactivated. If signed in, they are signed out on their next click." / "er.cruz activated." | Account switched off or on. | Nothing. |
| "Account er.cruz moved to Trash." | The account is in Trash. | Ask the Admin to restore it if needed. |
| "Choose a reason from the list." / "Describe the reason in 10 to 200 characters." | The reason is missing or too short. | Choose a reason; for **Other (specify)** write 10 to 200 characters. |
| "The page expired. Please try again." | The page was open too long. | Do it again. |
| Page "Not allowed" (Error 403) | You opened a page that is not for your role (for example **Reports**). | Click **Go to my home page**. |
| Page "Page not found" (Error 404) | The address is wrong. | Click **Go to my home page**. |
| Page "Too many requests" (Error 429) | Too many clicks. | Wait a minute. |
| Page "Something went wrong" (Error 500) / "Under maintenance" (Error 503) | A system problem or an update. | Try again later. Tell IT if it continues. |

### 3.7 Questions and answers

**A user is locked out.** Click **Unlock** on their row. They log in with their normal password.

**A user forgot the password.** Click **Reset password**, type a temporary password and your own password. Give it to them privately. They choose their own at the next login.

**The Admin forgot the password.** You cannot reset it. IT does it on the server.

**Someone left the hospital.** Click **Deactivate** (they can come back later) or **Delete** with the reason **Resigned / separated** or **Transferred out**.

**Can I see which patients were encoded?** No. You have no access to patient data, by design.

**Why can't I add a second Admin?** Only one active Admin and one active System Admin are allowed.

<!-- pagebreak -->

## Chapter 4 – Viewer (Commanding Officer)

You read the reports. You cannot change anything.

### 4.1 What you can and cannot do

| You can | You cannot |
|---|---|
| Make, read, print and save (PDF, Excel) the reports | Write in or change any visit, patient or list |
| See the report charts and tables | Close or reopen a month |
| See whether a month is open or closed | See patient records, Trash, the audit log, backups or user accounts |
| Change your own password and screen colors | Change the hospital name, logo or signatures |

The left menu shows **Reports** and **Log out**.

### 4.2 The three basics (log in, the top bar, sign out)

**Log in**

1. Open the browser and type the server address your custodian gave you. Press **Enter**.

   The address starts with `https://`, and a **lock** shows next to it. If the browser says **"Not secure"** or **"Your connection is not private"**, do not go on: tell the custodian (this PC needs `trust-certificate.bat` once).

2. Type your **Username** and **Password**, then click **Log in**.
3. You land on **Reports**.

![Login page](../screenshots/all-login.png)

**The top bar** shows the hospital name (and logo), your name, your role ("Viewer (CO) · Command") and the sun or moon button.

![The Viewer top bar and menu](../screenshots/viewer-top-bar.png)

**Sign out:** click **Log out** at the bottom of the left menu (on a phone, tap the menu button first). After that, the browser's **Back** button shows only the Log in page.

### 4.3 The first time: choose your own password

1. Log in with the temporary password the Admin gave you.
2. On **Choose your new password** type **New password** (at least 8 characters, letters and numbers) and **Type it again**.
3. Click **Save new password**. A message says "Password changed."

![Choose your new password page](../screenshots/all-choose-password.png)

### 4.4 Read a report

![Reports screen](../screenshots/viewer-reports.png)

The page says "Counts each patient once per category in the period. Deleted visits (in Trash) are excluded."

1. Choose **Period type**: **Monthly**, **Quarterly**, **Annual** or **Custom range**.
2. Choose the period: **Month** and **Year**; or **Quarter** and **Year**; or **Year**; or **From** and **To** dates.
3. Click **Generate**. At first the screen shows last month. The lists go back to January 2016. An old month is empty when its records were not imported.
4. Click a tab: **OPD**, **ER**, **Admission** or **Summary**.

For a custom range both dates are needed ("Choose both a From date and a To date." and "To can’t be before From." tell you what is wrong). The dates can go from January 2016 to December of this year.

**What you see.** The report header (hospital name, title such as "Monthly Patient Census Report", period, category), then tables, each with a chart above it, then the signatures and a line "Generated ... · 01-Sep-2026 to 30-Sep-2026". Click a table's title to fold or open it. Folding is only for the screen: printing always shows every table.

| Tab | What is in it |
|---|---|
| **Summary** | All categories together: patients and visits; sex; age range by sex; Top 20 diagnoses; branch of service; ranks by branch; new and returning patients; daily census; comparison with the previous period. |
| **OPD**, **ER**, **Admission** | One category: sex; age range by sex; every diagnosis with percent; branch of service and rank; new and returning patients; daily census. |

**How patients are counted.** A patient counts **once** in each category in the period (using their latest visit there for age, branch and rank). **Visits** counts every visit. Diagnoses are counted per visit. On the **Summary** a patient seen in two categories counts once, so the total can be less than OPD + ER + Admission added up. Deleted visits are never counted. **New** means no earlier visit before the period; **returning** means seen before.

**The charts.** Each chart is made from the table under it, so it never shows a number the table does not. Colors never change: OPD light blue, ER dark navy, Admission green, Male dark blue, Female amber. Point at a bar to see its exact value. "No visits in this period" means there is nothing to draw. A category with no patients shows "No visits encoded for ER in this period."

**Is the report final?** Look at the bar above the table and at the note under the signatures.

| You see | Meaning |
|---|---|
| **Month open** (green) and "Not final – month still open" | Visits can still change. Numbers may change. |
| "Month closed · locked for editing" and a blue note "Saved copy, taken when September 2026 was closed on ..." | The month is final. The numbers do not change even if a later correction is made. The signature pictures show. |
| "Not final – custom range" | A custom range is never final. |
| "Not final – no saved copy" | The month is closed but has no saved copy of this shape. Ask the Admin. |

**Prepared by and Noted by.** Under every report page are two signature blocks, **Prepared by** and **Noted by**, each with a name and title. The pictures of the signatures show only on a final report. Until then you see the names and titles over a blank line.

![A final report with its signatures](../screenshots/viewer-reports-final.png)

### 4.5 Print or save a report

1. Under **Print / PDF:** choose **This category (ER)** (or **This page (Summary)**) or **All categories**.
2. **To print:** click **Print**. The print view opens in a new tab and the browser's print window opens by itself. Choose the printer and print. Click **Close** to close the tab. On the Reports screen you can also press **Ctrl + P**.
3. **To save a PDF:** click **Export PDF**. While it is made the button says "Preparing the file…". The file goes to your Downloads folder.
4. **To save an Excel file:** click **Export Excel**. It always holds every category: sheets **Summary**, **OPD**, **ER** and **Admission** (and a hidden sheet **Chart data** that you must not delete). Each chart is a real Excel chart.

With **All categories** the order is Summary, OPD, ER, Admission. Each starts on a new sheet with its own header and signatures. Paper, PDF and Excel are always light, even if your screen is dark. The Excel file shows "Final" or "Not final – ..." exactly as the screen does.

### 4.6 Your own settings

**Settings** are not in the menu. Click the address bar, click at the end of the address, type `/settings/security` (password), `/settings/appearance` (colors) or `/settings/profile` (name) and press **Enter**.

- **Update password**: **Current password**, **New password**, **Confirm password**, **Save**.
- **Appearance settings**: **Light**, **Dark** or **System**.

The sun or moon button in the top bar switches Light and Dark. The screen opens in Light the first time.

### 4.7 What the messages mean

| Message | What it means | What to do |
|---|---|---|
| "Wrong username or password. 3 attempts left before the account locks." | A wrong try. | Type carefully. After 5 wrong tries the account locks. |
| "This account is locked after 5 wrong passwords. Ask the Admin or System Admin to unlock it." | Locked. | Ask the Admin or System Admin. |
| "This account is deactivated. Ask the Admin or System Admin." | Your account is off. | Ask the Admin. |
| "Your session ended at 8:00 PM. Please log in again." | The daily sign-out. | Log in again. |
| "Too many login attempts. Please try again in 45 seconds." | Too many tries. | Wait. |
| "The password field must be at least 8 characters." / "...must contain at least one letter." / "...must contain at least one number." | The password is too weak. | Use at least 8 characters with letters and numbers. |
| "The password field confirmation does not match." | The two passwords differ. | Type both again. |
| "Your new password can't be the same as the temporary one." | Same as the temporary one. | Choose another. |
| "The password is incorrect." | **Current password** is wrong. | Type it again. |
| "Choose both a From date and a To date." | A custom range needs both dates. | Fill in both. |
| "To can’t be before From." | The dates are the wrong way round. | Swap them. |
| "Choose dates from January 2016 to December 2026." | A year is typed wrong, or is too early or too late. | Correct the year. |
| "No visits encoded for ER in this period." / "No visits in this period" | There is nothing to show for that period. | Choose another period. |
| "The file could not be made. Check your connection and try again." | The PDF or Excel was not made. | Click again. Tell the Admin if it continues. |
| "Too many requests, wait a minute and try again." (page "Too many requests", Error 429) | More than 20 Print, PDF or Excel files in one minute. | Wait a minute. |
| "The page expired. Please try again." | The page was open too long. | Do it again. |
| Page "Not allowed" (Error 403) | That page is not for your role. | Click **Go to my home page**. |
| Page "Page not found" (Error 404) | The address is wrong. | Click **Go to my home page**. |
| Page "Something went wrong" (Error 500) / "Under maintenance" (Error 503) | A system problem, or an update. | Try again later. Tell the Admin if it continues. |

### 4.8 Questions and answers

**Why does the report say "Not final – month still open"?** The Admin has not closed the month yet. Visits can still be fixed, so the numbers can change. Use the report after the Admin closes the month.

**Why do the Summary and the three categories not add up?** On the **Summary** a patient seen in more than one category counts once.

**Can I get the report in Excel?** Yes. Click **Export Excel**. It has every category.

**The printed report is cut off.** Use **Print** (not the browser menu). It sets the page size and puts each table on one page where it fits.

**I see a different number from yesterday.** The month was still open and a visit was added or fixed. Closed months do not change.

**Can I use my phone?** Yes. The category tabs slide sideways if they do not fit. Use **Export PDF** to read on paper.

<!-- pagebreak -->

## Common to everyone

**Light or dark screen.** Click the sun or moon button at the right end of the top bar. The moon changes the screen to Dark, the sun changes it back to Light. You can also open the Appearance settings page and choose **Light**, **Dark** or **System** (System follows the setting of the PC). The choice belongs to the **browser on that PC**, not to your account. If two people share one PC and one browser, they share the choice. Paper, PDF and Excel are always light.

**Open Settings.** Settings (password, name, colors) are not in the menu. Click the address bar of the browser, click at the end of the address, type one of these and press **Enter**:

| Type at the end of the address | You get |
|---|---|
| `/settings/security` | **Update password** |
| `/settings/appearance` | **Appearance settings** |
| `/settings/profile` | **Profile** (your **Name**) |

**Change your own password.** In **Update password** type **Current password**, **New password** and **Confirm password** and click **Save**. At least 8 characters, with letters and numbers. A message says "Password updated."

**Sign out.** Click **Log out** at the bottom of the left menu. On a phone tap the menu button (three lines, top left) first. The system also signs everybody out every day at 8:00 PM.

**After you sign out, nobody can go back to your pages.** The browser's **Back** button then shows only the Log in page, also after the 8:00 PM sign-out, so the next person at a shared PC cannot see the patients, visits or reports you opened. This works because the address starts with `https://`. A PC that is left signed in still shows its pages: always click **Log out** when you leave.

**Phone, tablet and laptop.** Menu: below 1024 px wide the left menu is behind the menu button. Long tables slide sideways inside their box, and the first column stays in view. On **Patient Records > Visits** each visit is a card on a phone. Boxes and buttons are at least 40 px high.

**Keyboard help.** All screens work with **Tab**, **Shift + Tab**, **Enter** and **Space**. The full list per screen is in `keyboard-shortcuts.md` (also printed as *Keyboard Shortcuts*).
