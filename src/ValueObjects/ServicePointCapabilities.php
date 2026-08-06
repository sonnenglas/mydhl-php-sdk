<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * What a service point can actually do for a shipment.
 *
 * Every flag is nullable: DHL omits a capability it has no data for, and that
 * is not the same as the capability being unavailable.
 */
final class ServicePointCapabilities
{
    /**
     * @param array<string, float> $pieceDimensionsLimit Keyed 'L', 'W', 'H' as DHL sends them.
     * @param list<string> $capabilityCodes Physical process capability codes, split from DHL's CSV string.
     * @param array<string, mixed> $raw Raw capability payload for flags not modelled here.
     */
    public function __construct(
        public readonly ?bool $shipmentDropOff = null,
        public readonly ?bool $shipmentCollection = null,
        public readonly ?bool $internationalShipping = null,
        public readonly ?bool $domesticShipping = null,
        public readonly ?bool $accountShippers = null,
        public readonly ?bool $labelPrinting = null,
        public readonly ?bool $prePrintReturnLabel = null,
        public readonly ?bool $labelFree = null,
        public readonly ?bool $importCharges = null,
        public readonly ?bool $packaging = null,
        public readonly ?bool $insurance = null,
        public readonly ?bool $parkingAvailable = null,
        public readonly ?bool $disabledAccess = null,
        public readonly ?bool $payWithCash = null,
        public readonly ?bool $payWithCreditCard = null,
        public readonly ?float $pieceWeightLimit = null,
        public readonly ?string $pieceWeightLimitUnit = null,
        public readonly array $pieceDimensionsLimit = [],
        public readonly ?string $pieceDimensionsLimitUnit = null,
        public readonly ?int $pieceCountLimit = null,
        public readonly array $capabilityCodes = [],
        public readonly array $raw = [],
    ) {
    }

    public function supports(string $capabilityCode): bool
    {
        return in_array($capabilityCode, $this->capabilityCodes, true);
    }
}
