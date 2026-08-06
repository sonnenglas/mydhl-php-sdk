<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * A block of identifiers handed out by `GET /identifiers`, grouped by type.
 */
final class AllocatedIdentifier
{
    /**
     * @param list<string> $identifiers
     */
    public function __construct(
        public readonly string $typeCode,
        public readonly array $identifiers,
    ) {
    }

    public function count(): int
    {
        return count($this->identifiers);
    }

    public function first(): ?string
    {
        return $this->identifiers[0] ?? null;
    }
}
