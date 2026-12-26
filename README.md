# ConsultEase

Students book consultations, contact faculty and raise concerns. Faculty manage availability, consultation records and support requests. The Dean handles confidential reports, escalations, academic management and college analytics. The live application is Laravel with Blade. A separately built React feature handles the notification drawer.

See the [college implementation record](IMPLEMENTATION_PROGRESS.md) and [release and rollback guide](COLLEGE_ROLLOUT.md) before running the updated application against an existing database. The three new migrations are required.

Start with [architecture](ARCHITECTURE.md), [route inventory](FEATURE_INVENTORY.md), [migration plan](MIGRATION_PLAN.md) and [verification history](PROGRESS.md). The inventory captures the original behavior. [Changelog](CHANGELOG.md) records the changes since then.

See the [engineering review](ENGINEERING_REVIEW.md) for deployment precautions and [progress](PROGRESS.md) for the most recent dependency checks. Existing sessions must sign in again when the profile binding is deployed.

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

## Original Laravel framework documentation

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 1500 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
