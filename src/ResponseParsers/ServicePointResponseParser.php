<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\GeoCoordinates;
use Sonnenglas\MyDHL\ValueObjects\ServicePoint;
use Sonnenglas\MyDHL\ValueObjects\ServicePointAddress;
use Sonnenglas\MyDHL\ValueObjects\ServicePointCapabilities;
use Sonnenglas\MyDHL\ValueObjects\ServicePointOpeningHours;
use Sonnenglas\MyDHL\ValueObjects\ServicePointSearchResult;

final class ServicePointResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    public function parse(): ServicePointSearchResult
    {
        $status = self::toArray($this->response['status'] ?? null);
        $servicePoints = self::toArray($this->response['servicePoints'] ?? null);

        $points = [];
        foreach ($servicePoints as $servicePoint) {
            if (!is_array($servicePoint)) {
                continue;
            }
            /** @var array<string, mixed> $servicePoint */
            $points[] = $this->parseServicePoint($servicePoint);
        }

        return new ServicePointSearchResult(
            servicePoints: $points,
            statusCode: self::optionalInt($status['statusCode'] ?? null),
            statusMessage: self::optionalString($status['statusMessage'] ?? null),
            searchAddress: self::optionalString($this->response['searchAddress'] ?? null),
            searchLocation: self::parseGeoLocation($this->response['searchLocation'] ?? null),
            raw: $this->response,
        );
    }

    /**
     * @param array<string, mixed> $servicePoint
     */
    private function parseServicePoint(array $servicePoint): ServicePoint
    {
        $contactDetails = self::toArray($servicePoint['contactDetails'] ?? null);

        return new ServicePoint(
            facilityId: self::optionalString($servicePoint['facilityId'] ?? null),
            servicePointName: self::optionalString($servicePoint['servicePointName'] ?? null),
            servicePointType: self::optionalString($servicePoint['servicePointType'] ?? null),
            facilityTypeCode: self::optionalString($servicePoint['facilityTypeCode'] ?? null),
            serviceAreaCode: self::optionalString($servicePoint['serviceAreaCode'] ?? null),
            localName: self::optionalString($servicePoint['localName'] ?? null),
            address: self::parseAddress($servicePoint['address'] ?? null),
            geoLocation: self::parseGeoLocation($servicePoint['geoLocation'] ?? null),
            distance: self::optionalString($servicePoint['distance'] ?? null),
            distanceMetric: self::optionalFloat($servicePoint['distanceMetric'] ?? null),
            shippingCutOffTime: self::optionalString($servicePoint['shippingCutOffTime'] ?? null),
            openingHours: self::parseOpeningHours($servicePoint['openingHours'] ?? null),
            capabilities: self::parseCapabilities($servicePoint['servicePointCapabilities'] ?? null),
            phoneNumber: self::optionalString($contactDetails['phoneNumber'] ?? null),
            email: self::optionalString($contactDetails['email'] ?? null),
            svpStatus: self::optionalString($servicePoint['svpStatus'] ?? null),
            raw: $servicePoint,
        );
    }

    private static function parseAddress(mixed $address): ?ServicePointAddress
    {
        if (!is_array($address)) {
            return null;
        }

        return new ServicePointAddress(
            addressLine1: self::optionalString($address['addressLine1'] ?? null),
            addressLine2: self::optionalString($address['addressLine2'] ?? null),
            addressLine3: self::optionalString($address['addressLine3'] ?? null),
            street: self::optionalString($address['street'] ?? null),
            houseNumber: self::optionalString($address['houseNumber'] ?? null),
            city: self::optionalString($address['city'] ?? null),
            zipCode: self::optionalString($address['zipCode'] ?? null),
            state: self::optionalString($address['state'] ?? null),
            country: self::optionalString($address['country'] ?? null),
            countryDivisionCode: self::optionalString($address['countryDivisionCode'] ?? null),
        );
    }

    private static function parseGeoLocation(mixed $geoLocation): ?GeoCoordinates
    {
        if (!is_array($geoLocation)) {
            return null;
        }

        $latitude = self::optionalFloat($geoLocation['latitude'] ?? null);
        $longitude = self::optionalFloat($geoLocation['longitude'] ?? null);

        if ($latitude === null && $longitude === null) {
            return null;
        }

        return new GeoCoordinates($latitude, $longitude);
    }

    /**
     * @return list<ServicePointOpeningHours>
     */
    private static function parseOpeningHours(mixed $openingHours): array
    {
        if (!is_array($openingHours)) {
            return [];
        }

        // DHL nests the weekday list inside a wrapper that also carries holidays
        // and pre-rendered HTML, and the wrapper reuses the key `openingHours`.
        $entries = $openingHours['openingHours'] ?? null;
        if (!is_array($entries)) {
            return [];
        }

        $result = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $result[] = new ServicePointOpeningHours(
                dayOfWeek: self::optionalString($entry['dayOfWeek'] ?? null),
                openingTime: self::optionalString($entry['openingTime'] ?? null),
                closingTime: self::optionalString($entry['closingTime'] ?? null),
            );
        }

        return $result;
    }

    private static function parseCapabilities(mixed $capabilities): ?ServicePointCapabilities
    {
        if (!is_array($capabilities)) {
            return null;
        }

        /** @var array<string, mixed> $capabilities */
        return new ServicePointCapabilities(
            shipmentDropOff: self::optionalBool($capabilities['shipmentDropOff'] ?? null),
            shipmentCollection: self::optionalBool($capabilities['shipmentCollection'] ?? null),
            internationalShipping: self::optionalBool($capabilities['internationalShipping'] ?? null),
            domesticShipping: self::optionalBool($capabilities['domesticShipping'] ?? null),
            accountShippers: self::optionalBool($capabilities['accountShippers'] ?? null),
            labelPrinting: self::optionalBool($capabilities['labelPrinting'] ?? null),
            prePrintReturnLabel: self::optionalBool($capabilities['prePrintReturnLabel'] ?? null),
            labelFree: self::optionalBool($capabilities['labelFree'] ?? null),
            importCharges: self::optionalBool($capabilities['importCharges'] ?? null),
            packaging: self::optionalBool($capabilities['packaging'] ?? null),
            insurance: self::optionalBool($capabilities['insurance'] ?? null),
            parkingAvailable: self::optionalBool($capabilities['parkingAvailable'] ?? null),
            disabledAccess: self::optionalBool($capabilities['disabledAccess'] ?? null),
            payWithCash: self::optionalBool($capabilities['payWithCash'] ?? null),
            payWithCreditCard: self::optionalBool($capabilities['payWithCreditCard'] ?? null),
            pieceWeightLimit: self::optionalFloat($capabilities['pieceWeightLimit'] ?? null),
            pieceWeightLimitUnit: self::optionalString($capabilities['pieceWeightLimitUnit'] ?? null),
            pieceDimensionsLimit: self::parseDimensions($capabilities['pieceDimensionsLimit'] ?? null),
            pieceDimensionsLimitUnit: self::optionalString($capabilities['pieceDimensionsLimitUnit'] ?? null),
            pieceCountLimit: self::optionalInt($capabilities['pieceCountLimit'] ?? null),
            capabilityCodes: self::parseCapabilityCodes($capabilities['capabilityCodes'] ?? null),
            raw: $capabilities,
        );
    }

    /**
     * @return array<string, float>
     */
    private static function parseDimensions(mixed $dimensions): array
    {
        if (!is_array($dimensions)) {
            return [];
        }

        $result = [];
        foreach ($dimensions as $key => $value) {
            $parsed = self::optionalFloat($value);
            if ($parsed !== null) {
                $result[Cast::string($key)] = $parsed;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private static function parseCapabilityCodes(mixed $codes): array
    {
        if (!is_string($codes) || $codes === '') {
            return [];
        }

        $result = [];
        foreach (explode(',', $codes) as $code) {
            $code = trim($code);
            if ($code !== '') {
                $result[] = $code;
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    private static function optionalString(mixed $value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }

        return Cast::string($value);
    }

    private static function optionalFloat(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }

        return null;
    }

    private static function optionalInt(mixed $value): ?int
    {
        $float = self::optionalFloat($value);

        return $float === null ? null : (int) $float;
    }

    private static function optionalBool(mixed $value): ?bool
    {
        return is_bool($value) ? $value : null;
    }
}
