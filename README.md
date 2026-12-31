# Bothy

A private, invite-only web app for a small group planning a trip together. We're using it for five people going to Scotland, with a short Dublin leg, in summer 2028.

It's one place to share the plan, collect ideas, vote on them, decide what to do together or apart, and keep track of dates and to-dos.

**App:** [bothy.jasonevans.xyz](https://bothy.jasonevans.xyz). You need an invite from an organizer to log in.

## What it does

- **Trip home:** countdown, planning status, what needs your attention, a calendar and recent activity
- **Ideas:** sights, food, golf, day trips and more, with links, photos and comments
- **Voting:** everyone scores each idea from 0 (Skip) to 3 (Must do), and the matrix shows where the group agrees or might split up
- **To-dos and dates:** tasks with owners and due dates, plus deadlines, booking windows, meetings and personal plans
- **Invites and login:** emailed links only, with no passwords and no sign-up page

Bookings, a day-by-day itinerary and calendar feeds are planned for Phase 2. The roadmap is in [docs/PLAN.md](docs/PLAN.md).

## Built with

Laravel 13, Livewire 4, Flux UI, Tailwind CSS 4 and MySQL, tested with Pest. It's hosted on Laravel Cloud, and local development uses [ddev](https://ddev.com).

## Run it locally

You need ddev and a Docker provider.

```bash
git clone https://github.com/jasonevans1/project-bothy.git
cd project-bothy
cp .env.example .env
ddev start
ddev composer install
ddev npm install
ddev artisan key:generate
ddev artisan storage:link
ddev artisan migrate --seed
ddev npm run build
ddev launch
```

To log in, enter `jason@example.test` (the sample organizer), then open the login email in Mailpit with `ddev launch -m`.

To start again with fresh sample data, run `ddev artisan migrate:fresh --seed`. This deletes everything in your local database.

## Tests and checks

```bash
ddev exec vendor/bin/pest --parallel                                   # tests
ddev exec vendor/bin/pint                                              # code style
ddev exec vendor/bin/phpstan analyse --memory-limit=1G --no-progress   # static analysis
```

Tests use in-memory SQLite. Pull requests run the tests and code checks on GitHub Actions.

## Documentation

- [docs/PLAN.md](docs/PLAN.md): product plan, data model and roadmap
- [docs/specs/](docs/specs/): acceptance criteria for each feature, which the tests follow
- [CLAUDE.md](CLAUDE.md): glossary and project rules
