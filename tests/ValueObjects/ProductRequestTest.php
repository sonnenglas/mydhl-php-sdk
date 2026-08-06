<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\ProductRequest;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;
use Tests\TestCase;

final class ProductRequestTest extends TestCase
{
    public function testBuildsTheQueryWithApiDefaults(): void
    {
        $query = $this->request()->toQuery();

        self::assertSame([
            'accountNumber' => '123456789',
            'originCountryCode' => 'DE',
            'originPostalCode' => '10117',
            'originCityName' => 'Berlin',
            'destinationCountryCode' => 'DE',
            'destinationPostalCode' => '20099',
            'destinationCityName' => 'Hamburg',
            'weight' => '5',
            'length' => '10',
            'height' => '20',
            'width' => '30',
            'plannedShippingDate' => '2026-08-20',
            'isCustomsDeclarable' => 'false',
            'unitOfMeasurement' => 'metric',
            'nextBusinessDay' => 'false',
            'strictValidation' => 'false',
            'getAllValueAddedServices' => 'false',
            'requestEstimatedDeliveryDate' => 'true',
            'estimatedDeliveryDateType' => 'QDDC',
        ], $query);
    }

    /**
     * estimatedDeliveryDateType only qualifies the date DHL is being asked for,
     * so it drops out of the query along with the flag that requests it.
     */
    public function testOmitsTheDeliveryDateTypeWhenNoDeliveryDateIsRequested(): void
    {
        $query = $this->request(requestEstimatedDeliveryDate: false)->toQuery();

        self::assertSame('false', $query['requestEstimatedDeliveryDate']);
        self::assertArrayNotHasKey('estimatedDeliveryDateType', $query);
    }

    public function testPassesTheOptionalFlagsThrough(): void
    {
        $query = $this->request(
            strictValidation: true,
            getAllValueAddedServices: true,
            estimatedDeliveryDateType: ProductRequest::EDD_QDDF,
        )->toQuery();

        self::assertSame('true', $query['strictValidation']);
        self::assertSame('true', $query['getAllValueAddedServices']);
        self::assertSame('QDDF', $query['estimatedDeliveryDateType']);
    }

    public function testRejectsAnEmptyAccountNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Account number must not be empty.');

        $this->request(accountNumber: '');
    }

    public function testRejectsAnUnknownUnitOfMeasurement(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->request(unitOfMeasurement: 'kilograms');
    }

    public function testRejectsAnUnknownEstimatedDeliveryDateType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->request(estimatedDeliveryDateType: 'QDDX');
    }

    private function request(
        string $accountNumber = '123456789',
        string $unitOfMeasurement = ProductRequest::UNIT_METRIC,
        bool $strictValidation = false,
        bool $getAllValueAddedServices = false,
        bool $requestEstimatedDeliveryDate = true,
        string $estimatedDeliveryDateType = ProductRequest::EDD_QDDC,
    ): ProductRequest {
        return new ProductRequest(
            accountNumber: $accountNumber,
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '20099', cityName: 'Hamburg'),
            package: new Package(weight: 5, height: 20, length: 10, width: 30),
            shippingDate: new DateTimeImmutable('2026-08-20'),
            unitOfMeasurement: $unitOfMeasurement,
            strictValidation: $strictValidation,
            getAllValueAddedServices: $getAllValueAddedServices,
            requestEstimatedDeliveryDate: $requestEstimatedDeliveryDate,
            estimatedDeliveryDateType: $estimatedDeliveryDateType,
        );
    }
}
