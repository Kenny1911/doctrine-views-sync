<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\ViewsProvider;

use Doctrine\DBAL\Schema\View as DoctrineView;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider;

/**
 * @api
 */
final class CallableViewsProvider implements ViewsProvider
{
    /**
     * @param callable(): iterable<View|DoctrineView> $callable Returning Doctrine\DBAL\Schema\View is deprecated.
     */
    public function __construct(
        private readonly mixed $callable,
    ) {}

    #[\Override]
    public function getViews(): iterable
    {
        return ($this->callable)();
    }
}
