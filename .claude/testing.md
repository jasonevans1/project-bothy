# Testing Configuration

## Test Framework
Pest 5 with pest-plugin-laravel, on in-memory SQLite. `RefreshDatabase` is applied to all of `tests/Feature`.

## TDD Methodology
Each task follows strict Red → Green → Refactor:

1. Write a failing test for one requirement
2. Write the minimum code to pass
3. Refactor while tests stay green
4. Repeat for the next requirement

Do not commit. The orchestrator commits at the end.

## Commands
Run these on the host from the project root.

```bash
# Run all tests (parallel)
vendor/bin/pest --parallel

# Run all tests (sequential, for debugging failures)
vendor/bin/pest

# Run specific test file
vendor/bin/pest tests/Feature/Path/SomethingTest.php

# MySQL run on PHP 8.4, before finishing a plan and before each deploy
ddev exec env DB_CONNECTION=mysql DB_DATABASE=bothy_test vendor/bin/pest
```

## Parallel Execution
- **Default**: `vendor/bin/pest --parallel`
- While other workers are editing, run only your own test files and analyse only your own source files. Another task's half-written code may fail and isn't yours to fix.
- Never run the MySQL command at the same time as another MySQL run: they share one database.

## Test File Locations
- Unit: `tests/Unit/`
- Feature: `tests/Feature/{Domain}/`
- Acceptance scenarios: `tests/Acceptance/{Plan}/`, domain helpers in `tests/Acceptance/Support/`

## Acceptance Scenarios
Written by the `acceptance-spec-writer` agent at plan review, approved by the human, then locked by `acceptance-lock` before implementation (`.claude/hooks/acceptance-specs.php`). Locked files cannot be edited by agents until the plan is `completed`.

```bash
# Run one plan's scenarios
vendor/bin/pest tests/Acceptance/{Plan}

# Task-level runs exclude scenarios that are still red by design
vendor/bin/pest --parallel --exclude-testsuite=Acceptance
```

The full suite (`vendor/bin/pest --parallel`) includes the scenarios and `tests/Feature/AcceptanceSpecsTest.php`, so a plan cannot commit until its scenarios pass and its locked files are unchanged. Scenarios are in addition to the one-test-per-AC feature tests, not a replacement.

## Coverage Requirements
- Every acceptance criterion in a spec has exactly one test whose name starts with its number, e.g. `test('AC7: login link is emailed and expires in 15 minutes')`
- Edge cases get ordinary descriptive names
- No percentage target

## Test Conventions
- Use factories. `Member::factory()->organizer()->for($trip)`; the member's user is `$member->user`.
- `Notification::fake()` for mail, `$this->travel()` for expiry.
- `$this->withoutDefer()` when asserting something that runs through `defer()`.
- Livewire: `Livewire::actingAs($user)->test(Component::class, [...])`.
- Never delete or weaken an existing test to make a change pass.
