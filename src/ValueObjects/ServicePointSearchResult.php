<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Result of a `GET /servicepoints` search.
 *
 * The locator answers HTTP 200 even when it found nothing or when it degraded
 * the search (mixed units of measure, unresolvable address) — `statusCode` and
 * an empty `servicePoints` list are the only signals, so check both.
 */
final class ServicePointSearchResult
{
    /** GSPL's own success code, unrelated to the HTTP status. */
    public const STATUS_OK = 1;

    /**
     * @param list<ServicePoint> $servicePoints
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     */
    public function __construct(
        public readonly array $servicePoints,
        public readonly ?int $statusCode = null,
        public readonly ?string $statusMessage = null,
        public readonly ?string $searchAddress = null,
        public readonly ?GeoCoordinates $searchLocation = null,
        public readonly array $raw = [],
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->servicePoints === [];
    }

    public function first(): ?ServicePoint
    {
        return $this->servicePoints[0] ?? null;
    }
}
