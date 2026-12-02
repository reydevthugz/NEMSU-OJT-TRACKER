# NEMSU OJT TRACKER

## Project overview

NEMSU OJT TRACKER is the On-the-Job Training Placement and Monitoring System for supporting the placement and monitoring of students during their on-the-job training.

## Objectives

- Provide a system for coordinating OJT placement and monitoring activities.
- Support the intended OJT participants and coordinators through a centralized application.
- Maintain a secure, maintainable foundation for OJT operational workflows.

Phase 0 implemented only the foundation; placement and monitoring workflows were added in Phase 4.

## Target users

The user roles are students, advisers, coordinators, company supervisors, and administrators. Authentication and role checks were added in Phase 2; they were not part of Phase 0.

## System modules and current scope

Implemented features include student registration and sign-in, role-protected workspaces, administrator account/reference-data management, role-specific database-backed summaries, and account-scoped notifications (Phases 2 to 3.5), plus the Phase 4 operational workflows: student profile/skills/preferences editing, requirement uploads and coordinator review, skill-based placement matching, placement approve/start/complete, attendance time in/out with supervisor verification and hour totals, supervisor evaluations, adviser assignment and monitoring, notification delivery on workflow events, and reports with CSV export.

Not implemented: daily journals, biometric/GPS attendance, and email/SMS notifications. Phase 4 has only focused isolated tests for placement assignment/capacity, verified-hour totals, and CSV formula handling; the remaining workflows still need automated and authenticated browser coverage.

## Technology stack

- Backend: Native PHP 8.3; no PHP framework.
- Frontend: Bootstrap 5, custom CSS, and vanilla JavaScript.
- Database: MySQL 8.4 with PDO and `utf8mb4`.
- Local development: Laragon with Apache on Windows.

## Architecture

The application uses a lightweight MVC-inspired structure: controllers, models, views, middleware, and helpers are under `app/`. Public, authentication, and authenticated application pages use separate canonical layouts with shared asset markup and reusable components. Configuration, database migrations, the public web root, and routes remain at the project root in `config/`, `database/`, `public/`, and `routes/`; `storage/` is also at the project root. `public/index.php` is the web entry point. The project-root Apache `.htaccess` denies direct requests to application/configuration directories and internally routes requests to `public/`.

## Database decisions

- Database name: `nemsu_ojt_tracker`.
- Connections are configured through PDO using environment variables.
- The connection uses the MySQL `utf8mb4` character set, exception error mode, associative fetches, and native prepared statements.
- Credentials belong in the root `.env` file and must not be committed.
- Phase 0 creates no database tables and does not require a live connection.

## Important business rules

- Public registration creates student accounts only; passwords are hashed and role access is enforced server-side.
- Student record views are scoped to the signed-in student's profile; supervisor placement, attendance, and evaluation access is scoped to linked companies; advisers see only students assigned to them through `adviser_students`.
- Placement flow: coordinator assigns (pending) → approves → starts (active) → completes once verified hours reach the required hours. Only one pending/approved/active placement per student; position slots cannot be overbooked.
- Only supervisor-verified attendance counts toward OJT hours. Requirement files are stored under `storage/uploads` (outside `public/`) and served only through an authorization check.
- Administrator management preserves the official BSCS program, prevents unsafe self-demotion/deactivation, respects company/placement relationships and capacity rules, and uses status changes rather than deleting master records.
- Matching is a recommendation only (required-skill coverage, preference rank, location); the coordinator makes the assignment.

## Development restrictions

- Use native PHP; do not introduce a PHP framework.
- Keep the frontend to Bootstrap 5, custom CSS, and vanilla JavaScript.
- Do not commit credentials or expose private configuration under `public/`.
- Preserve existing project history and files when developing subsequent phases.

## Development phases

- Phase 0: Project initialization and environment foundation.
- Phase 1: UI/UX structure, reusable PHP view components, authentication page designs, role dashboard prototypes, and responsive layouts.
- Phase 2: Relational database design, native migrations, secure student registration/login/logout, sessions, CSRF, and reusable server-side role middleware.
- Phase 3: Administrator account/reference-data management and read-only role/student records.
- Phase 3.5: Global UI theme and unified public, authentication, and application layouts.
- Phase 4: Operational workflows (migration records include `002_operational_workflow.sql` and `002_phase4_operations.sql`), documented in INSTRUCTIONS.md. Focused isolated tests pass; the full authenticated workflow checklist remains open.
- Subsequent phases: To be defined and approved by the project owner.

## Current implementation status

The existing database was inspected read-only during the 2026-12-02 audit: MySQL 8.0.46, 20 tables, two program records, and migration history for `001_phase2_core_schema.sql`, `002_operational_workflow.sql`, and `002_phase4_operations.sql`. Required Phase 4 tables and the official BSCS program were present. No migration, account provisioning, or data-writing test was run. The project target remains MySQL 8.4; test compatibility before an upgrade or deployment. The unchanged official NEMSU OJT Tracker source is `public/assets/images/nemsu-ojt-tracker-logo.png`; shared branding uses the proportion-preserving `public/assets/images/logo-mark.png` crop, with 32px favicon and 180px Apple touch icon variants generated from that mark. The design system uses Dark Blue `#203D78` as primary and Orange `#F28C28` as accent. Source routes and models implement Phase 4 operations; only focused isolated tests currently cover placement assignment/capacity, verified-hour totals, and CSV formula handling. The legacy `adviser_student_assignments` table and parallel controller/model files are not used by the active routes; `adviser_students` and `OperationsController`/`OperationsModel` are active.

The official BSCS program is protected from administrative edits. Initial administrator provisioning is an explicit CLI operation, and the application does not create a default account.
