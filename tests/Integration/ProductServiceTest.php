<?php

declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\ProductRequest;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;

final class ProductServiceTest extends IntegrationTestCase
{
    public function testReturnsDomesticDeProducts(): void
    {
        $request = new ProductRequest(
            accountNumber: $this->accountNumber,
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '10117', cityName: 'Berlin'),
            destinationAddress: new RateAddress(countryCode: 'DE', postalCode: '20099', cityName: 'Hamburg'),
            package: new Package(weight: 5, height: 20, length: 10, width: 30),
            shippingDate: new DateTimeImmutable('+2 weekdays'),
        );

        $products = $this->myDhl->getProductService()->getProducts($request);

        self::assertNotEmpty($products, 'Sandbox should return at least one product for a valid DE→DE request.');

        foreach ($products as $product) {
            self::assertNotSame('', $product->productCode);
            self::assertNotSame('', $product->productName);
        }
    }
}
