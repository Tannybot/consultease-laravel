# ConsultEase

Students book consultations, contact faculty and raise concerns. Faculty manage availability, consultation records and support requests. The Dean handles confidential reports, escalations, academic management and college analytics. The live application is Laravel with Blade. A separately built React feature handles the notification drawer.

See the [college implementation record](IMPLEMENTATION_PROGRESS.md) and [release and rollback guide](COLLEGE_ROLLOUT.md) before running the updated application against an existing database. The three new migrations are required.

Start with [architecture](ARCHITECTURE.md), [route inventory](FEATURE_INVENTORY.md), [migration plan](MIGRATION_PLAN.md) and [verification history](PROGRESS.md). The inventory captures the original behavior. [Changelog](CHANGELOG.md) records the changes since then.

See the [cleanup report](CLEANUP_REPORT.md) for the current dependency audits, schema checks and test results. The [engineering review](ENGINEERING_REVIEW.md) covers deployment precautions. Existing sessions must sign in again when the profile binding is deployed.

## Using the deployed workspaces

Sign in with a college account. The sidebar shows the pages available to that role. On a phone, open the menu in the header.

| Account | Where to go |
| --- | --- |
| Student | Choose **Faculty → Book Now** or browse **Sessions**. Use **My bookings → Manage** to review a request, propose a different time or ask faculty about that consultation. **My bookings → Outcomes and feedback** opens completed appointments. |
| Faculty | Use **Availability → Edit weekly hours**, then publish a session. In **Students**, search by name and select **View consultations** to confirm requests, record outcomes and leave feedback. **Settings → Booking history** includes the CSV export. |
| Administrator (Dean) | Use **Students → Add student** or **Edit student** for profiles. Use **Accounts** to suspend or restore access, **Academics** for course assignments, and **Reports** for summaries and exports. |

With college approval, the operator can delegate support access to the Dean. Follow the [support setup and rollback instructions](COLLEGE_ROLLOUT.md#enabling-concerns-and-private-messages). Once enabled, **My concerns** lets students open a faculty case or a confidential report to the Dean. Faculty and the Dean use **Concerns** for their respective queues. **Messages** connects students and faculty.

The PHP backend lives in `routes/web.php`, `app/Http/Controllers` and `app/Services`. Blade renders the forms in `resources/views`. Serve the `public/` directory. The `tests/` and `frontend/tests/` directories exercise the application with isolated data and have no public entry point.

## Local development

On an already configured Windows checkout, double-click `Start-ConsultEase.cmd` in the project folder. It checks the installation, verifies the sign-in page and opens [ConsultEase](http://127.0.0.1:8000/) in your browser. It reuses a running server or starts PHP in the background on the local loopback address. Run it again after restarting Windows. It uses the project-local PHP 8.2 executable when present, then falls back to PHP on PATH. It does not install packages or run migrations.

For a read-only check, run `.\scripts\start-local.ps1 -CheckOnly` on Windows or `php artisan consultease:check` on any platform. The check reports problems with the key, runtime directories, database connection, pending migrations and selected columns used by the portals. Check the [release guide](COLLEGE_ROLLOUT.md) before migrating an existing installation. Missing optional services produce warnings.

To start from PowerShell without opening a browser, use `.\scripts\start-local.ps1 -NoBrowser`. If another program owns port 8000, use `.\scripts\start-local.ps1 -Port 8080`. To stop a server started by the script, end the PHP process with the printed process ID in Task Manager.

Use PHP 8.2 with Composer 2, mbstring, fileinfo, OpenSSL, cURL, XML, the PDO driver for your local database and PDO SQLite for tests. Use Node 22.19 or later in the 22.x series. If the bundled PHP is installed locally but PowerShell cannot find PHP, run `$env:Path = (Resolve-Path .\storage\framework\testing\php82).Path + ';' + $env:Path` from the project root for the current terminal.

Install both npm lockfiles before the combined production build. Start in the repository root.

```sh
composer install
composer check-platform-reqs
php vendor/bin/phpunit
npm ci
npm --prefix frontend ci
npm run build
cd frontend
npm run lint
npm test
npx playwright install chromium
npm run test:e2e
```

When updating an existing checkout, let Composer run its post-autoload scripts. If you installed with `--no-scripts` and have a cached provider list, run `composer run-script post-autoload-dump` before using Artisan. This refreshes package discovery after dependency removals.

PHPUnit uses SQLite in memory and a test-only random key. Playwright starts its own loopback PHP server on port 18763 against a new temporary SQLite file. It uses the same PHP lookup as the launcher on Windows and PHP on PATH elsewhere. To use an installed Chromium, set CHROMIUM_PATH to its executable. No real Google or email account is needed for these checks.

For an interactive **new local development database**, copy .env.example to .env only if no environment file exists. The example uses SQLite. For a new installation create an empty database/database.sqlite file only if absent, or set DB_DATABASE to a new absolute path. Set APP_URL and verify the isolated connection before running the following from the root. Only generate a key for a new installation. Keep existing application keys unchanged.

```sh
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan consultease:check
php artisan serve
```

Set NOTIFICATIONS_BUNDLE=false to select the Blade drawer. Use this environment variable with `npm run test:e2e -- notifications.spec.ts` in frontend/ to exercise the fallback. Cross-origin clients need approved comma-separated origins in CORS_ALLOWED_ORIGINS. The defaults support same-origin requests. Follow the [server-side EmailJS setup](COLLEGE_ROLLOUT.md#emailjs-and-scheduling). A missing configuration leaves committed alerts in the delivery queue. Use APP_DEBUG=false and SESSION_SECURE_COOKIE=true for HTTPS deployments.

Register a faculty account, set available hours, then register a student to try scheduling. Administrator provisioning is optional. The database seeder reads **process environment** variables CONSULTEASE_ADMIN_EMAIL and CONSULTEASE_ADMIN_PASSWORD (12–72 bytes). Supply them only to the local seeding process using your secret manager. Run `php artisan db:seed` only on the intended new development database. It does not reset existing credentials.

For separate builds use `npm run prod` for Mix and `npm --prefix frontend run build` for the React drawer. Ship public/build/notifications.js with the matching Blade templates. Without the bundle the original drawer is used.

Google verification requires GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET. Register the exact callback URL with the provider. GOOGLE_REDIRECT_URI defaults to APP_URL followed by `/auth/google/callback` when omitted. Accounts with Google verification enabled cannot sign in while it is unavailable. For isolated support testing set COLLEGE_SUPPORT_ENABLED=true and configure a synthetic Dean account. In deployment the Laravel scheduler needs an external runner for expiry, reminders and outbox delivery.

**Existing installations** need the additive schedule_creators migration before the new scheduling code is enabled. Verify keys and a restorable backup first. See [rollout and rollback](MIGRATION_PLAN.md). The locked Laravel version is past its support window. Treat the audit and security work as a prerequisite to deployment review.

## Framework

ConsultEase uses [Laravel](https://laravel.com/docs/8.x), distributed under the [MIT license](https://opensource.org/licenses/MIT).
