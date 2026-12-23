<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Console;

use Kenny1911\DoctrineViewsSync\Console\ViewsTreeCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;

/**
 * @api
 * @psalm-suppress MissingConstructor
 * @psalm-suppress InternalMethod
 */
#[Test]
final class ViewsTreeCommandTest extends ViewsCommandTestCase
{
    public function showsDependencyTree(): void
    {
        $tester = new CommandTester(new ViewsTreeCommand($this->createFactory()));

        $exitCode = $tester->execute([]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::true(str_contains($display, "users_credentials\n└── users_enabled\n    └── users_base"));
        Assert::true(str_contains($display, 'organizations'));
    }
}
