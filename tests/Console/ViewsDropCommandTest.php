<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Console;

use Kenny1911\DoctrineViewsSync\Console\ViewsDropCommand;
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
final class ViewsDropCommandTest extends ViewsCommandTestCase
{
    public function dropsViews(): void
    {
        $factory = $this->createFactory();
        (new CommandTester(new ViewsSyncCommand($factory)))->execute([]);

        $tester = new CommandTester(new ViewsDropCommand($factory));
        $exitCode = $tester->execute([]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::true(str_contains($display, 'Drop view "users_base".'));
        Assert::true(str_contains($display, 'Drop view "users_enabled".'));
        Assert::true(str_contains($display, 'Drop view "users_credentials".'));
        Assert::true(str_contains($display, 'Drop view "organizations".'));
        Assert::same($this->metadataViewNames(), []);
    }
}
