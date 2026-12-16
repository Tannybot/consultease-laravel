# Progress

## 2026-12-17 • Audit and original baseline

- Initial working tree clean at 6a6d9e5. Wrote PROJECT_AUDIT.md, ARCHITECTURE.md, FEATURE_INVENTORY.md, MIGRATION_PLAN.md, AGENTS.md, PROGRESS.md and CHANGELOG.md.
- Verified portable PHP 8.2.36 against the official Windows SHA-256 and used Composer 2.9.2 to validate and install the lock without plugins or scripts. PHP resides in ignored storage/framework/testing/php82 locally. Laravel reports 8.83.29. Used a temporary application key. No real environment or database was loaded.
- Original PHPUnit 9.6.34 passed 2 tests / 2 assertions. Artisan listed routes and ran 15 migrations up using SQLite :memory:. npm ci from cache and npm run prod passed with Node 22.19 and npm 10.9.3 in an isolated copy under storage/framework/testing/mix. Warnings for deprecated packages and stale Browserslist. Tracked outputs untouched.
- Decision from the owner during audit: allow the creator to delete a session only when no other student is booked. Preserve assigned faculty and admin rights. Existing schedules have no reliable creator.
- Next work is isolated feature coverage, ownership enforcement, account protection and a bounded TypeScript migration. No production schema, mobile client or live OAuth/EmailJS validation available.

## 2026-12-17 • Baseline coverage and session ownership

- Pinned test configuration in phpunit.xml and tests/CreatesApplication.php. Added ConsultEaseTestCase and Feature/ConsultationTest. Against the original application all 7 tests / 89 assertions passed. The role dashboards, session auth, booking limit, history, notification scope and admin cleanup now have regression coverage.
- Added the schedule_creators migration, app/Services/Scheduling.php and Feature/ScheduleOwnershipTest. Updated student schedule and appointment views and all three role controllers. The student list now uses one grouped appointment query restricted to the selected schedules in place of two global lookups. Booking skips loading the entire appointment list. Admin faculty cleanup uses a bulk delete.
- PHP tests passed 16 tests / 157 assertions including creator-only and assigned-faculty deletion, stale confirmation, legacy sessions, cancellation, foreign key failure rollback and migration down/up in memory. git diff --check passed. MySQL and PostgreSQL concurrency and deployed FK compatibility are unverified.
- Next verify account lifecycle and browser interactions. No deployed schema was touched.

## 2026-12-17 • Account and notification safeguards

- Updated AuthController, Controller, Handler, routes/web.php, .env.example, DatabaseSeeder, VerifyCsrfToken, NotificationController and tests/Feature/AccountTest.php. Added transactional signups, generic sign-in errors, pending logout, session rotation, credential redaction and opt-in hashed admin creation. Notification writes use web CSRF. Optional through_id bounds a read receipt to the fetched snapshot.
- PHPUnit passed 24 tests / 229 assertions. Google success and mismatch used a Socialite test double. Existing accounts were not modified. Operator action is needed to rotate any legacy default admin credential. Short plaintext admin passwords are not reactivated. No external messages were sent.

## 2026-12-17 • First React feature

- Added frontend/ with the separate npm lock, strict TypeScript, Vite, React, Zod, lint/format checks, Vitest and Playwright. Integrated shared/notifications, shared/hamburger, public/css/main.css and admin.css. The compiled asset is ignored. Blade renders its original drawer if the asset is absent.
- A clean npm ci succeeded. Typecheck, production build (95.50 kB gzip), ESLint, Prettier and 3 Vitest cases passed. Rollup stripped two annotation comments from Zod. Windows sandbox access to parent directories required running the Vite bundle and tests with approved access.
- Headless Chromium passed desktop 1280×800 and phone 375×812 runs using an isolated Laravel server. The first phone run found a CSS override hiding the menu button. Fixed the cascade and focus behavior, then both sizes passed. Verified real signup, CSRF rejection on both notification writes, empty state, read state, escaped text, keyboard interaction, focus return, panel bounds and absence of browser errors. Google Fonts was intercepted. This is a mobile browser check, not native mobile verification.

## 2026-12-17 • Protected scheduling forms and availability

- Updated routes/web.php, StudentController, FacultyController and scheduling views. Existing GET links open shared/confirm-appointment. The actual booking and Done actions submit protected POST forms. The student/booking-email partial runs once after a successful redirect. Delivery failure leaves the appointment intact. The faculty calendar uses escaped Blade templates for the current month and keyboard day selectors.
- Booking and completion changes passed 24 PHP tests / 240 assertions. Added frontend/tests/booking.spec.ts. A desktop and phone browser scenario created separate faculty and student accounts, set hours, created a session, booked as another student, checked the creator lost deletion rights, exercised the offline EmailJS path, marked Done on the calendar and verified history.
- A new multi-slot test reproduced the original loss of additional availability intervals. Fixed faculty/settings, FacultyController and Scheduling to display all saved intervals, validate paired times and replace rows in a transaction. Invalid edits leave prior records intact. Student date search casts to a character value. ExpireAppointments now uses a schedule subquery.

## 2026-12-17 • Verification and handoff

| Check | Local outcome |
| --- | --- |
| PHP and Blade | Composer validation, route listing, PHP lint for 82 source/config/test files plus the separate relational test, Blade cache compilation and git diff --check passed. |
| php vendor/bin/phpunit | Passed 28 tests / 274 assertions with all 16 migrations on SQLite in memory. Includes a creator migration down/up exercise. |
| php vendor/bin/phpunit tests/RelationalSchedulingTest.php | Passed 1 test / 14 assertions **on each** of fresh MySQL 8.0.44 and PostgreSQL 16.2 databases. All 16 migrations ran separately on both engines. Verified creation, capacity, search by date, creator restriction, cancellation and FK cascade. The expiry command ran against empty tables on both. Status transitions were tested on SQLite. |
| Frontend | Final strict check, production build, ESLint, Prettier and 3 Vitest cases passed. 4 Playwright cases passed on headless Chromium, covering notifications and multi-user scheduling on both screen sizes. All delivery requests were blocked in the booking test. |
| CI | Added .github/workflows/verify.yml. Parsed YAML locally. Hosted GitHub Actions was not run. README.md covers prerequisites, builds and tests. |

The two local server processes used independent data folders, random credentials and private loopback ports. Both were stopped and those folders removed. No existing database, account or production configuration was accessed. For a repeat of the separate relational test, use only a new empty local database named consultease_checks. Set APP_ENV=testing, an ephemeral APP_KEY, matching DB_CONNECTION and CONSULTEASE_TEST_ENGINE (mysql or pgsql), DB_HOST=127.0.0.1 or the runner PostgreSQL socket directory, and isolated DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD. Run migration up on that new database before the explicit test. The regular suite always uses SQLite.

### Remaining work

- Confirm the deployment schema, client usage, backup restore and data reconciliation before rollout. No production dataset was supplied. No historical creator backfill or database transfer was performed. Exercise true concurrent bookings and stale edits on a representative deployment. A fresh-engine smoke test does not establish production data parity.
- Verify Google account linking and callback with a test OAuth tenant, successful EmailJS delivery with an approved recipient, profile upload storage, CSV edge cases and any untracked clients. Check the fallback drawer on legacy deployment targets. Resolve long or reused notification emails, account deletion retention, login/session lifecycle and remaining multi-table profile edits before migrating identity.
- Confirm CORS origins and external integrations. Plan a supported Laravel upgrade. Decide how reviews and the purpose field should persist. Before a FastAPI read pilot, document the trusted role/identity bridge and provision an isolated representative dataset. No native mobile project or live backend cutover was introduced.
