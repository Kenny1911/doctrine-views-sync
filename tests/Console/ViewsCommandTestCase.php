<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Console;

use Doctrine\DBAL\Connection;
use Kenny1911\DoctrineViewsSync\Metadata\MetadataStorage;
use Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\Tests\DbManager;
use Kenny1911\DoctrineViewsSync\ViewsProvider\CallableViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsSyncFactory;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;

/**
 * @api
 * @psalm-suppress MissingConstructor
 */
abstract class ViewsCommandTestCase
{
    protected Connection $connection;

    protected MetadataStorage $metadataStorage;

    #[BeforeTest]
    final public function setUp(): void
    {
        $dbManager = DbManager::fromDsn($_ENV['DATABASE_URL']);
        $this->connection = $dbManager->connection;

        $usersTable = $dbManager->schema->createTable('users');
        $usersTable->addColumn('id', 'guid')->setNotnull(true);
        $usersTable->addColumn('username', 'string', ['length' => 255])->setNotnull(true);
        $usersTable->addColumn('enabled', 'boolean')->setNotnull(true);
        $usersTable->setPrimaryKey(['id']);

        $companiesTable = $dbManager->schema->createTable('companies');
        $companiesTable->addColumn('id', 'guid')->setNotnull(true);
        $companiesTable->addColumn('name', 'string', ['length' => 255])->setNotnull(true);
        $companiesTable->setPrimaryKey(['id']);

        $this->metadataStorage = new TableMetadataStorage($this->connection);
        $this->metadataStorage->configureSchema($dbManager->schema);
        $dbManager->migrate();

        $this->connection->executeQuery(
            sql: 'INSERT INTO users VALUES (:id, :username, :enabled)',
            params: [
                'id' => '019635ee-5a98-7cad-b6bf-1d5c16d9fc84',
                'username' => 'foo',
                'enabled' => true,
            ],
            types: ['id' => 'guid', 'enabled' => 'boolean'],
        );
    }

    #[AfterTest]
    final public function tearDown(): void
    {
        $this->connection->close();
    }

    protected function createFactory(): ViewsSyncFactory
    {
        return ViewsSyncFactory::fromSingleConnection(
            connection: $this->connection,
            viewsProvider: new CallableViewsProvider(static fn() => [
                new View('users_base', 'SELECT id, username, enabled FROM users'),
                new View('users_enabled', 'SELECT id, username FROM users_base WHERE enabled = true', ['users_base']),
                new View('users_credentials', 'SELECT id, username FROM users_enabled', ['users_enabled']),
                new View('organizations', 'SELECT id, name FROM companies'),
            ]),
            metadataStorage: $this->metadataStorage,
        );
    }

    /**
     * @return list<string>
     */
    protected function metadataViewNames(): array
    {
        $names = array_map(
            static fn($view) => $view->getName(),
            $this->metadataStorage->loadViews(),
        );
        sort($names);

        return $names;
    }
}
