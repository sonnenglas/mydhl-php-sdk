<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * A single DHL Express service point returned by `GET /servicepoints`.
 *
 * The locator is a proxy over the GREF/GSPL databases and returns far more per
 * point than is modelled here (promotions, capacity, timezone objects, HTML
 * fragments meant for DHL's own widgets) — reach for `raw` for those.
 */
final class ServicePoint
{
    public const TYPE_CITY = 'CITY';
    public const TYPE_STATION = 'STATION';
    public const TYPE_PARTNER = 'PARTNER';
    public const TYPE_TWENTYFOURSEVEN = 'TWENTYFOURSEVEN';

    /**
     * @param list<ServicePointOpeningHours> $openingHours
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     */
    public function __construct(
        public readonly ?string $facilityId,
        public readonly ?string $servicePointName,
        public readonly ?string $servicePointType = null,
        public readonly ?string $facilityTypeCode = null,
        public readonly ?string $serviceAreaCode = null,
        public readonly ?string $localName = null,
        public readonly ?ServicePointAddress $address = null,
        public readonly ?GeoCoordinates $geoLocation = null,
        public readonly ?string $distance = null,
        public readonly ?float $distanceMetric = null,
        public readonly ?string $shippingCutOffTime = null,
        public readonly array $openingHours = [],
        public readonly ?ServicePointCapabilities $capabilities = null,
        public readonly ?string $phoneNumber = null,
        public readonly ?string $email = null,
        public readonly ?string $svpStatus = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * Opening intervals for one weekday, e.g. 'MONDAY'. Matching is
     * case-insensitive because DHL's casing follows the requested language.
     *
     * @return list<ServicePointOpeningHours>
     */
    public function getOpeningHoursForDay(string $dayOfWeek): array
    {
        $result = [];
        foreach ($this->openingHours as $hours) {
            if ($hours->dayOfWeek !== null && strcasecmp($hours->dayOfWeek, $dayOfWeek) === 0) {
                $result[] = $hours;
            }
        }

        return $result;
    }
}
