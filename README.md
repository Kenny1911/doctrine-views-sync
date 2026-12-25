# Doctrine Views Sync

\[ English | [Русский](./README-RU.md) \]

**Doctrine Views Sync** is a lightweight utility for managing database views in Doctrine-based projects. It allows you
to **synchronize**, **drop**, **list**, and **inspect** views via console commands.

## Installation

Install the package via Composer:

```bash
composer require kenny1911/doctrine-views-sync
```

## Usage

The following console commands are available:

### List all views

```bash
php bin/console doctrine:views:list
```

Displays a formatted list of all views. Use `--plain` to output only view names, one per line:

```bash
php bin/console doctrine:views:list --plain
```

### Show view information

```bash
php bin/console doctrine:views:info <view>
```

Displays SQL and dependencies of the specified view. Additional options:

- `--sql` — output only SQL (use with `--plain` for unformatted SQL)
- `--dependencies` — output only the list of dependencies (use with `--plain` for an unformatted list)
- `--plain` — output without formatting; only valid together with `--sql` or `--dependencies`

### Show views dependency tree

```bash
php bin/console doctrine:views:tree
```

Displays the dependency tree of all views.

### Drop all views

```bash
php bin/console doctrine:views:drop
```

Drops all views in the database that are defined in your project.

### Synchronize views

```bash
php bin/console doctrine:views:sync
```

Synchronizes all views — recreates them based on the current application state.

## Requirements

- PHP >= 8.1
- Doctrine DBAL
- Symfony Console (if used outside of Symfony, additional setup may be required)

## Configuration

### Symfony Framework

Example Symfony configuration using a single Doctrine connection.

Basic service registration and command wiring:

```yaml
services:
  doctrine.views_provider:
    class: Kenny1911\DoctrineViewsSync\ViewsProvider\ChainViewsProvider
    arguments:
      - !tagged_iterator 'doctrine.views_provider'

  doctrine.views_sync.metadata_storage:
    class: Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage
    arguments:
      - '@doctrine.dbal.default_connection'

  doctrine.views_sync.factory:
    class: Kenny1911\DoctrineViewsSync\ViewsSyncFactory
    factory: [null, 'fromSingleConnection']
    arguments:
      - '@doctrine.dbal.default_connection'
      - '@doctrine.views_provider'
      - '@doctrine.views_sync.metadata_storage'

  Kenny1911\DoctrineViewsSync\Console\ViewsDropCommand:
    arguments:
      - '@doctrine.views_sync.factory'
    autoconfigure: true

  Kenny1911\DoctrineViewsSync\Console\ViewsSyncCommand:
    arguments:
      - '@doctrine.views_sync.factory'
    autoconfigure: true

  Kenny1911\DoctrineViewsSync\Console\ViewsListCommand:
    arguments:
      - '@doctrine.views_sync.factory'
    autoconfigure: true

  Kenny1911\DoctrineViewsSync\Console\ViewsInfoCommand:
    arguments:
      - '@doctrine.views_sync.factory'
    autoconfigure: true

  Kenny1911\DoctrineViewsSync\Console\ViewsTreeCommand:
    arguments:
      - '@doctrine.views_sync.factory'
    autoconfigure: true
```

Services implementing the `Kenny1911\DoctrineViewsSync\ViewsProvider` interface must be tagged with `doctrine.views_provider`.

Example `ViewsProvider` implementation:

```php
use Kenny1911\DoctrineViewsSync\Schema\View;

final readonly class UsersViewsProvider implements \Kenny1911\DoctrineViewsSync\ViewsProvider
{
    public function getViews() : iterable
    {
        yield new View(
            name: 'users_credentials',
            sql: 'SELECT id, username, password FROM users',
        );
    }
}
```

Returning `Doctrine\DBAL\Schema\View` from a views provider is deprecated but still supported for backward compatibility.

```yaml
services:
  UsersViewsProvider:
    tags:
      - 'doctrine.views_provider'
```

To configure the database schema, use the `TableMetadataStorage::configureSchema()` method.

## Development

Tests will run with in-memory sqlite db by default.

If you want to run tests with other dbms, set environment variable `DATABASE_URL`.

File `ci/docker-compose.yml` contains prepared settings for different dbms. You must run database servers before run tests
and down after tests was passed.

Running tests example:

```bash
# Postgres
DATABASE_URL='pdo-pgsql://postgres:123@localhost:5432/views-sync' composer test
```

## License

MIT
