<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Single entry of `items[]` in the `POST /landed-cost` request — one product
 * being sold, which DHL duties, taxes and fees are calculated for.
 */
final class LandedCostRequestItem
{
    public const QUANTITY_PART = 'prt';
    public const QUANTITY_BOX = 'box';

    public const RATE_DEFAULT = 'default_rate';
    public const RATE_DERIVED = 'derived_rate';
    public const RATE_HIGHEST = 'highest_rate';
    public const RATE_CENTER = 'center_rate';
    public const RATE_LOWEST = 'lowest_rate';
    public const RATE_PREFERENTIAL = 'preferential_rate';

    private const ESTIMATED_TARIFF_RATE_TYPES = [
        self::RATE_DEFAULT,
        self::RATE_DERIVED,
        self::RATE_HIGHEST,
        self::RATE_CENTER,
        self::RATE_LOWEST,
        self::RATE_PREFERENTIAL,
    ];

    /**
     * A commodity code is only optional when the caller asks DHL to estimate
     * the tariff rate instead — see `estimatedTariffRateType` in the spec.
     */
    private const RATE_TYPES_REPLACING_COMMODITY_CODE = [
        self::RATE_DERIVED,
        self::RATE_HIGHEST,
        self::RATE_CENTER,
        self::RATE_LOWEST,
    ];

    public function __construct(
        public readonly int $number,
        public readonly float $quantity,
        public readonly float $unitPrice,
        public readonly string $unitPriceCurrencyCode,
        public readonly string $manufacturerCountry,
        public readonly ?string $name = null,
        public readonly ?string $description = null,
        public readonly ?string $partNumber = null,
        public readonly ?string $quantityType = null,
        public readonly ?string $commodityCode = null,
        public readonly ?float $weight = null,
        public readonly ?string $weightUnitOfMeasurement = null,
        public readonly ?string $category = null,
        public readonly ?string $brand = null,
        public readonly ?string $estimatedTariffRateType = null,
    ) {
        if ($this->number < 1 || $this->number > 1000) {
            throw new InvalidArgumentException('Landed cost item number must be between 1 and 1000.');
        }

        if ($this->quantity <= 0.0) {
            throw new InvalidArgumentException('Landed cost item quantity must be greater than zero.');
        }

        if ($this->unitPrice < 0.0) {
            throw new InvalidArgumentException('Landed cost item unitPrice must be non-negative.');
        }

        if (strlen($this->unitPriceCurrencyCode) !== 3) {
            throw new InvalidArgumentException('Landed cost item unitPriceCurrencyCode must be a 3-letter ISO code.');
        }

        if (strlen($this->manufacturerCountry) !== 2) {
            throw new InvalidArgumentException('Landed cost item manufacturerCountry must be a 2-letter ISO code.');
        }

        if ($this->name !== null && ($this->name === '' || strlen($this->name) > 512)) {
            throw new InvalidArgumentException('Landed cost item name must be 1-512 characters.');
        }

        if ($this->description !== null && ($this->description === '' || strlen($this->description) > 255)) {
            throw new InvalidArgumentException('Landed cost item description must be 1-255 characters.');
        }

        if ($this->partNumber !== null && ($this->partNumber === '' || strlen($this->partNumber) > 35)) {
            throw new InvalidArgumentException('Landed cost item partNumber must be 1-35 characters.');
        }

        if (
            $this->quantityType !== null
            && $this->quantityType !== self::QUANTITY_PART
            && $this->quantityType !== self::QUANTITY_BOX
        ) {
            throw new InvalidArgumentException(
                "Landed cost item quantityType must be '" . self::QUANTITY_PART . "' or '" . self::QUANTITY_BOX . "'.",
            );
        }

        if ($this->commodityCode !== null && ($this->commodityCode === '' || strlen($this->commodityCode) > 18)) {
            throw new InvalidArgumentException('Landed cost item commodityCode must be 1-18 characters.');
        }

        if ($this->weight !== null && $this->weight <= 0.0) {
            throw new InvalidArgumentException('Landed cost item weight must be greater than zero.');
        }

        if (
            $this->weightUnitOfMeasurement !== null
            && $this->weightUnitOfMeasurement !== LandedCostRequest::UNIT_METRIC
            && $this->weightUnitOfMeasurement !== LandedCostRequest::UNIT_IMPERIAL
        ) {
            throw new InvalidArgumentException(
                "Landed cost item weightUnitOfMeasurement must be '" . LandedCostRequest::UNIT_METRIC
                . "' or '" . LandedCostRequest::UNIT_IMPERIAL . "'.",
            );
        }

        if ($this->category !== null && ($this->category === '' || strlen($this->category) > 50)) {
            throw new InvalidArgumentException('Landed cost item category must be 1-50 characters.');
        }

        if ($this->brand !== null && ($this->brand === '' || strlen($this->brand) > 50)) {
            throw new InvalidArgumentException('Landed cost item brand must be 1-50 characters.');
        }

        if (
            $this->estimatedTariffRateType !== null
            && !in_array($this->estimatedTariffRateType, self::ESTIMATED_TARIFF_RATE_TYPES, true)
        ) {
            throw new InvalidArgumentException(
                'Landed cost item estimatedTariffRateType must be one of: '
                . implode(', ', self::ESTIMATED_TARIFF_RATE_TYPES) . '.',
            );
        }

        if (
            $this->commodityCode === null
            && !in_array($this->estimatedTariffRateType, self::RATE_TYPES_REPLACING_COMMODITY_CODE, true)
        ) {
            throw new InvalidArgumentException(
                'Landed cost item requires a commodityCode unless estimatedTariffRateType is one of: '
                . implode(', ', self::RATE_TYPES_REPLACING_COMMODITY_CODE) . '.',
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'number' => $this->number,
            'name' => $this->name,
            'description' => $this->description,
            'manufacturerCountry' => strtoupper($this->manufacturerCountry),
            'partNumber' => $this->partNumber,
            'quantity' => $this->quantity,
            'quantityType' => $this->quantityType,
            'unitPrice' => $this->unitPrice,
            'unitPriceCurrencyCode' => strtoupper($this->unitPriceCurrencyCode),
            'commodityCode' => $this->commodityCode,
            'weight' => $this->weight,
            'weightUnitOfMeasurement' => $this->weightUnitOfMeasurement,
            'category' => $this->category,
            'brand' => $this->brand,
            'estimatedTariffRateType' => $this->estimatedTariffRateType,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
