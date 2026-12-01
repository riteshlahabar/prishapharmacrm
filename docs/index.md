# Prisha Pharma — Master Index

**need → doc → code path.** Open only the doc it names.

## Projects
| Code | Project | Repo | Stack |
|---|---|---|---|
| CRM | Panel + API | `prishapharmacrm` | Laravel 13, MySQL, Cuba |
| MR | Medical Rep app ✅ | `prishapharmamrapp` | Flutter |
| TC | Telecaller app ✅ | `prishapharmatellecallerapp` | Flutter |

## CRM modules — `app/Modules/<Name>/`
| Module | Status | Doc | Owns |
|---|---|---|---|
| Access · Auth | ✅ | `modules/{access,auth}.md` | roles, rights |
| Users | ✅ | `modules/users.md` | admin creates MR + TC |
| Regions | 🚫 retired | `modules/regions.md` | commented out, code intact |
| Persons | ✅ | `modules/persons.md` | clients (doctor, hospital) |
| ClientTypes | ✅ | `modules/client-types.md` | editable type master |
| Products | ✅ | `modules/products.md` | products, line items |
| Attendance | ✅ | `modules/attendance.md` | MR check-in/out |
| Visits | ✅ | `modules/visits.md` | entry, times, geo, photo |
| Calls | ✅ | `modules/calls.md` | call status + notes |
| Messages | ✅ | `modules/messages.md` | telecaller → MR |
| Dashboard · Reports | ✅ | `modules/{dashboard,reports}.md` | tiles, CSV |

## Where do I find…?
| Need | Go to |
|---|---|
| Phases, next | `roadmap.md` |
| Tests, factories | `testing.md` |
| Columns, relations | `schema.md` |
| SOLID, module rules | `conventions.md` |
| Visit photo · map | `visit-photos.md` |
| Client address lines | `client-address.md` |
| Import · export | `import-export.md` |
| Cuba markup, layout | `ui-cuba.md` |
| Logos · CSS · actions | `ui-{assets,brand,actions}.md` |
| Patches to Cuba | `ui-theme-patches.md` |
| Envelope, errors | `api/v1-common.md` |
| App login, endpoints | `api/v1-{auth,mr,telecaller}.md` |
| Clients · products from an app | `api/v1-{clients,products}*.md` |
| Permission names | `modules/access.md` |
| Base classes | `app/Core/` |
| 403 vs 404, policies | `authorization.md` |
| Module registry | `config/modules.php` |
| Older session log | `history/` |
