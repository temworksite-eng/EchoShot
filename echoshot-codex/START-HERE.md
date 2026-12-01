# Continue EchoShot in Codex

**November 28, 2026 — local development handoff**

Open the whole `echoshot-codex` folder in Codex. Start with `AGENTS.md`, `CURRENT_STATE.md`, `docs/CROPWATCH_DESIGN_REFERENCE.md`, and `project-documents/REQUIREMENTS.md`. Paste `CODEX_PROMPT.md` into a new Codex session to carry the context forward.

The user selected **CropWatch's liquid-glass and bento design** with **EchoShot's original navy/peach/cream branding, Montserrat/Bebas Neue typography and real internet photography**. The homepage uses a role-based hero overview over a silent photobooth video and a looping event carousel. Continue the existing PHP/MySQL project and its booking workflows.

## What is ready

The project includes a substantially redesigned homepage, booking wizard, account pages, customer records, and staff/administrator workspace. The source implements reviewed change/cancellation requests, owner-managed unavailable periods, history, local accounts, and additive migrations.

The November 29 local continuation passed PHP lint, frontend tests, backend smoke tests, and browser checks using Chrome and an isolated MariaDB instance. See [CURRENT_STATE.md](CURRENT_STATE.md) for the environment, results and pending owner decisions. Run the checks below after relevant changes.

## Recommended local setup on Windows / XAMPP

This route keeps the entire project outside Apache's public directory and uses PHP's local development server. Start **MySQL** in XAMPP. Apache is only needed if you use phpMyAdmin for the import.

If the Codex preview is still running on port 8080, open it directly. It uses an empty local schema on MariaDB port 13316. You can register a customer through the site. To create the first administrator for that preview, run the following from the project directory and choose your own credentials in the prompt.

```powershell
$env:ECHOSHOT_DB_PORT = '13316'
& 'C:\xampp\php\php.exe' tools/create-admin.php
Remove-Item Env:ECHOSHOT_DB_PORT
```

For a fresh start using your usual XAMPP MySQL instance, follow the steps below.

### 1. Check PHP

Use PHP **8.1 or newer** with **pdo_mysql**, **iconv**, and **fileinfo** for photo uploads. Optional Google/Facebook login also requires **curl**. From PowerShell, in the project root:

```powershell
$phpExe = 'C:\xampp\php\php.exe'
& $phpExe -v
& $phpExe -m
```

If PHP is installed elsewhere, set `$phpExe` to that executable. The application does not require Composer or a frontend dependency install. Node is optional for the included JavaScript tests.

### 2. Create a local database

For a **fresh** installation, import `setup/xampp-schema.sql` in phpMyAdmin. It creates the database `echoshot_local` and the empty tables. No user or password is seeded.

If that database already contains an EchoShot installation, back it up first and use the additive migration in step 4. The current schema files use `CREATE TABLE IF NOT EXISTS`; importing them does not upgrade columns in existing tables. The migration handles those changes.

For a different database name, create an empty database yourself, select it in phpMyAdmin, then import `setup/hosting-schema.sql`. Despite its historical filename, this file is also suitable for a selected local database; it does not select or create a database.

### 3. Create your private configuration

```powershell
Copy-Item htdocs/includes/config.example.php htdocs/includes/config.local.php
```

Edit that private copy:

```php
'url' => 'http://127.0.0.1:8080',
'db_host' => '127.0.0.1',
'db_port' => 3306,
'db_name' => 'echoshot_local',
'db_user' => 'YOUR_LOCAL_DATABASE_USER',
'db_password' => 'YOUR_LOCAL_DATABASE_PASSWORD',
```

Use your actual local database credentials; the shipped example is not a production credential. Leave OAuth values empty to use the implemented local email/password flow. `local_auth_enabled` defaults to true.

The config file is ignored by Git. Do not include it in shared ZIPs. Optional environment overrides are `ECHOSHOT_URL`, `ECHOSHOT_DB_HOST`, `ECHOSHOT_DB_PORT`, `ECHOSHOT_DB_NAME`, `ECHOSHOT_DB_USER`, and `ECHOSHOT_DB_PASSWORD`.

### 4. Apply the additive migration

```powershell
& $phpExe tools/migrate.php --apply
```

The migration creates missing tables and updates the legacy OAuth-only accounts schema. It does not drop booking records. Test it on a backup copy before upgrading a populated installation.

### 5. Create the first administrator

```powershell
& $phpExe tools/create-admin.php
```

Enter a name, email, and a new password when prompted. Use at least 12 characters; passwords are limited to 72 bytes. On Windows, this CLI may display the password as it is typed, so use a private terminal. No password is included in this project.

The script creates a local administrator only when **no administrator already exists**. If the database already has an administrator, sign in with that existing identity and use User management for role changes. Public registration always creates a customer.

### 6. Start the application

```powershell
& $phpExe -S 127.0.0.1:8080 -t htdocs tools/preview-router.php
```

Open **http://127.0.0.1:8080/** in your browser. Keep this terminal running. Use separate browser profiles for administrator and customer tests.

Only `htdocs/` is served. Do not start a web server with the entire project as its document root. This server is for local development.

## Linux / macOS equivalent

With PHP and MySQL installed, use the same private configuration and import a fresh schema into your local database. From the project root:

```bash
php tools/migrate.php --apply
php tools/create-admin.php
php -S 127.0.0.1:8080 -t htdocs tools/preview-router.php
```

Set `url` to that exact local address. Existing installations should be migrated from a backup copy first.

## Required verification in Codex

### PHP syntax

PowerShell:

```powershell
Get-ChildItem htdocs,tools,tests -Recurse -Filter *.php | ForEach-Object {
    & $phpExe -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP syntax check failed." }
}
```

POSIX shell:

```bash
find htdocs tools tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

### Frontend checks

```bash
npm run test:frontend
npm run check:js
```

No `npm install` is required for these scripts.

### Real backend smoke test

Use a database account allowed to create and drop a **new disposable test database**. The script refuses an existing database and removes only the database it created. It does not use the normal project database as the test destination.

PowerShell:

```powershell
$env:ECHOSHOT_TEST_DB = 'echoshot_test_' + [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
& $phpExe tests/backend-smoke.php
Remove-Item Env:ECHOSHOT_TEST_DB
```

POSIX shell:

```bash
ECHOSHOT_TEST_DB="echoshot_test_$(date +%s)" php tests/backend-smoke.php
```

Optional test connection overrides: `ECHOSHOT_TEST_DB_HOST`, `ECHOSHOT_TEST_DB_PORT`, `ECHOSHOT_TEST_DB_USER`, `ECHOSHOT_TEST_DB_PASSWORD`. Set private credentials in your own terminal, not in shared files.

The tests cover migration preservation, local auth, rate limits, ownership, conflicts, unavailable periods, requests, legacy packages, stale revisions, history and CSRF.

### Browser acceptance checks

1. Create a customer account and sign in; confirm that public signup cannot choose a privileged role.
2. Submit a future booking request; confirm a reference appears only after the real response and the record is Pending review.
3. Use another customer account to confirm it cannot read or change the first customer's records.
4. Confirm a booking as staff/admin, then check the customer's updated status.
5. Send a customer date change and cancellation request. Confirm the original booking and slot remain until review.
6. Approve/reject requests, and exercise a stale request or newly conflicting time.
7. As administrator, create/edit/remove an unavailable period; confirm customer availability and submission honor it. Staff should only view periods.
8. Exercise sign-out, navigation, keyboard focus, narrow layouts, and failed availability requests.
9. Test a legacy fixed-package booking: a date-only change must keep its package and fixed duration.
10. Confirm staff cannot access User management and the existing protection for the last administrator remains effective.

## Existing Google / Facebook accounts

OAuth support remains optional. Use the exact callback addresses derived from your configured `url`:

- `<url>/oauth-google.php`
- `<url>/oauth-facebook.php`

Follow the official links in `reference/IMPORTANT_LINKS.md`; provider console settings and supported versions must be verified when configuring them.

After a successful provider sign-in, a user can set a separate EchoShot password when the provider shares an email address and that address is available for password sign-in. The regular email form then opens the same EchoShot account and bookings. The provider button remains available. The password setup is optional.

A local account and a Google/Facebook account with the same email keep separate identities and booking ownership. An existing email-and-password login keeps its address. If this prevents password setup on the social account, continue signing in with the provider button.

Apply the additive migration before installing this version over an existing database. Use `tools/migrate.php --apply` locally or apply `setup/migrations/20261130_oauth_password.sql` once to the backed-up hosted database. The migration preserves existing password logins.

## Owner decisions before acceptance

The documents do not approve event-package prices, durations, or full inclusions. New bookings therefore request a quote through the custom option. Historical package IDs remain for old records.

Current scheduling defaults are provisional: **09:00–22:00 Philippine time, 1–5 hours, no setup/teardown buffer, pending and confirmed reservations block time**. Confirm these, the staff permission boundaries, and the portfolio image rights with the owner before publication. The owner questionnaire's photo/print price is not an event-package rate.

The separately referenced LW6 prototype and LW7 UML set were not recovered. Do not treat newly written notes or previews as those original deliverables.

## Visual preview and original source

`design-preview/index.html` is a static review snapshot. Opening it directly is enough to review most layouts; some module interactions require an HTTP server. It cannot sign in, check live availability, or save actions. The PHP source is authoritative.

The baseline ZIP, original setup guides, link inventory, and source hash are preserved in `reference/`. Legacy hosting instructions are historical and do not authorize publishing this revision.

**No deployment or production data changes were made.**

## Browser alerts when EchoShot is closed

Browser alerts use Web Push. Run these from the project root with PHP 8.2 or newer, the OpenSSL, cURL and mbstring extensions, and the private database configuration in place.

```powershell
composer install --no-dev
php tools/migrate.php --apply
php tools/setup-web-push.php
php tools/send-web-push.php --watch
```

Use the same database configuration for the website and worker. On the XAMPP preview set `ECHOSHOT_DB_PORT=13316` in the worker shell if that is the port running MariaDB. XAMPP CLI may need `OPENSSL_CONF` pointed to `C:/xampp/php/extras/ssl/openssl.cnf`. The worker handles a queue independently of open browser tabs. Keep it running with the local preview or a process supervisor on a hosted environment. The command without `--watch` processes currently due items and exits, so a host can also schedule it.

Keep the generated keys in the ignored `var/web-push-keys.json` outside the web root. Hosted environments can supply stable keys through `ECHOSHOT_VAPID_PUBLIC` and `ECHOSHOT_VAPID_PRIVATE`, with a reachable Web Push contact in `ECHOSHOT_VAPID_SUBJECT`. HTTPS is required on hosted origins. Loopback works for local testing.

In EchoShot, turn on **Browser alerts** from the bell and allow permission in the browser. This registers the current account on that browser. Explicit sign-out or disabling alerts removes its subscription from EchoShot. Existing open-tab preferences require enabling the switch once for Web Push.

