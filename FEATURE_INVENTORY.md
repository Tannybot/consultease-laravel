# Feature and route inventory

See [college routes and release notes](COLLEGE_ROLLOUT.md) for the December 27 additions and lifecycle changes. The older inventory below predates the server-side email outbox, persistent feedback and restricted concern workflow.

Baseline behavior of all 60 routes in routes/web.php plus the application route in routes/api.php. Paths below omit the role prefix within each section. POST web forms use CSRF fields. Dialogs generally use action, id and display fields in the query string. Error codes and misspelled form field names are part of the existing contract. See [changes](CHANGELOG.md) for differences after this baseline.

## Current differences from the baseline below

- Session deletion by a student requires a recorded creator link and no booking belonging to anyone else. An unknown owner or an appointment with a missing student also blocks student deletion. The creator may delete an empty session or one with just their own booking. All booking rows count, consistent with the capacity query. Only the assigned faculty member or an administrator can delete for everyone else.
- POST /student/appointment?action=add&id=… creates a booking. POST /faculty/appointment/done accepts id. Legacy GET links render confirmation forms. A successful booking redirects to the student's list and triggers the browser email attempt there. Delivery failure leaves the booking intact. The faculty calendar includes only dates in the displayed month.
- Faculty availability accepts paired arrays of HH:MM or HH:MM:SS. Both blank clears that interval. Incomplete or reversed intervals fail validation. Every stored interval is shown. Login failures use a common message. POST logout can also cancel a pending Google verification.
- Notification writes require the Laravel session CSRF token. POST /api/notifications/read also accepts through_id to mark only records up to that positive ID. Omitting both identifiers still marks all records for the signed-in owner.

## Public and account

| Routes | Inputs and result |
| --- | --- |
| GET /, /login, /signup, /signup/student, /signup/faculty | Landing, login, role chooser and registration forms. Faculty gets ordered subject suggestions. |
| POST /signup/role | role student or faculty redirects to form. |
| POST /signup/student, /signup/faculty | fname, lname, newemail unique in webuser, tele of 11 digits, newpassword of at least 8 characters, matching cpassword. Student adds address and dob. Faculty adds subject by ID or name, creating a name if missing. Writes profile and role, signs in and redirects to dashboard. |
| POST /login, /logout | useremail and userpassword checked via role table. Login and both registration endpoints throttle 5/min. Session user and usertype lead to role dashboard or pending Google verification. Logout invalidates session and renews CSRF token. |
| GET /auth/google/verify, /auth/google/redirect, /auth/google/callback | Socialite account selector, compare Google ID for pending login or link an unused Google ID. Mismatch sends user to login. |
| POST /settings/google-2fa/enable, /settings/google-2fa/disable | Start linking or clear Google ID and flag. Student and faculty settings expose these controls. |

## Student /student (s)

| Routes | Inputs and behavior |
| --- | --- |
| GET /dashboard | Global faculty and student counts, appointments by creation date from today, schedules today, personal bookings by scheduled date from today. |
| GET and POST /faculty | search exact email or partial name. View contact, subject and picture, weekly availability or forward name to session search. |
| GET and POST /schedule | search faculty name, title or date. Future and today, ascending. Cards show total bookings versus nop, full and already booked states. |
| POST /schedule/add, /schedule/delete | title, docid, nop, date and time. Check ISO weekday 1–7 and inclusive availability bounds. Adds a schedule without booking it. UI also collects purpose. Baseline deletion takes scheduleid and removes the entire session and appointments. |
| GET and POST /appointment | Optional sheduledate. Only own open bookings excluding done, canceled and expired. Baseline action=add and id book via GET. Reject duplicates and full sessions. Store booked, today as appodate and count plus one as apponum. Browser attempts EmailJS and logs success or failure before navigation. |
| POST /appointment/delete | appoid. Cancel booking, formerly also removed any now-empty session. |
| GET and POST /settings, POST /settings/edit, /settings/delete | View, edit and delete self. Edit requires name, email, Tele, address, password and cpassword. Optional profile_pic image JPEG, PNG or WebP up to 2048 KiB. Keep session email synchronized. Delete logs out. |

## Faculty /faculty (f)

| Routes | Inputs and behavior |
| --- | --- |
| GET /dashboard, /student | Assigned sessions today through one week. Student records page directs faculty to administration. |
| GET /appointment, /appointment/done, POST /appointment/delete, /submit-review | Current month calendar with day details, assigned upcoming sessions and open appointments. Done by query id, cancel by appoid. Review form includes appoid, rating and comments, no persisted review. |
| GET and POST /schedule, POST /schedule/delete | Assigned schedule list with optional sheduledate, view roster by id and delete session with its bookings by id. |
| GET and POST /settings | Profile, availability, history filtered by from_date, to_date on appodate and subject. History joins subject and shows done/expired with local sort and booking_history.csv download. |
| POST /settings/edit, /settings/delete | Same profile rules as student with spec replacing address. action=update_availability submits start_time and end_time arrays by weekday. Delete self and log out. |

## Administrator /admin (a)

| Routes | Inputs and behavior |
| --- | --- |
| GET /dashboard, /settings | Counts like student dashboard, all sessions and bookings today through one week, faculty search. Read-only admin profile. |
| GET and POST /faculty, /student | search by email or name and view details. Student contact, birth date, address and photo visible. |
| POST /faculty/add, /faculty/edit, /faculty/delete | name, spec, email, Tele, password, cpassword. Edit adds id00 and oldemail. Delete by id also clears assigned sessions, appointments and webuser. |
| GET and POST /schedule, /appointment | Filter by sheduledate and docid. Session detail includes roster and phones. Appointments exclude expired. |
| POST /schedule/delete, /appointment/delete | id, remove session including bookings or one appointment. |

## Cross-role API and background work

- GET /api/notifications returns unread_count and notifications newest first. Items include id, user_id (email), user_type, title, message, is_read boolean, created_at and updated_at. POST /api/notifications/log accepts title up to 150 and message up to 1000 characters. Owner comes from session and profile, ignoring client owner claims. POST /api/notifications/read takes id for one or omits it for all. Both return {"success":true}. Web session required, 60/min, missing session redirects to login, unresolved profile returns JSON 401. Legacy d maps to faculty here. Drawer opens on demand and expands items by mouse or keyboard.
- GET /api/user uses auth:sanctum and the scaffold User identity. A ConsultEase role session alone does not authorize this endpoint.
- appointments:expire runs daily when the scheduler is active. Past scheduled dates move active and booked to expired. The scaffold inspire command is also registered. No confirmed push delivery or mobile app contract beyond the checked-in routes.
