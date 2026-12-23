<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\OraclePlatform;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\View;
use Kenny1911\DoctrineViewsSync\Metadata\MetadataStorage;
use Kenny1911\DoctrineViewsSync\ViewsProvider\MetadataStorageViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\ReverseViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\TopologicalSortViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\UniqueViewsProvider;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @api
 */
final class ViewsSync
{
    /** @var AbstractSchemaManager<AbstractPlatform> */
    private readonly AbstractSchemaManager $schemaManager;

    private readonly ViewsProvider $viewsProvider;

    private readonly ViewsProvider $reverseViewsProvider;

    /**
     * @noinspection PhpDocMissingThrowsInspection
     */
    public function __construct(
        private readonly Connection $connection,
        ViewsProvider $viewsProvider,
        private readonly MetadataStorage $metadataStorage,
        private readonly OutputInterface $output = new NullOutput(),
    ) {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->schemaManager = $this->connection->createSchemaManager();
        $this->viewsProvider = new TopologicalSortViewsProvider(
            new UniqueViewsProvider($viewsProvider),
        );
        $this->reverseViewsProvider = new ReverseViewsProvider(
            new TopologicalSortViewsProvider(
                new MetadataStorageViewsProvider($this->metadataStorage),
            ),
        );
    }

    /**
     * @return iterable<View>
     */
    public function getViews(): iterable
    {
        return $this->viewsProvider->getViews();
    }

    public function drop(): void
    {
        $this->transactional(fn() => $this->doDrop());
    }

    public function create(): void
    {
        $this->transactional(fn() => $this->doCreate());
    }

    public function sync(): void
    {
        $this->transactional(function (): void {
            $this->doDrop();
            $this->doCreate();
        });
    }

    /**
     * @throws Exception
     */
    private function doDrop(): void
    {
        $views = $this->reverseViewsProvider->getViews();
        $views = iterator_to_array($views, false);

        if ([] === $views) {
            return;
        }

        foreach ($views as $view) {
            $this->schemaManager->dropView($view->getQuotedName($this->connection->getDatabasePlatform()));
            $this->output->writeln(\sprintf('Drop view "%s".', $view->getName()));
        }

        $this->metadataStorage->saveViews([]);
    }

    /**
     * @throws Exception
     */
    private function doCreate(): void
    {
        $views = iterator_to_array($this->viewsProvider->getViews(), false);

        foreach ($views as $view) {
            $this->schemaManager->createView($view);
            $this->output->writeln(\sprintf('Create view "%s".', $view->getName()));
        }

        $this->metadataStorage->saveViews($views);
    }

    /**
     * @param callable():void $callback
     *
     * @noinspection PhpDocMissingThrowsInspection
     */
    private function transactional(callable $callback): void
    {
        $platform = $this->connection->getDatabasePlatform();

        // MySQL and Oracle implicitly commit DDL statements, so wrapping them in a transaction leads to an error.
        if ($platform instanceof AbstractMySQLPlatform || $platform instanceof OraclePlatform) {
            $callback();

            return;
        }

        /** @noinspection PhpUnhandledExceptionInspection */
        $this->connection->transactional(static fn() => $callback());
    }
}
