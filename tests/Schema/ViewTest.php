<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\Schema;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Testo\Assert;
use Testo\Test;

/**
 * @api
 */
#[Test]
final class ViewTest
{
    public function storesSql(): void
    {
        $view = new View('active_users', 'SELECT id FROM users WHERE enabled = true');

        Assert::same($view->getSql(), 'SELECT id FROM users WHERE enabled = true');
    }

    public function getsUnqualifiedName(): void
    {
        $view = new View('active_users', 'SELECT 1');

        Assert::same($view->getName(), 'active_users');
        Assert::same($view->getNamespaceName(), null);
    }

    public function getsQualifiedName(): void
    {
        $view = new View('inventory.available_products', 'SELECT 1');

        Assert::same($view->getName(), 'inventory.available_products');
        Assert::same($view->getNamespaceName(), 'inventory');
    }

    public function storesDependencies(): void
    {
        $view = new View('users_credentials', 'SELECT * FROM users', ['users', 'users_enabled']);

        Assert::same($view->dependencies, ['users', 'users_enabled']);
    }

    public function quotesName(): void
    {
        $view = new View('`bar`', 'SELECT 1');

        $mysqlPlatform = new MySQLPlatform();

        /*
         * Backward compatibility with DBAL 3.0
         * In dbal 3.0 SQLitePlatform class was named SqlitePlatform
         */
        if (file_exists(__DIR__ . '/../../vendor/doctrine/dbal/Platforms/SqlitePlatform.php')) {
            $sqlitePlatformClass = 'Doctrine\DBAL\Platforms\SqlitePlatform';

        } else {
            $sqlitePlatformClass = 'Doctrine\DBAL\Platforms\SQLitePlatform';
        }
        /** @psalm-suppress InvalidStringClass */
        $sqlitePlatform = new ($sqlitePlatformClass)();
        Assert::instanceOf($sqlitePlatform, AbstractPlatform::class);

        Assert::same($view->getName(), 'bar');
        Assert::same($view->getQuotedName($mysqlPlatform), '`bar`');
        Assert::same($view->getQuotedName($sqlitePlatform), '"bar"');
    }

    public function quotesSchemaPrefixedName(): void
    {
        $view = new View('`test`.`test`', 'SELECT 1');

        Assert::same($view->getName(), 'test.test');
        Assert::same($view->getQuotedName(new MySQLPlatform()), '`test`.`test`');
    }
}
