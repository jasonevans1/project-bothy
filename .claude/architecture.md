# Architecture

Bothy is a private, invite-only trip planner: Laravel 13, Livewire 4, Flux UI, Tailwind 4. Product rules live in `CLAUDE.md`, `docs/PLAN.md` and `docs/specs/`. Read the spec before changing behavior.

## Directory Structure
- `app/Models/`: Eloquent models. Enum and date casts are also declared as `@property` so PHPStan sees them.
- `app/Enums/`: string-backed enums, stored as strings.
- `app/Policies/`: all access rules, resolved through `User::memberIn($tripId)`.
- `app/Actions/`: business operations, one class per operation with a `handle()` method.
- `app/Livewire/`: class-based components. Views in `resources/views/livewire/`.
- `app/Http/Controllers/`: only for plain links and forms that need no Livewire.
- `app/Notifications/`: mail.
- `resources/views/layouts/`: `app` (signed in) and `guest`.
- `tests/Unit/` (no app boot), `tests/Feature/` (by domain).

## Patterns Used
- **Class-based Livewire, never single-file (⚡) components.** PHPStan and mutation testing only cover `app/`.
- **Actions** hold writes and rules. Components validate, authorize, call an action, and render.
- No repositories, DTOs, service interfaces or event sourcing.

## Conventions
- Everything belongs to a trip. Start queries from `$trip->ideas()` and similar, never `Idea::query()`.
- **Every Livewire action calls `$this->authorize()`**, not just `mount()`: a member can be removed while a page is open.
- IDs that come from the browser are looked up through the trip relation (`$trip->members()->findOrFail($id)`).
- People are `member_id`. Removed members are soft-deleted; `trip->members()` excludes them.
- `TripIsolationTest` lists every policy ability. A new policy method must be added to `abilities()` there.
- `trip_id`, `created_by`, `role`, `status` and similar are not fillable. Set them through relations or as properties.
- Emails are lowercased and trimmed before every write and lookup (MySQL ignores case, SQLite doesn't).
- Times are stored in UTC. Display rules are in spec 05's notes.
- The database is MySQL in ddev and production, SQLite in tests: use nothing specific to either.
- Mobile first: every page works at 375px wide.

## Key Integrations
- Mail: Mailpit in ddev (`ddev launch -m`). No queue worker: mail is sent in-process, or after the response with `defer()`.
- CI: `laravel-factory` workflows (Pint, PHPStan level 7, Pest).
