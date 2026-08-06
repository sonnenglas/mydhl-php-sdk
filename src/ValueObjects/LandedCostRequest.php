<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;

/**
 * Request body for `POST /landed-cost` — duty, tax and shipping charges
 * calculated up front for the goods being sold.
 *
 * Unlike the rating endpoints this one carries no shipping date: DHL quotes
 * the landed cost for the goods, not for a dated pickup.
 */
final class LandedCostRequest
{
    public const UNIT_METRIC = 'metric';
    public const UNIT_IMPERIAL = 'imperial';

    public const PURPOSE_COMMERCIAL = 'commercial';
    public const PURPOSE_PERSONAL = 'personal';

    public const TRANSPORT_AIR = 'air';
    public const TRANSPORT_OCEAN = 'ocean';
    public const TRANSPORT_GROUND = 'ground';

    private const CARRIER_NAMES = ['DHL', 'UPS', 'FEDEX', 'TNT', 'POST', 'OTHERS'];

    private const MAX_ACCOUNTS = 5;
    private const MAX_PACKAGES = 999;
    private const MAX_ITEMS = 1000;
    private const MAX_CHARGES = 20;

    /**
     * @param list<Account> $accounts
     * @param list<Package> $packages
     * @param list<LandedCostRequestItem> $items
     * @param list<LandedCostRequestCharge> $charges
     */
    public function __construct(
        public readonly RateAddress $originAddress,
        public readonly RateAddress $destinationAddress,
        public readonly array $accounts,
        public readonly array $packages,
        public readonly array $items,
        public readonly string $currencyCode,
        public readonly bool $isCustomsDeclarable = true,
        public readonly bool $getCostBreakdown = true,
        public readonly string $unitOfMeasurement = self::UNIT_METRIC,
        public readonly ?string $productCode = null,
        public readonly ?string $localProductCode = null,
        public readonly bool $isDTPRequested = false,
        public readonly bool $isInsuranceRequested = false,
        public readonly bool $getTariffFormula = false,
        public readonly bool $getQuotationId = false,
        public readonly array $charges = [],
        public readonly ?string $shipmentPurpose = null,
        public readonly ?string $transportationMode = null,
        public readonly ?string $merchantSelectedCarrierName = null,
    ) {
        $this->assertItemsOfType($this->accounts, Account::class, 'accounts');
        $this->assertItemsOfType($this->packages, Package::class, 'packages');
        $this->assertItemsOfType($this->items, LandedCostRequestItem::class, 'items');
        $this->assertItemsOfType($this->charges, LandedCostRequestCharge::class, 'charges');

        if ($this->accounts === []) {
            throw new MissingArgumentException('Missing argument: at least one account');
        }

        if ($this->packages === []) {
            throw new MissingArgumentException('Missing argument: at least one package');
        }

        if ($this->items === []) {
            throw new MissingArgumentException('Missing argument: at least one item');
        }

        if (count($this->accounts) > self::MAX_ACCOUNTS) {
            throw new InvalidArgumentException('At most ' . self::MAX_ACCOUNTS . ' accounts are allowed.');
        }

        if (count($this->packages) > self::MAX_PACKAGES) {
            throw new InvalidArgumentException('At most ' . self::MAX_PACKAGES . ' packages are allowed.');
        }

        if (count($this->items) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('At most ' . self::MAX_ITEMS . ' items are allowed.');
        }

        if (count($this->charges) > self::MAX_CHARGES) {
            throw new InvalidArgumentException('At most ' . self::MAX_CHARGES . ' charges are allowed.');
        }

        if (strlen($this->currencyCode) !== 3) {
            throw new InvalidArgumentException('currencyCode must be a 3-letter ISO code.');
        }

        if (
            $this->unitOfMeasurement !== self::UNIT_METRIC
            && $this->unitOfMeasurement !== self::UNIT_IMPERIAL
        ) {
            throw new InvalidArgumentException(
                "Unit of measurement must be '" . self::UNIT_METRIC . "' or '" . self::UNIT_IMPERIAL . "'.",
            );
        }

        if ($this->productCode !== null && (strlen($this->productCode) < 1 || strlen($this->productCode) > 6)) {
            throw new InvalidArgumentException('productCode must be 1-6 characters.');
        }

        if (
            $this->localProductCode !== null
            && (strlen($this->localProductCode) < 1 || strlen($this->localProductCode) > 3)
        ) {
            throw new InvalidArgumentException('localProductCode must be 1-3 characters.');
        }

        if (
            $this->shipmentPurpose !== null
            && $this->shipmentPurpose !== self::PURPOSE_COMMERCIAL
            && $this->shipmentPurpose !== self::PURPOSE_PERSONAL
        ) {
            throw new InvalidArgumentException(
                "shipmentPurpose must be '" . self::PURPOSE_COMMERCIAL . "' or '" . self::PURPOSE_PERSONAL . "'.",
            );
        }

        if ($this->transportationMode !== null && !in_array($this->transportationMode, [
            self::TRANSPORT_AIR,
            self::TRANSPORT_OCEAN,
            self::TRANSPORT_GROUND,
        ], true)) {
            throw new InvalidArgumentException("transportationMode must be one of 'air', 'ocean', 'ground'.");
        }

        if (
            $this->merchantSelectedCarrierName !== null
            && !in_array($this->merchantSelectedCarrierName, self::CARRIER_NAMES, true)
        ) {
            throw new InvalidArgumentException(
                'merchantSelectedCarrierName must be one of: ' . implode(', ', self::CARRIER_NAMES) . '.',
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $query = [
            'customerDetails' => [
                'shipperDetails' => self::addressToArray($this->originAddress),
                'receiverDetails' => self::addressToArray($this->destinationAddress),
            ],
            'accounts' => array_map(static fn (Account $a): array => $a->getAsArray(), $this->accounts),
            'unitOfMeasurement' => $this->unitOfMeasurement,
            'currencyCode' => strtoupper($this->currencyCode),
            'isCustomsDeclarable' => $this->isCustomsDeclarable,
            'isDTPRequested' => $this->isDTPRequested,
            'isInsuranceRequested' => $this->isInsuranceRequested,
            'getCostBreakdown' => $this->getCostBreakdown,
            'getTariffFormula' => $this->getTariffFormula,
            'getQuotationID' => $this->getQuotationId,
            'packages' => array_map(self::packageToArray(...), $this->packages),
            'items' => array_map(
                static fn (LandedCostRequestItem $item): array => $item->toArray(),
                $this->items,
            ),
        ];

        if ($this->charges !== []) {
            $query['charges'] = array_map(
                static fn (LandedCostRequestCharge $charge): array => $charge->toArray(),
                $this->charges,
            );
        }

        if ($this->productCode !== null) {
            $query['productCode'] = $this->productCode;
        }

        if ($this->localProductCode !== null) {
            $query['localProductCode'] = $this->localProductCode;
        }

        if ($this->shipmentPurpose !== null) {
            $query['shipmentPurpose'] = $this->shipmentPurpose;
        }

        if ($this->transportationMode !== null) {
            $query['transportationMode'] = $this->transportationMode;
        }

        if ($this->merchantSelectedCarrierName !== null) {
            $query['merchantSelectedCarrierName'] = $this->merchantSelectedCarrierName;
        }

        return $query;
    }

    /**
     * @return array{postalCode: string, cityName: string, countryCode: string}
     */
    private static function addressToArray(RateAddress $address): array
    {
        return [
            'postalCode' => $address->getPostalCode(),
            'cityName' => $address->getCityName(),
            'countryCode' => $address->getCountryCode(),
        ];
    }

    /**
     * @return array{weight: float, dimensions: array{length: float, width: float, height: float}}
     */
    private static function packageToArray(Package $package): array
    {
        return [
            'weight' => $package->getWeight(),
            'dimensions' => [
                'length' => $package->getLength(),
                'width' => $package->getWidth(),
                'height' => $package->getHeight(),
            ],
        ];
    }

    /**
     * @param array<int, mixed> $items
     * @param class-string $class
     */
    private function assertItemsOfType(array $items, string $class, string $name): void
    {
        foreach ($items as $item) {
            if (!$item instanceof $class) {
                throw new InvalidArgumentException("All {$name} must be instances of {$class}.");
            }
        }
    }
}
