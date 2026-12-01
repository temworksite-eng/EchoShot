# EchoShot current state

Local continuation verified **November 29, 2026** with PHP 8.3.36, MariaDB 10.11.16 and Chrome on Windows. The starter pack was extracted as `echoshot-codex/`. The application ran against disposable test databases, and a separate empty `echoshot_local` database was prepared for the local preview. The November 28 handoff results below are historical.

## Latest user direction

The user selected **CropWatch's liquid-glass and bento UI/UX** with EchoShot's original colours, typography and real photographs. The homepage shows a role-based overview over automatic, silent photobooth footage and includes a wide event carousel, package inclusions and one-column FAQs. The design applies to public pages, booking, accounts, customer records and the staff/admin workspace.

### November 30 live clean URLs and branded sign-in

The InfinityFree preview serves extensionless routes, including `/login`, `/customer`, `/dashboard` and `/settings`. Legacy page bookmarks redirect with query parameters and fragments intact. Forms, booking JSON and notification links use clean routes. Registered Google and Facebook callback URLs keep their existing paths. InfinityFree's initial browser check can still append `?i=1`. The preview continues to use `noindex`. [InfinityFree browser check](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353).

The live database backup was exported and checked before applying `20261130_oauth_password.sql`. The migration backfilled the existing local login key, and the account and booking counts matched before and after. Release `assets-937cefee9bbb` supplies the logos, CSS and scripts. Two archived asset versions were removed from the live web folder after verifying their local recovery archives. The previous asset set is available for rollback and cached pages. The base assets include the service worker's notification icon. The web-root and includes listings contained no Markdown, SQL or ZIP files. The current web server rules deny public access to Markdown, SQL, ZIP and backup files, and the release archives exclude documentation, backups, test code and private configuration.

Live signed-out browser checks confirmed both branded buttons and decoded logos, old sign-in and homepage redirects, clean Create Account navigation, a JSON availability response, and a sign-in redirect from the protected customer route. Local Apache and the PHP preview router passed query and fragment preservation, callback compatibility and file-privacy checks. Browser tests exercised registration, booking submission, staff approval, admin Settings, exact notification links and sign-out against a disposable database. PHP lint passed for 39 files, JavaScript syntax passed, all 13 frontend tests passed, and `php tests/backend-smoke.php` passed all 94 checks. Real Google and Facebook account sign-in was outside this deployment check.

### November 30 social sign-in and EchoShot password setup

Sign In and Create Account use the official multicolor Google mark on a white button and the official white Facebook mark on Facebook blue. The logos are served locally. Google Sans Medium is shipped with its Open Font License. [Google branding guidelines](https://developers.google.com/identity/branding-guidelines) and [Meta brand resources](https://www.meta.com/brand/resources/facebook/logo/).

After a successful Google or Facebook sign-in, a user can add a separate EchoShot password if the provider supplies an email eligible for password sign-in. EchoShot uses the verified provider session to add the credential to the existing account ID. The optional step keeps the booking entry path, and the database keeps each password login email unique. Existing accounts and their bookings remain separate when provider emails match. See [START-HERE.md](START-HERE.md#existing-google--facebook-accounts) for installation and upgrade details.

Chrome verified both buttons at 320, 390 and 1440 px and exercised password setup, confirmation errors, skipping, booking return, and email sign-in to the same account using simulated Google and Facebook profiles. The disposable MariaDB smoke suite passed 94 checks, including migration of existing local logins and prevention of conflicting password credentials. All 13 frontend tests, JavaScript syntax and PHP lint passed. Actual provider authentication and InfinityFree deployment remain outside this verification.

### November 30 local customer, staff and admin audit

Ten Chrome workflow groups passed against an isolated copy with PHP 8.3.36 and MariaDB 10.11.16 on Windows. The audit used synthetic accounts and bookings. The customer registered, submitted a booking, tracked it from My Bookings, and requested a reschedule and cancellation. Staff filtered and reviewed bookings and requests and checked the availability calendar. The administrator confirmed, completed and cancelled bookings, managed unavailable periods and account roles, and saved homepage copy, a photo upload and restore, package prices and inclusions, and booking rules. The audit verified saved records, slot conflicts, customer isolation, staff permission limits, and the settings changes as viewed by a customer or visitor.

All three roles received the relevant in-site alerts without reloading. The audit verified exact booking and request destinations, automatic read, mark unread, delete, clear read, and Undo. Keyboard and layout checks at 320, 390 and 1440 px verified one chevron per tested accordion, one-column groups when collapsed and expanded, and no page overflow. Role-specific account navigation and sign-out passed. The preview returned `noindex` in its homepage metadata and response headers. These workflows cover FR-001–006 and NFR-001–004.

`npm run test:frontend` passed 13 tests, `npm run check:js` passed, PHP lint passed for 38 files, and `php tests/backend-smoke.php` passed 79 checks against a disposable schema. Signed-in live verification remains pending after the documented Safe Browsing warning. Google and Facebook OAuth and closed-tab push with an external provider were outside this run. The audit left the hosted preview and its data untouched.

### November 30 Google Safe Browsing warning

Google Search Console verified ownership of the HTTPS URL-prefix property. Security Issues lists one **Deceptive pages** finding and provides no sample URLs. Google URL Inspection fetched and rendered the public homepage and sign-in page successfully with the expected EchoShot branding. The live tests also reported the existing `noindex` setting, which controls indexing.

Normalized line-ending checksums matched 17 deployed files with the local release, including the homepage, sign-in and OAuth code, redirect rules, main scripts and stylesheet, service worker, and photo endpoint. The host-level error rules point to InfinityFree error pages. The examined files and rendered pages did not identify a cause. Google’s HTML ownership verification file was added.

Google Safe Browsing confirmed successful submission of the incorrect-warning report on November 30, 2026. Its public status still listed the domain as unsafe after submission. EchoShot remains a live preview with `noindex`. Live signed-in accordion verification remains pending until Google clears the warning. At desktop and mobile widths, check customer booking actions, staff booking and request filters and availability, and admin Settings and availability in both accordion states. Verify one chevron per control and that grouped panels stay in one column. Open and close the panels without submitting any forms.

### November 30 live photography refresh

The hero uses Thibault Copleux's wedding booth as its still image. The existing silent loop continues when motion is enabled. The service cards show guests using a booth at an event and a close-up of three printed photo strips. Image crops and inset borders fit the existing card layout. Booking screens, routes, and request handling remain intact. See [IMAGE_CREDITS.md](reference/IMAGE_CREDITS.md) for stock sources.

The live InfinityFree release uses `assets-1de248133924` for the photos and accordion fixes. The previous PHP files matched the prior release archive and were copied to `var/backups/infinityfree-2026-11-30-photography/` before the asset pointer and photo defaults changed. No database migration or production booking was needed. Uploaded photos configured in Settings continue to take precedence.

Chrome verified image decoding, no horizontal overflow, the booking entry point, the one-column FAQ, and the reduced-motion still at 320, 390, and 1440 px locally. Live checks at 390 and 1440 px confirmed the new photos, versioned CSS, booking sign-in link, and FAQ keyboard toggle. The silent hero loop played on production. PHP lint for the changed settings file, JavaScript syntax, 13 frontend tests, and 79 disposable MariaDB checks passed.

### November 30 accordion styling

Settings disclosures now use the shared chevron. Customer change and cancellation actions, schedule controls, and unavailable-period actions stay in one column in both states. The PHP site and static design preview use the same disclosure styling.

Chrome checks against a disposable local database verified the public FAQ, customer actions, admin Settings and availability, and staff availability at 320, 390 and 1440 px. Checks covered keyboard toggling, responsive widths, and one disclosure closing when the other in its group opens. PHP lint passed for 38 files, JavaScript syntax passed, and 13 frontend tests and 79 MariaDB-backed checks passed. This local styling pass covers the affected disclosure interactions in FR-001, FR-003 and NFR-001–004.

### November 30 admin Settings

The admin workspace now links to Settings. Administrators can save visitor homepage copy, upload or restore the hero and service photos, publish individual package rates and inclusions, and set booking hours, duration limits, setup and pack-up time, and whether pending bookings hold a slot. Published prices appear on the homepage. The customer flow still submits a quote request. A custom hero photo displays as a still image until the default is restored.

The InfinityFree deployment applied `setup/migrations/20261129_site_settings.sql` after verifying a fresh database backup. The live homepage used the new versioned stylesheet, retained the video and quote-only pricing, and showed no horizontal overflow. The live booking availability endpoint returned a valid result, and signed-out access to Settings redirected to sign-in. No content, rates, or rules were saved on production during verification.

The disposable preview verified all four saves, a live preview of the published text and pricing, photo upload and restore, and the 320 px layout. Local HTTP checks rejected staff and customer Settings reads and saves and enforced the updated buffer. PHP lint passed for 38 files, JavaScript syntax passed, and 13 frontend tests and 79 MariaDB-backed checks passed. The existing local preview database was backed up and migrated before checking that it serves the homepage again.

### November 29 live booking and approval test

A dedicated test customer registered and submitted `ESH-E351CFFBF737` on InfinityFree. The existing admin saw the submission in an already-open bell, opened the exact booking, and confirmed it. The already-open customer bell received confirmation without a reload. Opening the alert showed the confirmed booking and cleared its unread count. Both dashboards rendered the final design. The admin cancelled only the test booking to release the slot, and the customer bell received the cancellation without a reload.

Opening successive alerts for the same booking initially could leave the previous card on screen. The live notification opener now returns a distinct navigation URL on each open and preserves the target record anchor. Reopening the same read alert twice on the live site fetched the current cancelled status. PHP lint and 69 disposable MariaDB checks passed.

After the user confirmed permanent cleanup, the test account, cancelled booking, three booking events, and their notification records were removed from the live database. Before-and-after checksums matched for all five remaining accounts and all three remaining bookings.

### November 29 live styling correction

InfinityFree had the final PHP and CSS files on disk, but an existing browser tab combined the new markup with the previous cached stylesheet. The live release now serves its complete static asset directory under a path derived from the asset contents. Upload the asset directory before installing the PHP files and the generated `includes/asset-release.php`, which returns that directory name. The local build defaults to `assets/`. The production database and private configuration were untouched during this correction.

The extracted release served all 17 versioned assets. A normal reload of the affected live tab restored the final layout. Chrome matched the local homepage layout at 1440 px and 390 px with no horizontal overflow. Mobile sign-in, account creation, navigation and FAQ controls also passed. PHP lint, JavaScript syntax checks, 13 frontend tests and 69 MariaDB-backed checks passed. No production booking was submitted during this verification.

The inspected reference is `CropWatch_2.1.1_Reviewed_Source.zip` with recovered modification metadata of November 18, 2026. `public/assets/theme.css` and `landing.css` establish its cream/sage/pine palette, translucent floating header, condensed headings, rounded panels and responsive workspace. The live page showed “Service Suspended” during this check; current remote repository contents were not retrieved. The recovered source is the visual reference. See [docs/CROPWATCH_DESIGN_REFERENCE.md](docs/CROPWATCH_DESIGN_REFERENCE.md) for source identity, exact observed tokens and the EchoShot mapping.

“Migrate in Codex” is a continuation handoff, not a conversion to CropWatch's Node/Express/Supabase application. The EchoShot PHP/MySQL runtime, original documents and booking data rules remain the basis for development.

### Original-brand and real-photo presentation revision

The local source and ten static preview screens use EchoShot's original branding within the retained glass/bento layout. Shared CSS and navigation JavaScript, `includes/layout.php`, homepage and login presentation were revised. The design includes a real-photo hero with a navy overlay and peach headline accent, asymmetric service bento, one 1200 px navigation/content width, floating glass navigation with a Home link, a mobile account-icon menu, a navy workspace header, compact status cards and shorter mobile account pages. On narrow screens, the active booking form precedes its summary; the sign-in photograph is hidden at 560 px and below.

The restored tokens come from the latest recovered original PHP package: canvas `#faf7f2`, surface `#fffdfa`, ink `#192338`, muted `#566072`, navy `#101a2e`, peach `#ffad77`, rust `#9a441f`, line `#e9e0d6`, and original camera mark `assets/mark.svg`. The EchoShot wordmark uses Montserrat bold with peach `#ffb485` for Shot; body typography is Montserrat and display headings use Bebas Neue. Both original fonts and their licences are bundled locally. Glass surfaces and 21 px card corners retain the selected CropWatch layout pattern.

Three real Unsplash photographs replace every active generated image. Their creator, source, licence and local files are recorded in `reference/IMAGE_CREDITS.md`. They illustrate a photobooth, a wedding celebration and an instant photo print; they are stock inspiration, not documented EchoShot events. Unused generated wedding/birthday images were removed from the current application and preview; historical source archives remain unchanged as evidence.

The hero’s opening frame fades into muted looping footage. The hero and carousel pause offscreen. The carousel supports hover, focus, touch and Space as pause interactions. The system’s reduced-motion setting shows a still hero and static carousel list.

This revision changed presentation and navigation styling. The booking, account, review, migration and authorization features described below were already present in the baseline; no new backend functionality or data migration was introduced by the CropWatch restyling.

## Source and evidence

The baseline is `EchoShot_Free_Hosting_Updated.zip`, the latest PHP/MySQL package recovered from the prior work. Newest remote GitHub contents were not verified. The earlier Node/React/Cloudflare prototype is a separate implementation; it was not merged into this runtime.

All seven recovered originals are preserved under `project-documents/originals/`, with readable text and provenance in `project-documents/extracted/`. See the [document index](reference/IMPORTANT_LINKS.md#project-documents), [requirements brief](project-documents/REQUIREMENTS.md) and [machine-readable register](project-documents/requirements.json). The brief maps FR-001–006 and NFR-001–004 to source pages and acceptance criteria. It also records later user directions and implementation decisions separately.

The SRS says Initial Draft. FR-006 was awaiting stakeholder confirmation and NFR-003 team review in its status register. The questionnaire acknowledgement is unsigned, and the charter's year fields are inconsistent. Those originals were preserved, not silently repaired or presented as formal approval.

## Implemented in source

| Area | Current implementation |
| --- | --- |
| Public experience | Original EchoShot navy/peach/cream palette, local Montserrat/Bebas Neue typography and camera mark; glass navigation, real-photo hero with overview, event carousel, service and package comparison, process and FAQ. Stock photographs have source/licence records and are not described as client work. |
| Booking request | Three stages: event/custom request, date/venue, then contact/review. Configurable timing/buffer rules, calculated end time, availability feedback and a persisted booking reference. Public submission requires a customer account. |
| Customer portal | Own-booking search/status filters, paginated records, details, request review state and event history. Change/cancellation requests are separate from the current reservation; the editor preserves legacy package IDs and fixed durations. |
| Management workspace | Booking search/date/status filters, booking decisions, pending customer-request review, schedule display and administrative availability management. Admin-only user-role management. |
| Authentication | Local registration/sign-in with password hashing and database-backed attempt limits; local forms respect the enable/disable configuration. Optional configured Google/Facebook OAuth remains. No credentials are supplied by the project. |
| Data integrity | Server validation, transaction-based calendar locking, booking/request/block revisions, history events, guarded status actions and conflict checks during relevant mutations. |
| Security boundaries | CSRF checks, server-side customer ownership and roles, fresh role lookup, prepared queries, escaped output, private/no-store responses and generic public errors. These are implementation measures awaiting runtime verification, not a completed security audit. |
| Setup | CLI additive migration, CLI first-admin setup and a real disposable-MySQL integration test. No web-accessible administrative bootstrap route. |

Main entry points are `htdocs/index.php`, `login.php`, `customer.php` and `dashboard.php`. Dashboard views are `bookings`, `requests`, `schedule` and admin-only `users`. Business logic is in `htdocs/includes/bookings.php`; authentication is in `includes/auth.php` and `includes/oauth.php`; shared configuration/session/database helpers are in `includes/bootstrap.php`.

### Statuses and review behavior

| Stored booking status | Current display label |
| --- | --- |
| `pending` | Pending review |
| `confirmed` | Confirmed |
| `declined` | Rejected |
| `cancelled` | Cancelled |
| `completed` | Completed |

Staff and administrators can directly confirm or reject a pending booking. Administrators can directly mark a confirmed booking completed or cancelled. Customer requests are a separate record with `pending`, `approved` or `rejected` status. Staff and administrators can review those requests, including approval of a cancellation; this delegated authority is an implementation choice awaiting final owner confirmation.

Customers can submit a change/cancellation request for their own pending or confirmed booking. Only one pending request is allowed per booking. Submission does not mutate the booking. Review checks the saved booking revision and applicable current availability before applying an approved change; stale reviews must fail instead of overwriting newer work. History is retained. These statements describe current source behavior; integration execution remains outstanding.

### Accounts and schema

Local account identity uses `provider=local` and a derived subject for a normalized email. OAuth uses the provider's subject. **Accounts are not merged by email.** An OAuth account with a matching email does not automatically become the same local account. Web registration always assigns the customer role.

`php tools/create-admin.php` interactively creates the first local administrator only if no administrator exists, with a second guarded check during creation. When an administrator exists, use authorized user management. The application protects an administrator from self-demotion and protects the last administrator. Do not substitute a published default password or automatic first-web-user promotion.

`php tools/migrate.php --apply` runs the additive schema helper against the privately configured database. It creates missing tables, extends the account provider enum while retaining existing values, adds a password-hash column when absent, and records the migration. It does not intentionally drop/rebuild data. The SQL-only file in `setup/migrations/` does not replace the helper's guarded account-column work. Inspect/back up an existing database and verify migration compatibility before applying it to real records.

Added tables include `availability_blocks`, `booking_requests`, `booking_events`, `auth_rate_limits` and `schema_migrations`; existing accounts/bookings/calendar tables remain. No live database was recovered or migrated in this session.

## Requirement verification

| Requirement | Local evidence and remaining dependencies |
| --- | --- |
| FR-001 — submit booking | Chrome submitted a three-step request, received a reference after HTTP 201, and reloaded the saved Pending review record. PHP rejected invalid fields and overlapping requests. An injected database error returned HTTP 500 without a reference and rolled back the booking. |
| FR-002 — service/package information | The live homepage showed the service and custom-quote path before booking. The existing credited stock photography was retained. The owner-approved catalogue, rates, inclusions and final business imagery remain open. |
| FR-003 — availability | Admin created, edited and removed a block in Chrome. PHP checked overlaps, adjacent intervals, stale revisions and authority. A failed lookup and an outdated response both kept the wizard on the schedule step. Two PHP processes raced for one slot and produced one pending booking and one conflict. Timing and blocking policies remain provisional. |
| FR-004 — management records | Staff found a booking by venue, date and status, opened the saved record and confirmed it. Anonymous and customer sessions were denied management access. An admin assigned Staff access from User management. |
| FR-005 — status management | Confirmation persisted and appeared in the customer portal. Forbidden and stale updates preserved the current status. Request approval rechecked the current schedule. |
| FR-006 — customer status and requests | Separate customer sessions could only access their own records. Date-change and cancellation requests preserved the booking until review. Approvals, rejections, history, conflict and stale-review behavior were exercised. The business review policy remains provisional. |
| NFR-001 — management access | Tested unauthenticated navigation and action requests, customer management denial, staff access limits and single-admin self-demotion protection. The first-admin CLI created one administrator and refused a second run. |
| NFR-002 — privacy | Tested cross-customer retrieval and mutation denial, CSRF validation, sign-out and the public availability response shape. |
| NFR-003 — responsive usability | Live pages fit at the tested sizes. Verified keyboard skip-link focus, mobile menu Escape/focus return, hero playback and system reduced motion, offscreen pause/resume and form feedback. |
| NFR-004 — integrity | Saved records and notes survived reload and permitted updates. Invalid changes and write failure preserved prior data. The recovered legacy schema was migrated twice with its account, booking, package, duration, status, revision and notes preserved. |

See [the requirements brief](project-documents/REQUIREMENTS.md) for source pages and final acceptance criteria.

## Checks actually completed

### November 29 live release preflight

The local release archive is `var/releases/EchoShot-live-2026-11-29.zip`. It contains the app, Composer dependencies, database schema, production configuration example, and the Web Push worker. A fresh extraction passed the migration and worker startup checks against a disposable MySQL database. HTTP checks covered the homepage, secure cookie flags, public quote flow, the notification history sign-in gate, and the Web Push script. The source also passed PHP lint, JavaScript syntax, 13 frontend tests, and 69 MariaDB-backed checks.

The recovered XAMPP guides cover local development. The InfinityFree archives contain hosting configuration examples and the older public address appears in the link inventory. Publication is waiting on a supported hosting account and the choice of whether to include closed-tab alerts at launch. InfinityFree's free tier disables cron jobs and queue workers. [InfinityFree hosting capabilities](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)

### November 29 notification deletion undo

The notification history offers **Undo** for the most recent delete or clear action in the current sign-in session. It restores the alerts removed by that action with their original read status. The bell and history sync across open tabs in the same browser. The compact prompt stays below the floating header as the inbox scrolls.

Chrome verified single and multi-page bulk restore, reload persistence, live badge changes, account isolation, keyboard focus, and the 320 px layout. The server form worked with JavaScript disabled. PHP lint passed on 35 files. JavaScript syntax checks, 13 frontend tests and 69 MariaDB-backed smoke checks passed. The local preview database was backed up before the additive migration.

### November 29 deleting notifications and clearing read alerts

The notification history has a trash button on each alert and **Clear read notifications** for the full inbox. Deletions apply to the signed-in account. The bell and history refresh immediately across open tabs in the same browser. Older alert links can still open their authorized booking or request.

Chrome verified deletion, bulk clearing across pages, unread counts, independent staff and admin histories, and the 320 px layout. The server form flow worked with JavaScript disabled. PHP lint passed on 35 files. JavaScript syntax checks, 13 frontend tests and 66 MariaDB-backed smoke checks passed. The local preview database was backed up before the additive migration.

### November 29 automatic reads and unread controls

Opening an alert from the bell, the history, or a browser notification records a read for that alert before opening the exact authorized booking or request. The history provides **Mark as unread**. A signed-in account’s changes update its bell and history in the current page and other open tabs in the same browser without a page reload. Read mutations use a CSRF-protected POST. The confirmation page checks the browser’s navigation context before auto-submitting. [Fetch Metadata Request Headers](https://www.w3.org/TR/fetch-metadata/)

Chrome verified opening from history and the bell, opening in a new tab, returning to an alert after sign-in, the unread filter, immediate same-browser tab sync, keyboard focus, and the 320 px layout. PHP lint passed on 35 files. JavaScript syntax checks, 13 frontend tests and 61 MariaDB-backed smoke checks passed.

### November 29 notification history and read status

The bell links to a paginated history with All and Unread filters and controls to mark individual alerts or the full inbox as read. Customers see their own booking status updates and request decisions. Staff and admins see submitted bookings, changes and cancellations, including reviewed requests. Read marks belong to the signed-in account and update the live bell across tabs. Previously seen customer alerts can be imported from that browser. Older request events open the exact request when the older records identify it unambiguously.

Chrome verified all roles, account-scoped reads across two browser contexts, cross-tab live badge updates, pagination, exact request links, sign-in return and layouts from 320 to 1440 px. PHP lint passed on 35 files. JavaScript syntax checks, 13 frontend tests and 59 MariaDB-backed smoke checks passed. The local preview database was backed up before the additive notification read migration. This covers the affected parts of FR-004–006 and NFR-001–004.

### November 29 background Web Push and exact links

The bell's browser alert switch registers Web Push for the current account and browser. A PHP worker delivers committed booking events through the browser's push service independently of the in-page feed. Subscription changes, sign-out and role changes revoke the relevant deliveries. An alert opens the exact booking or request, including a request already reviewed since the alert was sent. The app checks the recipient's current access and resumes the destination after sign-in.

Chrome on Windows received real provider notifications for new bookings, changes and approvals while every EchoShot tab was closed. Browser checks covered 320 px exact request links, expired-session sign-in, cross-account access, subscription permission and device revocation. PHP lint passed on 34 files. JavaScript syntax checks, 13 frontend tests and 56 MariaDB-backed smoke checks passed. The existing local development database was backed up before the additive migration. The delivery worker is running for the local preview. See [START-HERE.md](START-HERE.md#browser-alerts-when-echoshot-is-closed) for restart and setup commands.

### November 29 live notifications and browser alerts

The homepage, My bookings, and all dashboard views share the bell and account menu. The role-checked feed refreshes about every 12 seconds in an active tab and checks again when a tab returns to view or reconnects. Customers see their own booking updates. Staff and admins see pending bookings, changes and cancellations. Browser alerts require an opt-in for the account in the current browser and an EchoShot tab to remain open. Alert text omits booking references and customer details.

Chrome on Windows verified live booking submission, confirmation and change approval with multiple open pages, actual service-worker notifications with permission granted, the blocked-permission state, and deduplication across tabs. Browser checks covered guest and cross-account feed access, read badges, reconnection, sign-out, keyboard use and layouts from 320 to 1440 px. A worker test covered click routing. PHP lint passed on 28 files. JavaScript syntax checks, 12 frontend tests and 50 MariaDB-backed smoke checks passed. The affected requirements are FR-004–006 and NFR-001–004.

### November 29 homepage notifications

The signed-in homepage bell shows up to six recent items. Customers see status changes and request decisions for their own bookings. Opening the bell marks the displayed customer updates as seen in that browser for that account. Staff and administrators see pending bookings and change or cancellation requests, with links to review each item. The manager badge shows the number remaining up to six and displays 6+ for a longer queue. The list loads when the homepage loads.

Chrome on Windows verified guest exclusion, customer ownership, browser-specific read state, deep links, keyboard dismissal, mobile menu interaction, empty and unavailable states, and a scrollable 6+ queue. The header fit from 320 to 1440 px, including landscape and both sides of the tablet breakpoint. A staff approval removed the request from the manager bell and added an update to the customer's bell on reload. PHP 8.3.36 linted all 27 PHP files. JavaScript syntax checks, 12 frontend tests and 45 MariaDB-backed smoke checks passed with disposable databases. This verifies the affected parts of FR-004–006 and NFR-001–004.

### November 29 homepage account menu

The signed-in homepage header now has an account menu with the account name, role, dashboard shortcut and Sign out. On narrow layouts the avatar opens the panel next to the navigation toggle. Sign out uses the existing session form.

Chrome verified customer, staff and admin views from 320 to 1440 px, including a long account name, keyboard dismissal, dashboard links, mobile menu behavior and actual sign-out. Both signed-out static previews, the PHP and JavaScript syntax checks, and all 12 frontend tests passed.

### November 29 homepage navigation and footer by role

The homepage header and footer now use the same set of signed-in links. Customers can open My bookings, Services and FAQs or start a new booking. Staff and admins get Bookings, Requests and Availability. Staff get a primary shortcut to the pending queue, and admins get a primary shortcut to User management. The guest homepage and workspace pages keep their existing navigation.

Chrome verified the link sets, destinations and mobile menu keyboard behavior from 320 to 1440 px, including both sides of the footer and header breakpoints. PHP lint and all 12 frontend tests passed.

### November 29 hero headings and shortcuts

The homepage hero now switches its heading, description and action links according to the signed-in account role. Customers can start a booking or open My bookings. Staff can open pending bookings or customer requests. Admins can manage users or availability. The visitor hero keeps its original copy and links.

Chrome verified every heading and shortcut at 320, 390, 768 and 1440 px with a disposable MariaDB database. Admin sign-out returned the homepage to the visitor hero. Both static visitor previews, PHP and JavaScript syntax checks and all 12 frontend tests passed.

### November 29 role-based hero overview

The homepage overview explains the booking workflow to signed-out visitors. Signed-in customers see counts and their latest request from their own records. Staff see booking and request queues and the next confirmed event. Admins see the queues, account total and availability shortcut. The live card uses the session role and existing workspace routes.

Chrome verified all four views at 320, 390, 768 and 1440 px with a disposable MariaDB database. Two customer accounts showed separate records and an empty account showed a first-event shortcut. Staff approval refreshed the customer totals and status on the next homepage visit. The staff and admin links opened the corresponding views. Both static guest previews, PHP lint, 12 frontend tests and 45 MySQL-backed checks passed.

### November 29 hero group image removed

Removed the group image and the associated footage from the public hero and both static previews. The hero uses a single indoor photobooth demonstration and its opening frame. The search for a freely licensed clip of guests using a booth at a wedding or party did not produce a verified match.

Chrome verified silent playback, loop restart, offscreen pause, and layout at 390 and 1440 px. The system reduced-motion setting used the replacement still. Both static previews, PHP lint, and all 12 frontend tests passed.

### November 29 real photobooth hero footage

Replaced the animated photograph with an 8.72-second loop edited from two licensed Pexels clips. A group poses against party lighting, followed by a photobooth touchscreen and a photo print. The opening frame supplies the still image. Removed the footer motion control and its saved preference. Playback still responds to system reduced motion and pauses out of view. See [media credits](reference/IMAGE_CREDITS.md) for both source clips.

Chrome verified silent autoplay and visibility behavior at 320, 390, 768 and 1440 px. Loop restart, the reduced-motion and failed-video fallbacks, and both static previews passed. The MP4 contains one video stream and zero audio streams. PHP and JavaScript syntax checks and all 12 frontend tests passed.

### November 29 automatic hero motion

Used the local CropWatch Build 16 source to verify the still-to-video transition and playback behavior. EchoShot’s hero now fades into a silent 12-second loop made from its credited photobooth photograph. The overview stays in place and the hero has no playback button. The footer saves the Reduce hero motion preference.

Chrome verified autoplay, looping, offscreen pause and resume, the operating system’s reduced-motion setting, keyboard access to the saved footer preference, and the still-photo fallback when playback fails. The layout fit at 320, 390, 768 and 1440 px. Both static previews, PHP and JavaScript syntax checks, and all 12 frontend tests passed.

### November 29 hero motion and demo accounts

Restored the hero’s opt-in Play motion control beside the overview. Chrome verified keyboard Play and Pause, offscreen pause and a still start at 320, 390, 768 and 1440 px. Changing the reduced-motion setting resets hero playback. The static previews and 12 frontend tests passed.

Created separate customer and administrator demo accounts on the local preview through registration and first-admin setup. Both accounts were verified through sign-in. Passwords are stored by the application as hashes.

### November 29 desktop and mobile final pass

Aligned the navigation, page content and footer gutters at tablet widths. Tightened spacing around the FAQ, footer and availability links, balanced the hero description and aligned mobile booking review labels with their values.

Chrome reviewed the public homepage, both account forms, My Bookings and all admin views from 320 to 1440 px, including both sides of the main responsive breakpoints. At 320 and 1440 px, a new customer registered from the booking entry point, submitted a request, and saw Pending review after reload. A separate staff session found the booking and confirmed it. The database and My Bookings both showed Confirmed, and the customer history recorded the transition. Mobile menu keyboard operation and carousel pause and reduced-motion behavior also passed.

PHP lint passed for 25 files, including the local configuration. JavaScript syntax checks, 12 frontend tests and 45 backend assertions passed. Browser and database tests used an isolated local schema.

### November 29 account access pass

Sign-in and registration share a compact form card with segmented navigation and a photo panel on desktop. Narrow layouts use the form card by itself. The browser exercised mismatched passwords, sign-in error feedback, successful account creation, sign-out and return to the correct booking or account page. Layout checks ran from 320 to 1440 px. The static previews, PHP lint, JavaScript checks, 12 frontend tests and 45 database checks passed.

### November 29 management workspace pass

Removed the visible hero photo caption and retained its source record. Staff and admin dashboards now use the compact workspace header, a single row of mobile navigation, and the same booking cards and status tiles as My Bookings. Booking and request filters, review forms and availability controls open on demand. Admin role management uses the same layout.

Chrome checked both roles at 320, 390, 768 and 1440 px. Tested booking search and confirmation, approval of a date change, rejection of a cancellation request, admin creation, editing and removal of blocked time, staff schedule access and admin role assignment. The static previews, PHP lint, JavaScript syntax checks, 12 frontend tests and 45 database checks passed.

### November 29 booking and customer portal pass

The booking entry uses a single sign-in card. The wizard has compact step navigation, a shorter review summary and an event summary that opens beside the form on desktop and starts collapsed below it on mobile. My Bookings has a compact header, three status counts, collapsed filters and shorter booking cards.

Chrome checked the booking flow from 320 px through 1440 px and exercised booking submission, reload, filtering, booking details and a change request on mobile. The static previews were updated and checked. PHP lint, JavaScript syntax checks, 12 frontend tests and 45 database checks passed.

### November 29 overview and pricing pass

Restored the hero overview and removed both playback buttons. The carousel runs at nearly the hero width, and event rates show the recovered prototype inclusions. The FAQ is a single column, and the start-time field keeps its existing validation with simpler text.

Chrome verified the layout at 320, 390, 768 and 1440 px, pause and resume by keyboard and touch, and the reduced-motion fallback. The mobile booking wizard rejected an out-of-window time and saved a valid quote request. It also verified the corresponding static previews. PHP lint, JavaScript syntax checks, 12 frontend tests and 45 database assertions passed.

### November 29 presentation pass

Removed the hero badges and moved the photo motion button next to the credit. The event types loop on a carousel with a pause control and a static layout for reduced motion. Public sections, account pages and workspaces use shorter headings with supporting copy below. The shared footer links to services, booking, FAQs and the relevant account area. The local rate cards use the Event pricing heading and quote language.

Chrome checked the public, account and workspace pages at 320, 390, 768 and 1440 px. Verified one-line page and section headings, footer links, the carousel seam and keyboard control, reduced motion, and photo motion. A customer submitted a custom quote through the mobile wizard and saw a staff confirmation after reload. PHP lint, JavaScript syntax checks, 12 frontend tests and 45 disposable-database assertions passed.

### November 29 local runtime

The Play motion control now sits beside the hero actions and was visible on the initial desktop and 320 px mobile views. The skip link moves focus to the main content. The booking wizard waits for a current availability result before continuing, and booking changes use the saved package and fixed duration for legacy records.

- `npm run test:frontend` passed 12 tests. `npm run check:js` passed for all five configured scripts. `php -l` passed for all 24 PHP files under `htdocs`, `tools` and `tests`.
- `php tests/backend-smoke.php` passed 45 assertions with a fresh `echoshot_test_…` database using `ECHOSHOT_TEST_DB_PORT=13316`. MariaDB ran on a separate loopback-only instance.
- Chrome automation passed 64 browser and CLI checks. The live homepage and customer flow were checked at 320 × 780 and the desktop homepage at 1440 × 900. Booking management, request review, availability and roles were checked at 320 × 780, 390 × 844, 768 × 900 and 1440 × 900. No horizontal overflow or uncaught JavaScript errors were observed in the tested pages.
- `php tools/migrate.php --apply` was tested on both a fresh schema and a database created from the recovered PHP archive. `php tools/create-admin.php` was exercised on disposable data. The local preview at `http://127.0.0.1:8080/` opened successfully and returned availability from the empty local database.
- Local email/password flows were exercised. Google and Facebook OAuth remain optional and were outside this local verification. The original seven project documents still match their recorded SHA-256 hashes.

### November 28 original-brand, real-photo and motion revision

| Check | Recorded result |
| --- | --- |
| `npm run test:frontend` | **Passed: 12/12** after the branding, photography and motion source changes. |
| `npm run check:js` | **Passed** for all five configured scripts, including the changed `site.js`. |
| Static asset integrity | Every local image/script/stylesheet/font reference checked in the preview HTML and shared CSS resolves. Source/preview CSS, shared JS and all three real photographs match byte-for-byte. |
| Generated-image removal | Current `htdocs/assets/images/` and `design-preview/assets/images/` contain only the three attributed real WebPs; all five old JPG assets and their active references were removed. Historical reference archives remain unchanged. |
| Motion structure and source interaction | Initially hidden native button is enabled only by its controller; PHP homepage and both public preview pages include the same motion markup. Desktop Play/Pause toggled `aria-pressed` true/false and `is-motion-playing`; Play also worked in the 320 px source frame. Hidden/offscreen pause and reduced-motion reset are implemented in source but were not separately exercised in these browser checks. |
| Static application desktop review | Homepage and management workspace visually inspected at 1348 px document width. Photographs loaded and no horizontal overflow was observed. |
| Static application mobile review | Homepage and booking inspected through `responsive-review.html` in 375 px and 320 px outer-width iframes (360 px and 305 px content widths because of the scrollbar). No horizontal overflow was measured at the 320 px frame size. |
| Inline preview review | Separately checked the original logo, fonts and real photographs, Home and Booking screens, and mobile menu opening/Escape dismissal. The image loaded and no horizontal overflow was measured at 305 px content width. Hero motion changed the photograph's transform while running and entered the paused state when paused. |
| Browser verification boundary | These were static application/inline-preview checks. They do not establish PHP execution, backend acceptance, authentication, persistence or database correctness. Earlier green-preview results below remain historical only. |
| PHP lint and real backend flows | **Not run.** `php` is unavailable; this presentation change does not resolve the PHP/MySQL runtime verification gap. |

### Previous green CropWatch styling revision

These are retained historical results. They predate the latest original-brand and real-photo correction and must not be treated as its visual verification.

| Check | Recorded result |
| --- | --- |
| `node --check htdocs/assets/site.js` | **Passed.** Syntax check of the changed navigation script. |
| `npm run test:frontend` | **Passed: 12 tests** on the CropWatch revision. Covers Philippine date handling, durations, configurable windows/buffers, overlap, phone format and end times. |
| `npm run check:js` | **Passed** for all five configured asset scripts. |
| Static desktop visual review | Homepage, service bento, customer portal, management bookings, change requests, availability and sign-in inspected at a 1363 × 936 browser viewport (1348 px document width). |
| Narrow and tablet review | Homepage and booking inspected in 375 px and 320 px frames; sign-in and management at 320 px; public navigation at 801 px and 900 px. Content widths are 15 px narrower due to scrollbars. No horizontal document overflow measured in the inspected layouts. |
| Mobile interaction checks | Open menu and Escape close passed. Missing-occasion validation appeared; event step advanced to date/venue. A disconnected availability response stayed on step 2 and displayed an explicit error; no booking success was claimed. Mobile form appears before the summary. |
| Source/preview integrity | All local image/script/stylesheet references resolve; shared CSS/JS and new font/license files match between application and preview. Review of PHP diffs found presentation changes only; auth/CSRF/form fields and backend files were retained. |
| PHP and database verification | **Not run.** This styling revision does not remove the existing PHP/MySQL runtime verification gap. |

### Baseline before the CropWatch styling revision

These results were recorded for the earlier navy/cobalt design. They remain useful history, but they do not establish the visual correctness of subsequently changed layouts. Repeat affected checks on the current files; record the revision and results separately.

| Check | Recorded result |
| --- | --- |
| `npm run test:frontend` | **Passed: 12 tests.** Covers Philippine date handling, date/time validation, configurable window/duration, overlap boundaries, setup/teardown buffers, nonblocking cancelled records, phone format and end-time formatting. |
| `npm run check:js` | **Passed.** JavaScript syntax checks for the five configured asset scripts. |
| PHP lint | **NOT RUN — PHP unavailable in this environment.** |
| `tests/backend-smoke.php` | **NOT RUN — PHP/MySQL unavailable in this environment.** |
| Static desktop visual review | Homepage, login, booking wizard, customer portal, staff request-review and admin availability pages visually inspected. These were static previews, not pages executed by PHP. |
| Static narrow-layout review | Homepage and booking previews inspected in 375 px and 320 px iframes. Their client layout widths were 360 px and 305 px respectively because of a 15 px scrollbar. No horizontal overflow was observed in those inspected views. |
| Static interaction checks | Mobile menu opened and closed with Escape; missing-occasion validation appeared; wizard stage 1→2 worked; an unavailable-server error blocked further advancement instead of claiming availability. No persistence, authentication or server authorization was verified by these checks. |
| End-to-end PHP/MySQL browser flows | **Not established by the frontend checks.** Still required before claiming the system works end to end. |

`tests/backend-smoke.php` is supplied for real MySQL integration checks. It covers additive/repeated migration, local identities, field validation, booking/availability conflicts, role and ownership boundaries, blocks, change/cancel review, stale revisions, history, rate limits and CSRF helpers. The runner requires `pdo_mysql` and `iconv`; it creates and drops a new disposable database and refuses an existing database or a name outside `echoshot_test_…`.

Example, after configuring a local test service:

```sh
ECHOSHOT_TEST_DB=echoshot_test_codex_20261128 php tests/backend-smoke.php
```

Choose a new name if the example database already exists. Use the documented `ECHOSHOT_TEST_DB_HOST/PORT/USER/PASSWORD` environment overrides where needed. Do not use production data.

## Decisions awaiting owner confirmation

| Topic | Current provisional implementation | Missing decision |
| --- | --- | --- |
| Packages and prices | Only `custom` is published. Legacy `essentials`, `celebration` and `full-frame` identifiers remain readable. | Final names, event rates, duration/inclusions, travel fees, approved text and photographs. The questionnaire's ₱99 starting price is not an event-package rate. |
| Timing | Philippine time; 09:00–22:00; whole-hour duration 1–5 hours. | Actual hours, duration choices, overnight/multi-day policy and lead time. |
| Conflicts | Pending and confirmed bookings block; zero setup/teardown buffers. | Which states reserve time, buffers, pending-request expiry and any capacity policy. |
| Delegation | Staff review/manage bookings and requests; admins control blocks and roles. | Exact staff authority and review/approval policy. |
| Identity | Local email/password default; configured OAuth optional; no merging by email. | Operational account recovery and any future verified linking flow, if needed. Neither is implemented as an implicit email match. |
| Public content | No invented catalogue, testimonials or client counts; attributed real stock photographs under documented licences. | Approved contact/coverage details and final owner choice of portfolio/business imagery. |
| Acceptance | Proposed development sizes and checks, not signed approval. | Final agreed test sizes, stakeholder acceptance and unresolved SRS decisions. |

The configuration defaults live in `htdocs/includes/config.example.php` and the hosting example; private overrides belong in `config.local.php`. These decisions are mapped to ID-001–007 in the requirements brief. They may be revised with evidence; their inclusion is not owner approval.

The [owner questions](project-documents/REQUIREMENTS.md#questions-for-the-owner) are ready for review. The loopback preview shows three working rates recovered from `htdocs/assets/booking.js` inside `reference/EchoShot_Free_Hosting_Updated.zip`: The Essentials at ₱2,499 for 2 hours, Celebration at ₱3,499 for 3 hours and Full Frame at ₱4,499 for 4 hours. The ignored `config.local.php` enables these reference rates for local review. The page directs users to request a quote for final pricing and inclusions. Event submissions use the custom-quote flow. The questionnaire's ₱99 photo price is tracked as a separate owner question.

The working schedule and role split were retained for the prototype. The schedule permits one event per slot between 09:00 and 22:00 Philippine time, with 1–5 whole hours, zero buffers and Pending and Confirmed holding time. There is no automatic expiry or minimum lead time beyond a future start. Staff and admins can confirm or reject a pending booking and review customer change or cancellation requests. Admins can also directly cancel or complete a confirmed booking, manage unavailable periods and assign roles.

Chrome verified that the draft panel fits at 320 × 780 and 1440 × 900 and that the quote link still opens booking. A separate server configured with a non-loopback app URL hid the draft rates. PHP lint for the changed PHP files, 12 frontend tests, the JavaScript syntax checks and 45 disposable-database assertions passed.

## Missing sources and next work

The separately referenced **LW6 Interactive Low-Fidelity Prototype** and **LW7 Complete UML Design Set** were not found in the recovered documents or targeted title/content searches. The SRS includes some supporting figures, including a use-case figure; that does not establish recovery of either complete deliverable. No live database dump, deployment secrets, full owner-approved catalogue or verified final acceptance-test record was recovered.

The local PHP/MariaDB, browser and migration checks are complete for the cases recorded above. Before a public release, confirm the owner decisions and agree on stakeholder acceptance criteria. Optional OAuth requires provider configuration and testing if selected.
