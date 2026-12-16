# Changelog

## Unreleased

- Documented the existing Laravel application, route and data contracts, test baseline and incremental migration plan.
- Added isolated role and booking tests. New student sessions record their creator. Only that student can remove the session when nobody else has a booking. The assigned faculty member and administrators retain deletion rights. Legacy sessions have no student owner. Last-booking cleanup applies only to the creator.
- Scoped faculty rosters and appointment actions and student cancellations. Serialized booking and deletion by schedule. New booking numbers advance past the largest existing number after cancellations.
- Hardened login, Google verification and registration. Legacy plaintext passwords upgrade on successful verification. Short plaintext administrator credentials remain blocked. The seeder now reads explicit process environment credentials and never prints them.
- Notification writes now require a CSRF token. Read accepts optional through_id in addition to id or the existing no-body mark-all request.
- Migrated notification content to a strict TypeScript React component inside a native dialog. Added keyboard controls, retry and bounded acknowledgments. Retained the no-build Blade path. Restored the mobile menu button.
- Booking and completion now post CSRF-protected forms. Old links show confirmations. Booking email runs only after a successful reservation. The faculty calendar renders escaped details and supports keyboard day selection.
- Fixed loss of additional faculty availability intervals. Validate all pairs before a transactional replacement. Made date search and daily expiry portable across SQL drivers.
- Added local setup instructions, browser workflows, an opt-in relational database test and GitHub Actions verification.
