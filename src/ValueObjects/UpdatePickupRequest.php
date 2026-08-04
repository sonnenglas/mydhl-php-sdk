<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;

/**
 * Request payload for `PATCH /pickups/{dispatchConfirmationNumber}`.
 *
 * DHL replaces the whole booking with what is sent here, so an update carries a
 * complete `PickupRequest` — wrapping it keeps both operations validated by the
 * same rules — plus the two identifiers the update endpoint requires on top of a
 * create: the confirmation number being changed and the account the pickup was
 * originally booked with.
 *
 * Note that `plannedPickupDateAndTime` may not be in the past nor more than
 * 10 days ahead; DHL rejects the request otherwise.
 */
final class UpdatePickupRequest
{
    public function __construct(
        public readonly string $dispatchConfirmationNumber,
        public readonly string $originalShipperAccountNumber,
        public readonly PickupRequest $pickup,
    ) {
        if ($dispatchConfirmationNumber === '') {
            throw new MissingArgumentException('UpdatePickupRequest requires a dispatchConfirmationNumber.');
        }

        if ($originalShipperAccountNumber === '') {
            throw new MissingArgumentException('UpdatePickupRequest requires an originalShipperAccountNumber.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return array_merge([
            'dispatchConfirmationNumber' => $this->dispatchConfirmationNumber,
            'originalShipperAccountNumber' => $this->originalShipperAccountNumber,
        ], $this->pickup->toQuery());
    }
}
