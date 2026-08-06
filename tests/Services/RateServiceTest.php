<?php

declare(strict_types=1);

namespace Tests\Services;

use DateTimeImmutable;
use DateTimeZone;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\RateService;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\MultiPieceRateRequest;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;
use Tests\TestCase;

final class RateServiceTest extends TestCase
{
    public function testMultiPieceRatingPostsEveryPackageAndParsesTheProducts(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('post')
            ->with(
                'rates',
                self::callback(static function (array $payload): bool {
                    return $payload['customerDetails']['shipperDetails']['countryCode'] === 'DE'
                        && $payload['customerDetails']['receiverDetails']['cityName'] === 'Hamburg'
                        && $payload['plannedShippingDateAndTime'] === '2026-08-20T12:00:00 GMT+02:00'
                        && $payload['accounts'] === [['typeCode' => 'shipper', 'number' => '123456789']]
                        && count($payload['packages']) === 2
                        && $payload['packages'][1]['dimensions'] === ['length' => 40.0, 'width' => 30.0, 'height' => 20.0];
                }),
            )
            ->willReturn(self::loadJsonFixture('fixtures/get_rates.json'));

        $rates = (new RateService($client))->getRatesForMultiPieceShipment($this->buildRequest());

        self::assertCount(5, $rates);
        self::assertSame('MEDICAL EXPRESS DOMESTIC', $rates[0]->getProductName());
        self::assertSame(53.25, $rates[0]->getTotalPrice());
        self::assertSame('EUR', $rates[0]->getCurrency());
    }

    public function testMultiPieceRatingKeepsTheRawResponseAvailable(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('post')->willReturn(self::loadJsonFixture('fixtures/get_rates.json'));

        $service = new RateService($client);
        self::assertSame([], $service->getLastRawResponse());

        $service->getRatesForMultiPieceShipment($this->buildRequest());

        self::assertArrayHasKey('products', $service->getLastRawResponse());
    }

    private function buildRequest(): MultiPieceRateRequest
    {
        return new MultiPieceRateRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '20099', cityName: 'Hamburg'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [
                new Package(weight: 2.5, height: 10, length: 20, width: 15),
                new Package(weight: 7.0, height: 20, length: 40, width: 30),
            ],
            plannedShippingDateAndTime: new DateTimeImmutable(
                '2026-08-20 12:00:00',
                new DateTimeZone('Europe/Berlin'),
            ),
        );
    }
}
