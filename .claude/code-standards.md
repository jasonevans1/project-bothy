# Code Standards

## Style Guide
Laravel Pint, `laravel` preset. PHPStan (Larastan) level 7 with no baseline: it must stay at 0 errors.

## Linting
```bash
# Check for issues
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G --no-progress

# Auto-fix style
vendor/bin/pint
```

## Pre-commit Checks
- Pint, PHPStan and the full test suite pass
- No `@phpstan-ignore`, no baseline, no inline `@var` to silence an error

## Naming Conventions
- Classes PascalCase; methods and variables camelCase; enum cases PascalCase with snake_case values
- Actions are verbs (`SendInvite`, `RemoveMember`); notifications are nouns (`LoginLink`)
- Routes are dotted names (`trips.members`); always use `route()`

## Rules
- Write the least code that meets the requirement. No interfaces with one implementation, no config for fixed values, no unrequested features.
- Use Laravel, Livewire and Flux features before writing your own. Add no packages.
- Parameter and return types everywhere. PHPDoc only for generics, array shapes, or a non-obvious why.
- No `env()` outside `config/`.
- PHP 8.4 syntax only: CI and ddev run 8.4 even if the host runs newer.
- Never log or store a plain token. Only its SHA-256 hash goes in the database.
- UI: Flux components, real `<label>`s, tap targets of at least 44px, no information carried by color alone.
