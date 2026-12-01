# Current account and role setup

Read [START-HERE.md](START-HERE.md) and [CURRENT_STATE.md](CURRENT_STATE.md).

Public local signup creates a customer. The guarded `tools/create-admin.php` CLI creates the first local administrator only if the database has no administrator. Existing administrators use the application’s User management screen for subsequent role changes.

Google, Facebook, and local email/password identities remain separate; matching emails do not merge booking ownership.

The original update note is preserved at [reference/legacy-guides/USER-MANAGEMENT-UPDATE.md](reference/legacy-guides/USER-MANAGEMENT-UPDATE.md).
