<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Exception;

final class TrackedShipment
{
    /**
     * @param list<TrackingEvent> $events
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     * @param list<TrackedPiece> $pieces
     */
    public function __construct(
        public readonly string $shipmentTrackingNumber,
        public readonly string $status,
        public readonly ?string $shipmentTimestamp,
        public readonly ?string $productCode,
        public readonly ?string $description,
        public readonly ?float $totalWeight,
        public readonly ?string $unitOfMeasurements,
        public readonly array $events,
        public readonly array $raw,
        public readonly array $pieces = [],
    ) {
    }

    public function getLatestEvent(): ?TrackingEvent
    {
        return $this->events[0] ?? null;
    }

    /**
     * Whether DHL collected the parcel — the only way to check a pickup, since
     * MyDHL cannot be asked about a booking directly.
     */
    public function getPickupStatus(): PickupStatus
    {
        if ($this->getPickupEvent() !== null) {
            return PickupStatus::Collected;
        }

        return $this->hasAnyScan() ? PickupStatus::Scanned : PickupStatus::NotCollected;
    }

    public function getPickupEvent(): ?TrackingEvent
    {
        foreach ($this->getAllEvents() as $event) {
            if ($event->isPickup()) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public function getPickedUpAt(): ?DateTimeImmutable
    {
        return $this->getPickupEvent()?->getOccurredAt();
    }

    public function hasAnyScan(): bool
    {
        return $this->getAllEvents() !== [];
    }

    /**
     * Shipment-level scans plus those DHL only attached to individual pieces.
     *
     * @return list<TrackingEvent>
     */
    public function getAllEvents(): array
    {
        $events = $this->events;

        foreach ($this->pieces as $piece) {
            foreach ($piece->events as $event) {
                $events[] = $event;
            }
        }

        return $events;
    }
}
