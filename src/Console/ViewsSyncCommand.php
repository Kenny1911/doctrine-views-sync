<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Console;

use Kenny1911\DoctrineViewsSync\ViewsSync;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @api
 */
#[AsCommand(name: 'doctrine:views:sync', description: 'Sync all database views.')]
final class ViewsSyncCommand extends BaseCommand
{
    #[\Override]
    protected function doExecute(ViewsSync $viewsSync, InputInterface $input, OutputInterface $output): int
    {
        $viewsSync->sync();

        return self::SUCCESS;
    }
}
