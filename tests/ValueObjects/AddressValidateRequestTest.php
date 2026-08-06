<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\AddressValidateRequest;
use Tests\TestCase;

final class AddressValidateRequestTest extends TestCase
{
    public function testBuildsTheQueryWithOptionalFieldsOmitted(): void
    {
        $request = new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_DELIVERY,
            countryCode: 'de',
            postalCode: '10117',
        );

        self::assertSame([
            'type' => 'delivery',
            'countryCode' => 'DE',
            'postalCode' => '10117',
            'strictValidation' => 'true',
        ], $request->toQuery());
    }

    public function testBuildsTheFullQuery(): void
    {
        $request = new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_PICKUP,
            countryCode: 'CZ',
            postalCode: '14800',
            cityName: 'Prague',
            countyName: 'praha',
            strictValidation: false,
        );

        self::assertSame([
            'type' => 'pickup',
            'countryCode' => 'CZ',
            'postalCode' => '14800',
            'cityName' => 'Prague',
            'countyName' => 'praha',
            'strictValidation' => 'false',
        ], $request->toQuery());
    }

    /**
     * A blank optional parameter must be dropped rather than sent as
     * `cityName=`, which DHL reads as a value and rejects.
     */
    public function testOmitsBlankOptionalParameters(): void
    {
        $request = new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_DELIVERY,
            countryCode: 'DE',
            postalCode: '10117',
            cityName: '',
            countyName: '   ',
        );

        self::assertNull($request->cityName);
        self::assertNull($request->countyName);
        self::assertSame([
            'type' => 'delivery',
            'countryCode' => 'DE',
            'postalCode' => '10117',
            'strictValidation' => 'true',
        ], $request->toQuery());
    }

    public function testTreatsABlankPostalCodeAsMissing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Either postal code or city name');

        new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_DELIVERY,
            countryCode: 'DE',
            postalCode: '',
        );
    }

    public function testRejectsATypeOutsideTheApiEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("must be 'pickup' or 'delivery'");

        new AddressValidateRequest(type: 'shipment', countryCode: 'DE', postalCode: '10117');
    }

    public function testRejectsACountryCodeThatIsNotAlpha2(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_PICKUP,
            countryCode: 'DEU',
            postalCode: '10117',
        );
    }

    public function testRejectsACityNameLongerThanTheApiAllows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('City name must not exceed 45');

        new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_PICKUP,
            countryCode: 'DE',
            cityName: str_repeat('a', 46),
        );
    }

    /**
     * The spec marks both optional, but DHL cannot resolve a service area from
     * a country alone — failing here beats a confusing empty result.
     */
    public function testRejectsARequestWithNeitherPostalCodeNorCity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Either postal code or city name');

        new AddressValidateRequest(type: AddressValidateRequest::TYPE_DELIVERY, countryCode: 'DE');
    }
}
