# Current XAMPP setup

Use [START-HERE.md](../START-HERE.md) in the project root.

The current recommended route starts MySQL in XAMPP, keeps the full project outside the public web root, configures a private `htdocs/includes/config.local.php`, applies the additive migration, creates the first administrator through the CLI, and serves only `htdocs/` with PHP's local server.

The original XAMPP guide is preserved at [reference/legacy-guides/XAMPP.md](../reference/legacy-guides/XAMPP.md) for historical context. It predates local accounts, reviewed customer requests, unavailable periods, and the new setup scripts.
