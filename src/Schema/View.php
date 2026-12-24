<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSync\Schema;

use Doctrine\DBAL\Platforms\AbstractPlatform;

/**
 * @api
 */
final class View
{
    /** @var non-empty-string */
    private readonly string $name;

    /** @var non-empty-string|null */
    private readonly ?string $namespace;

    private readonly bool $quoted;

    /**
     * @param non-empty-string $name
     * @param non-empty-string $sql
     * @param list<non-empty-string> $dependencies List of dependencies views names
     */
    public function __construct(
        string $name,
        private readonly string $sql,
        public readonly array $dependencies = [],
    ) {
        if ('' === $name) {
            throw new \InvalidArgumentException('View name cannot be empty.');
        }

        if ('`' === $name[0] || '"' === $name[0] || '[' === $name[0]) {
            $this->quoted = true;
            $name = str_replace(['`', '"', '[', ']'], '', $name);
        } else {
            $this->quoted = false;
        }

        if (str_contains($name, '.')) {
            [$namespace, $name] = explode('.', $name, 2);

            if ('' === $namespace || '' === $name) {
                throw new \InvalidArgumentException('View name cannot be empty.');
            }

            $this->namespace = $namespace;
            $this->name = $name;
        } else {
            if ('' === $name) {
                throw new \InvalidArgumentException('View name cannot be empty.');
            }

            $this->namespace = null;
            $this->name = $name;
        }
    }

    public function getName(): string
    {
        return null === $this->namespace ? $this->name : $this->namespace . '.' . $this->name;
    }

    public function getNamespaceName(): ?string
    {
        return $this->namespace;
    }

    public function getSql(): string
    {
        return $this->sql;
    }

    public function getQuotedName(AbstractPlatform $platform): string
    {
        $keywords = $platform->getReservedKeywordsList();
        $parts = explode('.', $this->getName());

        foreach ($parts as $key => $part) {
            if ($this->quoted || $keywords->isKeyword($part)) {
                $parts[$key] = $platform->quoteIdentifier($part);
            }
        }

        return implode('.', $parts);
    }
}
