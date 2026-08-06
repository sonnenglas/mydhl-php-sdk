<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Whether DHL has physically collected a shipment.
 *
 * MyDHL exposes no way to read a pickup booking back — `/pickups` only accepts
 * POST, PATCH and DELETE — so a booking's fate can be established solely from
 * the shipment's tracking scans. A booking confirmed with a dispatch
 * confirmation number therefore proves nothing about the courier having shown
 * up; only a scan does.
 */
enum PickupStatus: string
{
    /** DHL recorded a pickup scan (`PU`) for the shipment. */
    case Collected = 'collected';

    /**
     * No pickup scan, but the shipment carries other scans — it did reach DHL,
     * which happens when a parcel is dropped off or the pickup scan is skipped.
     */
    case Scanned = 'scanned';

    /** DHL has no scan whatsoever — the parcel never entered the network. */
    case NotCollected = 'not_collected';

    /**
     * True when the parcel demonstrably reached DHL, whether or not the pickup
     * itself was scanned.
     */
    public function hasEnteredNetwork(): bool
    {
        return $this !== self::NotCollected;
    }
}
