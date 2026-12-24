<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Schema\View as DoctrineView;
use Kenny1911\DoctrineViewsSync\Metadata\MetadataStorage;
use Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\CallableViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\DuplicateView;
use Kenny1911\DoctrineViewsSync\ViewsSync;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * @api
 * @psalm-suppress MissingConstructor
 */
#[Test]
final class ViewsSyncTest
{
    private const USERS = [
        ['id' => '019635ee-5a98-7cad-b6bf-1d5c16d9fc84', 'username' => 'foo', 'password' => '123', 'enabled' => true],
        ['id' => '019635ef-0492-7359-bc47-7cd3b2b5ace3', 'username' => 'bar', 'password' => '321', 'enabled' => false],
        ['id' => '019635ef-4255-7c68-ae23-e6db1ebbd451', 'username' => 'baz', 'password' => '456', 'enabled' => true],
        ['id' => '019635ef-7827-7c26-b739-6d204f5f68fc', 'username' => 'qux', 'password' => '654', 'enabled' => false],
    ];

    private Connection $connection;

    private MetadataStorage $metadataStorage;

    /**
     * @throws Exception
     */
    #[BeforeTest]
    public function setUp(): void
    {
        $dbManager = DbManager::fromDsn($_ENV['DATABASE_URL']);
        $this->connection = $dbManager->connection;

        $usersTable = $dbManager->schema->createTable('users');
        $usersTable->addColumn('id', 'guid')->setNotnull(true);
        $usersTable->addColumn('username', 'string', ['length' => 255])->setNotnull(true);
        $usersTable->addColumn('password', 'string', ['length' => 255])->setNotnull(true);
        $usersTable->addColumn('enabled', 'boolean')->setNotnull(true);
        $usersTable->setPrimaryKey(['id']);

        $this->metadataStorage = new TableMetadataStorage(
            connection: $this->connection,
        );
        $this->metadataStorage->configureSchema($dbManager->schema);

        $dbManager->migrate();

        foreach (self::USERS as $user) {
            $this->connection->executeQuery(
                sql: 'INSERT INTO users VALUES (:id, :username, :password, :enabled)',
                params: $user,
                types: ['id' => 'guid', 'enabled' => 'boolean'],
            );
        }
    }

    #[AfterTest]
    public function tearDown(): void
    {
        $this->connection->close();
    }

    /**
     * @throws Exception
     */
    public function syncsViews(): void
    {
        $sync = $this->createSync(
            viewsProvider: new CallableViewsProvider(static fn() => yield new View(
                name: 'users_enabled',
                sql: 'SELECT id, username FROM users WHERE enabled = true',
            )),
        );

        // Check Create view
        $sync->create();

        $result = $this->connection
            ->executeQuery('SELECT * FROM users_enabled')
            ->fetchAllAssociative();

        Assert::count($this->getViews(), 1);
        Assert::same($this->getViewName($this->getViews()[0]), 'users_enabled');
        Assert::same(
            $result,
            [
                ['id' => '019635ee-5a98-7cad-b6bf-1d5c16d9fc84', 'username' => 'foo'],
                ['id' => '019635ef-4255-7c68-ae23-e6db1ebbd451', 'username' => 'baz'],
            ],
        );

        // Check Drop view
        $sync->drop();

        Assert::count($this->getViews(), 0);

        // Check Create Again
        $sync->create();

        Assert::count($this->getViews(), 1);
        Assert::same($this->getViewName($this->getViews()[0]), 'users_enabled');

        unset($sync, $result);

        // Check sync view
        $sync2 = $this->createSync(
            viewsProvider: new CallableViewsProvider(static fn() => yield new View(
                name: 'users_enabled',
                sql: 'SELECT username FROM users WHERE enabled = true',
            )),
        );
        $sync2->sync();

        $result2 = $this->connection
            ->executeQuery('SELECT * FROM users_enabled')
            ->fetchAllAssociative();

        Assert::count($this->getViews(), 1);
        Assert::same($this->getViewName($this->getViews()[0]), 'users_enabled');
        Assert::same(
            $result2,
            [
                ['username' => 'foo'],
                ['username' => 'baz'],
            ],
        );
    }

    public function throwsOnDuplicateViews(): never
    {
        Expect::exception(DuplicateView::class);

        $sync = $this->createSync(
            viewsProvider: new CallableViewsProvider(static function () {
                yield new View(
                    name: 'users_enabled',
                    sql: 'SELECT id, username FROM users WHERE enabled = true',
                );

                yield new View(
                    name: 'users_enabled',
                    sql: 'SELECT id, username FROM users WHERE enabled = true',
                );
            }),
        );

        $sync->create();

        Assert::fail('Expected exception was not thrown.');
    }

    /**
     * @throws Exception
     */
    public function createsDependentViews(): void
    {
        $sync = $this->createSync(
            viewsProvider: new CallableViewsProvider(static function () {
                // View users_enabled_view depends on other view users_view, but it is earlier in the list
                yield new View('users_enabled_view', 'SELECT id, username FROM users_view WHERE enabled = true', ['users_view']);
                yield new View('users_view', 'SELECT id, username, enabled FROM users');
            }),
        );

        Assert::same($this->getViewsNames(), []);

        $sync->drop();
        Assert::same($this->getViewsNames(), []);

        $sync->create();
        Assert::same($this->getViewsNames(), ['users_enabled_view', 'users_view']);

        $sync->drop();
        Assert::same($this->getViewsNames(), []);

        $sync->create();
        Assert::same($this->getViewsNames(), ['users_enabled_view', 'users_view']);

        $sync->drop();
        Assert::same($this->getViewsNames(), []);
    }

    /**
     * @throws Exception
     */
    public function supportsDeprecatedDoctrineView(): void
    {
        /** @var list<array{severity: int, message: string}> $errors */
        $errors = [];
        set_error_handler(
            static function (int $severity, string $message) use (&$errors): bool {
                $errors[] = ['severity' => $severity, 'message' => $message];

                return true;
            },
            E_USER_DEPRECATED,
        );

        try {
            $sync = $this->createSync(
                viewsProvider: new CallableViewsProvider(static fn() => [
                    new DoctrineView('users_enabled', 'SELECT id, username FROM users WHERE enabled = true'),
                ]),
            );

            $sync->create();
        } finally {
            restore_error_handler();
        }

        Assert::count($errors, 1);
        Assert::same($errors[0]['severity'], E_USER_DEPRECATED);
        Assert::true(str_contains($errors[0]['message'], View::class));
        Assert::same($this->getViewsNames(), ['users_enabled']);

        $sync->drop();
        Assert::same($this->getViewsNames(), []);
    }

    public function readsLegacyDoctrineViewFromMetadata(): void
    {
        $legacyView = new DoctrineView('users_enabled', 'SELECT id, username FROM users WHERE enabled = true');

        $this->connection->executeStatement(
            'INSERT INTO doctrine_views_sync_metadata (view_name, data) VALUES (:name, :data)',
            [
                'name' => $legacyView->getName(),
                'data' => base64_encode(serialize($legacyView)),
            ],
        );

        $views = $this->metadataStorage->loadViews();

        Assert::count($views, 1);
        Assert::same($views[0]->getName(), 'users_enabled');
        Assert::same($views[0]->getSql(), 'SELECT id, username FROM users WHERE enabled = true');
        Assert::same($views[0]->dependencies, []);
    }

    public function readsLegacyCustomViewFromMetadata(): void
    {
        $legacyData = 'TzozOToiS2VubnkxOTExXERvY3RyaW5lVmlld3NTeW5jXFNjaGVtYVxWaWV3Ijo1OntzOjg6IgAqAF9uYW1lIjtzOjM6ImZvbyI7czoxMzoiACoAX25hbWVzcGFjZSI7TjtzOjEwOiIAKgBfcXVvdGVkIjtiOjA7czozMDoiAERvY3RyaW5lXERCQUxcU2NoZW1hXFZpZXcAc3FsIjtzOjg6IlNFTEVDVCAxIjtzOjEyOiJkZXBlbmRlbmNpZXMiO2E6MTp7aTowO3M6MzoiYmFyIjt9fQ==';

        $this->connection->executeStatement(
            'INSERT INTO doctrine_views_sync_metadata (view_name, data) VALUES (:name, :data)',
            [
                'name' => 'foo',
                'data' => $legacyData,
            ],
        );

        $views = $this->metadataStorage->loadViews();

        Assert::count($views, 1);
        Assert::same($views[0]->getName(), 'foo');
        Assert::same($views[0]->getSql(), 'SELECT 1');
        Assert::same($views[0]->dependencies, ['bar']);
    }

    private function createSync(ViewsProvider $viewsProvider): ViewsSync
    {
        return new ViewsSync(
            connection: $this->connection,
            viewsProvider: $viewsProvider,
            metadataStorage: $this->metadataStorage,
        );
    }

    /**
     * @return list<View>
     *
     * @throws Exception
     */
    private function getViews(): array
    {
        return $this->metadataStorage->loadViews();
    }

    /**
     * @return list<string>
     *
     * @throws Exception
     */
    private function getViewsNames(): array
    {
        $names = array_map(fn(View $v) => $this->getViewName($v), $this->getViews());
        sort($names);

        return $names;
    }

    private function getViewName(View $view): string
    {
        return $view->getName();
    }
}
