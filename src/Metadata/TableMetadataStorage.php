<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Metadata;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Kenny1911\DoctrineViewsSync\Schema\View;

/**
 * @api
 */
final class TableMetadataStorage implements MetadataStorage
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $table = 'doctrine_views_sync_metadata',
    ) {}

    public function configureSchema(Schema $schema): void
    {
        $table = $schema->createTable($this->table);
        $table->addColumn('view_name', Types::STRING, ['length' => 255]);
        $table->addColumn('data', Types::TEXT)->setNotnull(true);
        $table->setPrimaryKey(['view_name']);
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function loadViews(): array
    {
        $sm = $this->connection->createSchemaManager();

        if (false === $sm->tablesExist([$this->table])) {
            return [];
        }

        /** @var list<View> $views */
        $views = [];

        /** @var array{view_name: string, data: string} $data */
        foreach ($this->connection->executeQuery("SELECT * FROM {$this->table}")->iterateAssociative() as $data) {
            try {
                $views[] = self::unserialize($data['data']);
            } catch (\Throwable) {
            }
        }

        return $views;
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function saveViews(array $views): void
    {
        $this->connection->executeStatement("DELETE FROM {$this->table}");

        foreach ($views as $view) {
            $this->connection->executeStatement(
                sql: "INSERT INTO {$this->table} VALUES (:viewName, :data)",
                params: [
                    'viewName' => $view->getName(),
                    'data' => self::serialize($view),
                ],
            );
        }
    }

    private static function serialize(View $view): string
    {
        return base64_encode(serialize($view));
    }

    private static function unserialize(string $data): View
    {
        $decoded = base64_decode($data, true);

        if (false === $decoded) {
            throw new \RuntimeException('Can not decode view data.');
        }

        if (str_contains($decoded, "\0Doctrine\\DBAL\\Schema\\View\0sql")) {
            return self::unserializeLegacyView($decoded);
        }

        $view = unserialize($decoded);

        if ($view instanceof View) {
            return $view;
        }

        throw new \RuntimeException('Can not unserialize view.');
    }

    private static function unserializeLegacyView(string $data): View
    {
        $legacy = unserialize($data, ['allowed_classes' => false]);

        if (!$legacy instanceof \__PHP_Incomplete_Class) {
            throw new \RuntimeException('Can not unserialize legacy view.');
        }

        /** @var array<string, mixed> $properties */
        $properties = (array) $legacy;
        $name = $properties["\0*\0_name"] ?? null;
        $namespace = $properties["\0*\0_namespace"] ?? null;
        $quoted = $properties["\0*\0_quoted"] ?? false;
        $sql = $properties["\0Doctrine\\DBAL\\Schema\\View\0sql"] ?? null;
        $dependencies = $properties['dependencies'] ?? [];

        if (!\is_string($name) || '' === $name || !\is_string($sql) || '' === $sql || !\is_array($dependencies)) {
            throw new \RuntimeException('Can not unserialize legacy view.');
        }

        $fullName = \is_string($namespace) && '' !== $namespace ? $namespace . '.' . $name : $name;

        if (true === $quoted) {
            $fullName = '"' . $fullName . '"';
        }

        /** @var list<non-empty-string> $dependencies */
        $dependencies = array_values($dependencies);

        return new View($fullName, $sql, $dependencies);
    }
}
