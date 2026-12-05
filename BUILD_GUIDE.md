# SkillLink — Beginner step-by-step building guide

This guide explains **how to recreate and understand the project**, not just how to run it. Follow your SRS in `SkillLink_SRS_Exact_Original_Layout(1).docx` and workflow in `SkillLink_User_Workflow_and_Build_Order(2).docx`.

## Step 1 — Prepare your laptop and VS Code

1. Download and install **Visual Studio Code**.
2. Download a **PHP 8.2+** distribution or XAMPP. Use PHP from **one** installation only. You do **not** need to start MySQL because this project uses SQLite.
3. Check the PHP executable from the VS Code Terminal:
   ```bash
   php -v
   php -m
   php --ini
   ```
4. The output of `php -m` must list **PDO** and **pdo_sqlite**. If it doesn't, enable `extension=pdo_sqlite` in the `php.ini` reported by `php --ini` and reopen the terminal.
5. Open this folder in VS Code: **File > Open Folder > SkillLink_Project**.

## Step 2 — Understand the folders

```text
SkillLink_Project/
├── public/                    Only folder exposed to the browser
│   ├── index.php              OPEN listing browse screen
│   ├── register.php           Register
│   ├── login.php              Login
│   ├── logout.php             Logout via POST
│   ├── dashboard.php          Account landing page
│   ├── post-create.php        JOB and SLOT forms
│   ├── post-view.php          Listing details and submit request
│   ├── post-edit.php          Edit OPEN listing without requests
│   ├── post-cancel.php        Cancel OPEN post
│   ├── my-posts.php           Your posts
│   ├── requests.php           Requests received on your post
│   ├── request-action.php     Accept or reject a request
│   ├── my-requests.php        Requests you sent
│   ├── my-bookings.php        Confirmed/completed bookings
│   ├── booking-complete.php   Mark booking completed
│   ├── messages.php           Booking-specific messages
│   ├── admin.php              Restricted read-only overview
│   └── assets/style.css       Website appearance
├── src/                       Server logic shared by pages
│   ├── bootstrap.php          Session/timezone/code includes
│   ├── db.php                 PDO SQLite connection
│   ├── auth.php               Access control
│   ├── helpers.php            Validation, CSRF, escaping
│   ├── booking.php            Transaction and clash prevention
│   └── layout.php             Navigation and shared layout
├── database/
│   └── schema.sql             Database structure
├── scripts/
│   ├── init.php               Create the SQLite database
│   ├── seed.php               Seed 50 demo posts and users
│   └── make-admin.php         Promote your own test admin account
└── tests/TEST_PLAN.md         Acceptance tests
```

**Why keep `database/` outside `public/`?** This prevents your SQLite database file from being downloaded through the web server. The PHP application can still access it through `src/db.php`.

## Step 3 — Create the database

Run:

```bash
php scripts/init.php
```

Inspect `database/schema.sql`. There are **five related tables**:
- `users`: accounts, hashed password, admin flag
- `posts`: JOB/SLOT, single work date/time, status
- `requests`: each application or booking request, current status
- `bookings`: accepted request, owner/client/worker, confirmed date/time
- `messages`: booking-only messages

Relationship flow: `users → posts → requests → bookings → messages`. A booking references both a post and an accepted request. `UNIQUE(post_id)` in `bookings` stops one post from creating more than one booking.

## Step 4 — Start the application

```bash
php scripts/seed.php
php -S localhost:8000 -t public
```

Visit **http://localhost:8000**. The homepage should display the sample listings. Use two Chrome Profiles or Chrome + Edge to test two independent accounts. Use `Ctrl+C` in the terminal to stop the web server.

## Step 5 — Trace registration and login (FR1)

Open `public/register.php` and follow the code:
1. Read name, email, password and confirmation from the form.
2. Validate fields.
3. Hash the password using `password_hash()` and insert into `users` with a prepared SQL statement.
4. Save the logged-in user ID to a PHP session and redirect to the dashboard.
5. `login.php` verifies a password using `password_verify()`.
6. `auth.php` checks the session on protected pages. `logout.php` clears login state.

**Do not store plain-text passwords** and never let a person edit another account's records by changing the URL ID.

## Step 6 — Trace JOB/SLOT posting (FR2–FR3)

Open `public/post-create.php`. The `type` value distinguishes:
- `JOB`: client publishes a job; a worker applies.
- `SLOT`: worker publishes an available period; a client requests it.

Both use the same `posts` table and form fields. `validate_post()` enforces one valid date/time range and required details. All new posts start **OPEN**.

Open `public/index.php`. The SQL query selects only OPEN posts and applies optional filters. The `post-edit.php` page is available only while there are **no requests**. The owner can cancel an OPEN post; `post-cancel.php` also rejects outstanding pending requests.

## Step 7 — Trace requests (FR4)

In `public/post-view.php`:
1. Signed-in member views another person's OPEN post.
2. Optional note is submitted.
3. Backend refuses an attempt to request their own post.
4. Database `UNIQUE(post_id, requester_id)` blocks repeated requests to the same post.
5. Accepted insertion creates a `PENDING` request, but the post is **still OPEN**.

Check statuses in `my-requests.php`, `my-posts.php`, and `requests.php`.

## Step 8 — Understand the most important part: Accept (FR5)

The acceptance logic lives in **`src/booking.php`**. When the owner clicks Accept:

1. Open SQLite `BEGIN IMMEDIATE` transaction.
2. Recheck that the owner is correct, the post is OPEN, and the selected request is PENDING.
3. Determine the real worker and client depending on JOB or SLOT.
4. Search for existing **CONFIRMED** bookings with the same worker on the same date.
5. Detect overlap using `new_start < booked_end` **and** `new_end > booked_start`.
6. If overlap exists, **roll back** and show an error. Do not close the post.
7. Otherwise, insert a CONFIRMED booking, mark selected request ACCEPTED, reject other PENDING requests, and set the post BOOKED.
8. Commit everything together. A later second acceptance is blocked.

**For your defense:** This is an *atomic transaction*. The system never intentionally leaves a booking created while its post remains OPEN.

## Step 9 — Messages (FR6)

In `public/messages.php`, the backend first checks whether the logged-in user is this booking's `client_id` or `worker_id`. The booking must be CONFIRMED or COMPLETED. Only then can the member view or send a text message (up to 500 characters). No live updates: users press Refresh to view replies.

**Negative test:** Try to visit another pair's booking URL. You should get 403 Forbidden and no private messages.

## Step 10 — Finish work (FR7)

In `public/booking-complete.php`, only the original post owner can mark a confirmed booking **COMPLETED**. This also marks the post COMPLETED. This post is never returned automatically to OPEN, even after its end time passes.

## Step 11 — Read-only admin page (FR8)

Register your own test admin account, then run:

```bash
php scripts/make-admin.php your-registered-email@example.test
```

`admin.php` displays summary counts and basic records, not edit/delete controls. The code checks the `is_admin` flag **on the server**, not just the navigation menu.

## Step 12 — Improve the design

Open `public/assets/style.css` and customize typography, spacing, buttons, responsive layouts, or color theme. Keep the focus on **readable forms and mobile width about 375 px**. No additional image assets or CSS framework are necessary.

## Step 13 — Test your work

Follow **`tests/TEST_PLAN.md`**. Include at least one screenshot of each of these stages:
1. Login or registration
2. OPEN JOB or SLOT listing
3. Request PENDING
4. Booking CONFIRMED / post BOOKED
5. Overlap prevented (error message)
6. Chat unlocked after confirmation
7. Booking COMPLETED
8. Admin overview

Also test **refresh, log out / log in, and server restart** to prove records persist.

## Step 14 — Prepare submission and demonstration

Suggested deliverables:
- Source code folder with `README.md` and `.gitignore`
- SRS document (your original)
- User workflow document (your original)
- Database ERD drawn from the schema
- Test results table with Pass/Fail and screenshots
- Short live demonstration with two different browser profiles

Your SRS's **high-priority** requirements are FR1–FR5. If time becomes tight, ensure request → acceptance → conflict protection works fully **before** polishing admin visuals or extra features. Do not add out-of-scope payments, real-time chat, or calendar plugins.

## Suggested two-week schedule

| Day | Focus | Checkpoint |
|---|---|---|
| 1 | Set up PHP/VS Code/SQLite and Git | Site opens locally |
| 2 | Review 5-table schema, initialize DB | Database created |
| 3 | Registration, login, sessions | Two accounts can sign in |
| 4 | JOB/SLOT creation and list filters | Both post types visible |
| 5 | Post details, editing and cancel | Owners cannot edit once requested |
| 6 | PENDING requests | No self-request or duplicates |
| 7 | Accept/reject logic | Exactly one booking |
| 8 | Worker booking-overlap test | Overlap blocked; back-to-back allowed |
| 9 | Booking messages | Private to participants |
| 10 | My Posts/Requests/Bookings + completion | Correct statuses |
| 11 | Read-only admin and access tests | Restricted overview |
| 12 | Mobile design and 50-post performance | Responsive, measured timings |
| 13 | Fix bugs and run all acceptance tests | Test checklist completed |
| 14 | Prepare demo, screenshots, and presentation | Ready for defense |
