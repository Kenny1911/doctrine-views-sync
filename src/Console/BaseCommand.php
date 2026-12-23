<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Console;

use Doctrine\DBAL\Schema\View;
use Kenny1911\DoctrineViewsSync\Schema\View as SchemaView;
use Kenny1911\DoctrineViewsSync\ViewsSync;
use Kenny1911\DoctrineViewsSync\ViewsSyncFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use function Kenny1911\DoctrineViewsSync\iterator_to_array;

/**
 * @internal
 * @psalm-internal Kenny1911\DoctrineViewsSync\Console
 */
abstract class BaseCommand extends Command
{
    final public function __construct(
        private readonly ViewsSyncFactory $factory,
        ?string $name = null,
    ) {
        parent::__construct($name);
    }

    #[\Override]
    final protected function configure(): void
    {
        $this->addOption(
            name: 'conn',
            mode: InputOption::VALUE_REQUIRED,
            description: 'The name of the connection to use.',
        );

        $this->configureCommand();
    }

    protected function configureCommand(): void {}

    #[\Override]
    final protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $connectionName = $input->getOption('conn');
        $connectionName = \is_string($connectionName) && '' !== $connectionName ? $connectionName : null;
        $viewsSync = $this->factory->create($connectionName, $output);

        return $this->doExecute($viewsSync, $input, $output);
    }

    abstract protected function doExecute(ViewsSync $viewsSync, InputInterface $input, OutputInterface $output): int;

    /**
     * @return list<string>
     */
    protected static function dependencies(View $view): array
    {
        return $view instanceof SchemaView ? $view->dependencies : [];
    }

    /**
     * @param iterable<View> $views
     *
     * @return array<string, View>
     */
    protected static function index(iterable $views): array
    {
        $indexed = [];

        foreach (iterator_to_array($views, false) as $view) {
            $indexed[$view->getName()] = $view;
        }

        return $indexed;
    }
}
