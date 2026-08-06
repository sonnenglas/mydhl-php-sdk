<?php

declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\MultiPieceRateRequest;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;

final class MultiPieceRateServiceTest extends IntegrationTestCase
{
    public function testReturnsDomesticDeRatesForThreePieces(): void
    {
        $request = new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '20099', cityName: 'Hamburg'),
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
            packages: [
                new Package(weight: 2.5, height: 10, length: 20, width: 15),
                new Package(weight: 5.0, height: 20, length: 30, width: 25),
                new Package(weight: 7.5, height: 20, length: 40, width: 30),
            ],
            plannedShippingDateAndTime: new DateTimeImmutable('+2 weekdays'),
        );

        $rates = $this->myDhl->getRateService()->getRatesForMultiPieceShipment($request);

        self::assertNotEmpty($rates, 'Sandbox should return at least one product for a valid DE→DE rate request.');

        foreach ($rates as $rate) {
            self::assertNotSame('', $rate->getProductCode());
            self::assertSame('EUR', $rate->getCurrency());
            self::assertGreaterThan(0.0, $rate->getTotalPrice());
            // 15 kg across three pieces — a single-piece quote would be cheaper.
            self::assertGreaterThanOrEqual(15.0, $rate->getWeightProvided());
        }
    }
}
