# Project Structure

ClassFlow follows a conventional Laravel application layout. Filament provides the UI panels
only; business logic lives outside Filament classes.

## Folder structure

```text
app/
├── Actions/          (Students, Scheduling, Finance, created when needed)
├── Enums/
├── Filament/         (App and Platform resources, pages, widgets)
├── Http/             (Controllers, Middleware, Requests)
├── Models/
├── Policies/
├── Providers/
└── Support/Tenancy/
```

Folders are created only when they are needed. The tree above is a guide, not a checklist:
an empty `app/Actions` directory is not committed until the first action exists.

## Responsibilities

- `app/Actions` — single-purpose, invokable business operations, grouped by domain
  (`Students`, `Scheduling`, `Finance`, ...). An action performs one business task and can be
  called from Filament, HTTP controllers, jobs, or tests.
- `app/Enums` — native PHP enums for domain states (for example attendance status or payment
  status).
- `app/Filament` — Filament resources, pages, and widgets for the teacher (`App`) and
  platform (`Platform`) panels. This layer only renders forms and tables, validates input
  shape, and delegates to actions or services. It must not contain business rules.
- `app/Http` — controllers, middleware, and form requests for non-Filament endpoints.
- `app/Models` — Eloquent models, relationships, casts, scopes, and small accessors.
- `app/Policies` — authorization rules for models.
- `app/Providers` — framework and application service providers, including
  `App\Providers\Filament\AppPanelProvider` and `App\Providers\Filament\PlatformPanelProvider`.
- `app/Support/Tenancy` — tenancy infrastructure (resolving the current tenant, scoping
  queries, tenant-aware helpers) when multi-tenancy is implemented.

## Architecture principles

1. **Conventional Laravel app.** Use the framework's standard structure and conventions; do
   not introduce custom application skeletons.
2. **Filament is only the UI layer.** Filament resources, pages, and widgets orchestrate
   presentation and delegate all business logic elsewhere.
3. **Business logic lives outside Filament classes.** Put it in actions (and services where a
   coordinated operation does not fit a single action), so it is reusable and testable
   without the UI.
4. **No Repository pattern.** Eloquent models and query builders are the data access layer.
5. **No Modules package.** Domains are organised with folders and naming conventions, not a
   module framework.
6. **No separate frontend.** Blade, Livewire, and Filament are the UI; there is no SPA
   application to maintain.
7. **Multi-tenant from the start.** Anything that reads or writes tenant-owned data must be
   scoped to the current tenant; tenancy concerns belong in `app/Support/Tenancy` and in
   policies, not in Filament classes.

## Where business logic should live

| Concern                          | Location                                   |
| -------------------------------- | ------------------------------------------ |
| Create/update/delete a student   | `app/Actions/Students/...`                 |
| Schedule a lesson                | `app/Actions/Scheduling/...`               |
| Record attendance                | `app/Actions/Scheduling/...`               |
| Register a payment               | `app/Actions/Finance/...`                  |
| Status enums                     | `app/Enums`                                |
| Authorization                    | `app/Policies`                             |
| Tenant resolution and scoping    | `app/Support/Tenancy`                      |
| Forms, tables, and page layout   | `app/Filament`                             |

An action should be small, explicit about its input and output, and free of HTTP or Filament
types so it can be reused from any entry point.
