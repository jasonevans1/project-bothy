# Claude Code kickoff prompts

Paste these into Claude Code one at a time from the project root. Don't start the next one until the previous one is green.

---

## 0. Orient (plan mode)
```
Read CLAUDE.md, docs/PLAN.md, docs/seed-data.md and every spec in docs/specs/phase-1/.
Don't write code yet. Give me:
1. The migration list for Phase 1 (tables, columns, indexes, FKs), keeping Phase 2 tables in mind but not creating them.
2. The models, policies, Livewire components and action classes you plan to create.
3. Any spec ambiguities or contradictions you want me to decide.
```

## 1. Foundation
```
Implement the Phase 1 schema, models, factories, policies (trip scoping) and seeders from docs/seed-data.md.
Write Pest tests proving a member of one trip cannot read or write another trip's data.
Run the full suite and Pint.
```

## 2–6. One spec per run (HCF acceptance loop)
```
Implement docs/specs/phase-1/01-auth-and-invites.md.
Write one Pest test per acceptance criterion, named after its AC number (e.g. "AC7: login link is emailed and expires in 15 minutes").
Write the tests first, then implement until they all pass. Run the full suite and Pint. Report each AC as pass/fail.
```
Repeat for 02-trip-home, 03-ideas-board, 04-voting-and-matrix and 05-todos-and-deadlines.

## 7. Deploy
```
Prepare for Laravel Cloud: production env var checklist, object storage disk config, mail driver config,
the scheduler entry for the daily reminder command, and an idempotent ProductionTripSeeder.
List anything I need to do by hand in the Cloud dashboard.
```
