<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Console;

use Kenny1911\DoctrineViewsSync\Console\ViewsListCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;

/**
 * @api
 * @psalm-suppress MissingConstructor
 * @psalm-suppress InternalMethod
 */
#[Test]
final class ViewsListCommandTest extends ViewsCommandTestCase
{
    public function listsViews(): void
    {
        $tester = new CommandTester(new ViewsListCommand($this->createFactory()));

        $exitCode = $tester->execute([]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::true(str_contains($display, ' * users_base'));
        Assert::true(str_contains($display, ' * users_enabled'));
        Assert::false(str_contains($display, 'SELECT'));
    }

    public function listsPlainViews(): void
    {
        $tester = new CommandTester(new ViewsListCommand($this->createFactory()));

        $exitCode = $tester->execute(['--plain' => true]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::same(
            $display,
            "users_base\nusers_enabled\nusers_credentials\norganizations\n",
        );
    }
}
