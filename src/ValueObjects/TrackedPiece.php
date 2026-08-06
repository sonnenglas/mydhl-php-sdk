<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * A single piece of a tracked shipment.
 *
 * Pieces carry their own scans, and DHL does not always mirror them onto the
 * shipment, so piece events matter when asking whether anything was collected.
 */
final class TrackedPiece
{
    /**
     * @param list<TrackingEvent> $events
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     */
    public function __construct(
        public readonly ?int $number,
        public readonly ?string $shipmentTrackingNumber,
        public readonly ?string $trackingNumber,
        public readonly ?float $weight,
        public readonly array $events,
        public readonly array $raw = [],
    ) {
    }
}
