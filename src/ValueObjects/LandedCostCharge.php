<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * One line of a landed cost breakdown — a duty, a tax, a fee or a freight
 * charge, either on shipment level or on a single item.
 */
final class LandedCostCharge
{
    public const TYPE_DUTY = 'DUTY';
    public const TYPE_TAX = 'TAX';
    public const TYPE_FEE = 'FEE';

    public function __construct(
        public readonly string $name,
        public readonly ?float $price,
        public readonly ?string $currency,
        public readonly ?string $typeCode = null,
        public readonly ?string $serviceCode = null,
        public readonly ?string $tariffRateFormula = null,
    ) {
    }

    /**
     * Sums the charges carrying the given type code, e.g. all duties.
     *
     * @param list<self> $charges
     */
    public static function sumByTypeCode(array $charges, string $typeCode): float
    {
        $total = 0.0;

        foreach ($charges as $charge) {
            if ($charge->typeCode === $typeCode && $charge->price !== null) {
                $total += $charge->price;
            }
        }

        return $total;
    }
}
