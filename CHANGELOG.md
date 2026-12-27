# Changelog

## Unreleased

- Students can open feedback from My bookings and start a concern with the right faculty member and appointment selected. Faculty can search their own students and open their consultations or a private conversation. The Dean can add or edit students from the directory.
- Added an optional [Dean-managed support setting](COLLEGE_ROLLOUT.md#enabling-concerns-and-private-messages). Existing server locks remain in force. Managed access starts disabled on a new database. Set the server flag to `false` before reverting to earlier code. Local browser and database checks are recorded in [Progress](PROGRESS.md). Production verification is pending.

- Consolidated the Faculty and Dean session lists and confirmation dialogs. Reduced database queries for the Dean dashboard, consultation history and monthly and semester reports. The report filters, private assignments and CSV format are unchanged.
- Removed retired navigation, wallpaper, styles and artwork. Shared the font and theme setup across Blade layouts and reduced the notification bundle with Zod Mini. Kept the Blade fallback and the public Mix entry points.
- Removed the unused Sail development dependency and its YAML dependency, deduplicated the Mix lock and added regression checks for roster access and report month boundaries. See the [cleanup report](CLEANUP_REPORT.md) for the remaining advisories and rollback.

- Refined the public pages, sign-in, registration and all three workspaces with consistent spacing, clearer actions, keyboard focus styles and field errors. Below 1024px, the navigation opens as a drawer. Messages now open beside notifications in the header so the launcher leaves page actions accessible.
- Reorganized dashboards, filters, booking forms, directories and settings for smaller screens. Reports now group appointments and concerns separately. Existing filters, exports and public URLs remain available.

- Students and faculty can chat in a floating window or a full inbox. Search contacts, send with Enter, use Shift+Enter for a new line, minimize a draft and resume it on the same page. Faculty cards now include a message shortcut. Open conversations check for replies every five seconds.

- Fixed the PHP dependency lock, updated CommonMark, phpseclib and Express, and added a combined production build for Mix and the React inbox. The Windows launcher checks the application key, writable directories and database readiness before opening the site.
- Separated sign-in and registration limits and gave each account its own request limits for notifications, messages and concerns. Both notification drawers hide old content and offer sign-in when a session expires. Settings now explain when Google verification is unavailable. Incomplete EmailJS configuration leaves delivery queued.

- Added open-seat and reservation filters, session sorting, current-hour checks, dismissible alerts and a loading state. Hardened account revocation and confidential delivery. Documented the three additive migrations, verification evidence and release gates.

- Added participant messages and feedback, course and subject management, searchable faculty assignments, account suspension, permissions, announcements, audit history and monthly or six-month consultation reports with aggregate CSV downloads.

- Students can submit independent concerns or confidential reports to the assigned Dean. Added encrypted notes and supporting images, scoped access, referrals, decisions, student reopening and resolution history.

- Faculty can publish sessions, block dates, decide requests and record outcomes. Students can review booking details and negotiate a new time. Added protected consultation history, a collapsible desktop menu and server-side EmailJS delivery with in-app updates and reminders.

- Added a sun and moon switch for light and dark mode across public pages, account forms and all three workspaces. ConsultEase follows the device theme until you choose one and remembers your choice in that browser. The home page still lets you change the valley scene separately.
- The home page now introduces ConsultEase with four slides for Welcome, Students, Faculty and FAQs. Use the slide links, arrow buttons, keyboard or a swipe. Guide search, shortcuts and bookmarked steps open the relevant slide. The public pages, account forms and all three workspaces now share a softly rounded frame.
- Added a public About Us page with the developer’s biography, portrait, college seal and the story behind ConsultEase. Open it beside Sign in in the home header, from the navigation menu or from any workspace footer. The home footer now reads “ConsultEase created since 2026” in small, muted text. Signed-in visitors can return to their dashboard.
- The admin Faculty directory now uses the same cards, search, day filters and ID popup as the student directory. Administrators can view weekly consultation hours and still add, edit and remove faculty.
- Faculty Settings and View profile now use the student ID design with the signed-in faculty member’s photo or initials, faculty ID, subject, email, phone and barcode. The same serial appears in the student-facing directory.
- Updated the student Faculty directory with colorful profile cards, live name, subject and email search, and weekday filters. Availability opens a faculty ID with a Code 39 barcode alongside every weekly consultation interval in Manila time. On phones the hours follow the ID. Session links distinguish faculty members with the same name.
- Removed password and confirmation fields from student and faculty profile edits, including faculty edits by administrators. Profile changes preserve the existing password. New accounts still require a confirmed password.
- Student settings and the authorized student detail view now show a violet, gold and cream ID card with a photo or initials, campus ID, contact information and a scannable Code 39 barcode. Its serial stays the same after profile edits. Student IDs 1 through 65,536 receive four uppercase hexadecimal characters. Higher IDs use more digits to preserve uniqueness.
- Reworked phone layouts across ConsultEase. Illustrated shortcuts stack vertically, account forms come first and the workspace fits navigation, alerts and profile access in one row. Updated the SVG icons, search results, calendar controls and booking details. Added a link to the next scheduled time and support for adding another faculty time slot on the same day.
- Keep editable fields after rejected scheduling, availability and profile changes. Clarified the separate booking step and optional planning note. The faculty review dialog now explains that saving reviews is unavailable.
- Updated the public pages, account forms and all three role workspaces with a cream, gold and violet design, original icons and illustrated shortcuts. Added searchable guides, a filterable dashboard agenda, saved grid and list views, and keyboard navigation for the faculty calendar.
- Redesigned the ConsultEase home page with a full-screen study scene, a day/night switch, optional ambient sound, student and faculty walkthroughs, a photo gallery and FAQs. Added keyboard and reduced-motion support, responsive account forms, new dashboard artwork and shared loading and success feedback.
- Kept the public sign-in and registration pages available and reused their forms in home page dialogs. The existing role selection POST accepts an optional registration email and passes it to the selected form through Laravel flash input.
- Added a Windows launcher for configured local checkouts. It starts or reuses a loopback PHP server and verifies the ConsultEase sign-in page before opening a browser.
- Updated the Blade sign-in flow, dashboards, directories, calendars and settings with shared dark green layouts, local campus illustrations and responsive navigation. Added phone layouts for booking history and controls for keyboard users.
- Applied compatible Composer and npm patches and rebuilt the legacy production JavaScript. Added role-wide access tests, session revocation on profile or credential changes, protected Google linking, private response headers, explicit CORS origins and redacted database error reporting. Existing sessions require a fresh sign-in.

- Documented the existing Laravel application, route and data contracts, test baseline and incremental migration plan.
- Added isolated role and booking tests. New student sessions record their creator. Only that student can remove the session when nobody else has a booking. The assigned faculty member and administrators retain deletion rights. Legacy sessions have no student owner. Last-booking cleanup applies only to the creator.
- Scoped faculty rosters and appointment actions and student cancellations. Serialized booking and deletion by schedule. New booking numbers advance past the largest existing number after cancellations.
- Hardened login, Google verification and registration. Legacy plaintext passwords upgrade on successful verification. Short plaintext administrator credentials remain blocked. The seeder now reads explicit process environment credentials and never prints them.
- Notification writes now require a CSRF token. Read accepts optional through_id in addition to id or the existing no-body mark-all request.
- Migrated notification content to a strict TypeScript React component inside a native dialog. Added keyboard controls, retry and bounded acknowledgments. Retained the no-build Blade path. Restored the mobile menu button.
- Booking and completion now post CSRF-protected forms. Old links show confirmations. Booking email runs only after a successful reservation. The faculty calendar renders escaped details and supports keyboard day selection.
- Fixed loss of additional faculty availability intervals. Validate all pairs before a transactional replacement. Made date search and daily expiry portable across SQL drivers.
- Added local setup instructions, browser workflows, an opt-in relational database test and GitHub Actions verification.
- Centralized administrator and self-service profile writes. Checked the stored account identity, added transactional updates, safe upload rollback and protected notification history for renamed, long and reused emails.
- Added scalar filter validation, server-resolved confirmation details, scoped review validation, smaller directory and calendar projections, shared roster queries and CSV formula protection. Fixed the stale confirmation after cancellation.
- Added retry and focus handling for the Blade notification fallback, configurable public EmailJS identifiers and browser checks for both delivery outcomes. Expanded tests for profile rollback, all browser POST paths, admin account controls, authorization, queries, export contents and relational ownership. See [the engineering report](ENGINEERING_REVIEW.md).
