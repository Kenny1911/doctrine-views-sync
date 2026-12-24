<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\ViewsProvider;

use Doctrine\DBAL\Schema\View as DoctrineView;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use MJS\TopSort\Implementations\FixedArraySort;

/**
 * @internal
 * @psalm-internal Kenny1911\DoctrineViewsSync
 */
final class TopologicalSortViewsProvider implements ViewsProvider
{
    public function __construct(
        private readonly ViewsProvider $inner,
    ) {}

    /**
     * @throws CircularDependencyException
     * @throws ElementNotFoundException
     *
     * @return list<View>
     */
    #[\Override]
    public function getViews(): iterable
    {
        $sorter = new FixedArraySort();
        /** @var array<string, View> $viewsMap */
        $viewsMap = [];

        foreach ($this->inner->getViews() as $view) {
            $view = self::normalize($view);
            $viewsMap[$view->getName()] = $view;
            $sorter->add($view->getName(), $view->dependencies);
        }

        /** @var list<View> $sortedViews */
        $sortedViews = [];

        foreach ($sorter->sort() as $viewName) {
            $sortedViews[] = $viewsMap[$viewName] ?? throw new \RuntimeException(\sprintf('View with name "%s" not exists.', $viewName));
        }

        return $sortedViews;
    }

    private static function normalize(View|DoctrineView $view): View
    {
        if ($view instanceof View) {
            return $view;
        }

        trigger_error(
            \sprintf(
                'Returning "%s" from "%s" is deprecated. Return "%s" instead.',
                DoctrineView::class,
                ViewsProvider::class,
                View::class,
            ),
            \E_USER_DEPRECATED,
        );

        return new View($view->getName(), $view->getSql());
    }
}
