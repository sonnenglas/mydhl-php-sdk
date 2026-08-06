<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;

/**
 * Request body for `POST /rates` — rating a shipment made of several pieces.
 *
 * The one-piece counterpart is `RateRequest`, which DHL exposes as a GET with
 * query parameters and therefore cannot carry more than a single package.
 */
final class MultiPieceRateRequest
{
    public const UNIT_METRIC = 'metric';
    public const UNIT_IMPERIAL = 'imperial';

    public const PRODUCTS_ALL = 'all';
    public const PRODUCTS_DAY_DEFINITE = 'dayDefinite';
    public const PRODUCTS_TIME_DEFINITE = 'timeDefinite';

    private const MAX_ACCOUNTS = 2;
    private const MAX_PACKAGES = 999;

    /**
     * @param list<Account> $accounts
     * @param list<Package> $packages
     */
    public function __construct(
        public readonly RateAddress $originAddress,
        public readonly RateAddress $destinationAddress,
        public readonly array $accounts,
        public readonly array $packages,
        public readonly DateTimeImmutable $plannedShippingDateAndTime,
        public readonly bool $isCustomsDeclarable = false,
        public readonly bool $nextBusinessDay = false,
        public readonly string $unitOfMeasurement = self::UNIT_METRIC,
        public readonly ?string $productCode = null,
        public readonly ?string $localProductCode = null,
        public readonly ?string $productTypeCode = null,
        public readonly bool $returnStandardProductsOnly = false,
        public readonly bool $requestAllValueAddedServices = false,
        public readonly ?string $payerCountryCode = null,
        public readonly ?float $declaredValue = null,
        public readonly ?string $declaredValueCurrency = null,
    ) {
        $this->assertItemsOfType($this->accounts, Account::class, 'accounts');
        $this->assertItemsOfType($this->packages, Package::class, 'packages');

        // DHL rates a shipment either against an account or — for profiles
        // enabled for it — against the payer country's published rates.
        if ($this->accounts === [] && $this->payerCountryCode === null) {
            throw new MissingArgumentException('Provide at least one account or a payerCountryCode.');
        }

        if (count($this->accounts) > self::MAX_ACCOUNTS) {
            throw new InvalidArgumentException('At most ' . self::MAX_ACCOUNTS . ' accounts are allowed.');
        }

        if ($this->packages === []) {
            throw new MissingArgumentException('Missing argument: at least one package');
        }

        if (count($this->packages) > self::MAX_PACKAGES) {
            throw new InvalidArgumentException('At most ' . self::MAX_PACKAGES . ' packages are allowed.');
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

        if ($this->productTypeCode !== null && !in_array($this->productTypeCode, [
            self::PRODUCTS_ALL,
            self::PRODUCTS_DAY_DEFINITE,
            self::PRODUCTS_TIME_DEFINITE,
        ], true)) {
            throw new InvalidArgumentException(
                "productTypeCode must be one of 'all', 'dayDefinite', 'timeDefinite'.",
            );
        }

        if ($this->payerCountryCode !== null && strlen($this->payerCountryCode) !== 2) {
            throw new InvalidArgumentException('payerCountryCode must be a 2-letter ISO code.');
        }

        if (($this->declaredValue === null) !== ($this->declaredValueCurrency === null)) {
            throw new InvalidArgumentException('declaredValue and declaredValueCurrency must be set together.');
        }

        if ($this->declaredValue !== null && $this->declaredValue < 0.0) {
            throw new InvalidArgumentException('declaredValue must be non-negative.');
        }

        if ($this->declaredValueCurrency !== null && strlen($this->declaredValueCurrency) !== 3) {
            throw new InvalidArgumentException('declaredValueCurrency must be a 3-letter ISO code.');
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
            'plannedShippingDateAndTime' => $this->plannedShippingDateAndTime->format('Y-m-d\TH:i:s \G\M\TP'),
            'unitOfMeasurement' => $this->unitOfMeasurement,
            'isCustomsDeclarable' => $this->isCustomsDeclarable,
            'nextBusinessDay' => $this->nextBusinessDay,
            'returnStandardProductsOnly' => $this->returnStandardProductsOnly,
            'requestAllValueAddedServices' => $this->requestAllValueAddedServices,
            'packages' => array_map(self::packageToArray(...), $this->packages),
        ];

        if ($this->accounts !== []) {
            $query['accounts'] = array_map(static fn (Account $a): array => $a->getAsArray(), $this->accounts);
        }

        if ($this->productCode !== null) {
            $query['productCode'] = $this->productCode;
        }

        if ($this->localProductCode !== null) {
            $query['localProductCode'] = $this->localProductCode;
        }

        if ($this->productTypeCode !== null) {
            $query['productTypeCode'] = $this->productTypeCode;
        }

        if ($this->payerCountryCode !== null) {
            $query['payerCountryCode'] = strtoupper($this->payerCountryCode);
        }

        if ($this->declaredValue !== null && $this->declaredValueCurrency !== null) {
            $query['monetaryAmount'] = [[
                'typeCode' => 'declaredValue',
                'value' => $this->declaredValue,
                'currency' => strtoupper($this->declaredValueCurrency),
            ]];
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
