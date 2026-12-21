# Changelog

## Unreleased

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
