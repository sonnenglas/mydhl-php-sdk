<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Outcome of `POST /early-shipment-screening`.
 *
 * DHL answers with one free-text `status` line that opens with a traffic-light
 * word — 'GREEN. The shipment is ok to consolidate.' or 'RED. Do not
 * consolidate the shipment.'. Only that leading word is contractual, so it is
 * the only part parsed; the sentence is kept verbatim in `status`.
 *
 * A RED result is never explained: DHL will not disclose which piece of data
 * matched, and re-screening the same shipment stays RED until a DHL Denied
 * Party agent has reviewed it.
 */
final class EarlyShipmentScreeningResult
{
    public const RESULT_GREEN = 'GREEN';
    public const RESULT_RED = 'RED';

    /**
     * @param list<string> $warnings
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     */
    public function __construct(
        public readonly string $status,
        public readonly array $warnings = [],
        public readonly array $raw = [],
    ) {
    }

    /**
     * The traffic-light word, uppercased, or null when DHL phrased the status
     * in a way we do not recognise.
     */
    public function getResultCode(): ?string
    {
        if (preg_match('/^\s*(GREEN|RED)\b/i', $this->status, $matches) !== 1) {
            return null;
        }

        return strtoupper($matches[1]);
    }

    /** Cleared for consolidation. */
    public function isGreen(): bool
    {
        return $this->getResultCode() === self::RESULT_GREEN;
    }

    /** Flagged as a potential Denied Party match — do not consolidate. */
    public function isRed(): bool
    {
        return $this->getResultCode() === self::RESULT_RED;
    }
}
