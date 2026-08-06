<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Query for `GET /servicepoints` — the Global Service Point Locator (GSPL)
 * proxy that returns DHL Express drop-off / pick-up locations.
 *
 * A search is anchored in exactly one way: by `address` (plus `countryCode`),
 * by a latitude/longitude pair, by `servicePointID`, or by `idf`. The ID-based
 * anchors always return a single service point and make the result-count and
 * distance filters meaningless — DHL ignores them silently.
 */
final class ServicePointRequest
{
    public const TYPE_CITY = 'CTY';
    public const TYPE_STATION = 'STN';
    public const TYPE_PARTNER = 'PRT';
    public const TYPE_TWENTYFOURSEVEN = '247';

    public const STATUS_ACTIVE = 'A';

    /** GREF caps the result list at 50 regardless of what is asked for. */
    public const MAX_RESULTS = 50;

    /** @var list<string> */
    private const ALLOWED_TYPES = [self::TYPE_CITY, self::TYPE_STATION, self::TYPE_PARTNER, self::TYPE_TWENTYFOURSEVEN];

    /** @var list<string> */
    private const ALLOWED_STATUSES = ['A', 'S', 'U', 'X', 'Y'];

    /** @var list<string> */
    private const ALLOWED_DAYS = ['0', '1', '2', '3', '4', '5', '6'];

    /**
     * @param list<string> $capability Physical process capability codes, e.g. ['86', '87'].
     * @param list<string> $openDay Weekdays the point must be open on, 0 (Sunday) to 6 (Saturday).
     * @param list<string> $servicePointTypes One or more of the TYPE_* constants.
     */
    public function __construct(
        public readonly string $address = '',
        public readonly string $countryCode = '',
        public readonly string $servicePointID = '',
        public readonly string $idf = '',
        public readonly string $latitude = '',
        public readonly string $longitude = '',
        public readonly string $placeId = '',
        public readonly string $providerId = '',
        public readonly ?int $servicePointResults = null,
        public readonly array $capability = [],
        public readonly array $servicePointTypes = [],
        public readonly string $maxDistance = '',
        public readonly string $openBefore = '',
        public readonly string $openAfter = '',
        public readonly array $openDay = [],
        public readonly string $weight = '',
        public readonly string $weightUom = '',
        public readonly string $length = '',
        public readonly string $width = '',
        public readonly string $height = '',
        public readonly string $dimensionsUom = '',
        public readonly string $resultUom = '',
        public readonly string $serviceAreaCode = '',
        public readonly string $pieceCountLimit = '',
        public readonly ?bool $importCharges = null,
        public readonly string $language = '',
        public readonly string $languageScriptCode = '',
        public readonly string $languageCountryCode = '',
        public readonly string $svpStatus = '',
        public readonly string $combineParameters = '',
        public readonly string $edd = '',
        public readonly ?bool $excludeFullyBooked = null,
        public readonly string $shipmentID = '',
        public readonly string $pieceID = '',
        public readonly string $shipmentOriginServiceAreaCode = '',
        public readonly ?bool $isResultsSpecificCapabRequired = null,
        public readonly string $clientAppCode = '',
        public readonly string $sessionToken = '',
    ) {
        $this->validate();
    }

    /**
     * Search around a postal address. DHL geocodes it, so `countryCode` is
     * required — without it the geocoder has no country to disambiguate in.
     */
    public static function byAddress(
        string $address,
        string $countryCode,
        int $servicePointResults = 10,
    ): self {
        return new self(
            address: $address,
            countryCode: $countryCode,
            servicePointResults: $servicePointResults,
        );
    }

    /**
     * Search around a geo position. `countryCode` stays optional here but still
     * drives the returned time format and distance unit when supplied.
     */
    public static function byCoordinates(
        string $latitude,
        string $longitude,
        string $countryCode = '',
        int $servicePointResults = 10,
    ): self {
        return new self(
            countryCode: $countryCode,
            latitude: $latitude,
            longitude: $longitude,
            servicePointResults: $servicePointResults,
        );
    }

    /** Look up one known service point, e.g. 'BRU001'. */
    public static function byServicePointId(string $servicePointID): self
    {
        return new self(servicePointID: $servicePointID);
    }

    /** Look up one known facility by its country-legacy reference, e.g. 'ES282291'. */
    public static function byFacilityReference(string $idf): self
    {
        return new self(idf: $idf);
    }

    /**
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [
            'address' => $this->address,
            'countryCode' => $this->countryCode,
            'servicePointID' => $this->servicePointID,
            'idf' => $this->idf,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'placeId' => $this->placeId,
            'providerId' => $this->providerId,
            'servicePointResults' => $this->servicePointResults === null ? '' : (string) $this->servicePointResults,
            'capability' => implode(',', $this->capability),
            'servicePointTypes' => implode(',', $this->servicePointTypes),
            'maxDistance' => $this->maxDistance,
            'openBefore' => $this->openBefore,
            'openAfter' => $this->openAfter,
            'openDay' => implode(',', $this->openDay),
            'weight' => $this->weight,
            'weightUom' => $this->weightUom,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'dimensionsUom' => $this->dimensionsUom,
            'resultUom' => $this->resultUom,
            'serviceAreaCode' => $this->serviceAreaCode,
            'pieceCountLimit' => $this->pieceCountLimit,
            'importCharges' => self::yesNo($this->importCharges),
            'language' => $this->language,
            'languageScriptCode' => $this->languageScriptCode,
            'languageCountryCode' => $this->languageCountryCode,
            'svpStatus' => $this->svpStatus,
            'combineParameters' => $this->combineParameters,
            'edd' => $this->edd,
            'excludeFullyBooked' => self::yesNo($this->excludeFullyBooked),
            'shipmentID' => $this->shipmentID,
            'pieceID' => $this->pieceID,
            'shipmentOriginServiceAreaCode' => $this->shipmentOriginServiceAreaCode,
            'isResultsSpecificCapabRequired' => self::trueFalse($this->isResultsSpecificCapabRequired),
            'clientAppCode' => $this->clientAppCode,
            'sessionToken' => $this->sessionToken,
        ];

        return array_filter($query, static fn (string $value): bool => $value !== '');
    }

    private static function yesNo(?bool $value): string
    {
        if ($value === null) {
            return '';
        }

        return $value ? 'y' : 'n';
    }

    private static function trueFalse(?bool $value): string
    {
        if ($value === null) {
            return '';
        }

        return $value ? 'true' : 'false';
    }

    private function validate(): void
    {
        $hasCoordinates = $this->latitude !== '' && $this->longitude !== '';

        if ($this->address === '' && $this->servicePointID === '' && $this->idf === '' && !$hasCoordinates) {
            throw new InvalidArgumentException(
                'A servicepoint search needs one anchor: address, servicePointID, idf, or latitude + longitude.',
            );
        }

        if (($this->latitude === '') !== ($this->longitude === '')) {
            throw new InvalidArgumentException('latitude and longitude must be provided together.');
        }

        // DHL rejects a request that carries more than one of these: each one
        // selects a different lookup path in GSPL and they cannot be combined.
        $anchors = array_filter(
            ['address' => $this->address, 'servicePointID' => $this->servicePointID, 'idf' => $this->idf],
            static fn (string $value): bool => $value !== '',
        );

        if (count($anchors) > 1) {
            throw new InvalidArgumentException(
                'address, servicePointID and idf are mutually exclusive. Given: '
                . implode(', ', array_keys($anchors)) . '.',
            );
        }

        if ($this->address !== '' && $this->countryCode === '') {
            throw new InvalidArgumentException('countryCode is required when searching by address.');
        }

        // Mandatory for the geocoded searches; ignored for the ID-based ones,
        // which always return exactly one point even if coordinates come along.
        $isGeocodedSearch = $anchors === [] || array_key_exists('address', $anchors);

        if ($this->servicePointResults === null && $isGeocodedSearch && ($this->address !== '' || $hasCoordinates)) {
            throw new InvalidArgumentException(
                'servicePointResults is required when searching by address or by latitude/longitude.',
            );
        }

        if ($this->countryCode !== '' && strlen($this->countryCode) !== 2) {
            throw new InvalidArgumentException(
                "countryCode must be an ISO 3166-1 alpha-2 code. Entered: {$this->countryCode}",
            );
        }

        if ($this->servicePointID !== '' && strlen($this->servicePointID) !== 6) {
            throw new InvalidArgumentException(
                "servicePointID must be exactly 6 characters. Entered: {$this->servicePointID}",
            );
        }

        if ($this->servicePointResults !== null
            && ($this->servicePointResults < 1 || $this->servicePointResults > self::MAX_RESULTS)
        ) {
            throw new InvalidArgumentException(
                'servicePointResults must be between 1 and ' . self::MAX_RESULTS . '.',
            );
        }

        self::validateTime($this->openBefore, 'openBefore');
        self::validateTime($this->openAfter, 'openAfter');

        foreach ($this->openDay as $day) {
            if (!in_array($day, self::ALLOWED_DAYS, true)) {
                throw new InvalidArgumentException(
                    "openDay must contain only '0'-'6' (Sunday to Saturday). Entered: {$day}",
                );
            }
        }

        foreach ($this->servicePointTypes as $type) {
            if (!in_array($type, self::ALLOWED_TYPES, true)) {
                throw new InvalidArgumentException(
                    'servicePointTypes must contain only ' . implode(', ', self::ALLOWED_TYPES) . ". Entered: {$type}",
                );
            }
        }

        self::validateEnum($this->weightUom, ['kg', 'lb'], 'weightUom');
        self::validateEnum($this->dimensionsUom, ['cm', 'in'], 'dimensionsUom');
        self::validateEnum($this->resultUom, ['km', 'mi'], 'resultUom');

        if ($this->svpStatus !== '' && !in_array($this->svpStatus, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException(
                'svpStatus must be one of ' . implode(', ', self::ALLOWED_STATUSES) . ". Entered: {$this->svpStatus}",
            );
        }

        if ($this->weight !== '' && $this->weightUom === '') {
            throw new InvalidArgumentException('weightUom is required when weight is given.');
        }

        $hasDimension = $this->length !== '' || $this->width !== '' || $this->height !== '';
        if ($hasDimension && $this->dimensionsUom === '') {
            throw new InvalidArgumentException('dimensionsUom is required when length, width or height is given.');
        }
    }

    private static function validateTime(string $value, string $field): void
    {
        if ($value === '') {
            return;
        }

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
            throw new InvalidArgumentException("{$field} must be in HH:MM format (00:00-23:59). Entered: {$value}");
        }
    }

    /**
     * @param list<string> $allowed
     */
    private static function validateEnum(string $value, array $allowed, string $field): void
    {
        if ($value === '') {
            return;
        }

        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException(
                "{$field} must be one of " . implode(', ', $allowed) . ". Entered: {$value}",
            );
        }
    }
}
