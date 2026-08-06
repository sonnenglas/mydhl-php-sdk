<?php

declare(strict_types=1);

namespace Tests\Integration;

use Sonnenglas\MyDHL\ValueObjects\AddressValidateRequest;

final class AddressServiceTest extends IntegrationTestCase
{
    public function testValidatesADeliveryAddressInGermany(): void
    {
        $addresses = $this->myDhl->getAddressService()->validate(new AddressValidateRequest(
            type: AddressValidateRequest::TYPE_DELIVERY,
            countryCode: 'DE',
            postalCode: '10117',
            cityName: 'Berlin',
        ));

        self::assertNotEmpty($addresses, 'Berlin Mitte must be serviceable for delivery.');
        self::assertSame('DE', $addresses[0]->countryCode);
        self::assertNotNull($addresses[0]->serviceAreaCode);
    }
}
