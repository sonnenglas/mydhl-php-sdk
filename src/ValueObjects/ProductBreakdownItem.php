<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * One entry of a product's `breakdown` — either the product itself (the first
 * occurrence) or an optional service that can be added to it. `serviceCode` is
 * the code to pass to `/shipments` when booking that service.
 */
final class ProductBreakdownItem
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $serviceCode = null,
        public readonly ?string $localServiceCode = null,
        public readonly ?string $typeCode = null,
        public readonly ?string $serviceTypeCode = null,
        public readonly bool $isCustomerAgreement = false,
        public readonly bool $isMarketedService = false,
        public readonly bool $isBillingServiceIndicator = false,
    ) {
    }
}
