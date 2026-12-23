<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Console;

use Doctrine\SqlFormatter\CliHighlighter;
use Doctrine\SqlFormatter\NullHighlighter;
use Doctrine\SqlFormatter\SqlFormatter;
use Kenny1911\DoctrineViewsSync\ViewsSync;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @api
 */
#[AsCommand(name: 'doctrine:views:info', description: 'Show information about a database view.')]
final class ViewsInfoCommand extends BaseCommand
{
    #[\Override]
    protected function configureCommand(): void
    {
        $this->addArgument(
            name: 'view',
            mode: InputArgument::REQUIRED,
            description: 'The name of the view.',
        );

        $this->addOption(
            name: 'sql',
            mode: InputOption::VALUE_NONE,
            description: 'Output only the view SQL.',
        );

        $this->addOption(
            name: 'dependencies',
            mode: InputOption::VALUE_NONE,
            description: 'Output only the view dependencies.',
        );

        $this->addOption(
            name: 'plain',
            mode: InputOption::VALUE_NONE,
            description: 'Output without formatting.',
        );
    }

    #[\Override]
    protected function doExecute(ViewsSync $viewsSync, InputInterface $input, OutputInterface $output): int
    {
        $viewName = $input->getArgument('view');

        if ('' === $viewName) {
            $output->writeln('<error>The view name is required.</error>');

            return self::FAILURE;
        }

        $views = self::index($viewsSync->getViews());
        $view = $views[$viewName] ?? null;

        if (null === $view) {
            $output->writeln(\sprintf('<error>View "%s" not found.</error>', $viewName));

            return self::FAILURE;
        }

        $onlySql = $input->getOption('sql');
        $onlyDependencies = $input->getOption('dependencies');
        $plain = $input->getOption('plain');

        if ($onlySql && $onlyDependencies) {
            $output->writeln('<error>Options "--sql" and "--dependencies" cannot be used together.</error>');

            return self::FAILURE;
        }

        if (!$onlySql && !$onlyDependencies && $plain) {
            $output->writeln('<error>Option "--plain" cannot be used without "--sql" or "--dependencies".</error>');

            return self::FAILURE;
        }

        $dependencies = self::dependencies($view);
        $rawSql = $view->getSql();
        $sqlFormatter = (new SqlFormatter($output->isDecorated() ? new CliHighlighter() : new NullHighlighter()));

        if ($onlySql) {
            if ($plain) {
                $output->writeln($sqlFormatter->compress($rawSql));
            } else {
                $output->write($sqlFormatter->format($rawSql));
            }

            return self::SUCCESS;
        }

        if ($onlyDependencies) {
            if ($plain) {
                $output->writeln($dependencies);
            } elseif ([] !== $dependencies) {
                (new SymfonyStyle($input, $output))->listing($dependencies);
            }

            return self::SUCCESS;
        }

        $io = new SymfonyStyle($input, $output);
        $io->title($view->getName());
        $io->section('SQL');
        $io->write($sqlFormatter->format($rawSql));

        if ([] !== $dependencies) {
            $io->section('Dependencies');
            $io->listing($dependencies);
        }

        return self::SUCCESS;
    }
}
