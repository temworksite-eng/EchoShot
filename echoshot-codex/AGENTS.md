# Working on EchoShot

Continue the application in this directory. The user chose **CropWatch as the UI/UX reference for EchoShot** and asked to retain **EchoShot's original branding, theme and colours with real internet photography**. Apply the glass navigation, rounded bento composition and compact responsive layouts in EchoShot's original navy/peach/cream identity. Improve and verify the existing PHP/MySQL application.

## Read before changing behavior

1. Read [CURRENT_STATE.md](CURRENT_STATE.md) for implementation and verification limits, then [START-HERE.md](START-HERE.md) for setup.
2. Read [docs/CROPWATCH_DESIGN_REFERENCE.md](docs/CROPWATCH_DESIGN_REFERENCE.md) for the selected design direction, its evidence and its limits. Continue in the existing PHP/MySQL stack; “migrate in Codex” means moving this working project into the next coding session.
3. Read [project-documents/REQUIREMENTS.md](project-documents/REQUIREMENTS.md) and the relevant entries in [requirements.json](project-documents/requirements.json). They distinguish the original requirements, later user directions, and provisional implementation decisions.
4. Consult all seven original project documents, indexed in [reference/IMPORTANT_LINKS.md](reference/IMPORTANT_LINKS.md). Their readable text is in `project-documents/extracted/`; use the originals for figures, table layout and signature fields.
5. Read the affected source and existing tests before editing. Treat this handoff as a snapshot; actual code and newly run checks may reveal issues to correct.

The SRS is an **Initial Draft**, not a signed final specification. Later instructions authorized customer/staff/admin roles, then a complete redesign, and finally the CropWatch design direction. The requirements brief is a developer interpretation, not a new approved SRS. Latest explicit user instructions govern. When a business rule is unresolved, continue useful local implementation with clearly recorded reversible defaults; do not invent approval.

## Chosen visual direction

Use one shared design system across the public site, booking, accounts, customer portal and management workspace: floating translucent navigation, soft borders and shadows, clearly separated rounded cards, mixed-width bento sections, bold condensed headings, readable form text and deliberate mobile spacing. Restore the recovered EchoShot brand: navy `#101a2e`, ink `#192338`, peach `#ffad77`, cream `#faf7f2`, Montserrat body and wordmark, Bebas Neue headings, and the original camera mark. CropWatch's green palette and Manrope/League Gothic fonts are superseded. Make glass surfaces opaque enough for reliable contrast, retain visible keyboard focus and provide a solid-surface fallback. Shared navigation and content should align to the same width.

The homepage shows an event overview over a still frame that fades into a silent loop of real photobooth footage. Keep the hero free of playback controls and respect the operating system’s reduced-motion preference. The event carousel pauses on hover or keyboard focus and supports tap or Space for pause and resume. Reduced motion shows a static carousel list. Record media sources and licences in `reference/IMAGE_CREDITS.md`. Stock media is visual inspiration.

CropWatch is the visual reference; its agriculture workflows, reporting data, credentials, Node/Express/Supabase runtime and mobile APK are outside this EchoShot continuation. Do not import them. Do not add animation audio, external notifications or other features solely because they exist in CropWatch. Source and verification status are recorded in the design reference and `CURRENT_STATE.md`.

## Source and application structure

The baseline is the latest recovered PHP package, `EchoShot_Free_Hosting_Updated.zip`. “Latest recovered” does not mean newest remote GitHub commit: remote repository contents were not verified. Earlier Node/React/Cloudflare prototypes are separate historical implementations. Keep the PHP/MySQL stack unless the user approves a deliberate migration with data and deployment consequences explained.

| Area | Main files |
| --- | --- |
| Public site and booking wizard | `htdocs/index.php`, `htdocs/assets/app.js`, `htdocs/assets/booking.js` |
| Shared design, navigation and cards | `htdocs/includes/layout.php`, `htdocs/includes/booking-card.php`, `htdocs/assets/site.css`, `htdocs/assets/site.js` |
| Customer and management pages | `htdocs/customer.php`, `htdocs/dashboard.php`, `htdocs/assets/booking-editor.js`, `htdocs/assets/booking-request.js` |
| Booking rules, conflicts, requests, history | `htdocs/includes/bookings.php`, `htdocs/booking-api.php`, `htdocs/booking-action.php`, `htdocs/availability-action.php` |
| Authentication, sessions and roles | `htdocs/includes/bootstrap.php`, `htdocs/includes/auth.php`, `htdocs/includes/oauth.php`, `htdocs/auth-action.php`, `htdocs/role-action.php` |
| Configuration and schema | `htdocs/includes/config.example.php`, `setup/hosting-schema.sql`, `setup/xampp-schema.sql`, `tools/schema.php` |
| Migration and first administrator | `tools/migrate.php`, `tools/create-admin.php` |
| Verification | `tests/frontend.test.mjs`, `tests/backend-smoke.php`, `package.json` |

Node runs the frontend checks; it is not the website server. Do not expose the repository root as the web document root. Private configuration belongs in the ignored `htdocs/includes/config.local.php` or supported environment variables. Never commit secrets or customer data.

## Behavior and data safeguards

- Keep server-side validation, CSRF checks, ownership checks and role authorization. Hiding a button is insufficient. Public availability must not disclose booking identities or customer details.
- Save a booking before showing success. A submitted request starts as `pending`; it is not a confirmed reservation. A failed availability check must not be displayed as available.
- Customers submit change/cancellation requests. Submission must preserve the existing booking until an authorized review is successfully committed. Recheck conflicts and revisions when applying a change.
- Preserve transaction-based date locking and revision guards, or replace them only with a demonstrably sound concurrency design. Keep booking history and saved notes during updates.
- Local and OAuth identities are separate. Do not merge accounts by matching email. Public registration creates a customer. `tools/create-admin.php` creates a first administrator only when none exists; existing administrators manage roles. Preserve self-demotion and last-administrator protections.
- Use additive migrations that preserve existing identities and bookings. Retain legacy package IDs (`essentials`, `celebration`, `full-frame`) for historical records. Only `custom` is currently published. Back up and inspect a real database before applying schema changes to it.

These safeguards do not freeze the implementation. Fix defects, improve accessibility, simplify code and refine the design when supported by evidence; update relevant tests and the requirement/state notes when behavior changes.

## Business content and provisional policies

The current configurable defaults are 09:00–22:00 Philippine time, whole-hour durations of 1–5 hours, zero setup/teardown buffers, and blocking statuses `pending` plus `confirmed`. They are **not owner-approved business policies**. Staff review bookings and customer requests; administrators control unavailable periods and roles. Exact delegated staff permissions still need owner confirmation.

Do not invent event prices, package inclusions, contact details, service areas, testimonials, client counts or photo provenance. The questionnaire's starting price of ₱99 is not an approved event-package rate. Use custom requests until the owner supplies the catalogue. Keep real stock photography separate from owner-approved portfolio work; retain source and licence records. Never reintroduce AI imagery from historical archives.

Initial exclusions include online payments, automatic contracts, advanced financial reporting, multiple branches, a dedicated mobile app, photobooth hardware control, and unapproved external messaging/social features. Optional OAuth does not authorize unrelated integrations.

## Verify and report honestly

Run relevant checks after substantive changes:

```sh
npm run test:frontend
npm run check:js
```

With a compatible PHP runtime, lint the PHP files under `htdocs`, `tools` and `tests`. With PHP, `pdo_mysql`, `iconv` and a local MySQL service available, run the real integration test against a **new disposable** database:

```sh
ECHOSHOT_TEST_DB=echoshot_test_codex_20261128 php tests/backend-smoke.php
```

Choose a fresh `echoshot_test_…` name if that name exists. The runner creates and drops that test database and refuses existing databases. Optional connection overrides are `ECHOSHOT_TEST_DB_HOST`, `ECHOSHOT_TEST_DB_PORT`, `ECHOSHOT_TEST_DB_USER` and `ECHOSHOT_TEST_DB_PASSWORD`. Never point a test at customer or production data.

Also exercise real browser flows as customer, staff and administrator, including empty/error/success states, keyboard use and recorded mobile/desktop viewport sizes. Map results to FR-001–006 and NFR-001–004. See `CURRENT_STATE.md` for dated checks and rerun those affected by later changes. A static browser preview does not establish working PHP/database flows.

Update `CURRENT_STATE.md` with actual commands, results, environment and remaining issues. Make the work concrete and reviewable. No deployment, hosting upload, live database modification or public publication is authorized by this local continuation task.
