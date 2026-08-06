<?php

declare(strict_types=1);

use Sonnenglas\MyDHL\MyDHL;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequest;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestCharge;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequestItem;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\RateAddress;

$myDhl = new MyDHL('username', 'password', testMode: true);

$request = new LandedCostRequest(
    originAddress: new RateAddress(
        countryCode: 'DE',
        postalCode: '25704',
        cityName: 'Meldorf',
    ),
    destinationAddress: new RateAddress(
        countryCode: 'US',
        postalCode: '10001',
        cityName: 'New York',
    ),
    accounts: [new Account(typeCode: 'shipper', number: '99999999')],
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
            // 701310 is a 6-digit HS heading, not a full US import code. Without a
            // tariff-rate strategy DHL answers 400 (200101) instead of estimating.
            estimatedTariffRateType: LandedCostRequestItem::RATE_DERIVED,
        ),
    ],
    currencyCode: 'EUR',
    productCode: 'P',
    charges: [
        new LandedCostRequestCharge(
            typeCode: LandedCostRequestCharge::TYPE_FREIGHT,
            amount: 24.9,
            currencyCode: 'EUR',
        ),
    ],
    shipmentPurpose: LandedCostRequest::PURPOSE_COMMERCIAL,
    transportationMode: LandedCostRequest::TRANSPORT_AIR,
);

$result = $myDhl->getLandedCostService()->getLandedCost($request);

$product = $result->getFirstProduct();

if ($product === null) {
    echo "DHL quoted no product for this lane.\n";

    return;
}

printf(
    "%s: %.2f %s (duties %.2f, taxes %.2f, fees %.2f)\n",
    $product->productName ?? $product->productCode ?? 'unknown product',
    $product->totalPrice ?? 0.0,
    $product->currency ?? '',
    $product->getTotalDuties(),
    $product->getTotalTaxes(),
    $product->getTotalFees(),
);
