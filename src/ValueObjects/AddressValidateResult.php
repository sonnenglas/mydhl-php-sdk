<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * A single serviceable address returned by `GET /address-validate`.
 *
 * DHL echoes the address in its own spelling — `cityName` is typically
 * upper-cased and may differ from what was sent when strict validation is off.
 */
final class AddressValidateResult
{
    public function __construct(
        public readonly string $countryCode,
        public readonly string $postalCode,
        public readonly ?string $cityName = null,
        public readonly ?string $countyName = null,
        public readonly ?string $serviceAreaCode = null,
        public readonly ?string $serviceAreaDescription = null,
        public readonly ?string $gmtOffset = null,
    ) {
    }
}
