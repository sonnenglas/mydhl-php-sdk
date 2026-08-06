<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\ServicePointRequest;
use Tests\TestCase;

final class ServicePointRequestTest extends TestCase
{
    public function testEmptyParametersAreDroppedFromTheQuery(): void
    {
        $query = ServicePointRequest::byServicePointId('BER001')->toQuery();

        self::assertSame(['servicePointID' => 'BER001'], $query);
    }

    public function testListParametersAreSerialisedAsCommaSeparatedValues(): void
    {
        $query = (new ServicePointRequest(
            address: 'Alexanderplatz, Berlin',
            countryCode: 'DE',
            servicePointResults: 10,
            capability: ['86', '87'],
            servicePointTypes: [ServicePointRequest::TYPE_CITY, ServicePointRequest::TYPE_STATION],
            openDay: ['1', '2'],
        ))->toQuery();

        self::assertSame('86,87', $query['capability']);
        self::assertSame('CTY,STN', $query['servicePointTypes']);
        self::assertSame('1,2', $query['openDay']);
    }

    /**
     * The locator splits its booleans between y/n and true/false flags, and
     * rejects the wrong spelling for a given parameter.
     */
    public function testBooleansUseThePerParameterSpellingDhlExpects(): void
    {
        $query = (new ServicePointRequest(
            servicePointID: 'BER001',
            importCharges: true,
            excludeFullyBooked: false,
            isResultsSpecificCapabRequired: true,
        ))->toQuery();

        self::assertSame('y', $query['importCharges']);
        self::assertSame('n', $query['excludeFullyBooked']);
        self::assertSame('true', $query['isResultsSpecificCapabRequired']);
    }

    public function testSearchWithoutAnAnchorIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('needs one anchor');

        new ServicePointRequest(countryCode: 'DE');
    }

    public function testAddressSearchRequiresACountryToGeocodeIn(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('countryCode is required when searching by address');

        new ServicePointRequest(address: 'Alexanderplatz, Berlin');
    }

    /**
     * Each anchor selects a different GSPL lookup path, so DHL rejects a
     * request that carries more than one of them.
     */
    public function testAnchorsCannotBeCombined(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('address, servicePointID and idf are mutually exclusive');

        new ServicePointRequest(
            address: 'Alexanderplatz, Berlin',
            countryCode: 'DE',
            servicePointID: 'BER001',
            servicePointResults: 10,
        );
    }

    public function testGeocodedSearchMustSayHowManyResultsItWants(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('servicePointResults is required');

        new ServicePointRequest(latitude: '52.5219', longitude: '13.4132');
    }

    /** The ID anchors always return one point, so the cap does not apply. */
    public function testIdSearchNeedsNoResultCount(): void
    {
        self::assertSame(['idf' => 'ES282291'], ServicePointRequest::byFacilityReference('ES282291')->toQuery());
    }

    public function testHalfACoordinatePairIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('latitude and longitude must be provided together');

        new ServicePointRequest(address: 'Berlin', countryCode: 'DE', latitude: '52.52');
    }

    public function testServicePointIdMustHaveDhlsSixCharacterShape(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('exactly 6 characters');

        new ServicePointRequest(servicePointID: 'BER1');
    }

    public function testResultCountAboveTheGrefCapIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('between 1 and 50');

        ServicePointRequest::byAddress('Berlin', 'DE', 51);
    }

    public function testOpeningTimeFilterMustBeAWallClockTime(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('openBefore must be in HH:MM format');

        new ServicePointRequest(servicePointID: 'BER001', openBefore: '2pm');
    }

    public function testWeightWithoutItsUnitIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('weightUom is required when weight is given');

        new ServicePointRequest(servicePointID: 'BER001', weight: '10');
    }

    public function testDimensionsWithoutTheirUnitAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('dimensionsUom is required');

        new ServicePointRequest(servicePointID: 'BER001', length: '30');
    }

    public function testUnknownServicePointTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('servicePointTypes must contain only');

        new ServicePointRequest(servicePointID: 'BER001', servicePointTypes: ['LOCKER']);
    }
}
