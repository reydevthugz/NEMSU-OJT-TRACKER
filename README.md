# NEMSU OJT TRACKER

On-the-Job Training Placement and Monitoring System built with native PHP, Bootstrap 5, vanilla JavaScript, and PDO/MySQL.

## Requirements

- PHP 8.3 with PDO MySQL
- MySQL 8.4
- Apache (Laragon rewrite configuration)

## Local setup

1. Copy `.env.example` to `.env` if the local environment file does not exist.
2. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for your local MySQL account. Never place `.env` under `public/` or commit it.
3. Run `php database\migrate.php`. It records applied migrations and skips ones already applied, so it is safe to rerun; it applies `002_phase4_operations.sql` on an existing database.
4. Open `http://localhost/nemsu-ojt-tracker/`.
5. Students can register through the public registration page. Administrator access requires an explicitly provisioned administrator; the application does not create a default account.

If the database owner authorizes initial administrator provisioning, run the CLI-only PowerShell prompt from the project root:

```powershell
.\database\provision-admin.ps1
```

The utility refuses to create a second administrator or reuse an existing email. It is not invoked by the web application and was not run as part of this audit.

## Implemented features

- Student registration, login/logout, secure sessions, password hashing, CSRF protection, and role-based access checks.
- Administrator management of accounts and academic/company reference data, including supervisor-company associations and position capacity rules.
- Student self-service: profile, skills, company preferences, requirement uploads, attendance time in/out, progress, notifications.
- Coordinator workflow: requirement review, skill-based matching, placement approval/start/completion, adviser assignment, reports and CSV export.
- Supervisor workflow: attendance verification and trainee evaluations. Adviser workflow: read-only advisee monitoring.
- Database-backed role summaries; supervisor data is limited to companies linked to that account.
- Public, authentication, and authenticated application layouts with responsive Royal Blue/Orange theming.

Master records are not hard-deleted. Phase 4 adds the adviser-to-student assignment, placement matching/approval, attendance, evaluations, notifications, and reports described below.

## Phase 4 operational workflows

See **[INSTRUCTIONS.md](./INSTRUCTIONS.md)** for the complete setup walkthrough, per-role usage, and a verification checklist.

Run `php database\migrate.php` to apply `002_phase4_operations.sql`, then `php database\seed_defaults.php` for starter requirement types and skills (`--demo` adds demo staff accounts and a demo company).

New capabilities: student profile/skills/preferences editing, requirement uploads, coordinator requirement review, skill-based placement matching, placement approve/start/complete, attendance time in/out with supervisor verification, supervisor evaluations, adviser assignment and monitoring, notifications, and CSV reports.

## Phase 3 administrator features

Administrator pages are available after admin sign-in:

- `?page=dashboard/admin` — database-backed summary counts.
- `?page=admin/users` — account search/filtering, student profile inspection, role/status updates, and staff account creation.
- `?page=admin/programs` — program search and create/edit; the existing BSCS program is protected.
- `?page=admin/companies` — company search/filtering and create/edit/status.
- `?page=admin/supervisors` — supervisor-company association management.
- `?page=admin/positions` — position management, capacity validation, and placement counts.
- `?page=admin/skills` — skills catalog search and create/edit.
- `?page=admin/requirements` — requirement type search, create/edit, and active status.

All management pages require the administrator role; state-changing forms use POST and CSRF tokens. Master records are not deleted. Fields for activation or mandatory status are only exposed where the existing Phase 2 schema supports them.

## Tests

Run isolated tests from the project root:

```powershell
php tests\authentication.php
php tests\admin.php
php tests\dashboard_read_model.php
php tests\administrator_provisioning.php
php tests\ui_routes.php
```

`tests\mysql_readonly_probe.php` inspects the configured database without writing. `tests\mysql_registration_rollback.php` verifies the BSCS association inside a transaction and rolls back its temporary account.

## Architecture

`public/index.php` dispatches `routes/web.php`. Controllers, models, middleware, helpers, layouts, and views live under `app/`. Database configuration is read from the project-root `.env`; migrations and explicit CLI utilities live under `database/`. No framework or Composer dependencies are required.
