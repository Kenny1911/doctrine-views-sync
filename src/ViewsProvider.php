<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync;

use Doctrine\DBAL\Schema\View as DoctrineView;
use Kenny1911\DoctrineViewsSync\Schema\View;

/**
 * @api
 */
interface ViewsProvider
{
    /**
     * @return iterable<View|DoctrineView> Returning Doctrine\DBAL\Schema\View is deprecated.
     */
    public function getViews(): iterable;
}
