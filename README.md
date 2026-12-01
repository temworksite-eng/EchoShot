# EchoShot

EchoShot is a mobile photobooth booking site built with PHP and MySQL/MariaDB. Customers can check availability, request bookings, track their status, and ask to reschedule or cancel. Staff review bookings and customer requests. Administrators manage availability, user roles, homepage content, package prices, and booking rules. In-site notifications keep each role updated.

The application lives in [`echoshot-codex/`](echoshot-codex/). See the [project handoff](echoshot-codex/CURRENT_STATE.md) for feature and verification notes.

## Run EchoShot locally with XAMPP

1. Install [XAMPP for Windows](https://www.apachefriends.org/download.html) with PHP 8.1 or newer. In the XAMPP Control Panel, start **MySQL** for the database and **Apache** for phpMyAdmin.
2. For a fresh database, open [phpMyAdmin](http://localhost/phpmyadmin/), select **Import**, and load [`echoshot-codex/setup/xampp-schema.sql`](echoshot-codex/setup/xampp-schema.sql). This creates the empty `echoshot_local` database and its tables. If you already have an EchoShot database, back it up and skip the import.
3. From the repository root, open PowerShell and create the private configuration. Reuse your existing `config.local.php` if you already have one.

   ```powershell
   Set-Location echoshot-codex
   if (-not (Test-Path 'htdocs/includes/config.local.php')) {
       Copy-Item 'htdocs/includes/config.example.php' 'htdocs/includes/config.local.php'
   }
   ```

   Set `url` to `http://127.0.0.1:8080` in `htdocs/includes/config.local.php`. Set `db_host`, `db_port`, `db_name`, `db_user`, and `db_password` to match your local database. The default XAMPP host and port are `127.0.0.1` and `3306`, and the import above uses `echoshot_local`. Git ignores this configuration file.

4. Apply the migration and create the first administrator from the `echoshot-codex` folder. Use your actual XAMPP install path and enter an email and a password of at least 12 characters when prompted. If you already have an administrator, use that account and skip `tools/create-admin.php`.

   ```powershell
   $phpExe = 'C:\xampp\php\php.exe'
   & $phpExe tools/migrate.php --apply
   & $phpExe tools/create-admin.php
   ```

5. Start the PHP development server from the same folder and open [EchoShot locally](http://127.0.0.1:8080/). Keep the terminal open while using the site.

   ```powershell
   & $phpExe -S 127.0.0.1:8080 -t htdocs tools/preview-router.php
   ```

See [START-HERE.md](echoshot-codex/START-HERE.md) for PHP extensions, optional Google and Facebook sign-in, and test commands.

## Contributing to EchoShot

### Branching

Team members should create a separate branch for each feature, bug fix, or documentation change instead of directly editing the main branch.

Branch naming conventions:

- `feature/short-description`
- `fix/short-description`
- `docs/short-description`

### Commit Messages

Commit messages should be short, descriptive, and explain the changes made.

Examples:

- Add customer booking form
- Fix booking schedule validation
- Update booking documentation
- Improve owner dashboard layout

### Pull Requests

1. Create a branch for the assigned task.
2. Make the necessary changes.
3. Test the changes before pushing.
4. Push the branch to GitHub.
5. Open a pull request for review.
6. Address reviewer comments.
7. Merge after approval.

### Code Review

Changes should be checked for requirement alignment, coding standards, architecture, error handling, security, and documentation.

### Team Collaboration

Members should communicate about changes that affect other modules. Avoid modifying another member's work without coordination. Keep the project organized and make sure changes are understandable by the team.
