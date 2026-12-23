<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Console;

use Kenny1911\DoctrineViewsSync\ViewsSync;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use function Kenny1911\DoctrineViewsSync\iterator_to_array;

/**
 * @api
 */
#[AsCommand(name: 'doctrine:views:list', description: 'List all database views.')]
final class ViewsListCommand extends BaseCommand
{
    #[\Override]
    protected function configureCommand(): void
    {
        $this->addOption(
            name: 'plain',
            mode: InputOption::VALUE_NONE,
            description: 'Output view names without formatting, one per line.',
        );
    }

    #[\Override]
    protected function doExecute(ViewsSync $viewsSync, InputInterface $input, OutputInterface $output): int
    {
        $views = iterator_to_array($viewsSync->getViews(), false);

        if ([] === $views) {
            $output->writeln('No views found.');

            return self::SUCCESS;
        }

        $names = array_map(static fn($view) => $view->getName(), $views);

        if ($input->getOption('plain')) {
            $output->writeln($names);

            return self::SUCCESS;
        }

        (new SymfonyStyle($input, $output))->listing($names);

        return self::SUCCESS;
    }
}
