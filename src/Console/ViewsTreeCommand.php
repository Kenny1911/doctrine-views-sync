<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Console;

use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsSync;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @api
 */
#[AsCommand(name: 'doctrine:views:tree', description: 'Show database views dependency tree.')]
final class ViewsTreeCommand extends BaseCommand
{
    #[\Override]
    protected function doExecute(ViewsSync $viewsSync, InputInterface $input, OutputInterface $output): int
    {
        $views = self::index($viewsSync->getViews());

        if ([] === $views) {
            $output->writeln('No views found.');

            return self::SUCCESS;
        }

        $roots = $this->findRoots($views);

        foreach ($roots as $index => $root) {
            if ($index > 0) {
                $output->writeln('');
            }

            $this->renderTree($output, $root, $views);
        }

        return self::SUCCESS;
    }

    /**
     * @param array<string, View> $views
     *
     * @return list<string>
     */
    private function findRoots(array $views): array
    {
        /** @var array<string, true> $dependencies */
        $dependencies = [];

        foreach ($views as $view) {
            foreach (self::dependencies($view) as $dependency) {
                $dependencies[$dependency] = true;
            }
        }

        $roots = [];

        foreach (array_keys($views) as $name) {
            if (!isset($dependencies[$name])) {
                $roots[] = $name;
            }
        }

        return $roots;
    }

    /**
     * @param array<string, View> $views
     */
    private function renderTree(
        OutputInterface $output,
        string $name,
        array $views,
        string $prefix = '',
        string $branch = '',
    ): void {
        $output->writeln($prefix . $branch . $name);

        $view = $views[$name] ?? null;

        if (null === $view) {
            return;
        }

        $dependencies = self::dependencies($view);
        $lastIndex = \count($dependencies) - 1;

        if ('' === $branch) {
            $childPrefix = $prefix;
        } elseif (str_starts_with($branch, '└')) {
            $childPrefix = $prefix . '    ';
        } else {
            $childPrefix = $prefix . '│   ';
        }

        foreach ($dependencies as $index => $dependency) {
            $this->renderTree(
                output: $output,
                name: $dependency,
                views: $views,
                prefix: $childPrefix,
                branch: $index === $lastIndex ? '└── ' : '├── ',
            );
        }
    }
}
