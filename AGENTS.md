# Working on ConsultEase

Read PROJECT_AUDIT.md, FEATURE_INVENTORY.md, ARCHITECTURE.md, MIGRATION_PLAN.md, PROGRESS.md and CHANGELOG.md before a new development session. Check git status and preserve local changes. The baseline inventory predates the changes recorded in the changelog.

- Keep changes small and reversible. Document affected routes, clients and rollback before switching frameworks or data ownership. Preserve public paths, request names (including sheduledate), redirects, role codes, Manila dates, dashboards and exports.
- Laravel owns role sessions. Recheck the signed-in profile, scope record queries to that profile and authorize writes at the server. Do not trust submitted actor IDs or email. Keep CSRF on browser writes. Keep secrets and personal data out of logs, fixtures and Git.
- Inspect the actual target schema and verify a restorable backup before any real data migration. Use forward migrations, transactions and compatible key types. Do not infer a session creator from existing bookings. Never run reset, fresh, seed or destructive commands against a real database as a test.
- Use isolated test data only. Run the checks in PROGRESS.md for each relevant feature. Verify valid and rejected paths, cross-account access, rollback, responsive behavior and external integration boundaries. Do not send real email during testing.
- Keep the existing Blade visual identity and assets. Do not hand edit bundles or dependencies. Only add libraries required by an implemented feature.
- Update PROGRESS.md and CHANGELOG.md per completed phase with evidence, outstanding risks, decisions and next actions. Distinguish local tests from production validation.
