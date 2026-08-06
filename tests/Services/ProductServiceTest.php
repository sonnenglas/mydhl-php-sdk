<?php

declare(strict_types=1);

namespace Tests\Services;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\ProductService;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\ProductRequest;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;
use Tests\TestCase;

final class ProductServiceTest extends TestCase
{
    public function testRequestsProductsAndParsesThem(): void
    {
        $request = $this->request();

        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with('products', $request->toQuery())
            ->willReturn(self::loadJsonFixture('fixtures/get_products.json'));

        $service = new ProductService($client);
        $products = $service->getProducts($request);

        self::assertCount(2, $products);
        self::assertSame('P', $products[0]->productCode);
        self::assertSame(['AA'], $products[0]->getServiceCodes());
        self::assertNotSame([], $service->getLastRawResponse());
        self::assertSame(['Limited products capabilities'], $service->getLastWarnings());
    }

    public function testReturnsAnEmptyListWhenNoProductIsAvailable(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(['products' => []]);

        self::assertSame([], (new ProductService($client))->getProducts($this->request()));
    }

    private function request(): ProductRequest
    {
        return new ProductRequest(
            accountNumber: '123456789',
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '20099', cityName: 'Hamburg'),
            package: new Package(weight: 5, height: 20, length: 10, width: 30),
            shippingDate: new DateTimeImmutable('2026-08-20'),
        );
    }
}
