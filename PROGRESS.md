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

## 2026-12-20 | Baseline, dependency patches and session controls

- Reviewed the existing tree at 8416832, including the in-progress Blade redesign and local browser tests. The local SQLite file and environment are excluded from Git. No real data was loaded. Baseline passed 28 PHP tests / 274 assertions, 3 Vitest cases, 10 Chromium cases, both builds, Composer validation and frontend lint.
- Updated 15 locked PHP packages on stable lines, Vitest to 4.1.12 and the Mix lock including Axios 0.36. Rebuilt the generated Mix JS with production settings in a separate directory. Composer advisories fell from 129 to 39. The frontend npm audit fell from 2 to zero and Mix from 52 to 24. Plan a supported framework upgrade and avoid exposing the development server.
- Verified 34 PHP tests / 455 assertions on SQLite memory after profile-bound sessions, OAuth intent, header and credential handling changes. Sessions from previous deployments require login. Set CORS_ALLOWED_ORIGINS for approved cross-origin clients before rollout. No external OAuth call or live deployment. Next check transactional account changes and notification ownership.

## 2026-12-20 | Account integrity

- Added Profiles and ProfileTest. Revalidated the target identity, treated oldemail as an optional stale-form check, grouped edits and self-deletion into transactions and rejected invalid or duplicate credentials before changing files. An induced SQLite error confirmed rollback of the upload, subject, profile, webuser and notification changes. A malformed photo test prompted an image dimension check.
- On SQLite in memory 40 tests / 531 assertions passed. Long notification addresses fit the existing 50-character column. Reissued addresses no longer receive unclaimed messages. The API continues to return the current email. No migration ran on existing data. Test production storage separately and review retention before deployment. Next check filter validation, dashboard and directory projections, confirmations, fallback notifications and export behavior.

## 2026-12-20 | Portal queries, filters and browser flows

- Updated list and dialog handlers, card queries, scheduling confirmations, faculty CSV and the notification fallback. The first expanded desktop booking check found a 404 after cancellation redirected to the removed record. Redirects now return to the originating list. Confirmed both successful and failed EmailJS behavior using isolated JavaScript responses. Restricted booking test requests to the local application and test stubs.
- Confirmed the Blade drawer's slide transition was still in progress during the first bounds assertion. Wait for the transition to finish, assert the same bounds, and keep closed items inert. Both screen sizes passed against the React build and forced Blade path.
- The static audit found a historical administrator credential in Git. No value was recorded in this report. Rotate any affected deployment accounts. The local ignored environment has debug enabled. The example now defaults to debug off and avoids a machine-specific path.

## 2026-12-20 | Final local verification

| Check | Result |
| --- | --- |
| PHP and routes | 47 tests / 668 assertions passed on SQLite memory. All 42 role route registrations checked for guest and wrong-role access. 62 routes listed. Composer validation and runtime platform check, lint of 92 PHP and 52 compiled view files and Git whitespace checks passed. |
| Disposable engines | MySQL 8.0.44 and PostgreSQL 16.16 each applied 16 migrations, ran expiry on empty tables and passed the relational test with 20 assertions, including long-address inbox migration. Two concurrent PHP processes on each engine competed for one seat. Exactly one was accepted, one reported full, and one row was persisted. Both servers were stopped. |
| Frontend | Typecheck, lint, formatting, 3 Vitest cases and both production builds passed. A clean Mix rebuild matched the generated JS. Chromium passed 14 main tests plus 2 fallback tests on desktop and phone, including tokenless rejection on all 35 POST routes. No external delivery was authorized or used. |
| Remaining work | See [the engineering review](ENGINEERING_REVIEW.md) for the changed files, dependency audit, rollback and decisions. Resolve the remaining framework and build-tool advisories, review identity uniqueness and retention, check a restored deployment snapshot and validate authorized integration tenants. Hosted CI, live services, other browser engines and deployment performance remain unverified. |

## 2026-12-20 | Windows local startup

- The project already had an environment, PHP dependencies and a migrated SQLite file. No process was listening on port 8000. Started PHP 8.2 on 127.0.0.1 in a separate hidden process and opened the sign-in page. No migration or seed ran.
- Added Start-ConsultEase.cmd and scripts/start-local.ps1 for future launches. From outside the project folder, the script reused the server twice. A separate cold start and repeat on port 18768 produced one listener. Stopped that test process and verified that port 8000 remained available.
- Local checks returned HTTP 200 for the home, login, signup, access stylesheet and campus artwork. A guest student dashboard request redirected to login. The launcher targets a configured Windows checkout and needs to be run again after a restart. No production service or startup task was installed.

## 2026-12-21 | Landing page and shared portal design

- Replaced the sign-in-first home layout with an original valley study scene, optional night reveal and locally generated, opt-in ambient sound. Added role-specific navigation, an illustrated walkthrough, a keyboard gallery and FAQs. Reused the Blade account forms, updated all three dashboards, and added shared motion and submission feedback. The existing green workspace, local Inter fonts and notification implementations remain in place. No new runtime dependencies.
- GET / still includes the login form for the Windows launcher. Sign-in and registration also work through the standalone routes without scripts. POST /signup/role optionally accepts a validated newemail, flashes only that field for prefill and preserves both redirects. Registration still validates the submitted data. No session identity, booking, date, export or database contract changed.
- Chromium reported aborted cross-document transitions during rapid navigation. Switched to local entrance animations and kept motion optional. Adjusted the short landscape and small phone layouts after inspecting screenshots. The night image loads on demand. In seven local Chromium viewport checks from 320×568 to 1440×900, including 568×320 and 768×1024, the document fit the viewport. Resource Timing reported about 790 KB of subresources before switching scenes, down from 1.27 MB during development. Largest contentful paint was 0.55–1.52 seconds and observed layout shift stayed under 0.006 in that loopback run. These are local observations without network throttling.
- Passed 48 PHP tests with 676 assertions on SQLite in memory, including invalid role and email input, account isolation and transactional rollback. Compiled and linted 54 Blade outputs in an isolated directory. Frontend typecheck, Vite production build, lint, formatting, JS syntax and 3 Vitest tests passed. Chromium passed 20 desktop and phone cases plus 2 with the Blade notification fallback. Browser tests used a separate temporary SQLite file and intercepted email delivery. Also verified sign-in and faculty role selection without JavaScript and retry after an interrupted night image load. The configured Windows launcher returned HTTP 200 at the public home page. No migration or seed ran on an existing database.
- Rollback can restore the previous views, static assets and role handler together without changing data. Keep the launcher’s form check in sync. Before deployment, verify performance on real devices, check Safari and Firefox, and exercise authorized OAuth and email integrations separately. No production deployment or live email delivery was performed.

## 2026-12-21 | Illustrated portal redesign

- Applied the latest reference’s cream, gold and violet palette to the Blade home page, account screens and student, faculty and administrator workspaces. Numbered illustrations link to existing tasks for each role. Dashboard headlines, overview links and the agenda use the existing role-specific data. The agenda previews up to three dates and three entries per date, with a link to the full list.
- Added keyboard search for the public guides, a slash shortcut for workspace search, date filters, expandable agenda entries, saved grid and list views, and arrow key navigation for the faculty calendar. Kept the optional night scene, sound, reduced motion support and existing booking forms. No route, authentication, export, database or dependency changes.
- Local checks passed for 48 PHP tests with 676 assertions, Blade compilation, JS syntax, SVG parsing, frontend type checking, lint, formatting and 3 Vitest tests. Chromium passed 22 desktop and phone cases plus 2 with Blade notifications. Six booking, search and responsive cases passed again after the final layout adjustments. Tests used isolated SQLite data and intercepted email delivery. The local home page returned HTTP 200 with the new artwork.
- Inspected desktop, tablet and phone layouts. Checked home, login and student registration at eight viewport sizes from 320×568 to 1920×1080, including landscape. Adjusted small tablet labels to clear the illustrations. Before deployment, check Safari, Firefox, physical touch devices and authorized external integrations. Live Google sign-in and email delivery were outside these local checks.
- To roll back, restore the preceding Blade views, styles, scripts, SVG assets and browser tests together. No data changes are needed.

## 2026-12-21 | Responsive layouts, icons and form feedback

- Built on the uncommitted Blade redesign. The supplied Markdown described the palette, typography and interaction details. No separate reference screenshot or Parlo icon pack accompanied it. Kept local Inter, the existing artwork and the desktop rail. Extended the 24-unit SVG sprite and Blade icon component with two-tone pictograms, a moving bell clapper, a drawn check mark and a password visibility indicator. Added an illustration for unsuccessful searches.
- On phones, the illustrated shortcuts use a single column. Account forms precede their guides. The workspace header has one row of navigation and account controls, with a separate search field. Larger screens default to list results, with the existing saved layout taking priority. The dashboard links to the agenda when a future entry is available. Faculty can add another interval after filling a time pair. The calendar uses a single tab stop and arrow keys within the month.

| Screens reviewed | Paths and states |
| --- | --- |
| Public and access | `/`, guide and FAQ search, mobile navigation, night scene, gallery, login and registration dialogs, `/login`, `/signup`, `/signup/student`, `/signup/faculty`, `/auth/google/verify`, confirmation and shared error views |
| Student | `/student/dashboard`, `/student/faculty`, `/student/schedule`, `/student/appointment`, `/student/settings`, availability, booking and cancellation dialogs |
| Faculty | `/faculty/dashboard`, `/faculty/student`, `/faculty/schedule`, `/faculty/appointment`, `/faculty/settings`, calendar, roster, weekly hours, history filters, sort and CSV |
| Administrator | `/admin/dashboard`, `/admin/faculty`, `/admin/student`, `/admin/schedule`, `/admin/appointment`, `/admin/settings`, record maintenance and confirmations |
| Shared | Navigation, focus return, profile forms, empty lists, feedback and both notification drawers including retry |

- Redirects on rejected profile and scheduling edits now retain selected form values for the next request. Passwords, uploads and actor IDs are excluded. Replaced an unsupported Blade option directive in the new session form and staff faculty filter after Chromium exposed the literal text. Preserved all 62 routes, role checks, CSRF, Manila time, request names and exports. The session purpose is optional and not saved with the session. The review dialog discloses that persistence is unavailable. No schema, dependency or integration changes.
- Local verification used SQLite in memory for 49 PHP tests with 702 assertions and a separate temporary SQLite file for browser checks. Verified rejection, form recovery, account isolation, rollback, multiple time slots, booking, cancellation, completion and CSV. Compiled and linted 58 Blade files. Both JavaScript syntax checks, XML parsing for 46 symbols and 10 illustrations, TypeScript, ESLint, formatting, 3 Vitest cases and the Vite production build passed. A clean Mix build in a disposable folder matched the tracked JavaScript. Chromium passed 24 main cases and 2 Blade fallback inbox cases. Inspected phone, tablet and desktop previews. Email delivery was intercepted.
- Responsive checks cover 320, 360, 390, 640, 768, 1024 and 1440 CSS pixels, plus short landscape layouts on the landing page. The layout suite checks for artwork overlap, minimum phone label size, notification target size and document overflow. Set `LAYOUT_PREVIEWS=true` to capture the home, login and dashboard screenshots at 390 and 1440 in the ignored testing directory.
- Rollback restores the prior views, CSS, icon assets, portal script, validation handler, form redirects and corresponding tests together. No data rollback is needed. Verify physical devices, Safari, Firefox, deployed asset caching and authorized Google and email integrations before release. Persistence for reviews and purpose notes still requires a product decision. No deployment or live messages.
