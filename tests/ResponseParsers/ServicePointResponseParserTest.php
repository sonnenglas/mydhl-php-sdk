<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\ServicePointResponseParser;
use Sonnenglas\MyDHL\ValueObjects\ServicePoint;
use Tests\TestCase;

final class ServicePointResponseParserTest extends TestCase
{
    public function testParsesTheCoreServicePointFields(): void
    {
        $point = self::firstPoint();

        self::assertSame('BER001', $point->facilityId);
        self::assertSame('DHL Service Point', $point->servicePointName);
        self::assertSame(ServicePoint::TYPE_PARTNER, $point->servicePointType);
        self::assertSame('BER', $point->serviceAreaCode);
        self::assertSame('0.31 km', $point->distance);
        self::assertSame(0.31, $point->distanceMetric);
        self::assertSame('16:00:00.000', $point->shippingCutOffTime);
        self::assertSame('0228 5401 0000', $point->phoneNumber);
        self::assertNull($point->email);
    }

    public function testParsesAddressAndGeoLocation(): void
    {
        $point = self::firstPoint();

        self::assertNotNull($point->address);
        self::assertSame('Rathausstrasse 5', $point->address->addressLine1);
        self::assertSame('BERLIN', $point->address->city);
        self::assertSame('10178', $point->address->zipCode);
        self::assertSame('DE', $point->address->country);
        self::assertNull($point->address->state);

        self::assertNotNull($point->geoLocation);
        self::assertSame(52.5205, $point->geoLocation->latitude);
        self::assertSame(13.4145, $point->geoLocation->longitude);
    }

    /**
     * DHL nests the weekday list one level deep inside a wrapper that reuses
     * the key `openingHours` and also carries holidays and HTML fragments.
     */
    public function testParsesTheNestedOpeningHoursList(): void
    {
        $point = self::firstPoint();

        self::assertCount(3, $point->openingHours);
        self::assertSame('MONDAY', $point->openingHours[0]->dayOfWeek);
        self::assertSame('09:00', $point->openingHours[0]->openingTime);
        self::assertSame('13:00', $point->openingHours[0]->closingTime);
    }

    /**
     * A point closing over lunch is sent as two intervals for the same day.
     */
    public function testOpeningHoursForADayReturnEveryInterval(): void
    {
        $point = self::firstPoint();

        self::assertCount(2, $point->getOpeningHoursForDay('monday'));
        self::assertCount(1, $point->getOpeningHoursForDay('TUESDAY'));
        self::assertCount(0, $point->getOpeningHoursForDay('SUNDAY'));
    }

    public function testParsesCapabilitiesAndSplitsTheCapabilityCodeList(): void
    {
        $capabilities = self::firstPoint()->capabilities;

        self::assertNotNull($capabilities);
        self::assertTrue($capabilities->shipmentDropOff);
        self::assertFalse($capabilities->insurance);
        self::assertSame(25.0, $capabilities->pieceWeightLimit);
        self::assertSame('KG', $capabilities->pieceWeightLimitUnit);
        self::assertSame(['L' => 55.0, 'W' => 45.0, 'H' => 40.0], $capabilities->pieceDimensionsLimit);
        self::assertSame(5, $capabilities->pieceCountLimit);
        self::assertSame(['73', '74', '78', '79', '81', '86', '87'], $capabilities->capabilityCodes);
        self::assertTrue($capabilities->supports('86'));
        self::assertFalse($capabilities->supports('99'));
    }

    /**
     * A missing flag means DHL has no data, which is not the same as the
     * capability being unavailable — so it must stay null, not become false.
     */
    public function testMissingCapabilitiesAndFieldsStayNull(): void
    {
        $result = (new ServicePointResponseParser(self::loadJsonFixture('fixtures/servicepoints.json')))->parse();
        $second = $result->servicePoints[1];

        self::assertNull($second->capabilities);
        self::assertNull($second->shippingCutOffTime);
        self::assertNull($second->localName);
        self::assertSame([], $second->openingHours);
    }

    public function testParsesSearchMetadataAndKeepsTheRawPayload(): void
    {
        $result = (new ServicePointResponseParser(self::loadJsonFixture('fixtures/servicepoints.json')))->parse();

        self::assertSame(1, $result->statusCode);
        self::assertSame('OK', $result->statusMessage);
        self::assertSame('Alexanderplatz, Berlin', $result->searchAddress);
        self::assertNotNull($result->searchLocation);
        self::assertSame(13.4132147, $result->searchLocation->longitude);
        self::assertArrayHasKey('mapLanguage', $result->raw);
        self::assertArrayHasKey('distanceValue', $result->servicePoints[0]->raw);
    }

    public function testAnEmptyPayloadDoesNotBlowUp(): void
    {
        $result = (new ServicePointResponseParser([]))->parse();

        self::assertTrue($result->isEmpty());
        self::assertNull($result->statusCode);
        self::assertNull($result->searchLocation);
    }

    public function testMalformedServicePointEntriesAreSkipped(): void
    {
        $result = (new ServicePointResponseParser([
            'servicePoints' => ['not-an-object', ['facilityId' => 'BER001']],
        ]))->parse();

        self::assertCount(1, $result->servicePoints);
        self::assertSame('BER001', $result->servicePoints[0]->facilityId);
    }

    private static function firstPoint(): ServicePoint
    {
        $result = (new ServicePointResponseParser(self::loadJsonFixture('fixtures/servicepoints.json')))->parse();
        $point = $result->first();
        self::assertNotNull($point);

        return $point;
    }
}
