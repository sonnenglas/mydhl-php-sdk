<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Landed cost quoted for one DHL Express product.
 *
 * `POST /landed-cost` reuses the `/rates` response envelope, but fills far
 * fewer fields: the product identification is optional and no delivery
 * capabilities or pricing date come back, so those are absent here.
 */
final class LandedCost
{
    /**
     * @param list<LandedCostCharge> $breakdown shipment-level charges
     * @param list<LandedCostItem> $items per-item breakdowns
     */
    public function __construct(
        public readonly ?float $totalPrice,
        public readonly ?string $currency,
        public readonly array $breakdown = [],
        public readonly array $items = [],
        public readonly ?string $productName = null,
        public readonly ?string $productCode = null,
        public readonly ?string $localProductCode = null,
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

    public function getItemByNumber(int $number): ?LandedCostItem
    {
        foreach ($this->items as $item) {
            if ($item->number === $number) {
                return $item;
            }
        }

        return null;
    }
}
