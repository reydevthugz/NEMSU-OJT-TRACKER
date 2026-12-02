# Development Log

## Phase 0 — Project initialization and environment setup

### Environment

- Operating system, Laragon, Apache, PHP 8.3.30, MySQL 8.4.3, PDO, and database name were supplied as verified project-environment details by the project owner.
- PHP CLI syntax validation was run locally with PHP 8.3.30.
- Apache HTTP serving was tested as documented below. A MySQL connection was not attempted because actual credentials are unavailable.

### Project structure

The MVC directories are organized under `app/controllers/`, `app/models/`, `app/views/`, `app/middleware/`, and `app/helpers/`. Configuration, database migrations, public assets, routes, and storage remain at the project root in their requested directories. The former root-level MVC folders were empty except for the environment helper, which was moved to `app/helpers/env.php`.

### Files created

- `.env` and `.env.example`
- `.gitignore` and project-root `.htaccess`
- `PROJECT_CONTEXT.md` and `DEVELOPMENT_LOG.md`
- `app/bootstrap.php` and `app/helpers/env.php` (the helper was moved from the root `helpers/` folder)
- `config/database.php`
- `public/index.php`
- `public/assets/css/app.css`
- `public/assets/js/app.js`
- `.gitkeep` placeholders in otherwise-empty required MVC, migration, asset-image, and route directories
- `storage/uploads/.gitkeep` and `storage/logs/.gitkeep`

### Configuration

The native environment loader reads root `.env` values without replacing variables already set by the process. PDO configuration reads `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`; it uses `utf8mb4`, exception mode, associative fetch mode, and disabled emulated prepares. Connection failures are reported without displaying credentials.

The `.env` file contains placeholders, not actual database credentials. A temporary CLI-only PDO connection test was run through the existing bootstrap and database configuration; it failed to establish or verify the connection and printed only a sanitized error. No credentials were changed and no database tables were created. The temporary test file was removed after the run.

### Homepage

The Phase 0 landing page is implemented at `public/index.php` with Bootstrap 5, project CSS, and local vanilla JavaScript. CLI rendering and HTTP serving, including local asset responses, were verified during the validation pass below.

The existing Laragon virtual-host configuration was inspected without modification: its document root is the project root and `AllowOverride All` is enabled. The main local URL, `http://localhost/nemsu-ojt-tracker/`, returned HTTP 200 with the expected homepage. The direct `public/index.php` URL and both local assets also returned HTTP 200. A request using the virtual-host Host header returned HTTP 200. The configured `nemsu-ojt-tracker.test` hostname did not resolve during validation, so use the localhost URL unless local hostname resolution is set up.

### Git and security

Git was not initialized in the workspace. A new repository was initialized without adding or committing files. `.gitignore` excludes `.env`, `/vendor/`, and uploaded/log files; `git check-ignore` confirmed `.env` is ignored while `.env.example` is not. The root `.htaccess` returned HTTP 403 for direct requests to `.env`, `app/helpers/env.php`, `config/database.php`, `storage/logs/.gitkeep`, and `public/.env`. A check also confirmed there is no `.env`, `config/`, or `storage/` path inside `public/`. An untracked `.vscode/` directory appeared in Git status and was left untouched.

### Validation and unfinished tasks

- PHP syntax validation: passed for all four PHP files (`app/bootstrap.php`, `app/helpers/env.php`, `config/database.php`, and `public/index.php`).
- Required architecture checks: passed; all five MVC directories are under `app/`, required root directories exist, and empty legacy root MVC directories are absent. Git placeholders preserve the otherwise-empty required directories.
- Environment loader: passed for all five database keys; a separate check confirmed existing process environment values are not overwritten.
- PDO configuration: `pdo_mysql` is available, `database_connection()` is loaded, and the source config sets the requested MySQL `utf8mb4`, exception, associative-fetch, and native-prepared-statement options.
- Homepage: CLI-render and HTTP checks passed with the required system title and Phase 0 message. The homepage, direct `public/index.php` entry, and local CSS/JavaScript all returned HTTP 200.
- Apache configuration: the existing Laragon virtual host and rewrite behavior were verified without changes.
- `.env` exclusion and sensitive-path HTTP/public-directory checks: passed as described above.
- Database connection: the temporary CLI test failed to establish or verify the connection. The failure was reported without credentials or raw PDO details. Both database username and password remain placeholders; no tables were created.
- The `.test` hostname did not resolve locally; no global or Laragon Apache configuration was changed.
- No database tables or Phase 1 features were created.

## Phase 1 — UI/UX design and project layout

- Added reusable application and authentication layouts, sidebar, topbar, footer, page-header, cards, badges, tables, and empty states.
- Added login and registration visual prototypes and five static role dashboards.
- Added an allowlisted preview router and responsive CSS/JavaScript.
- Browser validation at desktop, tablet, and mobile widths passed without console errors or horizontal overflow.

## Phase 2 — Database design and authentication

- Added the core Phase 2 schema migration and CLI migration runner.
- Added users, programs, student profiles, companies, supervisors, positions, skills, preferences, placements, requirements, attendance, evaluations, notifications, indexes, foreign keys, and numeric checks.
- Added student registration, login, logout, password hashing and verification, prepared statements, transactions, CSRF tokens, secure session settings, 30-minute inactivity timeout, and session-ID regeneration.
- Added reusable authentication and role middleware for student, adviser, coordinator, supervisor, and administrator dashboards.
- Preserved the existing Phase 1 layouts. Login and registration forms now submit actual POST actions.
- `.env` database credentials remain placeholders, so migration execution, live connection testing, and database-backed authentication tests could not be performed.
- No database tables or data were created and no migration was run.

### Actual Phase 2 validation

- PHP syntax passed for 33 PHP files.
- Migration guard executed and stopped safely because `.env` still contains placeholder credentials. It exited before creating the migration-tracking table or schema.
- HTTP homepage and login/registration routes returned 200.
- Protected student, adviser, coordinator, supervisor, and administrator dashboard routes each redirected guests to login.
- Unknown preview routes returned 404.
- CSS, JavaScript, and favicon assets returned 200.
- Invalid-CSRF registration POST returned 302 to the registration page and displayed the safe “form session expired” message.
- Login and registration POST handlers were exercised; database-backed success, duplicate checks, and password verification could not complete because the database credentials remain placeholders.
- Browser login page loaded without the session-cache warning found during the first Phase 2 browser check.
- A session cookie was created during POST smoke tests.
- No plaintext password, fake account, migration execution, or database table creation occurred.

### Migration failure diagnostics follow-up

- Read-only verification confirmed the root `.env` values load as expected and the PDO helper can connect to `nemsu_ojt_tracker` using the configured empty password.
- The database currently reports zero tables; no migration SQL was executed during this investigation.
- Earlier PHP log entries contained only the generic `Database connection failed.` message, so their original PDO error code cannot be recovered.
- Preserved PDO connection exceptions as chained causes and changed migration failure output/logging to report a fixed execution stage plus SQLSTATE/driver code only, never raw exception text.
- PHP syntax checks passed for `config/database.php` and `database/migrate.php`; the migration file is readable and the runner's parser discovers 16 non-empty SQL statements.

### Migration credential-guard troubleshooting

- Confirmed `database/migrate.php` loads `app/bootstrap.php`; the bootstrap resolves the root `.env` and loads it through `app/helpers/env.php`.
- Cleared inherited database environment variables in a CLI-only check and confirmed all five expected keys load from the root `.env`; `DB_PASSWORD` is present and empty, the username is not the documented placeholder, and the database name matches the expected target.
- Fixed the migration preflight guard to allow an intentionally empty MySQL password while continuing to reject a missing password and placeholder values. No migration or database connection was run during this check.

### Phase 2 authentication and authorization implementation

- Connected student registration and login to the existing forms and PDO models. Registration validates scalar inputs, checks the program/email/student number, hashes the password, forces the `student` role, and creates the user/profile pair in one transaction.
- Login uses prepared statements, `password_verify()`, active-account and known-role checks, generic credential errors, and session-ID regeneration. Password registration is limited to 72 bytes to avoid bcrypt truncation with the current `PASSWORD_DEFAULT`.
- Added strict cookie-only session settings, HttpOnly/SameSite cookies, HTTPS-only Secure cookies, a 30-minute inactivity timeout, CSRF validation, and POST-only logout/session destruction.
- Role dashboards are protected server-side. Unauthorized role access now returns HTTP 403; administrator override follows the documented policy.
- Reused the Phase 1 layout and form styling. Updated the dashboards to role-specific placeholders without illustrative operational records.
- Registration now reports database/program-list failures without showing credentials or internal exception details. It also explains when no academic programs are configured; no program rows or default accounts were inserted.
- Added `tests/authentication.php`, a repeatable, dependency-free test script using only an in-memory SQLite database. It does not write to the configured MySQL database.
- Added `tests/mysql_readonly_probe.php` to verify the configured PDO/MySQL connection and inspect table/program counts using read-only queries only.
- `php tests/authentication.php` passed 44 checks using the isolated in-memory SQLite database, including role-to-dashboard mapping, session-ID/CSRF rotation, middleware denial, and inactivity expiry.
- PHP syntax validation passed for all 36 PHP files.
- The read-only MySQL probe connected to `nemsu_ojt_tracker` on MySQL 8.4.3 and confirmed 17 tables (16 application tables plus migration tracking). No program rows are configured yet.
- HTTP checks returned 200 for login and registration pages; guest requests to all five protected dashboards redirected to login. No account or database data was created during these checks.
- HTTP form checks passed for server-side registration validation, generic invalid-login feedback through a read-only account lookup, and CSRF-protected logout.
- Successful registration and login against MySQL were not exercised: there are no configured programs, and no test account was inserted. The repeatable model/auth tests ran against SQLite memory only.
- No migration was rerun and no MySQL write statements were executed during this implementation.

### Phase 2 finalization - official academic program

- Inspected the live `programs` schema: `id BIGINT UNSIGNED AUTO_INCREMENT` primary key; required `code VARCHAR(30)` and `name VARCHAR(150)`; `created_at` and auto-updated `updated_at` timestamps; unique indexes on `code` and `name`.
- Added `database/seed_programs.php`, a CLI-only, prepared-statement seeder. It validates the required schema and unique indexes, inserts only BSCS, detects an exact existing record without changing it, and stops safely on conflicting code/name records.
- First seeder run inserted `BSCS - Bachelor of Science in Computer Science` as program ID 1. A second run detected the same record and made no changes.
- Confirmed `Program::all()` feeds the registration selector and `AuthController` validates `program_id` before `User::createStudent()` writes it to `student_profiles.program_id`.
- Added a MySQL registration association check. It created a temporary user/profile within an outer transaction, verified the joined profile referenced BSCS, rolled back, and confirmed no test account remained.
- Registration page returned HTTP 200 and rendered the BSCS option. The read-only probe confirmed MySQL 8.4.3, 17 tables, and one program.
- PHP syntax passed for all 38 PHP files; `php tests/authentication.php` passed 47 checks.
- The migration file was not modified or rerun. No test account/profile data was retained.

## Phase 3 — Administrator access and master-data management

- Added allowlisted, administrator-only routes and centralized server-side authorization for every management action. The front controller checks the role before dispatching admin POST actions; the admin controller independently checks the active database role/status. Existing login, student registration, logout, and role middleware remain in place.
- Added dashboard totals using database aggregation and table counts. A read-only query against the configured MySQL database returned 0 users (0 students, advisers, coordinators, and supervisors), 1 program, 0 companies, 0 skills, 0 company positions, and 0 requirement types.
- Added account search/filter/pagination, password-hash-free account details and name/email editing, staff-account creation with password hashing, role/status management, protection against self-demotion/deactivation, and a server-side guard against assigning a user without a student profile to the student role.
- Added program management with BSCS protected; company create/view/edit/status management; supervisor-company association management; position management with active-placement capacity validation and placement-history protection; skills management; and requirement type management with the schema-supported active flag.
- No migration or database schema changes were needed. The Phase 2 migration and records were not modified. No admin, test, company, skill, requirement, or other operational data was written to MySQL.
- Added CSRF-protected POST forms, prepared statements, output escaping, server-side validation, sanitized database error feedback, and confirmation prompts for sensitive account/status/association edits. No delete operations or unsupported activation/mandatory controls were added.
- Added responsive Bootstrap forms/tables and working administrator navigation. PHP view smoke tests confirmed that management forms render CSRF fields and listing tables use responsive wrappers. A full authenticated browser/viewport check was not possible because the configured database currently has no user or administrator accounts.
- Added `README.md`, updated `PROJECT_CONTEXT.md` and this log, and added isolated in-memory SQLite administrative tests.
- Validation: `php tests\admin.php` passed 44 checks; `php tests\authentication.php` passed 49 checks; PHP syntax passed for all 51 PHP files; `git diff --check` reported no whitespace errors.
- MySQL verification was read-only: the admin dashboard query connected successfully and returned database counts; a separate SELECT confirmed the existing BSCS row remains ID 1 with code `BSCS` and name `Bachelor of Science in Computer Science`. No live administrative CRUD mutation was attempted.
- HTTP check of `/?page=admin/users` while unauthenticated returned HTTP 302 to the login page. Middleware tests confirmed non-admin roles receive HTTP 403 for admin-only access.
- Remaining setup limitation: no administrator account currently exists in the configured database. The administrator area cannot be interactively signed into until the project owner provisions an administrator through a trusted process. No default account was created.

## Phase 3.5 — global UI theme and landing page

- Applied the Royal Blue (`#4169e1`), Orange (`#f28c28`), Indigo Gray (`#64748b`), white-surface, and light-background palette to the existing global and component stylesheets used by the home, authentication, and role-app layouts.
- Updated Bootstrap primary/secondary, link, navigation, focus, form, pagination, list, and progress theme variables. Form focus borders/rings and primary/secondary button focus states use the corresponding palette colors. Semantic success, warning, and error colors remain distinct.
- Removed the old conflicting component rules and resolved existing merge-conflict markers in the touched templates/stylesheets. Kept responsive layout rules in `responsive.css` separate from component-level breakpoints.
- Redesigned the public home page around the system introduction, about section, available foundation features, intended users, and login/registration links. Removed the role-workspace cards without changing protected routes.
- Updated the stylesheet cache versions in the home, authentication, and app layouts. The favicon already used the Royal Blue mark.
- Browser-tested `http://localhost/nemsu-ojt-tracker/`, login, and student registration. Computed styles confirmed Royal Blue primary (`rgb(65, 105, 225)`), Orange secondary (`rgb(242, 140, 40)`), white feature cards, Royal Blue focused form controls, and all three local stylesheets loaded with valid CSS rules.
- Browser-checked the home page at desktop, 768px tablet, and 390px mobile widths; login and registration pages loaded at desktop and 390px mobile widths. No horizontal overflow was observed on the home page or registration page at the measured responsive widths.
- A guest request to the administrator dashboard redirected to login; protected role dashboards were not visually tested with authenticated accounts. No authentication bypass or database change was performed.
- PHP syntax validation passed for all PHP files under `app/`, `public/`, `routes/`, and `tests/`; `php tests/authentication.php` passed 47 checks; JavaScript syntax checks and `git diff --check` passed.

## Phase 3 — UI regression audit and feature restoration

### Diagnosis and Git history

- Audited the active `ProgressDevelopment` branch (`825b3f6`) and confirmed it is based on Phase 2 rather than the separate local Phase 3 histories.
- Compared the preserved `aff846a` administrator CRUD implementation and `682ebd5` read-only role/student implementation with the active routes, layouts, components, and tests. The findings and affected files are recorded in [docs/UI_UX_REGRESSION_AUDIT.md](./docs/UI_UX_REGRESSION_AUDIT.md).
- The RIMS reference screenshot was not present in the workspace; the redesign follows the textual design direction and official palette.

### Restored behavior and UI architecture

- Restored reviewed administrator account/program/company/supervisor/position/skill/requirement management, administrator summary data, and focused regression tests. Existing policies preserve BSCS, prevent unsafe self-demotion/deactivation, respect relationships/capacity, and do not provide hard-delete actions.
- Restored role-scoped read-only dashboards, eight student record routes, student/self-scoped read models, supervisor/company scoping, account notifications, and the explicit empty state for unsupported adviser assignments.
- Restored the explicitly invoked CLI-only first-administrator provisioning utility and its safeguards. It was not run and created no account.
- Consolidated page rendering into public, authentication, and authenticated application layouts, with one shared asset-head partial and reusable header/sidebar/footer/notification components. Reconnected role navigation and removed the nonfunctional notification button and Phase 2 placeholder banner.
- Restored login/registration password visibility, password-confirmation feedback, staff-account password toggles, and the form confirmation prompts. Restored registration year levels 6–8, which server validation and the schema already supported.
- Consolidated focus styling into the global stylesheet, removed obsolete Phase 0 CSS selectors, corrected the dark-blue token to `#203D78`, and applied blue table headers/status badges to management tables. The `responsive.css` shell/sidebar rules remain separate and active.

### Validation and database safety

- PHP syntax checks passed for all PHP files under `app/`, `public/`, `routes/`, `tests/`, and `database/`.
- `php tests/authentication.php`: 47 checks passed.
- `php tests/admin.php`: 44 checks passed.
- `php tests/dashboard_read_model.php`: 23 checks passed.
- `php tests/administrator_provisioning.php`: 16 checks passed.
- `php tests/ui_routes.php`: 89 checks passed.
- `node --check` passed for both local JavaScript files; `git diff --check` passed.
- HTTP checks returned 200 for the public home, login, registration, and all three local CSS files plus `app.js`; a guest administrator-dashboard request redirected to login.
- The MySQL read-only probe connected to MySQL 8.4.3 and confirmed the expected database, 17 tables, and one configured program. The rollback test verified the exact BSCS program/profile association, rolled back its temporary account, and a subsequent probe confirmed the database remained unchanged.
- No migration was changed or run. No persistent database records were created, deleted, or modified. No administrator account was created.

### Unverified items and remaining scope

- The integrated browser page share was declined, so no browser-rendered screenshot, computed-style inspection, viewport check, or console inspection is claimed for this pass. HTTP and source/test checks passed; protected dashboards were not browser-tested with an authenticated account.
- No administrator session was available for end-to-end CRUD interaction in a browser. CRUD model behavior and data-safety rules are covered by the isolated administrator tests.
- Matching/assignment, placement approvals, requirement uploads, attendance writes/hour calculations, evaluations, notification delivery, and reporting remain unimplemented. No adviser assignment relationship exists in the current schema.
- The supplied visual reference image was unavailable locally; the textual design direction was used.

## Phase 4 — Operational workflows

- Added migration `002_phase4_operations.sql` (`adviser_students`), `database/seed_defaults.php`, timezone and lunch-break settings in `.env.example`.
- Added `OperationsModel`, `OperationsController`, routes, role-grouped sidebar, notification bell with unread count, dashboard action queues, and views under `app/views/ops/`.
- Workflows: student profile/skills/preferences, requirement upload + coordinator review, skill/preference/location matching, placement pending→approved→active→completed (or rejected/cancelled), attendance time in/out with supervisor verification, evaluations, adviser assignment, notifications, reports and CSV export.
- Safety: role checks plus per-record ownership checks, CSRF on every POST, uploads validated by size/extension/MIME and stored outside `public/`, downloads authorized per role, CSV formula-injection guard, transactional slot checks.
- Validation limits: PHP was not available where this phase was written, so the code was checked structurally only (bracket/quote balance across all PHP files); runtime verification is the checklist in INSTRUCTIONS.md Part 4. No new automated PHP tests were added for the same reason.

## 2026-12-02 — Audit and validation follow-up

- Integrated the supplied 2000×2000 logo as `public/assets/images/nemsu-ojt-tracker-logo.png`; the source is opaque (alpha 255). Generated 32×32 favicon and 180×180 Apple touch icon variants from that same image without cropping. The shared logo component is used in the public header/footer, authentication panel, and role sidebar; CSS uses `object-fit: contain` with responsive dimensions.
- Refined the lockup with `public/assets/images/logo-mark.png`, a proportion-preserving crop from the unchanged official source. The visible emblem fills 84.7% of the crop in both dimensions; both favicon variants now use the crop. The white background remains to preserve white artwork details and contrast.
- The shared logo component now serves the cropped mark throughout public, authentication, and role layouts; the sidebar lockup includes the “On-the-Job Training System” subtitle.
- Replaced the generic letter favicon and text-only logo mark, and aligned active-navigation/focus accents with the Dark Blue `#203D78` and Orange `#F28C28` system.
- Corrected the coordinator dashboard subtitle so it no longer describes the operational workspace as read-only.
- Strengthened CSV cell protection for formulas prefixed by whitespace/control characters and full-width formula operators. Serialized placement assignment by locking the student profile before checking open placements, preventing concurrent assignments for one student from bypassing the one-open-placement check.
- Read-only MySQL validation reported server 8.0.46, 20 tables, two program records, and migration history for `001_phase2_core_schema.sql`, `002_operational_workflow.sql`, and `002_phase4_operations.sql`. Required Phase 4 tables were present. No migration, account provisioning, seed, or database write test was run.
- The official BSCS program was confirmed read-only. The legacy `adviser_student_assignments` table and parallel operational controller/model files remain alongside active `adviser_students`/`OperationsController` implementations; no legacy table or records were removed.
- Local PHP 8.3.36 syntax validation passed for 99 PHP files. Isolated suites passed: authentication (49), administrator (44), dashboard read model (23), provisioning safeguards (16), UI routes/components (117), and focused Phase 4 operations/CSV checks (12). Both JavaScript files passed `node --check`; `git diff --check` passed.
- Browser-tested public home, login, and student registration at 1440px, 768px, and 390px. Logo images and favicon assets loaded, `object-fit: contain` was computed, no horizontal overflow was measured, and no console/page errors were recorded. Guest requests for all five role dashboards redirect to login; no authenticated role dashboard or Phase 4 browser workflow was tested.
- Remaining validation: dedicated isolated end-to-end coverage for requirements, matching lifecycle, attendance actions, evaluations, adviser scoping, notifications, and reports; authenticated role/viewport checks; validate MySQL 8.0.46 compatibility against the documented MySQL 8.4 target.
