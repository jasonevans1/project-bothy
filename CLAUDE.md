# Bothy: Scotland 2028 Trip App

A private, invite-only web app for five people planning a summer 2028 trip to Scotland (plus a short Dublin leg). It's the single place to share the plan, collect ideas, rank them, decide what to do together or apart, and track bookings, deadlines and to-dos.

Full product plan: `docs/PLAN.md`. Acceptance specs: `docs/specs/`. Seed data: `docs/seed-data.md`.

## Stack
- Laravel (latest stable) + Livewire, using the Livewire starter kit / Flux UI
- MySQL
- Local: **ddev** (`ddev artisan`, `ddev composer`, `ddev npm`; mail goes to Mailpit at `ddev launch -m`)
- Production: Laravel Cloud, Flex 512 MiB app + MySQL Flex, at `scotland.jasonevans.xyz`
- File storage: S3-compatible disk (Laravel Cloud object storage in prod, `local`/`public` in dev)
- Tests: Pest. Every spec in `docs/specs/` gets feature tests that map 1:1 to its acceptance criteria.

## Commands
- `ddev start`, `ddev artisan migrate:fresh --seed`
- `ddev artisan test` (or `ddev exec vendor/bin/pest`)
- `ddev npm run dev` / `ddev npm run build`
- `ddev exec vendor/bin/pint` before committing

## Domain glossary
- **Trip**: the top-level container. Everything has a `trip_id`, so the app can host future trips too.
- **Member**: a user on a trip, with role `organizer` or `member` and a display color.
- **Idea**: something we might do (sight, activity, restaurant, tour, golf, day trip, distillery, shopping, other). Its status moves `proposed → shortlisted → planned → booked`, or `passed`.
- **Vote**: one member's interest in an idea, scored 0–3 (0 Skip, 1 Happy to go along, 2 Keen, 3 Must do). One per idea per member, and changeable.
- **Group score**: the sum of the votes. **Consensus**: every member voted and nobody scored 0.
- **Event**: a calendar item (trip, deadline, window, meeting, personal).
- **Todo**: a task with an optional assignee and due date.
- **Booking**: a flight, hotel, rental, golf, car, train, tour and so on. *(Phase 2.)*
- **Itinerary day / item / track**: day-by-day plan with parallel tracks for split activities. *(Phase 2.)*

## Rules and conventions
- **Auth is passwordless.** Magic links only, and no registration page. Users exist only through an organizer invite.
- Every query is scoped to the current trip, and members can only see trips they belong to. Enforce this with policies and test it.
- Only organizers can invite or remove members, or delete other people's content. Members can edit and delete their own ideas, comments and votes.
- **Never store** passport numbers, payment card numbers or government ID numbers. Booking confirmation codes are fine.
- Times are stored in UTC. They are displayed in the trip's **planning timezone** (default `America/Chicago`) before and after the trip, and in its **trip timezone** (default `Europe/London`) during it. Organizers can change both in trip settings; never hardcode either. The exact rule is in spec 05's notes. Deadlines are dates (all-day) unless they have a time.
- Money is stored as integer minor units plus a currency code (GBP/EUR/USD).
- Mobile-first: test at 375px width. The app will be used on phones in Scotland.
- Keep Livewire components small. Put business rules (scoring, consensus, status transitions) in plain PHP classes or actions with unit tests.
- Use the existing laravel-factory conventions for structure, linting and CI.

## Current phase
**Phase 1 (MVP):** auth and invites, trip home, ideas board, voting and the interest matrix, to-dos and deadlines. See `docs/specs/phase-1/`.
Do not build Phase 2+ features (bookings, itinerary, ICS, maps, costs) yet. Do keep the schema friendly to them.
