<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Tests\ViewsProvider;

use Doctrine\DBAL\Schema\View as DoctrineView;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider\CallableViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\TopologicalSortViewsProvider;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;
use function Kenny1911\DoctrineViewsSync\iterator_to_array;

/**
 * @internal
 * @psalm-internal Kenny1911\DoctrineViewsSync\Tests\ViewsProvider
 */
#[Test]
final class TopologicalSortViewsProviderTest
{
    /**
     * @param list<View> $views
     * @param list<string> $expectedViewsNames
     *
     * @throws CircularDependencyException
     * @throws ElementNotFoundException
     */
    #[DataSet(
        [
            'views' => [],
            'expectedViewsNames' => [],
        ],
        'empty',
    )]
    #[DataSet(
        [
            'views' => [
                new View('foo', 'SELECT 1'),
                new View('bar', 'SELECT 1'),
            ],
            'expectedViewsNames' => ['foo', 'bar'],
        ],
        'simple',
    )]
    #[DataSet(
        [
            'views' => [
                new View('foo', 'SELECT 1', ['bar']),
                new View('bar', 'SELECT 1'),
            ],
            'expectedViewsNames' => ['bar', 'foo'],
        ],
        'depends',
    )]
    #[DataSet(
        [
            'views' => [
                new View('foo', 'SELECT 1', ['bar', 'qux']),
                new View('bar', 'SELECT 1'),
                new View('baz', 'SELECT 1', ['qux']),
                new View('qux', 'SELECT 1', ['bar']),
            ],
            'expectedViewsNames' => ['bar', 'qux', 'foo', 'baz'],
        ],
        'complex',
    )]
    public function sortsViews(array $views, array $expectedViewsNames): void
    {
        $viewsProvider = new TopologicalSortViewsProvider(new CallableViewsProvider(static fn() => $views));
        $actualViewsNames = [];

        foreach ($viewsProvider->getViews() as $view) {
            $actualViewsNames[] = $view->getName();
        }

        Assert::same($actualViewsNames, $expectedViewsNames);
    }

    public function normalizesDeprecatedDoctrineViewWithWarning(): void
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
            $provider = new TopologicalSortViewsProvider(
                new CallableViewsProvider(static fn() => [
                    new DoctrineView('foo', 'SELECT 1'),
                ]),
            );

            $views = iterator_to_array($provider->getViews(), false);
        } finally {
            restore_error_handler();
        }

        Assert::count($errors, 1);
        Assert::same($errors[0]['severity'], E_USER_DEPRECATED);
        Assert::true(str_contains($errors[0]['message'], View::class));
        Assert::count($views, 1);
        Assert::same($views[0]->getName(), 'foo');
        Assert::same($views[0]->getSql(), 'SELECT 1');
        Assert::same($views[0]->dependencies, []);
    }

    public function throwsOnMissingDependency(): never
    {
        Expect::exception(ElementNotFoundException::class);

        $views = [
            new View('foo', 'SELECT 1', ['bar']),
        ];

        $viewsProvider = new TopologicalSortViewsProvider(new CallableViewsProvider(static fn() => $views));
        $viewsProvider->getViews();

        Assert::fail('Expected exception was not thrown.');
    }

    public function throwsOnCircularDependency(): never
    {
        Expect::exception(CircularDependencyException::class);

        $views = [
            new View('foo', 'SELECT 1', ['bar']),
            new View('bar', 'SELECT 1', ['foo']),
        ];

        $viewsProvider = new TopologicalSortViewsProvider(new CallableViewsProvider(static fn() => $views));
        $viewsProvider->getViews();

        Assert::fail('Expected exception was not thrown.');
    }
}
