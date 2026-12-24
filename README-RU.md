# Doctrine Views Sync

\[ [English](./README.md) | Русский \]

**Doctrine Views Sync** — это небольшая утилита для управления представлениями (views) базы данных в проектах на
Doctrine. Позволяет синхронизировать, удалить, вывести список и получить информацию о представлениях через консольные
команды.

## Установка

Установите пакет через Composer:

```bash
composer require kenny1911/doctrine-views-sync
```

## Использование

Доступны следующие консольные команды:

### Список всех представлений

```bash
php bin/console doctrine:views:list
```

Выводит отформатированный список всех представлений. Используйте `--plain`, чтобы вывести только имена представлений,
по одному на строку:

```bash
php bin/console doctrine:views:list --plain
```

### Информация о представлении

```bash
php bin/console doctrine:views:info <view>
```

Выводит SQL и зависимости указанного представления. Дополнительные опции:

- `--sql` — вывести только SQL (вместе с `--plain` — без форматирования)
- `--dependencies` — вывести только список зависимостей (вместе с `--plain` — без форматирования)
- `--plain` — вывести без форматирования; допустимо только вместе с `--sql` или `--dependencies`

### Дерево зависимостей представлений

```bash
php bin/console doctrine:views:tree
```

Выводит дерево зависимостей всех представлений.

### Удаление всех представлений

```bash
php bin/console doctrine:views:drop
```

Удаляет все представления в базе данных, определённые в вашем проекте.

### Синхронизация представлений

```bash
php bin/console doctrine:views:sync
```

Синхронизирует все представления — пересоздаёт их на основе текущего состояния кода.

## Требования

- PHP >= 8.1
- Doctrine DBAL
- Symfony Console (если используется вне Symfony — возможны дополнительные настройки)

## Конфигурация

### Symfony Framework

Пример конфигурации Symfony с использованием одного подключения Doctrine.

Базовая конфигурация и регистрация команд:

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

Тегом `doctrine.views_provider` должны быть помечены сервисы, реализующие интерфейс
`Kenny1911\DoctrineViewsSync\ViewsProvider`.

Пример имплементации `ViewsProvider`:

```php
use Kenny1911\DoctrineViewsSync\Schema\View;

final readonly class UsersViewsProvider implements \Kenny1911\DoctrineViewsSync\ViewsProvider
{
    public function getViews() : iterable
    {
        yield new View(
            name: 'users_credentials',
            sql: 'SELECT id, username, password FROM users',
        )
    }
}
```

Возврат `Doctrine\DBAL\Schema\View` из views provider устарел, но пока поддерживается для обратной совместимости.

```yaml
services:
  UsersViewsProvider:
    tags:
      - 'doctrine.views_provider'
```

Для конфигурации схемы БД следует использовать метод `TableMetadataStorage::configureSchema()`.

## Разработка

По-умолчанию при разработке тесты запускаются с in-memory sqlite.

Если нужно запустить тесты с другими СУБД, при запуске тестов указывайте переменную окружения `DATABASE_URL`.

В файле `ci/docker-compose.yml` есть уже подготовленные настройки для разных СУБД. Перед тестами необходимо запустить
сервера баз данных, а после прохождения тестов - выключить.

Примеры запуска тестов:

```bash
# Postgres
DATABASE_URL='pdo-pgsql://postgres:123@localhost:5432/views-sync' composer test
```

## Лицензия

MIT
