<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Postal address of a service point.
 *
 * The locator uses its own field names (`city`, `zipCode`, `country`) and fills
 * them from the GREF database, which is allowed to leave any of them empty — so
 * this is deliberately not the validating shipment `Address`.
 */
final class ServicePointAddress
{
    public function __construct(
        public readonly ?string $addressLine1 = null,
        public readonly ?string $addressLine2 = null,
        public readonly ?string $addressLine3 = null,
        public readonly ?string $street = null,
        public readonly ?string $houseNumber = null,
        public readonly ?string $city = null,
        public readonly ?string $zipCode = null,
        public readonly ?string $state = null,
        public readonly ?string $country = null,
        public readonly ?string $countryDivisionCode = null,
    ) {
    }
}
