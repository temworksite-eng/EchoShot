# EchoShot — Codex working project

**Working revision: November 29, 2026 · PHP / MySQL · Original EchoShot branding + CropWatch layout**

This folder contains the EchoShot application, the seven recovered original project documents, requirement traceability, setup scripts, tests, and a disconnected visual preview. The selected UI/UX direction is **CropWatch's glass navigation and bento layout with EchoShot's original navy/peach/cream brand and Montserrat/Bebas Neue typography**. The homepage uses a sourced photograph, hero overview and looping event carousel. Continue development in Codex using this entire project.

## Start here

1. Open this entire folder in Codex.
2. Read [START-HERE.md](START-HERE.md) for the local setup.
3. Read [CURRENT_STATE.md](CURRENT_STATE.md) for what changed, what was verified, and what remains.
4. Use [CODEX_PROMPT.md](CODEX_PROMPT.md) to continue implementation and validation.
5. Review [project-documents/REQUIREMENTS.md](project-documents/REQUIREMENTS.md) alongside the original documents.
6. Read [docs/CROPWATCH_DESIGN_REFERENCE.md](docs/CROPWATCH_DESIGN_REFERENCE.md), then open [design-preview/index.html](design-preview/index.html) to review the local visual direction. The preview cannot sign in, check live availability, or save bookings.

## Source of truth

The latest recovered PHP/MySQL package, `EchoShot_Free_Hosting_Updated.zip`, was used as the baseline. A copy is preserved in `reference/` with its hash in `SOURCE_PROVENANCE.json`. No newer remote GitHub version was verified.

The application is in `htdocs/`. Only that directory is a web document root. Keep original project documents, setup files, test scripts, backups, and private credentials outside a public web root.

The code has been exercised locally with PHP and MariaDB. Owner decisions on pricing, scheduling and staff permissions remain open before release.

## Included material

| Location | Purpose |
| --- | --- |
| `htdocs/` | PHP pages/endpoints, shared components, local CSS/JS/fonts and images |
| `setup/` | Fresh database schemas, additive migration, configuration example |
| `tools/` | Guarded migration and first-administrator setup |
| `tests/` | Frontend tests and a disposable-database backend smoke test |
| `project-documents/originals/` | Six original PDFs and the owner questionnaire DOCX |
| `project-documents/extracted/` | Searchable text with page markers and original-file hashes |
| `project-documents/REQUIREMENTS.md` | Functional/nonfunctional requirements, gaps, and provisional decisions |
| `docs/CROPWATCH_DESIGN_REFERENCE.md` | Selected CropWatch design direction, reference evidence and its EchoShot mapping |
| `reference/IMPORTANT_LINKS.md` | Project, historical, setup, and official technical links |
| `reference/cropwatch/` | Selected CropWatch CSS excerpts, design tokens and recovered-source provenance |
| `reference/EchoShot_Links.csv` | All 30 previously recovered links |
| `reference/EchoShot_File_Inventory.csv` | Recovered-file inventory, including prior variants |
| `reference/EchoShot_Recovered_Chat_Summary.pdf` | Earlier chat summary and recovery context, preserved as historical evidence |
| `EchoShot_Codex_Handoff.pdf` | November 28 handoff with setup, design direction, decisions and references |
| `design-preview/` | Clearly labeled static design review, with no live backend |
| `reference/legacy-guides/` | Original setup instructions, preserved for history only |

## Validation evidence

- **12 frontend tests**, JavaScript syntax checks for five modules and PHP lint for 24 files passed.
- **45 backend assertions** passed on a disposable database. Separate checks exercised concurrent reservations, write rollback, additive migration of the recovered schema and first-administrator setup.
- **64 browser and CLI checks** passed for local customer, staff and admin flows. The tested widths ranged from 320 px to 1440 px.

See [CURRENT_STATE.md](CURRENT_STATE.md) for the test conditions and remaining acceptance decisions.
