# Test Suite Notes

Pre-existing failures and quirks in the Pest 4 suite. Knowing these
in advance prevents chasing red herrings during refactors.

## Test Configuration

- Framework: Pest 4
- Database: sqlite `:memory:` (config in `phpunit.xml` / `tests/Pest.php`)
- `RefreshDatabase` trait is used widely
- Browser tests: `tests/Browser/`, run separately via
  `composer test:browser`
- Frontend unit: `bun run test:unit` (Vitest)

## Pre-Existing Failures (not introduced by refactors)

### `tests/Feature/Commerce/ObserverEventDispatchTest.php`

Multiple `QueryException: no such table: brokers` / `offers` failures
because factories reach for tables that the in-memory sqlite
migration set never builds. Symptom:

```
SQLSTATE[HY000]: General error: 1 no such table: brokers
SQLSTATE[HY000]: General error: 1 no such table: offers
```

**Status:** Pre-existing, unrelated to model renames. Ignore when
validating a refactor.

### `tests/Feature/ExampleTest.php`

```
Expected response status code [200] but received 302.
```

The root `/` route redirects to login (auth middleware). The test
assumes an unauthenticated user can hit `/`, which is no longer true.

**Status:** Pre-existing. The test was likely written before the
auth middleware was added.

## What to Do for a Rename / Refactor

1. After the change, run:

    ```bash
    php artisan test --compact
    ```

2. Compare failures to the baseline list above.
3. If a new failure appears, fix it.
4. If a failure matches the baseline, ignore it.
5. **Do not** run the full suite and treat red as "I broke it" — the
   baseline is already red on `main`.

## Targeted Test Runs

For a model rename, the most relevant tests are:

- `tests/Feature/Commerce/...` (skip — pre-existing red)
- `tests/Feature/Water/...` (closest model-shape sibling)
- `tests/Unit/...` (unit tests are unaffected by trait renames)

## Useful Commands

```bash
# All tests, compact output
php artisan test --compact

# One file
php artisan test --compact tests/Feature/Water/CreateTest.php

# Filter by name
php artisan test --compact --filter=water

# Pest browser
composer test:browser

# Frontend unit
bun run test:unit

# Static analysis
vendor/bin/phpstan analyze --memory-limit=2G
```

## Coverage Reports

`phpunit.xml` should be checked for `coverage` configuration if you
need to verify what is exercised. The project does not enforce
coverage thresholds in CI as of the last-known config.
