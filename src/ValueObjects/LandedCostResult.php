<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Whole `POST /landed-cost` answer.
 *
 * Warnings are worth surfacing next to the products: DHL reports a partial or
 * invalid HS code there while still returning an estimated cost, so a quote
 * can be usable and inexact at the same time.
 */
final class LandedCostResult
{
    /**
     * @param list<LandedCost> $products
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly array $products = [],
        public readonly array $warnings = [],
    ) {
    }

    public function getFirstProduct(): ?LandedCost
    {
        return $this->products[0] ?? null;
    }

    public function hasWarnings(): bool
    {
        return $this->warnings !== [];
    }
}
