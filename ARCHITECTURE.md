# ConsultEase architecture

HTTP enters public/index.php, bootstrap/app.php and the Laravel HTTP kernel. RouteServiceProvider loads routes/web.php with cookies, session, CSRF and binding middleware, and routes/api.php under the api prefix and rate limiter. The web notification routes deliberately use the session stack despite their URLs. Role controllers in app/Http/Controllers coordinate validation, Eloquent profile lookup, query builder reads/writes, Blade rendering, redirects and flash feedback. The base controller handles current profile, password and subject helpers. The console kernel schedules daily appointment expiry using the application timezone Asia/Manila.

Blade pages use server state, form submissions and popup query strings. Dashboards each have navigation. Other screens share role sidebar includes. The hamburger and notifications cooperate through window.toggleMenu and window.setNotificationPanelState. Main, admin, responsive and auth/landing styles are served directly from public/css. Preserve these tokens and class names during incremental changes. Profile pictures are stored on the public disk in profile_pictures and referenced through /storage. Google OAuth uses config/services.php. EmailJS in the student page is a separate browser integration.

## Data model

The baseline is inferred from migrations and query joins. It is not a production schema inspection. Apart from primary keys, domain relationships below were logical only at baseline.

| Table and key | Link and interpretation |
| --- | --- |
| webuser.email | String primary key, one-character role, nullable google_id and google_2fa_enabled. Links by email to one role profile. |
| student.sid, faculty.facid, admin.aemail | Role passwords live here, separate from webuser. semail and facemail lack unique indexes. Student and faculty include profile_pic. Admin primary key is email. |
| subject.id | faculty.subject nullable integer points here. sname is not unique. |
| faculty_availability.id | facid references faculty, weekday plus start and end times. Multiple intervals possible. |
| schedule.scheduleid | facid, title, scheduledate, scheduletime, nop capacity. No student creator at baseline. |
| appointment.appoid | pid references student.sid, scheduleid references schedule. Both nullable integers. apponum, appodate and status. appodate records booking date, distinct from session date. |
| web_notifications.id | user_id stores email, user_type stores long role, is_read cast to bool, created_at and updated_at. |
| users, password_resets, personal_access_tokens, failed_jobs | Scaffold tables independent of the role profiles. users.email and token are unique. |

IDs created by Laravel id() are big integer keys on MySQL, while most original references use integer. Profile models disable timestamps. Eloquent has no declared domain relation methods. The default Laravel web guard uses App/Models/User. ConsultEase authenticates separately with session user and usertype. Never equate those identities or accept caller-supplied owner IDs.

## Frontend build

The standalone frontend npm package uses Vite to emit public/build/notifications.js. shared/notifications.blade.php checks for the local asset and adds a version based on its modification time. With the asset present, the shared menu opens a native dialog. React mounts the list on demand. Zod validates same-origin responses. A successful fetch precedes the optional through_id acknowledgment, and unmount cancels pending requests. No session data is persisted in browser storage. Without the asset, the original Blade drawer remains usable. The root Mix pipeline is independent.

## Evolution boundaries

The first additive migration creates schedule_creators with scheduleid as primary key and FK to schedule.scheduleid, plus indexed sid referencing student.sid. Both delete cascades remove the link only. No row means unknown ownership. The scheduling service creates each schedule and link together, locks the parent before booking or deleting, and treats all other booking rows (including unresolved student IDs) as blockers for the creator. Student cancellation can only remove an empty schedule when that student is also its creator. Role middleware and current profile lookup precede service calls.

Laravel remains the only database writer, web session authority and route owner. The three role controllers share the scheduling service. Booking and completion are protected POST requests with GET confirmation views for older links. After booking, Laravel flashes the schedule ID for the student's next appointment page. That page uses the signed-in student's own booking to supply EmailJS parameters. Browser delivery is best effort. It does not control the reservation transaction.

A future FastAPI boundary needs an authenticated server-to-server identity contract, explicit response allowlists and parity with role-filtered queries. Start read-only against an isolated snapshot. Leave OAuth, uploads and mutation ownership in Laravel until their rollback and compatibility gates are met. See [migration plan](MIGRATION_PLAN.md).
