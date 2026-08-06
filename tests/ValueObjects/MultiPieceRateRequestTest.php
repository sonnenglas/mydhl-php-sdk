<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use DateTimeZone;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\MultiPieceRateRequest;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;
use Tests\TestCase;

final class MultiPieceRateRequestTest extends TestCase
{
    public function testToQueryBuildsTheDocumentedPayload(): void
    {
        $request = new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'de', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'US', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [
                new Package(weight: 2.5, height: 10, length: 20, width: 15),
                new Package(weight: 7.0, height: 20, length: 40, width: 30),
            ],
            plannedShippingDateAndTime: new DateTimeImmutable(
                '2026-08-20 12:00:00',
                new DateTimeZone('Europe/Berlin'),
            ),
            isCustomsDeclarable: true,
            productCode: 'P',
            declaredValue: 250.0,
            declaredValueCurrency: 'eur',
        );

        $query = $request->toQuery();

        self::assertSame([
            'shipperDetails' => ['postalCode' => '25704', 'cityName' => 'Meldorf', 'countryCode' => 'DE'],
            'receiverDetails' => ['postalCode' => '10001', 'cityName' => 'New York', 'countryCode' => 'US'],
        ], $query['customerDetails']);
        self::assertSame('2026-08-20T12:00:00 GMT+02:00', $query['plannedShippingDateAndTime']);
        self::assertSame('metric', $query['unitOfMeasurement']);
        self::assertTrue($query['isCustomsDeclarable']);
        self::assertFalse($query['nextBusinessDay']);
        self::assertSame('P', $query['productCode']);
        self::assertSame(
            [['typeCode' => 'declaredValue', 'value' => 250.0, 'currency' => 'EUR']],
            $query['monetaryAmount'],
        );
        self::assertSame([
            ['weight' => 2.5, 'dimensions' => ['length' => 20.0, 'width' => 15.0, 'height' => 10.0]],
            ['weight' => 7.0, 'dimensions' => ['length' => 40.0, 'width' => 30.0, 'height' => 20.0]],
        ], $query['packages']);
    }

    /**
     * Profiles enabled for published rates may quote without an account, but
     * then DHL needs the payer country to pick a rate card.
     */
    public function testAccountlessRequestNeedsAPayerCountry(): void
    {
        $this->expectException(MissingArgumentException::class);

        new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            accounts: [],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            plannedShippingDateAndTime: new DateTimeImmutable('tomorrow'),
        );
    }

    public function testPayerCountryCodeReplacesTheAccount(): void
    {
        $request = new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            accounts: [],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            plannedShippingDateAndTime: new DateTimeImmutable('tomorrow'),
            payerCountryCode: 'de',
        );

        $query = $request->toQuery();

        self::assertArrayNotHasKey('accounts', $query);
        self::assertSame('DE', $query['payerCountryCode']);
    }

    public function testRejectsAnEmptyPackageList(): void
    {
        $this->expectException(MissingArgumentException::class);

        new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [],
            plannedShippingDateAndTime: new DateTimeImmutable('tomorrow'),
        );
    }

    public function testRejectsAnUnknownUnitOfMeasurement(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            plannedShippingDateAndTime: new DateTimeImmutable('tomorrow'),
            unitOfMeasurement: 'stones',
        );
    }

    public function testRejectsADeclaredValueWithoutACurrency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            plannedShippingDateAndTime: new DateTimeImmutable('tomorrow'),
            declaredValue: 100.0,
        );
    }
}
