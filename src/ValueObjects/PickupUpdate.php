<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Response value object for `PATCH /pickups/{dispatchConfirmationNumber}`.
 *
 * An update always concerns exactly one existing booking, so — unlike
 * `PickupBooking`, which can consolidate several bookings into one courier
 * visit — the confirmation number comes back as a single value.
 */
final class PickupUpdate
{
    /**
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly ?string $dispatchConfirmationNumber,
        public readonly ?string $readyByTime,
        public readonly ?string $nextPickupDate,
        public readonly array $warnings = [],
    ) {
    }
}
