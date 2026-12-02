# NEMSU OJT Tracker — Setup and Usage Guide

This guide takes you from the unzipped project to a working system, then walks through each role.

> **Existing installation:** the current project database is already migrated and account provisioning is complete. Do not run migrations, provisioning, demo seeding, or workflow tests that write to this database. The commands below are for a new, isolated database only.

---

## Part 1 — One-time setup (Windows + Laragon)

### 1. Requirements
- Laragon with **PHP 8.3** and **MySQL 8.x**, Apache
- PHP extensions enabled (Laragon enables these by default): `pdo_mysql`, `fileinfo`, `mbstring`

### 2. Put the project in place
1. Unzip so the folder is `C:\laragon\www\nemsu-ojt-tracker` (the folder name matters for the URL).
2. Start Laragon → **Start All**.

### 3. Configure `.env`
1. If `.env.example` is present, copy it to `.env`; otherwise create `.env` in the project root (not in `public/`) using the settings below.
2. Edit it:
   ```
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nemsu_ojt_tracker
   DB_USERNAME=root
   DB_PASSWORD=
   APP_TIMEZONE=Asia/Manila
   OJT_LUNCH_BREAK_HOURS=0
   ```
   Laragon's default MySQL user is `root` with an empty password. `OJT_LUNCH_BREAK_HOURS=1` would subtract
   1 hour from any day longer than 4 hours (leave `0` to count raw time in → time out).

### 4. Create a database (new installation only)
Laragon → **Database → Open (HeidiSQL)** → create a database named `nemsu_ojt_tracker`
(collation `utf8mb4_unicode_ci`).

### 5. Run migrations (new, empty database only)
Laragon → **Terminal**, then:
```
cd C:\laragon\www\nemsu-ojt-tracker
php database\migrate.php
```
On a new, empty database, the migration runner applies every SQL file not already recorded. Never use this step against the existing project database; its migration history and required Phase 4 tables were checked read-only during the 2026-12-02 audit.
> If your database already had migration 001 applied, you will see `Skipped: 001...` and only `002` applies — that is correct.
> Never delete migration history.

### 6. Seed starter data (new, empty database only)

Do not rerun seeding on the existing project database. Only run these commands for a fresh database after verifying that the records are absent.

```
php database\seed_programs.php
php database\seed_defaults.php
```
- `seed_programs.php` adds the BSCS program (students need a program to register).
- `seed_defaults.php` adds 6 common OJT requirement types and 14 starter skills.

**Optional — demo accounts to try every role** (do not use in production):
```
php database\seed_defaults.php --demo
```
It prints a random password and creates `coordinator@demo.test`, `adviser@demo.test`, `supervisor@demo.test`,
plus the company "Demo Tech Solutions" and the position "Junior Web Developer".

### 7. Create an administrator (only if none exists and explicitly authorized)
```
powershell -ExecutionPolicy Bypass -File .\database\provision-admin.ps1
```
Enter a name, email, and strong password when prompted. This only works once; it refuses to create a second admin. Account provisioning was already completed for the existing installation and was not rerun during the audit.

### 8. Open the system
Browse to **http://localhost/nemsu-ojt-tracker/** and sign in.

### 9. If uploads fail
Requirement files can be up to 5 MB. In Laragon: **Menu → PHP → php.ini**, make sure
`upload_max_filesize = 8M` and `post_max_size = 10M` (or larger), then restart Apache.

---

## Part 2 — Set up the system data (as Administrator)

Do this once, in this order. Everything is under the **Management** menu.

1. **User accounts → Add staff account**: create at least one **coordinator**, one or more **advisers**, and one **supervisor** per company contact.
2. **Companies**: add the partner companies (status *active*).
3. **Company supervisors**: link each supervisor account to its company (a supervisor only sees trainees of linked companies).
4. **Company positions**: add positions per company with **available slots**, status **open**.
5. **Skills catalog** and **Requirement types**: review what the seed added; add or deactivate as needed.
   (Students only see *active* requirement types.)
6. *(Optional)* **Academic programs**: add other programs besides BSCS.

Students register themselves at **Register**; staff accounts are created only by the administrator.

---

## Part 3 — Day-to-day workflow

### Student
1. **Register**, then sign in.
2. **My profile** – update name, year level, preferred location.
3. **My skills** – add skills with a 1–5 proficiency.
4. **Company preferences** – pick open positions; priority 1 is the first one you add.
5. **OJT requirements** – upload each document (PDF/JPG/PNG/DOC/DOCX, ≤ 5 MB). If one is *rejected*, read the remarks and resubmit.
6. Wait for the coordinator to assign and approve a placement (you get a notification; the bell shows unread count).
7. When the placement is **active**: **Attendance** → **Time in** at start, **Time out** at end. One entry per day.
8. **OJT progress** – shows requirements, verified hours vs required, and supervisor evaluations.

### Coordinator
1. **Students** → *Open* a student. Check their skills, preferences, and requirement files.
2. **Requirement review** – open each file, then **Approve**, or **Reject** with remarks (remarks are required to reject).
3. On a student's page, **Suggested matches** ranks open positions by required-skill coverage, the student's preference rank, and location.
   Set the required hours, click **Assign** → creates a **pending** placement.
4. **Placements** – move each placement through: **Approve → Start → Complete**.
   - *Start* needs the placement to be approved first (you can set the start date).
   - *Complete* is allowed only when **verified** hours ≥ required hours.
   - A student may have only one pending/approved/active placement; slots cannot be overbooked.
5. **Students** list → set each student's **Adviser**.
6. **Reports** – placement status, student progress, company utilization, requirement completion; each has a **CSV** export.

### Company supervisor
1. **Attendance** – the *Pending* tab lists completed days from your trainees. **Verify** or **Reject**. Only verified hours count.
2. **Evaluations** – rate each active/completed trainee 1–5 with comments (editable later).

### Adviser
- **My advisees** – read-only progress (placement, requirement status, verified hours, evaluations) for students the coordinator assigned to you.

### Administrator
- Everything above is also available to the administrator (the *OJT operations* menu), plus management pages.
- Administrators can tick **Force** when completing a placement before hours are reached.

---

## Part 4 — Verification checklist (10–15 minutes)

Run workflow checks only in a dedicated test database with isolated fixture accounts and records. Do not use the existing project database or real student records. Tick each item; report anything that fails.

1. `php tests\authentication.php`, `php tests\admin.php`, `php tests\dashboard_read_model.php`, `php tests\administrator_provisioning.php`, `php tests\ui_routes.php`, and `php tests\phase4_operations.php` pass.
2. Register a student → sign in → dashboard loads with no errors.
3. Add a skill and a preference → appear in their lists; duplicate preference is refused.
4. Upload a PDF requirement → status *Submitted*; uploading again is refused until it is rejected.
5. Sign in as coordinator → *Requirement review* → open the file → reject with remarks → student gets a notification and can resubmit.
6. Coordinator → student → *Suggested matches* → Assign → *Placements* → Approve → Start.
7. Student → *Attendance* → Time in → Time out → status *pending*.
8. Supervisor (linked to the company) → *Attendance* → Verify → student's *OJT progress* hours increase.
9. Supervisor → *Evaluations* → submit a rating → student sees it.
10. Coordinator → set an adviser → adviser signs in and sees the student; `Reports` shows data and CSV downloads.
11. Try opening another role's URL (e.g. student opening `?page=coordinator/students`) → **403**.

## Quick health check

If something does not work, run this first. It lists what is missing (migration, seed data, PHP settings, upload folder, accounts):

```
php database\diagnose-ops.php
```

The 2026-12-02 read-only audit found migration records for `001_phase2_core_schema.sql`, `002_operational_workflow.sql`, and `002_phase4_operations.sql`, and all required Phase 4 tables were present. The configured database reported MySQL 8.0.46; the project's stated target is MySQL 8.4.

## Troubleshooting

| Symptom | Fix |
|---|---|
| Blank page / HTTP 500 | Check Laragon → Apache error log; make sure `.env` is correct and migrations ran. |
| "Database connection is unavailable" | MySQL not started, wrong `.env` credentials, or database not created. |
| Registration shows no programs | Run `php database\seed_programs.php`. |
| Student sees no requirements / skills | Run `php database\seed_defaults.php` or add them in the admin pages. |
| Upload says file too large / form does nothing | Raise `upload_max_filesize` and `post_max_size` in php.ini; restart Apache. |
| Supervisor sees no trainees | Link the supervisor to the company (Admin → Company supervisors). |
| Cannot start a placement | It must be *approved* first. |
| Student cannot time in | Placement must be *active* and the start date must not be in the future. |
| Times look wrong | Set `APP_TIMEZONE` in `.env` (default `Asia/Manila`). |

## What was added (Phase 4)

- Migration `002_phase4_operations.sql` (`adviser_students` table); `database/seed_defaults.php`.
- Student: edit profile, manage skills and preferences, upload requirements, time in/out, progress.
- Coordinator/Admin: student records, requirement review, skill-based matching, placement approve/start/complete, adviser assignment, reports + CSV.
- Supervisor: attendance verification, evaluations.
- Adviser: advisee monitoring.
- Notifications for every step, with unread badge and mark-all-read.
- Uploaded files are stored outside `public/` (`storage/uploads`) and served only through an authorization check.
