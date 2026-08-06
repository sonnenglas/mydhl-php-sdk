<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Per-item landed cost breakdown, matched back to the request through
 * `number`. Only returned when `getCostBreakdown` was requested.
 */
final class LandedCostItem
{
    /**
     * @param list<LandedCostCharge> $breakdown
     */
    public function __construct(
        public readonly ?int $number,
        public readonly array $breakdown = [],
    ) {
    }

    public function getTotalDuties(): float
    {
        return LandedCostCharge::sumByTypeCode($this->breakdown, LandedCostCharge::TYPE_DUTY);
    }

    public function getTotalTaxes(): float
    {
        return LandedCostCharge::sumByTypeCode($this->breakdown, LandedCostCharge::TYPE_TAX);
    }

    public function getTotalFees(): float
    {
        return LandedCostCharge::sumByTypeCode($this->breakdown, LandedCostCharge::TYPE_FEE);
    }
}
