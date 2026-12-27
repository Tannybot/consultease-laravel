# ConsultEase implementation record

## Starting point • 27 December 2026

Clean main. Read both instruction documents and checked the current implementation against the older inventory. Laravel 8 owns the three session roles and browser CSRF. Blade, local Inter, violet and gold assets, accessible light/dark layouts, a React or Blade inbox, student and admin faculty search, weekly hours, creator links, booking capacity locks, calendar, history CSV, Google verification and profile editing already exist. No Railway manifest is tracked. The ignored environment and existing database are outside this test scope.

## Current state

All four phases have local implementations. Production release is pending. See the [release guide](COLLEGE_ROLLOUT.md) for the schema and restore checks, app key continuity, college policy approval, scheduler and EmailJS template. Verify the three college migrations on each target before sign-in. The [cleanup report](CLEANUP_REPORT.md) records the subsequent repository audit and regression checks.

## Gaps identified before implementation

1. Core. Faculty could not publish or block dates. Start-time collisions, lifecycle decisions, booking details and rescheduling are missing. EmailJS configuration is embedded in a client-side request. Calendar and list writes diverge. Preserve legacy paths, Manila dates, booking numbers, POST filters, redirects and exports.
2. Support. Add a separate concern queue, restricted Dean intake, assignment and resolution timeline, escalation and object-level tests.
3. Administration. Replace the disabled review and mock endpoint. Add private conversations, courses, assignments, notices, account controls, scoped reporting, audit and settings.
4. Verification. Exercise security, responsive behavior at six widths, concurrency, recovery, delivery boundaries and rollout.

## Data and release boundary

Use additive migrations on isolated test databases only. No inferred schedule creators. Check deployed key types, actual migrations, data quality, policy decisions and backup restoration before a real migration. No deployment, live email or real data tests. Each section below records changed files, results, outstanding decisions and recovery.


## 2026-12-27 | Phase 1 - Core scheduling and notifications

- Baseline passed 65 tests and 915 assertions. Added AppointmentController, Appointments, Activity, console delivery and reminders, consultation and availability Blade pages, shared paging and college.css. Updated routes/web.php, all role controllers, Scheduling, Profiles, console kernel, service configuration, workspace, calendar, booking forms, portal.js and booking and layout tests. Retired the browser EmailJS partial. The existing directory and verified sessions remain in place.
- Migration 2026_12_27_000001 adds optional appointment fields, indexes, blocked_dates, appointment_events, audit_events and notification_delivery. Legacy booked/active mean confirmed. New requests start pending. The original seat stays held while a proposed time awaits agreement. Availability has no duration field, so only equal Manila starts conflict. No automatic seat guarantee for proposals. Existing GET confirmations and POST names remain. New web forms collect purpose, optional accommodation, category and mode. Older requests without details remain compatible.
- Reproduced and corrected SQLite time precision and released-seat deletion checks. Passed 69 PHP tests / 998 assertions in memory with synthetic accounts. MySQL 8 applied all 17 migrations using php artisan migrate on a fresh loopback data directory, passed the relational test / 21 assertions and tests/booking-race.php with one reservation and one full result. Server stopped. EmailJS success and failure used Http fakes. Both Chromium booking runs and three phone layouts passed. A desktop resize test caught animated sidebar overflow. Removed the margin transition and reran the affected checks.
- Before rollout verify the actual schema and a restored backup, move EmailJS to an approved generic server template, check non-browser delivery, configure the scheduler and reconcile failed or stalled rows manually. Keep additive tables and pause writes and delivery for rollback. Do not run old booking code against new states. Next add restricted concern intake and history.


## 2026-12-27 | Phase 2 - Student support

- Added migrations/2026_12_27_000002_create_concerns.php, config/college.php, Concerns, ConcernController, views/support, ConcernTest and support.spec.ts. Updated routes, Profiles retention checks, workspace, dashboard, CSS and test configuration. Migration adds concerns, encrypted concern_updates and private concern_files. Shared appointment links require matching student and faculty. No completion action resolves a concern.
- Dean intake ignores supplied faculty and booking identifiers. A designated Dean (or the sole admin when unambiguous) is bound to the record. Referral removes faculty access to the entire thread. Student closure follows resolution and reopening returns to review. No deadlines. Protect APP_KEY and its backups. Policy approval is required before enabling COLLEGE_SUPPORT_ENABLED outside the test environment. Verify retention, consent, permitted uploads and the designated account. Keep the key and tables on rollback and disable the support gate.
- Local SQLite passed 13 support and consultation tests / 205 assertions including forced rollback, cross-role and cross-account denials, other admin isolation, encrypted file download and separate lifecycles. Chromium desktop layout tests passed for all three workspaces including support forms at each requested width. Core desktop rerun also passed all three. Next add participant messaging, feedback, academic records and Dean controls.

### Phase 3 messaging and feedback checkpoint

Support browser tests passed on phone and desktop, including reopening. Migration 000003 adds messages, feedback, courses, subject assignments, settings, announcements and account suspension/session version. MessageController, FeedbackController, shared messages and feedback partials, RoleSession and participant routes now enforce scoped conversations and one review per author after completion. Replaced the disabled review dialog with a redirect to the assigned record. SQLite participation, session and portal checks passed 17 tests / 440 assertions. Next verify academic administration, accounts and reports.


## 2026-12-27 | Phase 3 - College administration

- Added AcademicController, AdministrationController, ReportController, AnnouncementController, College, the administration and shared Blade screens, tests/Feature/CollegeTest.php and participant changes listed in IMPLEMENTATION_PROGRESS.md. Updated all role navigation and directory search, AuthController, Profiles and route permissions. Migration 000003 adds courses and nullable academic links, additional faculty_subjects, webuser suspension/version fields, settings, encrypted messages and feedback, and announcements. No data was backfilled. The profile session stamp changes, so existing users will need to sign in again.
- The Dean can provision students, update details, suspend and restore accounts, manage assignments, review audit metadata and change registration, subject and messaging permissions. Student email changes stay in verified self-service. Suspension preserves records. The Dean has no message browser. Participants share one optional review apiece per completed appointment. Publishing sends one in-app announcement to the chosen audience. Edits do not rebroadcast. Reports use scheduled dates for bookings and submission cohorts for concerns. Semester means six months from a selected start month. Exports omit names and free text.
- Local SQLite passed 79 tests / 1260 assertions, including role route checks, rejected transitions, privacy, suspension, academic catalog and directory, scoped metrics, exports and notices. Both support browser flows passed. Disposable MySQL applied all 19 migrations and passed 21 relational assertions plus the two-process race. No existing database changed. Keep the session version and suspension checks in any rollback. Next verify mobile layouts, client builds, integration boundaries and deployment readiness.

## Phase 4 verification checkpoint

The first workspace rerun reproduced a 500 on /faculty/consultations after filtering suggested slots. Laravel 8 requires a closure for whereExists. The corrected query uses addWhereExistsQuery with the correlated hours builder. Student open-seat and reservation filters, sorting, suspended faculty exclusion and same-time checks now use current records. Added a dismissible success toast, inbox loading skeleton, responsive forms, permission feedback and an opt-in OPcache flag for disposable browser servers. Original public artwork, themes and account screens remain in place.

The expanded participant and Dean workflows passed six desktop and phone Chromium tests with the Blade fallback. The main suite passed 40 cases before integration of those additions. A fallback start hit the 30-second server startup timeout under concurrent local builds. Raising that startup allowance and rerunning succeeded. The final combined browser result is recorded below. See [rollout](COLLEGE_ROLLOUT.md) for key continuity, template requirements, release blockers and recovery.

## Change index

The following paths include new and modified source, tests and records. No generated bundle or installed dependency was edited.

| Directory | Files |
| --- | --- |
| Root | `.env.example`, `ARCHITECTURE.md`, `CHANGELOG.md`, `COLLEGE_ROLLOUT.md`, `FEATURE_INVENTORY.md`, `IMPLEMENTATION_PROGRESS.md`, `PROGRESS.md`, `README.md` |
| app/Console/Commands | `DeliverNotifications.php`, `ExpireAppointments.php`, `RemindAppointments.php` |
| app/Console | `Kernel.php` |
| app/Http/Controllers | `AcademicController.php`, `AdministrationController.php`, `AnnouncementController.php`, `AppointmentController.php`, `ConcernController.php`, `Controller.php`, `FeedbackController.php`, `MessageController.php`, `ReportController.php` |
| app/Http/Controllers/Admin | `AdminController.php` |
| app/Http/Controllers/Auth | `AuthController.php` |
| app/Http/Controllers/Faculty | `FacultyController.php` |
| app/Http/Controllers/Student | `StudentController.php` |
| app/Services | `Activity.php`, `Appointments.php`, `College.php`, `Concerns.php`, `Profiles.php`, `RoleSession.php`, `Scheduling.php` |
| config | `college.php`, `services.php` |
| database/migrations | `2026_12_27_000001_extend_consultations.php`, `2026_12_27_000002_create_concerns.php`, `2026_12_27_000003_add_college_management.php` |
| frontend | `playwright.config.ts` |
| frontend/tests | `administration.spec.ts`, `booking.spec.ts`, `controls.spec.ts`, `layout.spec.ts`, `serve.ts`, `support.spec.ts` |
| public/css | `college.css` |
| public/js | `portal.js` |
| resources/views/admin | `accounts.blade.php`, `announcement-form.blade.php`, `audit.blade.php`, `catalog-form.blade.php`, `dashboard.blade.php`, `settings.blade.php` |
| resources/views/errors | `409.blade.php` |
| resources/views/faculty | `appointment.blade.php`, `availability.blade.php`, `dashboard.blade.php`, `settings.blade.php` |
| resources/views/layouts | `workspace.blade.php` |
| resources/views/shared | `academics.blade.php`, `announcements.blade.php`, `confirm-appointment.blade.php`, `consultations.blade.php`, `dashboard.blade.php`, `faculty-entry.blade.php`, `faculty-hours.blade.php`, `feedback.blade.php`, `messages.blade.php`, `notifications.blade.php`, `pages.blade.php`, `reports.blade.php`, `staff-records.blade.php` |
| resources/views/student | `appointment.blade.php`, `booking-email.blade.php` (removed), `schedule.blade.php` |
| resources/views/support | `detail.blade.php`, `index.blade.php`, `new.blade.php` |
| routes | `web.php` |
| tests | `CreatesApplication.php`, `RelationalSchedulingTest.php`, `booking-race.php` |
| tests/Feature | `AppointmentWorkflowTest.php`, `CollegeTest.php`, `ConcernTest.php`, `ConsultationTest.php`, `ParticipationTest.php`, `PortalTest.php` |


## 2026-12-27 | Phase 4 - Verification and rollout

- Updated the appointment queries and lifecycle checks, registration and profile permissions, faculty schedule and directory projections, responsive workspace CSS and JS, inbox, confirmation and calendar flows, README.md, ARCHITECTURE.md and FEATURE_INVENTORY.md. Added COLLEGE_ROLLOUT.md and a source file index in IMPLEMENTATION_PROGRESS.md. Fixed duplicate slots with differing time precision, conflicting pre-existing faculty sessions, dropped-seat counts, a phone resize overflow and an incompatible Laravel 8 subquery call. No further schema changes.
- PHP 8.2 SQLite passed 86 tests / 1,328 assertions. Included forced rollback, no-show timing, provider failure and privacy, retired addresses, old and invalid states, cross-account access, suspension and reactivation. Verified 100 routes, matching middleware on all 79 role routes, route caching, 82 compiled Blade files and PHP syntax, Composer validation and platform checks. A Windows absolute override initially duplicated the route cache path. The isolated relative override passed. Final lint covered all 39 changed or new PHP sources outside Blade.
- Disposable MySQL 8 applied 19 migrations and passed the expanded relational test / 34 assertions including private data boundaries and reports. Two synchronized PHP workers competed for a single seat. One reservation committed, one returned full. Stopped temporary servers and disposed of synthetic MySQL and Mix build directories. No existing database, profile or Git-tracked bundle was modified by the checks.
- Chromium passed all 42 desktop and phone cases in the combined suite. Six additional Blade fallback cases passed. Checked layout at 320, 375, 390, 768, 1024 and 1440 CSS pixels, tokenless rejection across the 52 POST route registrations, role navigation, enrollment, dialogs, private reporting and replies, booking, feedback, messages, academic controls, reports, audit, keyboard, themes and CSV. Frontend strict TypeScript, ESLint, Prettier, JS syntax, 3 Vitest cases and both production builds passed. The isolated JS outputs matched existing assets. Vite reported two Zod annotation warnings and legacy Mix packages reported deprecations.
- Local implementation complete. Production validation remains pending. Confirm the target migration state and verified restore, approved Dean identity and privacy policy, six-month reporting convention, start-time conflict convention, persistent key and storage, scheduler, registration policy, EmailJS template and Google test tenant. Test actual devices, non-Chromium browsers and deployment load. The legacy framework and dependencies still need a separately approved upgrade. No Railway deployment or real email. Follow COLLEGE_ROLLOUT.md for forward migration and safe rollback.

## 2026-12-27 | Repository cleanup and verification

The [cleanup report](CLEANUP_REPORT.md) lists the 59 files retired from baseline `99dbb9c`, their replacement paths, lock changes, schema findings and rollback. The route inventory remained identical across all 100 registrations. No change to Laravel role sessions, the scheduler, EmailJS delivery, Railway settings or data ownership.

- Removed Sail and its development-only YAML dependency. Deduplicated the root npm tree and kept the React lock unchanged. Shared Blade head, avatar, staff lists and dialogs. Consolidated dashboard and report queries, restricted related reads to the visible consultations and reused appointment status definitions.
- With synthetic SQLite fixtures, Dean semester reports went from 14 queries to 5, Faculty semester reports from 12 to 5 and empty consultations from 5 to 2. Notification JS fell from 95,619 to 76,387 gzip bytes.
- Passed 101 PHPUnit tests / 1,506 assertions and 37 cached-route tests / 782 assertions. A fresh MySQL 8.0.44 instance applied 19 migrations, passed 43 relational assertions and accepted one of two concurrent requests for one seat. Both production builds, TypeScript, lint, formatting, four Vitest tests and the desktop and phone browser workflows passed locally, including the Blade inbox fallback.
- Registry audits still report 42 Composer advisories and 22 root npm findings including one critical. Frontend npm reported zero. Prioritize supported tooling, review the three retained legacy PNGs privately, and check real query plans and course constraints on an authorized restore before rollout. No live services or existing data were tested. Roll back with matching baseline code, locks and assets, rebuild package discovery and refresh route and view caches. Retain the database, application key and outbox.

## 2026-12-27 | Menus and forms for deployed users

Laravel and Blade serve the [role workflows](README.md#using-the-deployed-workspaces). The test suites stay outside the public document root. No new route, table, scheduled task, application dependency or database migration is required for this change.

| Workspace | Entry point | Server behavior |
| --- | --- | --- |
| Student | My bookings → Outcomes and feedback, or Manage → Ask about this consultation | Opens completed records or preselects a booking belonging to the signed-in student and its active faculty member. Submission rechecks the relationship. Confidential Dean intake ignores booking and faculty fields. |
| Faculty | Students → View consultations or Message | Lists each student once for open or completed appointments in the faculty member's own sessions. Consultation filters retain that scope. The message shortcut requires an active student account and permission to send. |
| Dean | Students → Add student or Edit student | Opens the existing account form. Existing validation, login restrictions and audit records apply. |
| Dean | System settings → Concerns and private messages | In managed mode only the designated Dean or unambiguous sole administrator can change support access. Saving the choice and audit event is atomic. Turning it off retains case and message history. |

Local checks passed with synthetic accounts on SQLite, MySQL and desktop and phone Chromium. See [Progress](PROGRESS.md) for counts and [rollout](COLLEGE_ROLLOUT.md#enabling-concerns-and-private-messages) for the required approval, environment settings and rollback order. Existing deployments retain their server configuration. Railway, live email delivery and Google sign-in remain unverified.
