<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Result of `PATCH /shipments/{trackingNumber}/add-piece`.
 *
 * The 3.3.1 spec documents no response body for the success case, but DHL does
 * answer with the shipment's tracking number, the piece tracking numbers and —
 * when labels were requested — the label documents. Everything is therefore
 * optional and an empty body parses into an object with empty collections.
 */
final class AddedPieces
{
    /**
     * @param list<array<string, mixed>> $packages Raw package entries as returned by DHL
     *        (piece `trackingNumber`, `referenceNumber`, ...).
     * @param list<DhlDocument> $documents Labels/waybill documents, when requested.
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly ?string $shipmentTrackingNumber = null,
        public readonly array $packages = [],
        public readonly array $documents = [],
        public readonly array $warnings = [],
    ) {
    }

    /**
     * Tracking numbers of the pieces DHL reported back, in the order received.
     *
     * @return list<string>
     */
    public function getPieceTrackingNumbers(): array
    {
        $numbers = [];
        foreach ($this->packages as $package) {
            $number = $package['trackingNumber'] ?? null;
            if (is_string($number) && $number !== '') {
                $numbers[] = $number;
            }
        }

        return $numbers;
    }
}
