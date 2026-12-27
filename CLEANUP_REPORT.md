# ConsultEase cleanup report

27 December 2026 · Baseline `99dbb9c` on `main` · Local verification

The initial checkout was clean. The audit covered 375 tracked files, the Composer and two npm dependency trees, the launch scripts, GitHub Actions, public assets, routes, configuration and migration history. It removed **59 tracked files containing 4,610,915 bytes** in Git. This is gross source and asset volume. Most removed assets were already off the page request path.

**Deployment remains pending.** The route inventory is unchanged. No existing database, migration, profile storage, application key, local environment file, Railway service or live provider was modified. No real email was sent.

The subsequent [workspace changes](IMPLEMENTATION_PROGRESS.md#2026-12-27--menus-and-forms-for-deployed-users) reuse the existing routes and dependencies. The measurements below describe the cleanup baseline. [Progress](PROGRESS.md) records the additional regression checks.

## Measured changes

| Measure | Before | After |
| --- | ---: | ---: |
| Composer production / development packages | 76 / 37 | 76 / 35 |
| Root npm lock entries excluding the project | 753 | 751 |
| Root npm placements beyond one per package name | 85 | 83 |
| Frontend npm lock entries excluding the project | 196 | 196 |
| Blade templates | 86 | 80 |
| Active authored CSS, bytes with LF endings | 116,863 | 115,209 |
| Notification bundle, bytes | 313,652 | 243,513 |
| Notification bundle, gzip bytes | 95,619 | 76,387 |
| Dean dashboard queries | 13 | 10 |
| Student or Faculty consultations, empty page queries | 5 | 2 |
| Faculty report queries, month / semester | 7 / 12 | 5 / 5 |
| Dean report queries, month / semester | 9 / 14 | 5 / 5 |

Query counts include the role lookup. They were captured with Laravel's query log on the same in-memory SQLite fixtures with support enabled. The reports were measured on the HTML paths. The CSV path also records an audit event. Counts do not predict production latency. Gzip size fell **20.1%** using the same Node gzip settings.

## Removal evidence and inventory

Checked PHP includes and autoloading, view and route registration, Blade inheritance, components, error-page conventions, computed view names, role menus, JavaScript imports and DOM selectors, CSS imports and URLs, SVG fragments, translation-driven gallery names, profile storage and schema links. Checked the build inputs and outputs, manifests, CI, public entry points, Windows launcher and deployment notes. No Railway manifest is tracked. External bookmarks to individual old static files and private deployment overrides cannot be inventoried from this checkout.

| Directory | Removed files | Evidence |
| --- | --- | --- |
| `resources/views/layouts` | `livewallpaper.blade.php` | No layout or route loaded the span-based wallpaper. The current scene uses the two valley images. |
| `resources/views/shared` | `sidebar-admin.blade.php`, `sidebar-faculty.blade.php`, `sidebar-student.blade.php` | The workspace generates role navigation and still includes the mobile menu and notification drawer. |
| `resources/views/admin` | `appointment.blade.php`, `schedule.blade.php` | Replaced both wrapper views with `shared.staff-records`. Controller actions and route names remain. |
| `resources/views/faculty` | `schedule.blade.php` | Same shared list. The Faculty calendar remains independent. |
| `public/css` | `admin.css`, `animations.css`, `index.css`, `livewallpaper.css`, `login.css`, `main.css`, `responsive.css`, `signup.css`, `student.css` | Traced all active page heads, CSS imports and build entry points. These styles belonged to the retired layouts. |
| `public/img` | `account-create.svg`, `arrow_forward.svg`, `b3.jpg`, `b4.jpg`, `b8.jpg`, `bg01.jpg`, `books.svg`, `calendar.svg`, `campus.svg`, `info.svg`, `notfound.svg`, `search.svg`, `user.png`, `view-gray.svg` | Old backgrounds, illustrations, default avatar and individual controls. Active pages use the icon sprite, initials or public-disk photos, current illustrations and WebP scenes. |
| `public/img/icons` | `accountsettings.svg`, `add.svg`, `back-iceblue.svg`, `back-white.svg`, `book-balck.svg`, `book-hover.svg`, `book.svg`, `dashboard-hover.svg`, `dashboard.svg`, `delete-iceblue.svg`, `delete-white.svg`, `edit-iceblue.svg`, `edit-white.svg`, `faculty-hover.svg`, `faculty.svg`, `filter-iceblue.svg`, `filter-white.svg`, `home-iceblue.svg`, `home.svg`, `schedule-hover.svg`, `schedule.svg`, `session-iceblue.svg`, `session.svg`, `settings-iceblue.svg`, `settings.svg`, `students-hover.svg`, `students.svg`, `view-iceblue.svg`, `view-white.svg` | Only historical pages or retired styles used these icons. Removed the empty directory. |

The final scan found no missing paths among 50 local asset targets or 64 literal view names. Checked dynamic poster, gallery, dialog and chat choices separately. Parsed all 12 remaining SVG files. The sprite retains 44 symbols after removing `bolt`, `heart`, `pin`, `folder` and `star`. Page and role values were checked before removing symbols.

### Retained deliberately

- Three tracked, upload-like PNGs under `public/img` have identical hashes. Current profile reads and writes go through `/storage` and the public disk. Their ownership, retention requirements and any historical external links are unverified. Left the files intact and ignored new files matching the old naming patterns. Existing tracked files remain tracked. Review them privately with the data owner.
- Kept all registered routes, including Sanctum, legacy confirmation URLs, the original `sheduledate` field and the console commands outside Sail. Preserved the fallback inbox, generated license, Mix manifest, CSS entry, local Inter faces, loader paths and dynamically selected artwork.
- Kept the CORS middleware, Socialite, Guzzle, Tinker, test factory, mail and queue configuration, migrations and storage scaffolding. The Windows launcher depends on the local PHP directory when PHP is absent from PATH. Pre-existing ignored user files and testing tools were left alone.

## Dependencies and build

Composer removed `laravel/sail` 1.25.0 and its development-only dependency `symfony/yaml` 6.4.51. An old planning note mentions Sail. No Compose project, active Sail script, YAML consumer, CI service or deployment instruction relies on it. Composer retained all runtime versions. Local operators who used Sail independently will lose its CLI in this checkout.

Ran npm's compatible audit fix and deduplication on isolated lock copies. Only the root lock changed. npm consolidated nested Express core and send types and `string_decoder`, adding one nested `safe-buffer` for compatibility. Thirty existing placements changed version, including three lower compatible versions selected for sharing. Direct npm versions stayed fixed. The frontend lock was already stable under deduplication. Clean installs, dependency-tree checks and builds passed. Installed versions matched both locks.

The browser suite explicitly loads `/js/app.js` and checks Axios headers and Lodash. Retained both and Mix's production, watch and hot commands. Removed commented Echo scaffolding and its two unused `MIX_PUSHER_*` example variables. Server broadcasting settings remain. Grouped the existing EmailJS placeholders without changing their names. The regenerated Mix JS differs from the original only in numeric Webpack identifiers. All five build outputs matched the clean build after line-ending normalization.

| Registry check | Before | After | Remaining action |
| --- | ---: | ---: | --- |
| `composer audit --locked` | 42 advisories | 42 | Laravel framework 36, serializable-closure 1, Flysystem 1 and Carbon 4. Composer also flags abandoned Fruitcake CORS and Swiftmailer. Plan a supported framework upgrade with authentication, mail and storage checks. |
| Root `npm audit` | 22 findings | 22 | 1 critical, 8 high, 8 moderate, 5 low. The critical finding is in `websocket-driver`. Keep the development server private and test a replacement build toolchain separately. |
| Frontend `npm audit` | 0 | 0 | Recheck on future lock changes. |

These figures come from the Packagist and npm responses during this session. A compatible npm fix did not reduce the count. No forced downgrade, advisory suppression or untested framework switch was applied. Counts alone cannot establish runtime exposure.

## Implementation

- Shared the Blade head and avatar markup. The browser discovers Inter alongside portal CSS without a nested stylesheet import. Removed selectors left by the retired review modal, old detail lists, buttons and tables. Kept the working feedback form and both themes. Landing search prepares its labels and searchable text once.
- Used the existing Zod Mini entry point and reused the receipt validator. Added invalid and unsafe ID checks. Session expiry, bounded acknowledgments, CSRF and the no-build drawer remain in place.
- Centralized staff list projections, scoped record selection, roster loading and confirmation data. Kept separate filters and assigned-faculty enforcement. Removed duplicate view variables and unused PHP imports. Profile settings read the verified account. The legacy review redirect now skips calendar loading.
- Moved dashboard activity and permission reads out of Blade. Combined related counts, kept assigned-Dean visibility distinct from aggregate reporting and retained the Manila booking-date and session-date rules. Reports aggregate the scoped period in one monthly query, including empty months and the original CSV order.
- Centralized appointment status groups. Load feedback for completed records and alternative slots for movable appointments only. Removed a repeated blocked-date subquery where the parent list already excludes blocked dates. Retained write-time checks, locks, transactions and history restrictions.

## Database audit

Applied the 19 existing migrations only to isolated databases. Each produced 28 tables including migration history and 161 columns. SQLite reported 34 index entries and 14 foreign keys. MySQL 8.0.44 reported 60 indexes including primary and implicit indexes and 16 foreign keys. Index counts use different engine conventions. SQLite integrity and foreign-key checks passed on synthetic fixtures.

- MySQL enforces `student.course_id` and `subject.course_id` references to `courses.id`. The SQLite schema created by these migrations lacks those two constraints. Keep application validation and test changes on the target engine.
- Checked creator cascades, faculty blocks, concern ownership and attachments, nullable appointment links, delivery records, assignments, feedback and participant messages. Audit and appointment events deliberately retain history. The original profile emails and several integer schedule and booking links remain logical relationships. Legacy integer widths can differ from unsigned BIGINT parent IDs.
- SQLite query plans used indexes for schedules by faculty and date, appointments by session and status, inbox ownership and conversation history. The sampled faculty availability and student and faculty email lookups scanned tables. Check real query plans, duplicate identities, orphan references, key widths and collation on a restored deployment copy before proposing constraints or indexes.

No live records were inspected, no historical creators inferred and no schema changes made. No destructive command ran against an existing database.

## Verification and rollback

| Check | Local result |
| --- | --- |
| Baseline and final PHPUnit | 100 tests / 1,480 assertions before. 101 tests / 1,506 assertions after. Includes denied and cross-account actions, rollback, uploads, authentication, private concerns, month boundaries, feedback, alerts and exports. |
| Laravel | The complete JSON route lists matched, with 100 routes and 52 POST registrations. Cached routes passed 37 tests / 782 assertions. Linted 124 PHP sources and 80 compiled Blade views. |
| MySQL | New loopback data directory, 19 migrations, installation check and empty expiry command passed. Relational test passed 43 assertions. Two simultaneous workers produced one reservation and one full response for a single seat. The temporary server was stopped. |
| Builds | Composer validation, platform checks, clean Composer and npm installs, npm tree checks, Mix, TypeScript, Vite, ESLint, Prettier, four Vitest cases, JS syntax, CSS parsing, SVG parsing and Git whitespace checks passed. Mix transitive deprecation warnings and two Rollup annotation warnings from Zod remain. |
| Browser | 44 Chromium desktop and phone cases passed on the final code. They exercised Student, Faculty and Dean sign-in, scheduling, communications, confidential reports, permissions, CSRF, keyboard navigation, themes, no-script flows, responsive layouts from 320 to 1920 pixels and CSV. Two additional Blade inbox cases passed with the React bundle disabled. |

The browser harness used fresh temporary SQLite files. The Windows test server needed manual shutdown after the cases completed. Installing without Composer scripts initially left a stale Sail provider entry in an existing cache. Running `composer run-script post-autoload-dump` regenerated package discovery and restored Artisan. Use normal Composer scripts or refresh discovery explicitly when reusing cached installations.

Google and EmailJS checks used fakes or disabled credentials. The isolated installation correctly warned about absent provider settings and a missing public storage link. No hosted CI, live providers, production database, Railway deployment, PostgreSQL, Safari or Firefox validation was performed in this cleanup.

For rollback, redeploy the matching code, locks, assets and views from `99dbb9c`, reinstall dependencies, refresh package discovery and route and view caches, and rebuild both asset sets. Keep the existing database, application key, profile storage, sessions and outbox. No migration rollback is needed. If an external client still links to a retired static asset, restore that path from the baseline independently.
