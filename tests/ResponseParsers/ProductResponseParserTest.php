<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\ProductResponseParser;
use Sonnenglas\MyDHL\ValueObjects\Product;
use Tests\TestCase;

final class ProductResponseParserTest extends TestCase
{
    public function testParsesProductWithFullCapabilities(): void
    {
        $products = (new ProductResponseParser(self::loadJsonFixture('fixtures/get_products.json')))->parse();

        self::assertCount(2, $products);

        $express = $products[0];
        self::assertSame('EXPRESS WORLDWIDE', $express->productName);
        self::assertSame('P', $express->productCode);
        self::assertSame('DE', $express->localProductCountryCode);
        self::assertSame(Product::NETWORK_TIME_DEFINITE, $express->networkTypeCode);
        self::assertFalse($express->isCustomerAgreement);
        self::assertSame(1.2, $express->weightVolumetric);
        self::assertSame(5.0, $express->weightProvided);
        self::assertSame('metric', $express->weightUnitOfMeasurement);
        self::assertSame('QDDC', $express->deliveryTypeCode);
        self::assertSame(2, $express->totalTransitDays);
        self::assertSame('PRG', $express->destinationServiceAreaCode);
        self::assertSame('BER', $express->originServiceAreaCode);
        self::assertNotNull($express->estimatedDeliveryDateAndTime);
        self::assertSame('2026-08-24 12:00:00', $express->estimatedDeliveryDateAndTime->format('Y-m-d H:i:s'));
        self::assertNotNull($express->localCutoffDateAndTime);
        self::assertSame('2026-08-20 15:00:00', $express->localCutoffDateAndTime->format('Y-m-d H:i:s'));
        self::assertFalse($express->pickupNextBusinessDay);
    }

    /**
     * The breakdown is where bookable service codes live — the first entry is
     * the product itself and carries no service code.
     */
    public function testExposesBookableServiceCodesFromTheBreakdown(): void
    {
        $products = (new ProductResponseParser(self::loadJsonFixture('fixtures/get_products.json')))->parse();

        self::assertCount(2, $products[0]->breakdown);
        self::assertNull($products[0]->breakdown[0]->serviceCode);
        self::assertSame('SATURDAY DELIVERY', $products[0]->breakdown[1]->name);
        self::assertSame('XCH', $products[0]->breakdown[1]->serviceTypeCode);
        self::assertSame(['AA'], $products[0]->getServiceCodes());
    }

    /**
     * Without `requestEstimatedDeliveryDate` DHL drops the capability blocks
     * entirely — that must stay a null, not an error.
     */
    public function testTolerantOfProductsWithoutCapabilities(): void
    {
        $products = (new ProductResponseParser(self::loadJsonFixture('fixtures/get_products.json')))->parse();

        $economy = $products[1];
        self::assertSame('ECONOMY SELECT', $economy->productName);
        self::assertSame('H', $economy->productCode);
        self::assertNull($economy->estimatedDeliveryDateAndTime);
        self::assertNull($economy->totalTransitDays);
        self::assertNull($economy->weightProvided);
        self::assertSame([], $economy->breakdown);
        self::assertSame([], $economy->getServiceCodes());
    }

    /**
     * The spec documents pickupCapabilities.nextBusinessDay as carrying "values
     * of Y or N" despite typing it as a boolean, and "N" must not read as true.
     */
    public function testReadsYesNoIndicatorsAsBooleans(): void
    {
        $products = (new ProductResponseParser([
            'products' => [
                ['productCode' => 'P', 'pickupCapabilities' => ['nextBusinessDay' => 'N']],
                ['productCode' => 'U', 'pickupCapabilities' => ['nextBusinessDay' => 'Y']],
            ],
        ]))->parse();

        self::assertFalse($products[0]->pickupNextBusinessDay);
        self::assertTrue($products[1]->pickupNextBusinessDay);
    }

    public function testParsesWarnings(): void
    {
        $parser = new ProductResponseParser(self::loadJsonFixture('fixtures/get_products.json'));

        self::assertSame(['Limited products capabilities'], $parser->parseWarnings());
        self::assertSame([], (new ProductResponseParser([]))->parseWarnings());
    }

    public function testReturnsNoProductsForAnEmptyOrMalformedPayload(): void
    {
        self::assertSame([], (new ProductResponseParser([]))->parse());
        self::assertSame([], (new ProductResponseParser(['products' => 'nope']))->parse());
        self::assertSame([], (new ProductResponseParser(['products' => ['nope']]))->parse());
    }
}
