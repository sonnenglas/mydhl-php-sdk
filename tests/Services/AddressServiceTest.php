<?php

declare(strict_types=1);

namespace Tests\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\AddressService;
use Sonnenglas\MyDHL\ValueObjects\AddressValidateRequest;
use Tests\TestCase;

final class AddressServiceTest extends TestCase
{
    public function testValidatesAPickupAddress(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'address-validate',
                [
                    'type' => 'pickup',
                    'countryCode' => 'DE',
                    'postalCode' => '10117',
                    'cityName' => 'Berlin',
                    'strictValidation' => 'true',
                ],
            )
            ->willReturn(self::loadJsonFixture('fixtures/address_validate.json'));

        $service = new AddressService($client);
        $addresses = $service->validate(new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_PICKUP,
            countryCode: 'DE',
            postalCode: '10117',
            cityName: 'Berlin',
        ));

        self::assertCount(2, $addresses);
        self::assertSame('BER', $addresses[0]->serviceAreaCode);
        self::assertNotSame([], $service->getLastRawResponse());
    }

    public function testExposesTheWarningsOfTheLastValidation(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(self::loadJsonFixture('fixtures/address_validate.json'));

        $service = new AddressService($client);
        self::assertSame([], $service->getLastWarnings(), 'No call made yet.');

        $service->validate($this->request());

        self::assertSame(
            ['The postal code was corrected to the nearest serviceable area.'],
            $service->getLastWarnings(),
        );
    }

    /**
     * DHL answers an unserviceable address with an empty list rather than an
     * error, so the boolean helper has to key off that.
     */
    public function testIsServiceableIsFalseWhenDhlReturnsNoAddress(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(['address' => []]);

        self::assertFalse((new AddressService($client))->isServiceable($this->request()));
    }

    public function testIsServiceableIsTrueWhenDhlReturnsAMatch(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(self::loadJsonFixture('fixtures/address_validate.json'));

        self::assertTrue((new AddressService($client))->isServiceable($this->request()));
    }

    private function request(): AddressValidateRequest
    {
        return new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_DELIVERY,
            countryCode: 'DE',
            postalCode: '10117',
        );
    }
}
