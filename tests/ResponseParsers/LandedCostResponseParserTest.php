<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\LandedCostResponseParser;
use Sonnenglas\MyDHL\ValueObjects\LandedCostCharge;
use Tests\TestCase;

final class LandedCostResponseParserTest extends TestCase
{
    public function testParsesProductTotalsBreakdownAndWarnings(): void
    {
        $result = (new LandedCostResponseParser(self::loadJsonFixture('fixtures/landed_cost.json')))->parse();

        self::assertCount(1, $result->products);

        $product = $result->getFirstProduct();
        self::assertNotNull($product);
        self::assertSame(6078.22, $product->totalPrice);
        self::assertSame('AUD', $product->currency);
        self::assertCount(13, $product->breakdown);
        self::assertSame(0.0, $product->getTotalDuties());
        self::assertSame(534.92, $product->getTotalTaxes());
        // TOTAL FEES 88 + IMPORT_PROCESSING_CHARGE 50 + IDCA 38.
        self::assertSame(176.0, $product->getTotalFees());

        self::assertTrue($result->hasWarnings());
        self::assertStringContainsString('not a valid full Import HS code', $result->warnings[0]);
    }

    public function testParsesPerItemBreakdown(): void
    {
        $result = (new LandedCostResponseParser(self::loadJsonFixture('fixtures/landed_cost.json')))->parse();

        $product = $result->getFirstProduct();
        self::assertNotNull($product);

        $item = $product->getItemByNumber(1);
        self::assertNotNull($item);
        self::assertCount(4, $item->breakdown);
        self::assertSame(0.0, $item->getTotalDuties());
        self::assertSame(534.92, $item->getTotalTaxes());
        self::assertSame(0.0, $item->getTotalFees());

        $cif = $item->breakdown[0];
        self::assertSame('CIF', $cif->name);
        self::assertNull($cif->typeCode);
        self::assertSame('AUD', $cif->currency);
        self::assertSame('COST + INSURANCE + FREIGHT', $cif->tariffRateFormula);

        self::assertNull($product->getItemByNumber(2));
    }

    /**
     * `/rates` repeats the breakdown once per currency; the billing currency is
     * the one a caller is charged in, so only that group must be kept.
     */
    public function testPrefersTheBillingCurrencyWhenSeveralAreReturned(): void
    {
        $response = [
            'products' => [[
                'totalPrice' => [
                    ['currencyType' => 'BASEC', 'priceCurrency' => 'EUR', 'price' => 182.84],
                    ['currencyType' => 'BILLC', 'priceCurrency' => 'GBP', 'price' => 157.95],
                ],
                // The billing group is deliberately not first: a parser that
                // concatenated groups until it met BILLC would double-count.
                'detailedPriceBreakdown' => [
                    [
                        'currencyType' => 'BASEC',
                        'priceCurrency' => 'EUR',
                        'breakdown' => [['name' => 'TOTAL TAXES', 'typeCode' => 'TAX', 'price' => 1.75]],
                    ],
                    [
                        'currencyType' => 'BILLC',
                        'priceCurrency' => 'GBP',
                        'breakdown' => [['name' => 'TOTAL TAXES', 'typeCode' => 'TAX', 'price' => 1.5]],
                    ],
                ],
            ]],
        ];

        $product = (new LandedCostResponseParser($response))->parse()->getFirstProduct();

        self::assertNotNull($product);
        self::assertSame(157.95, $product->totalPrice);
        self::assertSame('GBP', $product->currency);
        self::assertCount(1, $product->breakdown);
        self::assertSame('GBP', $product->breakdown[0]->currency);
        self::assertSame(1.5, LandedCostCharge::sumByTypeCode($product->breakdown, LandedCostCharge::TYPE_TAX));
    }

    /**
     * Without a currencyType tag — how /landed-cost actually answers — the one
     * group returned is the one to read.
     */
    public function testUsesTheOnlyBreakdownGroupWhenNoCurrencyTypeIsTagged(): void
    {
        $response = [
            'products' => [[
                'totalPrice' => [['priceCurrency' => 'AUD', 'price' => 10.0]],
                'detailedPriceBreakdown' => [[
                    'priceCurrency' => 'AUD',
                    'breakdown' => [['name' => 'TOTAL FEES', 'typeCode' => 'FEE', 'price' => 4.0]],
                ]],
            ]],
        ];

        $product = (new LandedCostResponseParser($response))->parse()->getFirstProduct();

        self::assertNotNull($product);
        self::assertSame(4.0, $product->getTotalFees());
    }

    public function testToleratesAnEmptyOrPartialResponse(): void
    {
        $empty = (new LandedCostResponseParser([]))->parse();

        self::assertSame([], $empty->products);
        self::assertSame([], $empty->warnings);
        self::assertNull($empty->getFirstProduct());
        self::assertFalse($empty->hasWarnings());

        $partial = (new LandedCostResponseParser(['products' => [[]]]))->parse();

        $product = $partial->getFirstProduct();
        self::assertNotNull($product);
        // An unpriced product must not read back as a free one.
        self::assertNull($product->totalPrice);
        self::assertNull($product->currency);
        self::assertSame([], $product->breakdown);
        self::assertSame([], $product->items);
        self::assertNull($product->productCode);
    }

    public function testAChargeWithoutAPriceIsNotCountedAsZero(): void
    {
        $response = [
            'products' => [[
                'totalPrice' => [['priceCurrency' => 'AUD', 'price' => 10.0]],
                'detailedPriceBreakdown' => [[
                    'priceCurrency' => 'AUD',
                    'breakdown' => [['name' => 'TOTAL DUTIES', 'typeCode' => 'DUTY']],
                ]],
            ]],
        ];

        $product = (new LandedCostResponseParser($response))->parse()->getFirstProduct();

        self::assertNotNull($product);
        self::assertNull($product->breakdown[0]->price);
        self::assertSame('AUD', $product->breakdown[0]->currency);
    }
}
