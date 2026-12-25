# AGENTS.md

Guidance for coding agents working on this repository.

## Project

`kenny1911/doctrine-views-sync` is a PHP library for synchronizing, listing, inspecting, and dropping database views
in Doctrine-based projects. It uses Doctrine DBAL for database access and Symfony Console for CLI commands.

Key versions:

- PHP 8.1+
- Doctrine DBAL `^3.6 || ^4.0`
- Symfony Console `^6.4 || ^7.4 || ^8.0`

## Development commands

Run from the repository root:

```bash
composer test          # Testo test suite
composer psalm -- --no-cache
composer cs-check      # Check coding style
composer cs-fix        # Fix coding style
composer checks        # cs-check + test + psalm + require-checker + unused checker
```

Tests use SQLite in-memory by default (`pdo-sqlite://:memory:`). To run against another database, set `DATABASE_URL`:

```bash
DATABASE_URL='pdo-pgsql://postgres:123@localhost:5432/views-sync' composer test
```

`ci/docker-compose.yml` contains database services, `ci/test-multi-db.sh` runs the suite against multiple
databases, and `ci/check-multiply-versions.sh` checks dependency version combinations.

Before finishing a change, run at least `composer test`, `composer psalm -- --no-cache`, and `composer cs-check`
(or `composer checks`).

## Architecture

- `src/Schema/View.php` is the canonical view value object. It must not extend or depend on
  `Doctrine\DBAL\Schema\View`. It stores name/namespace, SQL, and dependencies, and knows how to quote its name
  for a DBAL platform. Do not change its public API or behavior unless explicitly requested.
- `src/ViewsProvider.php` and `src/ViewsProvider/*` produce views. Providers may still return legacy
  `Doctrine\DBAL\Schema\View` for backward compatibility, but this is deprecated.
  `TopologicalSortViewsProvider` normalizes legacy views to `Schema\View` and emits an `E_USER_DEPRECATED` warning.
- `src/ViewsSync.php` orchestrates create/drop/sync. It executes DDL directly:
  `platform->getCreateViewSQL()` / `platform->getDropViewSQL()` via `Connection::executeStatement()`.
  Do not reintroduce `AbstractSchemaManager::createView()` / `dropView()`.
  DDL is wrapped in a transaction except on MySQL and Oracle platforms, where DDL implicitly commits.
- `src/Metadata/MetadataStorage.php` and `TableMetadataStorage.php` persist metadata needed for dropping views.
  The table stores `view_name` and base64-encoded serialized `View` in `data`. The storage remains backward
  compatible with legacy serialized `Doctrine\DBAL\Schema\View` values and the old custom View subclass format.
- `src/Console/*` contains Symfony Console commands. `BaseCommand` provides access to `ViewsSync` and view helpers.
- `src/ViewsSyncFactory.php` creates `ViewsSync` from a connection registry and service locators.
- `src/functions.php` provides an internal `iterator_to_array()` polyfill/helper; prefer the namespaced function
  inside `src` and tests where applicable.

Public API classes/methods are marked with `@api`. Internal classes use `@internal` and
`@psalm-internal Kenny1911\DoctrineViewsSync` (or the test namespace equivalent).

## Coding conventions

- Use `declare(strict_types=1);` in every PHP file.
- Keep classes `final` where possible and use constructor property promotion/readonly properties.
- Follow PHP-CS-Fixer config (`: ` spacing, Yoda comparisons, class visibility fixer). Do not manually fight
  `composer cs-fix`; run it after edits.
- Keep PHP 8.1 compatibility in `src` and `tests` (do not use syntax that requires newer PHP versions).
- Match existing style: Symfony/Doctrine types where appropriate, `\sprintf`, fully qualified global functions
  only when needed, `#[Override]` on overridden interface methods.
- Psalm runs at error level 1 for `src` and `tests`. Add precise PHPDoc generics/types when needed rather than
  suppressing issues without reason.
- Tests are written with Testo (`#[Test]`, `Assert::*`, datasets via `#[DataSet]`, `Expect::*`). Test classes in
  `tests/` may suppress `MissingConstructor` as in existing tests.

## Backward compatibility

- Preserve compatibility with Doctrine DBAL 3.6+ and 4.x.
- Legacy `Doctrine\DBAL\Schema\View` inputs from `ViewsProvider` must still work and trigger a deprecation
  warning (`E_USER_DEPRECATED`).
- Legacy serialized metadata must remain readable by `TableMetadataStorage`.
- Prefer small, focused changes and keep commit messages in English.
