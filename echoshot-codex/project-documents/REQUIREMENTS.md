# EchoShot requirements for Codex continuation

Prepared: November 28, 2026. This is a working interpretation of the recovered project documents, with later user instructions recorded separately. It is not a replacement for the original SRS or evidence of stakeholder approval.

## Read these first

| Document | Role in this project | Useful pages |
| --- | --- | --- |
| [Formal SRS](originals/CSC_106_Formal_SRS_Template_EchoShot.pdf) | Main behavior, data and acceptance baseline; labeled **Initial Draft** | Scope 4-5; stories 9; FRs 11-14; NFRs 15-16; UI 17; data 18-20; decisions 21-24 |
| [Stakeholder Requirements Catalog](originals/F-LW4_Stakeholder_Requirements_Catalog_EchoShot.pdf) | Needs, revisions and requirement lineage | FRs 3; NFRs 4; revisions 5-6; validation 7-8 |
| [Business Owner Questionnaire](originals/EchoShot_Business_Owner_Questionnaire.docx) | Original interview evidence; five rendered pages | Services 1; current process 2; form needs 3; management/statuses 4; online requests 5 |
| [Project Charter](originals/F-LW1_Project_Charter_Template_EchoShot.pdf) | Problem, scope, exclusions and deliverable | 1-2 |
| [Process Model Comparison](originals/F-LW3_Process_Model_Comparison_Methodology_EchoShot.pdf) | Selects the Incremental Model | 1-2 |
| [SDLC Phase Matrix](originals/F-LW2_SDLC_Phase_Matrix_EchoShot.pdf) | Planned activities, deliverables, responsibilities and evidence | 1-2 |
| [Ethics Agreement](originals/F-LW1a_Software_Engineering_Ethics_Agreement_EchoShot.pdf) | Honest evidence, privacy, licensing and attribution commitments | 1 |

All originals are unchanged. The `extracted/` directory contains readable text with physical PDF page markers, plus the complete recovered five-page Word text. Use an original document when its figure, signature field, visual layout or table meaning matters. Text extraction does not recreate embedded images. The machine-readable requirement register is [requirements.json](requirements.json).

## Project intent and scope

EchoShot is a web-based booking system for one mobile photobooth business. It centralizes service information, customer booking requests, availability, booking decisions, and current/past reservations. “Mobile photobooth” describes the service; responsive web use is required, while a dedicated mobile application is outside the initial scope. The expected deliverable is a functional semester-project prototype. Sources: Charter pp.1-2; SRS pp.4-5, 10, 17-18.

The documents did not mandate a programming language. Later chats chose PHP/MySQL, XAMPP and VS Code. The current continuation source is the latest recovered PHP/MySQL hosting package. The Node/React/Cloudflare prototype is a separate earlier implementation and must not be merged into PHP as if it were the same runtime or database.

## Original baseline and later directions

| Item | Source and interpretation |
| --- | --- |
| Owner-only management | Original SRS pp.13-16 describes one owner. |
| Customer, staff and admin roles | Later November 6 chats explicitly authorized customer My Bookings, staff booking management and admin-only role management. Preserve this later user direction and document it as a scope evolution. |
| Google/Facebook sign-in | Later source packages include OAuth routes/configuration examples; their existence does not prove providers are configured or sign-in works. Social integrations were not part of the original SRS baseline. |
| Email/SMS/Messenger notices | Owner preferences appear in the questionnaire, but the revised catalog and SRS expressly make external notification channels optional. Website status visibility is core. |
| New visual design | The November 28 request authorizes a complete redesign. Earlier glass/bento styling is historical preference, not a required SRS layout. Core information and access rules still apply. |

## Actors and boundaries

| Actor | Required/authorized actions | Boundary |
| --- | --- | --- |
| Public visitor | Read published service information and reach the booking flow. | No private booking/customer records. |
| Customer | Submit complete requests; securely view own bookings; submit cancellation/change requests. | Cannot act on another customer's records or perform management actions. |
| Staff | Manage bookings under the later authorized role model. | No user-role management; any broader delegation must be explicit. |
| Owner/administrator | Manage bookings, unavailable periods and, under the later update, user roles. | Keep protections against self-demotion/final-admin removal from the shipped update. |

The original availability requirement is owner-managed. Delegating availability administration to staff is not established by the documents. API authorization must enforce the same boundary as the visible controls.

## Required booking data

| Field | Baseline rule |
| --- | --- |
| Customer name | Required; nonblank. |
| Contact number | Required; validate against a documented accepted format. |
| Event type | Required in the final form design. Owner serves weddings, birthdays, debuts, corporate and school events. |
| Event date, start and end | Valid; end follows start unless an explicitly supported date-crossing policy applies. |
| Venue/location | Required; nonblank. |
| Requested duration | Required; must agree with the selected schedule and duration rules. |
| Package or custom request | A valid predefined package or nonblank custom-service request is required. |

Sources: SRS pp.12, 19-20; Questionnaire pp.2-3. Email may be used by the chosen authentication design but is not a substitute for the required contact number. Number of guests was not selected as a required booking field in the questionnaire.

## Functional requirements and acceptance criteria

Priorities below are copied from the SRS register on p.11. LW4 uses the matching legacy IDs FR-01 to FR-06.

### FR-001 - Customer booking submission

**Priority:** High. **Source:** SRS pp.11, 12, 19, 20.

Validate contact and event details and persist a valid booking with Pending status before displaying success.

1. A complete valid submission creates exactly one corresponding persistent booking with a unique identifier and Pending status.
2. Missing or invalid name, contact number, event type/date/start/end, venue, duration, or package/custom request produces field-specific feedback and no successful booking.
3. End follows start unless an explicit date-crossing policy is supported; duration agrees with the selected schedule.
4. Applicable schedule checks run server-side before saving; client validation alone is insufficient.
5. Storage failures do not display a successful-submission message or booking confirmation.

**Unresolved or requiring confirmation:** Accepted phone-number format; Date-crossing and duration rules; Detailed conflict policy.

### FR-002 - Service and package information

**Priority:** Medium. **Source:** SRS pp.11, 12, 19, 20.

Show owner-supplied or owner-approved service descriptions, prices, package information and available images before booking.

1. Visitors can read service/package information before submitting a booking.
2. Displayed package descriptions, prices and images can be traced to approved business content.
3. Unknown package information is not presented as confirmed; absent images receive an honest fallback without broken-image success states.
4. The interface supports both a defined package and a custom-service request where the selected service is not a predefined package.

**Unresolved or requiring confirmation:** Final package names, inclusions and event prices; Approved imagery and publication rights; Final business contact details.

### FR-003 - Availability and conflict management

**Priority:** High. **Source:** SRS pp.11, 13, 19, 20, 21.

Persist owner-created unavailable periods and compare booking intervals with unavailable periods and applicable existing bookings.

1. The authorized owner can create, update and remove unavailable periods; changed periods remain correct after reload.
2. Invalid periods with end at or before start are rejected.
3. Tests cover overlap and non-overlap with an existing booking and with an owner-defined unavailable period.
4. The backend prevents conflicting submissions according to the documented policy, including direct requests that bypass the user interface.
5. When availability cannot be checked, the interface reports that state and does not assert that the period is available or confirmed.

**Unresolved or requiring confirmation:** Blocking booking statuses; Overlap boundaries and simultaneous-booking capacity; Setup, teardown and travel buffers; Date-crossing treatment.

### FR-004 - Owner dashboard and booking records

**Priority:** High. **Source:** SRS pp.11, 13, 17, 20.

Provide protected access to current and historical bookings, record details, search and filtering.

1. An authenticated authorized manager can find current and previous reservations and inspect their saved details.
2. Search/filter controls match the supported date, customer, venue and status criteria; empty results show a clear empty state.
3. Unauthenticated visitors and ordinary customers cannot access management pages or actions through direct requests.
4. Management results show only records the authenticated role is allowed to access; role restrictions are enforced server-side.
5. Historical records remain available and are not erased when status changes.

**Unresolved or requiring confirmation:** Any further delegation beyond the later staff/admin arrangement; Approved retention policy.

### FR-005 - Booking decisions and status management

**Priority:** High. **Source:** SRS pp.11, 14, 20, 21, 24.

Validate permitted booking transitions and persist the resulting status without corrupting other booking information.

1. Supported business status labels are Pending, Approved/Confirmed, Rejected, Cancelled and Completed; any internal mapping is documented.
2. Each permitted transition is enforced by the backend and is reflected after the record is reloaded.
3. An invalid transition is rejected while preserving the previous status and unrelated fields.
4. A failed save does not claim success or display an unsaved new status as final.
5. Authorization is checked for each status-changing request, not just when rendering the dashboard.

**Unresolved or requiring confirmation:** Owner-approved transition table; When cancellation or completion is permitted; Who reviews and accepts customer requests.

### FR-006 - Customer status and change/cancellation requests

**Priority:** Medium. **Source:** SRS pp.11, 14, 17, 19, 20, 22, 24.

Verify access to the customer's own booking, display its current status and persist change or cancellation requests linked to that booking.

1. A verified customer can retrieve their own booking status and permitted details.
2. Another customer and an unverified visitor cannot retrieve protected details or create requests for that booking.
3. A valid cancellation/change submission creates a persistent request with request type, details, time, status and the correct booking relationship.
4. Submitting a request does not directly modify or cancel the booking unless a separately approved workflow allows it.
5. Request-save failures and invalid requests show useful feedback without falsely indicating that the request was saved.

**Unresolved or requiring confirmation:** Final customer-access method in the SRS baseline; later chats selected account-based My Bookings; Owner-approved request review and resolution workflow; Optional notification channels.

## Nonfunctional requirements and acceptance criteria

These are required quality gates. The SRS does not assign them High/Medium priorities, so none are invented here.

### NFR-001 - Protected management access

**Source:** SRS pp.15.

Block every tested unauthorized attempt to access protected management pages and actions.

1. Direct unauthenticated dashboard/action requests are rejected.
2. Ordinary customers cannot perform manager actions by changing an identifier, hidden field, URL or request body.
3. Staff cannot use admin-only user-management operations.
4. Role and resource ownership are verified on the server for every protected action.

### NFR-002 - Customer information privacy

**Source:** SRS pp.15, 16.

Expose customer contact information and private booking data only through authorized functions and access.

1. Public responses do not expose private booking/customer records.
2. Customer A cannot read, modify or submit a request for Customer B's booking.
3. Availability output contains only the information needed to communicate availability, not customer contact or booking notes.
4. All defined unauthorized access-control test cases are blocked.

### NFR-003 - Responsive and usable interface

**Source:** SRS pp.15, 16, 22, 24.

Keep navigation, forms, booking information and controls readable and usable without unintended horizontal overflow at the documented test sizes.

1. Record the actual desktop and mobile viewport sizes used for tests.
2. Customer and management pages retain all necessary fields, labels, information and controls at every test size.
3. No unintended horizontal page overflow occurs.
4. Any discovered layout defect is corrected and retested; results are recorded honestly.

### NFR-004 - Booking data integrity

**Source:** SRS pp.15, 16, 20.

Preserve saved booking information and valid status updates across save/retrieve operations.

1. Create, save and reload a booking; all expected details match.
2. Update a permitted field or status, reload and compare the result with the expected record.
3. Unrelated booking fields and historical records remain unchanged.
4. A failed or invalid update preserves the prior valid state.

## Business decisions still not established by the recovered baseline

| Decision | What is known | How development should handle it |
| --- | --- | --- |
| Overlap policy | Conflicts and unavailable periods must be checked. Blocking statuses, boundary treatment and simultaneous-service capacity are unconfirmed. | Keep any implementation default explicit and configurable; do not describe it as owner-approved. Test overlap, adjacent boundaries and competing submissions. |
| Setup/teardown/travel time | The SRS explicitly leaves setup and teardown treatment open. | Do not invent a required buffer. Record any provisional default separately. |
| Duration and overnight/multi-day events | Questionnaire/charter allow duration based on customer need, including hours or days; exact date-crossing rules remain open. | Do not silently truncate an overnight event or publish arbitrary duration limits as business policy. |
| Status transitions | Labels are Pending, Approved/Confirmed, Rejected, Cancelled and Completed. | Maintain an explicit server-side transition map. Mark the chosen map as a development decision until confirmed. |
| Customer change/cancellation review | A request is distinct from the actual booking change. | Persist the request and review outcome. Do not silently perform a cancellation/reschedule on submission. |
| Customer access | The SRS leaves the mechanism open; later chats select accounts/My Bookings. | Retain account-based ownership and enforce it on the server. A reference alone must not expose private details. |
| Notification channels | Website status is core; external channels are optional. | Avoid promises of emails, text messages or Messenger delivery until enabled and verified. |
| Package content and prices | The owner must supply or approve published details. | Retain honest draft/quote-based handling where event-package data is missing. |
| Test viewports | Formal team-agreed sizes are pending. | Record actual development targets and results. A suggested test set such as 320, 390, 768, 1024 and 1440 px is a proposal, not a source requirement. |

Sources: SRS pp.10, 13-14, 19-24. Work can proceed with reversible, clearly recorded development decisions. This brief does not create new approval requirements for ordinary implementation choices already authorized by the user. It distinguishes implementation defaults from business-policy sign-off.

## Questions for the owner

**Pricing and inclusions** (Questionnaire Q3–5, Q7, Q16–17 and SRS AD-001)

1. What does the ₱99 starting price cover? Are the three shots, one hard copy, six edited photos and custom layout one offer or separate options? Where does that price apply?
2. Which event packages should customers see? For each package, confirm the name, price, included booth time, layouts, prints and digital copies.
3. What changes the price, including extra hours, venue or travel, and additional prints or layouts? Which requests should be quoted individually?

**Booking and review rules** (Questionnaire Q4, Q13–14, Q18, Q21, Q25 and SRS AD-002–003)

1. Which days and hours can customers book in Philippine time? What durations and increments do you accept? Are full-day, overnight or multi-day events allowed? How far ahead must customers book?
2. How many events can EchoShot serve at once? How much setup, teardown or travel time should the calendar reserve? Can bookings touch back to back?
3. Which statuses should hold a slot? If Pending holds a slot, how long should it hold and what happens when it expires?
4. When should a booking be confirmed, rejected, cancelled or marked completed? Which changes or cancellations need review, and what are the customer deadlines?

**Staff access** (Questionnaire Q19–20, SRS BR-005 and the later staff/admin scope)

1. The questionnaire selected owner-only management. Do you want a separate staff role for the working site?
2. If so, may staff see customer contacts and booking history, confirm or reject requests, and approve reschedules or cancellations? Which actions should they forward to the owner?
3. Who may directly edit or cancel a booking, mark it completed, block time on the calendar and manage account roles?

## Selected redesign implementation decisions

The implementation lead selected the following reversible defaults on November 28, 2026. They are recorded separately from source requirements and owner approvals. Their presence here describes the implementation decision; it does not claim that code or tests have already been completed.

| Decision | Selected behavior | Requirement traceability | Approval/verification limit |
| --- | --- | --- | --- |
| ID-001 | Preserve Pending and Confirmed as blocking statuses in the implementation. | FR-001, FR-003, FR-005 | Configurable provisional default; owner-approved conflict policy not recovered. |
| ID-002 | Preserve the current 09:00-22:00 booking window and 1-5 hour duration range as configurable provisional defaults. | FR-001, FR-003 | Existing implementation limits, not confirmed business rules; multi-day/overnight policy remains unresolved. |
| ID-003 | Use a zero setup/teardown buffer until a different policy is approved. | FR-003 | Explicit provisional default, not proof that the business needs no buffer. |
| ID-004 | Persist customer cancellation/change requests for manager review without automatically modifying the booking. | FR-005, FR-006, NFR-004 | Selected implementation behavior that respects the SRS request/mutation distinction; final business review rules still need confirmation. |
| ID-005 | Administrators control unavailable periods and user roles; staff can review/manage bookings. | FR-003, FR-004, FR-005, NFR-001, NFR-002 | Role boundary selected for redesign using the original owner-control baseline and later authorized staff/admin model. |
| ID-006 | Publish only custom requests until the owner approves the catalogue; remove invented event prices and promises while retaining draft package identifiers for backward compatibility. | FR-001, FR-002, NFR-004 | Interim content strategy. FR-002 package-publication acceptance remains dependent on approved owner content. |
| ID-007 | Use local email/password accounts by default with optional OAuth only when configured, so development does not require provider keys. | FR-004, FR-006, NFR-001, NFR-002 | Authentication implementation choice, not an original SRS technology requirement; still requires access-control and authentication tests. |

When these defaults are exposed by the booking interface, communicate the actual supported options without portraying them as owner-approved policy. Keep the defaults centrally configurable. Do not silently discard or rewrite existing saved package identifiers when changing the public catalogue. Test migrations/updates against existing records.

**FR-002 acceptance remains conditional:** honest custom-request-only content avoids false package claims, but it does not supply the missing owner-approved catalogue, event prices or photo permissions. Record that content dependency in the handoff and test results.

## Public-content safeguards

- The questionnaire mentions three picture shots with one hard copy, a layout with six edited photos, custom layouts, and a starting price of 99 pesos (pp.1-2). That evidence does not establish an event-package price, included event duration, travel fee or other package inclusion.
- Do not invent package names/prices as confirmed offerings, business addresses, phone numbers, service coverage, testimonials, awards, client counts or booking totals.
- Do not describe stock/demo imagery as actual EchoShot client work without evidence. Existing image files must have their intended use and rights checked before public release.
- “Request received” is not “Booking confirmed.” Display success only after persistence; display the actual saved state.
- “Availability could not be checked” must not become “Available.”
- A screenshot or plan is not evidence that a feature works. Record actual test results and remaining limitations.

## Explicit exclusions from the initial project

Online payments/payment gateways; automatic contracts; advanced financial reporting; multiple branches; direct social-media integration; automatic external email/SMS/Messenger notifications unless separately approved and feasible; a dedicated mobile app; direct control of photobooth hardware. Sources: Charter p.1; SRS pp.5, 10, 17-18, 22. Later OAuth scaffolding does not authorize unrelated social-media features.

## Suggested screen structure for the redesign

This is an implementation proposal based on the required interfaces, not a newly approved SRS layout:

1. Public home with concise service information and a clear booking entry point.
2. Service/package information, with custom-request support and owner-approved content.
3. A readable booking flow covering event/schedule, service/contact details and review; preserve entered values on recoverable errors.
4. Sign-in and customer My Bookings with status/detail views and separately tracked requests.
5. Protected booking workspace with search, filters, current/history views and permitted actions.
6. Owner availability management and admin-only user management.
7. Consistent loading, empty, error and success states that accurately reflect saved data.

Sources for required screen capabilities: SRS p.17. Clear labels, readable text, consistent navigation and feedback are required. Additional accessibility details are sound implementation choices; do not falsely attribute unspecified pixel sizes or exact animations to the SRS.

## Documentation and evidence that must remain honest

- The SRS is marked Initial Draft. FR-006 is pending stakeholder confirmation and NFR-003 is pending team review in its status register (p.24).
- The owner questionnaire acknowledgement/signature/date fields are blank; it is not a formally signed acknowledgement (SRS p.25).
- The charter header uses 2026 while its sign-off dates show 2025. Preserve the original and flag the inconsistency rather than silently changing source evidence.
- The SDLC matrix lists planned evidence; it does not demonstrate completion of testing/deployment.
- Separate LW6 interactive low-fidelity prototype and LW7 complete UML design-set files are referenced but were not among the seven recovered originals. The SRS contains supporting figures, including a use-case figure, but should not be labeled a complete substitute for those deliverables.
- No live production database dump, deployment credentials, provider secrets, complete owner-approved package catalog or verified final acceptance-test record was recovered with these documents.
- Keep a traceable implementation/test map for FR-001 through FR-006 and NFR-001 through NFR-004. New business requirements should record the affected IDs, reason, source, impact and decision (SRS p.24).

## Completion evidence for the next Codex session

Record which requirement tests ran, on what environment, the actual result and any remaining configuration. At minimum exercise a valid booking save/reload, required-field errors, conflict and unavailable-period handling, authorized/unauthorized management access, customer isolation, permitted/invalid status changes, customer-request persistence without immediate mutation, and responsive customer/management screens. Do not mark a requirement complete solely because its UI exists.
