<?php

declare(strict_types=1);

namespace Tests\Integration;

use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequest;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestCharge;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestItem;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;

final class LandedCostServiceTest extends IntegrationTestCase
{
    public function testQuotesDutiesAndTaxesForAnExportToTheUs(): void
    {
        $request = new LandedCostRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'US', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
            packages: [new Package(weight: 1.3, height: 16, length: 43, width: 30)],
            items: [
                new LandedCostRequestItem(
                    number: 1,
                    quantity: 2,
                    unitPrice: 45.0,
                    unitPriceCurrencyCode: 'EUR',
                    manufacturerCountry: 'DE',
                    name: 'Drinking glass',
                    description: 'Borosilicate drinking glass',
                    commodityCode: '701310',
                    weight: 0.65,
                    weightUnitOfMeasurement: LandedCostRequest::UNIT_METRIC,
                    // 701310 is a 6-digit HS code, not a full US import code —
                    // DHL then requires a tariff-rate strategy for the estimate.
                    estimatedTariffRateType: LandedCostRequestItem::RATE_DERIVED,
                ),
            ],
            currencyCode: 'EUR',
            productCode: 'P',
            getTariffFormula: true,
            charges: [
                new LandedCostRequestCharge(
                    typeCode: LandedCostRequestCharge::TYPE_FREIGHT,
                    amount: 24.9,
                    currencyCode: 'EUR',
                ),
            ],
            shipmentPurpose: LandedCostRequest::PURPOSE_COMMERCIAL,
            transportationMode: LandedCostRequest::TRANSPORT_AIR,
            merchantSelectedCarrierName: 'DHL',
        );

        $result = $this->myDhl->getLandedCostService()->getLandedCost($request);

        $product = $result->getFirstProduct();

        self::assertNotNull($product, 'Sandbox should quote at least one product for a valid DE→US landed cost.');
        self::assertGreaterThan(0.0, $product->totalPrice);
        self::assertSame('EUR', $product->currency);
        self::assertNotEmpty($product->breakdown);
        self::assertNotEmpty($product->items, 'getCostBreakdown defaults to true, so per-item charges are expected.');
    }
}
