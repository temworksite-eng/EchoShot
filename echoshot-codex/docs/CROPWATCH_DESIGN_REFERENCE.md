# EchoShot design reference — CropWatch

**Selected by the user on November 28, 2026.**

> “I want it to look like CropWatch then we can migrate in Codex to start working on the EchoShot”

CropWatch is the chosen layout and interaction reference for EchoShot. The user's subsequent correction is authoritative:

> “Use the original Branding, Theme, and Colours then dont use AI images find in the internet and add a play motion hero section like the one in the CropWatch”

Use EchoShot's recovered navy/peach/cream theme, original camera mark, Montserrat wordmark/body and Bebas Neue headings. The first preview's green CropWatch palette and Manrope/League Gothic typography are superseded. Continuing in Codex means opening and developing this existing PHP/MySQL project; its runtime, database, authentication providers and deployment platform stay in scope as documented.

## Reference and evidence

The inspected design source is [CropWatch_2.1.1_Reviewed_Source.zip](https://chatgpt.com/library?file_id=libfile_cddc3c57ad6c81919b7c3196a1809439&account_id=9b26b789-30b1-4023-9827-7b5e9f7845b4), with recovered modification metadata of November 18, 2026. Its SHA-256 is `2b03da3e63fe9737c3c1cdcfabdb66922bb176911a9678e86b9fa368aed8202f`. The principal visual sources inside that archive are `crop-watch-system/public/assets/theme.css` and `crop-watch-system/public/assets/landing.css`.

Known project links are the [CropWatch website](https://cropwatch-caraga.onrender.com/) and [CropWatch repository](https://github.com/temworksite-eng/crop-watch-system). The live page showed **“Service Suspended”** during this check, and current repository contents could not be retrieved. The inspected archive is therefore a **dated recovered reference**, not proof of the current live website or latest commit. Selected [CSS excerpts](../reference/cropwatch/source-excerpts.css), [design tokens](../reference/cropwatch/design-tokens.json) and [source provenance](../reference/cropwatch/SOURCE_PROVENANCE.json) are included. The user's prior CropWatch/EchoShot directions also support liquid glass, bento layouts and compact mobile presentation.

| Observed in recovered CropWatch CSS | EchoShot application of the pattern |
| --- | --- |
| Warm canvas `#f7f6f0` (landing override `#f7f6f2`), ink `#17271e`, pine `#233e2e`, sage `#e2e9db` | Borrow the tonal hierarchy only. The latest user correction restores EchoShot cream `#faf7f2`, navy `#101a2e`, ink `#192338`, peach `#ffad77` and rust `#9a441f`. Exact tokens live in `htdocs/assets/site.css`. |
| Glass gradient `linear-gradient(146deg, #ffffffed, #f0f4e8c4)`, light border, inset highlight and soft shadow | Readable frosted navigation and rounded content cards. Forms and dense records need enough opacity to remain legible over their background. |
| Fixed floating header, rounded corners, scrolled blur/saturation and active navigation states | A consistent floating navigation treatment across public and authenticated pages, with content aligned to its width and safe spacing below it. |
| 21 px panel radius; larger rounded hero panels; mixed-width grids | Bento sections for services, next booking, review queues and schedule summaries. Use visual hierarchy to identify the next action. |
| Heathergreen / League Gothic heading stack; Conthic / Manrope / system body stack | Retain condensed/readable hierarchy using EchoShot's original Bebas Neue headings and Montserrat body/wordmark. Local font licences are bundled. |
| Image-backed hero and workspace banners; compact metrics and task panels | Use real sourced photography, never AI imagery. Retain creator, source and licence in `reference/IMAGE_CREDITS.md`; stock inspiration is not EchoShot portfolio evidence. |
| Compact dropdowns, 44 px navigation targets, responsive workspace grids | Touch-friendly account/navigation controls, concise mobile cards, readable field labels and no horizontal page overflow. |

The original CropWatch CSS uses different public/workspace header maximum widths. Later user directions requested matching widths. EchoShot should use one shared width appropriate to its own page system rather than reproduce that older mismatch. Small text in the reference is also not a requirement: retain at least 16 px body text and 14 px for regularly used labels/statuses in this project.

## Screen-by-screen direction

| Screen | Design and interaction priority |
| --- | --- |
| Public homepage | Floating glass navigation; an image-led rounded hero; clear service bento; one prominent booking action; a concise process and FAQ. Avoid fabricated prices, client counts or testimonials. |
| Booking | A focused three-step form with visible progress, persistent labels, precise availability feedback and an understandable review summary. Keep the active step ahead of decorative content on mobile. |
| Sign-in and registration | A compact glass account card with a photobooth visual; clear local sign-in fields and only configured OAuth options. Do not suggest unavailable authentication methods. |
| Customer portal | Put the next relevant booking and its current status first. Use compact records and readable history. Separate a requested change from the existing reservation. |
| Staff/admin workspace | Clear request-review and upcoming-event queues, readable schedule/records, concise filters and role-appropriate actions. Use useful summaries instead of decorative charts. |
| Mobile | Compact header and menu, comfortable tap targets, selective two-column cards where labels fit, full-width forms, and a short path to the primary action. Ensure sticky elements cannot obscure fields, errors or buttons. |

Use shared components and tokens so the pages feel like one product. Keep visible keyboard focus, selected states beyond color alone, meaningful loading/error states and reduced-motion support. Glass needs a solid-surface fallback where blur is unsupported. Animation may refine feedback, but must not hide information or play audio.

The local implementation uses Montserrat and Bebas Neue with bundled licences, the original camera mark, a shared 1200 px navigation/content width, EchoShot's navy/peach/cream palette and peach booking action. It applies the real-photo hero, rounded service bento and glass navigation to the existing pages. On mobile, the booking form precedes its summary and the sign-in photograph is removed at 560 px and below to shorten the flow. See `CURRENT_STATE.md` for the implementation and verification record.

## Motion reference and current behaviour

The local `CropWatch_Build16_Source.zip` shows the motion behavior in `public/index.html`, `public/assets/landing.css` and `public/assets/landing.js`. A still photograph renders first. A muted inline MP4 fades in and loops automatically. Playback pauses out of view or when the document is hidden. CropWatch’s `homepage-credits.txt` records that the background is animated from a rice-field photograph.

EchoShot uses the same still-to-motion transition with a silent loop showing a photobooth touchscreen and printer in use. The event overview and booking links stay still above the background. The poster stays visible if the video cannot play or the operating system requests reduced motion. The carousel beneath the hero supports pause by hover, focus, touch or Space, with a static list for reduced motion.

## Homepage overview

In the local CropWatch Build 16 source, the landing card explains the reporting steps to visitors and shows live metrics and workspace links after sign-in. The headline and primary actions also change by role. EchoShot applies that pattern to its booking flow. Visitors see the public hero and booking steps. Customers can start or track a booking. Staff get shortcuts to pending bookings and customer requests. Admins get shortcuts to user management and availability. Each signed-in view keeps its corresponding overview card.

The homepage navigation and footer use the same roles. Customers get My bookings, Services and FAQs, with New booking as the primary action. Staff and admins get Bookings, Requests and Availability. Review bookings opens the staff queue, and Manage users opens the admin account list. Signed-out visitors get the public links.

The signed-in homepage header includes an account disclosure inspired by the CropWatch profile menu. It shows the account name and role, links customers to My bookings and staff and admins to Dashboard, and submits sign-out through the existing session form. The avatar opens the same panel on narrow layouts.

The adjacent notification bell uses the recent-activity dropdown pattern from the recovered CropWatch Build 16 source. The homepage, My bookings, and all dashboard views share the bell and account menu. The badge shows unread activity for the signed-in account, and the menu refreshes automatically. Staff and admin shortcuts lead to the pending booking and customer request queues. Optional Web Push alerts can arrive after the EchoShot tab closes.

The bell’s **View all notifications** link opens a compact history with All and Unread filters and controls to mark, delete, or clear read alerts. Opening an alert marks that alert as read and goes to its authorized booking or request. Read status and deletion belong to the account. Changes update the bell and the history without reloading, including other open tabs in the same browser. Customers see their own status updates and request decisions. Staff and admins see submitted bookings, changes and cancellations, including requests they have already reviewed.

**Undo** appears after a delete or clear action and restores the alerts from that action with their original read status. The prompt stays visible while scrolling the inbox.

## EchoShot behavior remains governed by its documents

The visual reference does not change FR-001–006 or NFR-001–004. Save a booking as `pending` before reporting success. Customer changes and cancellations are requests awaiting authorized review; the existing booking stays in place until a decision is committed. Keep server-side ownership/role checks, CSRF protection, conflict rechecks, revision guards, transactions and history.

Keep the existing PHP/MySQL application, original documents and additive migration path. CropWatch's agriculture content, reporting workflow, user accounts, credentials, service configuration, Node/Express/Supabase application and APK are not part of this package. The selected direction does not add payments, mobile applications, external notifications or other excluded functionality.

Continue with the custom booking option until the owner approves event packages and prices. Scheduling, staff authority and publication rights remain the explicit provisional decisions listed in `CURRENT_STATE.md`; the design selection does not resolve them.

## Handoff and acceptance

The editable application is under `htdocs/`; `design-preview/` is a disconnected review snapshot. `CURRENT_STATE.md` records which visual changes are implemented and which checks actually ran. A static preview cannot establish working authentication, database persistence, authorization or calendar concurrency.

The next Codex session should finish and verify this selected direction on the real PHP/MySQL application, preserving the documented booking behavior. Review desktop and 320–430 px mobile layouts, keyboard navigation, menu dismissal, focus visibility, form errors, unavailable-server feedback and reduced motion. Record actual viewport sizes and outcomes. No screenshots are included as deliverables, and no deployment or live-data changes are authorized by this local continuation.
