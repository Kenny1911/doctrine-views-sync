<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Console;

use Kenny1911\DoctrineViewsSync\Console\ViewsInfoCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;

/**
 * @api
 * @psalm-suppress MissingConstructor
 * @psalm-suppress InternalMethod
 */
#[Test]
final class ViewsInfoCommandTest extends ViewsCommandTestCase
{
    public function showsViewInfo(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_enabled']);
        $display = $this->stripAnsi($tester->getDisplay());

        Assert::same($exitCode, 0);
        Assert::true(str_contains($display, 'users_enabled'));
        Assert::true(str_contains($display, "SELECT\n  id,\n  username\nFROM\n  users_base\nWHERE\n  enabled = true"));
        Assert::true(str_contains($display, 'Dependencies'));
        Assert::true(str_contains($display, 'users_base'));
    }

    public function showsOnlySql(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_enabled', '--sql' => true]);
        $display = $this->stripAnsi($tester->getDisplay());

        Assert::same($exitCode, 0);
        Assert::same(trim($display), "SELECT\n  id,\n  username\nFROM\n  users_base\nWHERE\n  enabled = true");
    }

    public function showsPlainOnlySql(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_enabled', '--sql' => true, '--plain' => true]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::same($display, "SELECT id, username FROM users_base WHERE enabled = true\n");
    }

    public function showsOnlyDependencies(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_credentials', '--dependencies' => true]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::same($display, " * users_enabled\n\n");
    }

    public function showsPlainOnlyDependencies(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_credentials', '--dependencies' => true, '--plain' => true]);
        $display = $tester->getDisplay();

        Assert::same($exitCode, 0);
        Assert::same($display, "users_enabled\n");
    }

    public function failsOnPlainWithoutOnlyOption(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_enabled', '--plain' => true]);

        Assert::same($exitCode, 1);
        Assert::same(
            $tester->getDisplay(),
            "Option \"--plain\" cannot be used without \"--sql\" or \"--dependencies\".\n",
        );
    }

    public function failsOnSqlAndDependenciesTogether(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'users_enabled', '--sql' => true, '--dependencies' => true]);

        Assert::same($exitCode, 1);
        Assert::same(
            $tester->getDisplay(),
            "Options \"--sql\" and \"--dependencies\" cannot be used together.\n",
        );
    }

    public function failsOnUnknownViewInfo(): void
    {
        $tester = new CommandTester(new ViewsInfoCommand($this->createFactory()));

        $exitCode = $tester->execute(['view' => 'unknown']);

        Assert::same($exitCode, 1);
        Assert::true(str_contains($tester->getDisplay(), 'View "unknown" not found.'));
    }

    private function stripAnsi(string $value): string
    {
        return preg_replace('/\x1b\[[0-9;]*m/', '', $value) ?? $value;
    }
}
