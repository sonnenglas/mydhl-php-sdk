<?php

declare(strict_types=1);

namespace Tests\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\ServicePointService;
use Sonnenglas\MyDHL\ValueObjects\ServicePointRequest;
use Tests\TestCase;

final class ServicePointServiceTest extends TestCase
{
    public function testFindByAddressSendsTheGeocodingAnchorToDhl(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'servicepoints',
                [
                    'address' => 'Alexanderplatz, Berlin',
                    'countryCode' => 'DE',
                    'servicePointResults' => '5',
                ],
            )
            ->willReturn(self::loadJsonFixture('fixtures/servicepoints.json'));

        $points = (new ServicePointService($client))->findByAddress('Alexanderplatz, Berlin', 'DE', 5);

        self::assertCount(2, $points);
        self::assertSame('BER001', $points[0]->facilityId);
        self::assertSame('Buchhandlung am Alex', $points[0]->localName);
    }

    public function testFindByServicePointIdReturnsTheSingleMatch(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with('servicepoints', ['servicePointID' => 'BER001'])
            ->willReturn(self::loadJsonFixture('fixtures/servicepoints.json'));

        $point = (new ServicePointService($client))->findByServicePointId('BER001');

        self::assertNotNull($point);
        self::assertSame('BER001', $point->facilityId);
    }

    public function testSearchExposesTheSearchMetadataAndRawPayload(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(self::loadJsonFixture('fixtures/servicepoints.json'));

        $service = new ServicePointService($client);
        $result = $service->search(ServicePointRequest::byCoordinates('52.5219', '13.4132', 'DE'));

        self::assertSame(1, $result->statusCode);
        self::assertSame('Alexanderplatz, Berlin', $result->searchAddress);
        self::assertNotNull($result->searchLocation);
        self::assertSame(52.5219184, $result->searchLocation->latitude);
        self::assertArrayHasKey('mapCulture', $service->getLastRawResponse());
    }

    /**
     * The locator buries the weekday list one level deeper than it looks: the
     * wrapper that also carries holidays reuses the key `openingHours`. It also
     * puts the phone number under `contactDetails` and ships the capability
     * codes as one CSV string.
     */
    public function testNestedServicePointDetailsAreUnwrapped(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(self::loadJsonFixture('fixtures/servicepoints.json'));

        $point = (new ServicePointService($client))->findByServicePointId('BER001');

        self::assertNotNull($point);
        self::assertNotNull($point->address);
        self::assertSame('BERLIN', $point->address->city);
        self::assertSame('10178', $point->address->zipCode);
        self::assertNotNull($point->geoLocation);
        self::assertSame(52.5205, $point->geoLocation->latitude);
        self::assertSame('0228 5401 0000', $point->phoneNumber);

        self::assertCount(3, $point->openingHours);
        // A point closing for lunch appears twice for the same weekday.
        $monday = $point->getOpeningHoursForDay('monday');
        self::assertCount(2, $monday);
        self::assertSame('09:00', $monday[0]->openingTime);
        self::assertSame('18:00', $monday[1]->closingTime);

        self::assertNotNull($point->capabilities);
        self::assertTrue($point->capabilities->shipmentDropOff);
        self::assertFalse($point->capabilities->importCharges);
        self::assertSame(['73', '74', '78', '79', '81', '86', '87'], $point->capabilities->capabilityCodes);
        self::assertTrue($point->capabilities->supports('86'));
        self::assertFalse($point->capabilities->supports('75'));
        self::assertSame(['L' => 55.0, 'W' => 45.0, 'H' => 40.0], $point->capabilities->pieceDimensionsLimit);
    }

    /**
     * DHL omits whole sections for a point it has no data on, and an absent
     * capability is not the same as an unavailable one.
     */
    public function testMissingSectionsParseToNullRatherThanFatal(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(self::loadJsonFixture('fixtures/servicepoints.json'));

        $points = (new ServicePointService($client))->findByAddress('Alexanderplatz, Berlin', 'DE', 5);

        self::assertSame('BER002', $points[1]->facilityId);
        self::assertNull($points[1]->capabilities);
        self::assertNull($points[1]->phoneNumber);
        self::assertNull($points[1]->svpStatus);
        self::assertSame([], $points[1]->openingHours);
    }

    /**
     * The locator answers 200 with an empty list rather than an error when it
     * finds nothing, so callers must be able to tell that apart from a failure.
     */
    public function testSearchWithoutHitsYieldsAnEmptyResult(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(['status' => ['statusCode' => 1], 'servicePoints' => []]);

        $result = (new ServicePointService($client))->search(ServicePointRequest::byAddress('Nowhere', 'DE'));

        self::assertTrue($result->isEmpty());
        self::assertNull($result->first());
    }
}
