<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * A latitude/longitude pair as returned by the service point locator.
 */
final class GeoCoordinates
{
    public function __construct(
        public readonly ?float $latitude,
        public readonly ?float $longitude,
    ) {
    }
}
