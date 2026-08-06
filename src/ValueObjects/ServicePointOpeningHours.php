<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * One opening interval of a service point, e.g. MONDAY 10:00-16:30.
 *
 * DHL emits one entry per continuous interval, so a point closing for lunch
 * appears twice for the same `dayOfWeek`, and days it is closed are absent.
 */
final class ServicePointOpeningHours
{
    public function __construct(
        public readonly ?string $dayOfWeek,
        public readonly ?string $openingTime,
        public readonly ?string $closingTime,
    ) {
    }
}
