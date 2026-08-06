<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequest;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestCharge;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestItem;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;
use Tests\TestCase;

final class LandedCostRequestTest extends TestCase
{
    public function testToQueryBuildsTheDocumentedPayload(): void
    {
        $request = new LandedCostRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'us', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1.3, height: 16, length: 43, width: 30)],
            items: [$this->buildItem()],
            currencyCode: 'eur',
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

        $query = $request->toQuery();

        self::assertSame([
            'shipperDetails' => ['postalCode' => '25704', 'cityName' => 'Meldorf', 'countryCode' => 'DE'],
            'receiverDetails' => ['postalCode' => '10001', 'cityName' => 'New York', 'countryCode' => 'US'],
        ], $query['customerDetails']);
        self::assertSame([['typeCode' => 'shipper', 'number' => '123456789']], $query['accounts']);
        self::assertSame('EUR', $query['currencyCode']);
        self::assertTrue($query['isCustomsDeclarable']);
        self::assertTrue($query['getCostBreakdown']);
        self::assertTrue($query['getTariffFormula']);
        self::assertFalse($query['getQuotationID']);
        self::assertSame('commercial', $query['shipmentPurpose']);
        self::assertSame('air', $query['transportationMode']);
        self::assertSame('DHL', $query['merchantSelectedCarrierName']);
        self::assertSame(
            [['weight' => 1.3, 'dimensions' => ['length' => 43.0, 'width' => 30.0, 'height' => 16.0]]],
            $query['packages'],
        );
        self::assertSame(
            [['typeCode' => 'freight', 'amount' => 24.9, 'currencyCode' => 'EUR']],
            $query['charges'],
        );

        // A shipping date has no place in a landed cost quote — DHL prices the
        // goods, not a dated pickup.
        self::assertArrayNotHasKey('plannedShippingDateAndTime', $query);
    }

    public function testItemToArrayOmitsUnsetOptionalFields(): void
    {
        $item = $this->buildItem();

        self::assertSame([
            'number' => 1,
            'name' => 'Drinking glass',
            'manufacturerCountry' => 'DE',
            'quantity' => 2.0,
            'unitPrice' => 45.0,
            'unitPriceCurrencyCode' => 'EUR',
            'commodityCode' => '701310',
            'weight' => 0.65,
            'weightUnitOfMeasurement' => 'metric',
        ], $item->toArray());
    }

    /**
     * DHL only lets a commodity code be omitted when it is asked to estimate
     * the tariff rate instead.
     */
    public function testItemWithoutCommodityCodeNeedsAnEstimatedTariffRateType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LandedCostRequestItem(
            number: 1,
            quantity: 1,
            unitPrice: 10.0,
            unitPriceCurrencyCode: 'EUR',
            manufacturerCountry: 'DE',
        );
    }

    public function testItemWithoutCommodityCodeIsAcceptedWithAnEstimatedRate(): void
    {
        $item = new LandedCostRequestItem(
            number: 1,
            quantity: 1,
            unitPrice: 10.0,
            unitPriceCurrencyCode: 'EUR',
            manufacturerCountry: 'DE',
            category: '406',
            estimatedTariffRateType: LandedCostRequestItem::RATE_HIGHEST,
        );

        self::assertSame('highest_rate', $item->toArray()['estimatedTariffRateType']);
        self::assertArrayNotHasKey('commodityCode', $item->toArray());
    }

    public function testRejectsAnEmptyItemList(): void
    {
        $this->expectException(MissingArgumentException::class);

        new LandedCostRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'US', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            items: [],
            currencyCode: 'EUR',
        );
    }

    public function testRejectsAMalformedCurrencyCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LandedCostRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'US', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            items: [$this->buildItem()],
            currencyCode: 'EURO',
        );
    }

    public function testRejectsAnUnknownCarrierName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LandedCostRequest(
            originAddress: new RateAddress(countryCode: 'DE', postalCode: '25704', cityName: 'Meldorf'),
            destinationAddress: new RateAddress(countryCode: 'US', postalCode: '10001', cityName: 'New York'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1, height: 1, length: 1, width: 1)],
            items: [$this->buildItem()],
            currencyCode: 'EUR',
            merchantSelectedCarrierName: 'GLS',
        );
    }

    public function testRejectsAnUnknownChargeType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LandedCostRequestCharge(typeCode: 'handling', amount: 5.0, currencyCode: 'EUR');
    }

    private function buildItem(): LandedCostRequestItem
    {
        return new LandedCostRequestItem(
            number: 1,
            quantity: 2,
            unitPrice: 45.0,
            unitPriceCurrencyCode: 'EUR',
            manufacturerCountry: 'DE',
            name: 'Drinking glass',
            commodityCode: '701310',
            weight: 0.65,
            weightUnitOfMeasurement: LandedCostRequest::UNIT_METRIC,
        );
    }
}
