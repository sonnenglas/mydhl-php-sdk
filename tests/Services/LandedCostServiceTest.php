<?php

declare(strict_types=1);

namespace Tests\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\LandedCostService;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequest;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestCharge;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestItem;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;
use Tests\TestCase;

final class LandedCostServiceTest extends TestCase
{
    public function testPostsTheQuoteAndParsesTheResponse(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('post')
            ->with(
                'landed-cost',
                self::callback(static function (array $payload): bool {
                    return $payload['currencyCode'] === 'EUR'
                        && $payload['customerDetails']['receiverDetails']['countryCode'] === 'US'
                        && $payload['accounts'] === [['typeCode' => 'shipper', 'number' => '123456789']]
                        && $payload['getCostBreakdown'] === true
                        && $payload['items'][0]['commodityCode'] === '701310'
                        && $payload['charges'][0]['typeCode'] === 'freight';
                }),
            )
            ->willReturn(self::loadJsonFixture('fixtures/landed_cost.json'));

        $result = (new LandedCostService($client))->getLandedCost($this->buildRequest());

        $product = $result->getFirstProduct();
        self::assertNotNull($product);
        self::assertSame(6078.22, $product->totalPrice);
        self::assertSame(534.92, $product->getTotalTaxes());
        self::assertCount(1, $result->warnings);
    }

    public function testKeepsTheRawResponseAvailable(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('post')->willReturn(self::loadJsonFixture('fixtures/landed_cost.json'));

        $service = new LandedCostService($client);
        self::assertSame([], $service->getLastRawResponse());

        $service->getLandedCost($this->buildRequest());

        self::assertArrayHasKey('products', $service->getLastRawResponse());
    }

    private function buildRequest(): LandedCostRequest
    {
        return new LandedCostRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'US', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1.3, height: 16, length: 43, width: 30)],
            items: [
                new LandedCostRequestItem(
                    number: 1,
                    quantity: 2,
                    unitPrice: 45.0,
                    unitPriceCurrencyCode: 'EUR',
                    manufacturerCountry: 'DE',
                    name: 'Drinking glass',
                    commodityCode: '701310',
                    weight: 0.65,
                    weightUnitOfMeasurement: LandedCostRequest::UNIT_METRIC,
                ),
            ],
            currencyCode: 'EUR',
            charges: [
                new LandedCostRequestCharge(
                    typeCode: LandedCostRequestCharge::TYPE_FREIGHT,
                    amount: 24.9,
                    currencyCode: 'EUR',
                ),
            ],
        );
    }
}
