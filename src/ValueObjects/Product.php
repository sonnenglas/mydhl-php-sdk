<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;

/**
 * A DHL Express product returned by `GET /products`.
 *
 * Same shape as a `/rates` product minus the pricing: the endpoint answers
 * "which products can move this shipment", not "what does it cost".
 */
final class Product
{
    /** Day Definite product. */
    public const NETWORK_DAY_DEFINITE = 'DD';

    /** Time Definite product. */
    public const NETWORK_TIME_DEFINITE = 'TD';

    /**
     * @param list<ProductBreakdownItem> $breakdown
     */
    public function __construct(
        public readonly string $productName,
        public readonly string $productCode,
        public readonly ?string $localProductCode = null,
        public readonly ?string $localProductCountryCode = null,
        public readonly ?string $networkTypeCode = null,
        public readonly bool $isCustomerAgreement = false,
        public readonly ?float $weightVolumetric = null,
        public readonly ?float $weightProvided = null,
        public readonly ?string $weightUnitOfMeasurement = null,
        public readonly array $breakdown = [],
        public readonly ?DateTimeImmutable $estimatedDeliveryDateAndTime = null,
        public readonly ?string $deliveryTypeCode = null,
        public readonly ?int $totalTransitDays = null,
        public readonly ?string $destinationServiceAreaCode = null,
        public readonly ?string $originServiceAreaCode = null,
        public readonly ?DateTimeImmutable $localCutoffDateAndTime = null,
        public readonly bool $pickupNextBusinessDay = false,
    ) {
    }

    /**
     * Service codes offered for this product, ready to be passed to
     * `/shipments` as value added services.
     *
     * @return list<string>
     */
    public function getServiceCodes(): array
    {
        $codes = [];

        foreach ($this->breakdown as $item) {
            if ($item->serviceCode !== null && $item->serviceCode !== '') {
                $codes[] = $item->serviceCode;
            }
        }

        return $codes;
    }
}
