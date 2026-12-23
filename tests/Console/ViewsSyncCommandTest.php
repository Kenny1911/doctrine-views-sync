<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Console;

use Kenny1911\DoctrineViewsSync\Console\ViewsSyncCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;

/**
 * @api
 * @psalm-suppress MissingConstructor
 * @psalm-suppress InternalMethod
 */
#[Test]
final class ViewsSyncCommandTest extends ViewsCommandTestCase
{
    public function syncsViews(): void
    {
        $factory = $this->createFactory();
        $tester = new CommandTester(new ViewsSyncCommand($factory));

        $exitCode = $tester->execute([]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::true(str_contains($display, 'Create view "users_base".'));
        Assert::true(str_contains($display, 'Create view "users_enabled".'));
        Assert::true(str_contains($display, 'Create view "users_credentials".'));
        Assert::true(str_contains($display, 'Create view "organizations".'));
        Assert::same(
            $this->connection->executeQuery('SELECT username FROM users_enabled')->fetchAllAssociative(),
            [['username' => 'foo']],
        );
        Assert::same($this->metadataViewNames(), ['organizations', 'users_base', 'users_credentials', 'users_enabled']);
    }

    public function resyncsViews(): void
    {
        $factory = $this->createFactory();
        (new CommandTester(new ViewsSyncCommand($factory)))->execute([]);

        $tester = new CommandTester(new ViewsSyncCommand($factory));
        $exitCode = $tester->execute([]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::true(str_contains($display, 'Drop view "users_enabled".'));
        Assert::true(str_contains($display, 'Create view "users_enabled".'));
        Assert::same($this->metadataViewNames(), ['organizations', 'users_base', 'users_credentials', 'users_enabled']);
    }
}
