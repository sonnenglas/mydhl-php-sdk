<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\LandedCost;
use Sonnenglas\MyDHL\ValueObjects\LandedCostCharge;
use Sonnenglas\MyDHL\ValueObjects\LandedCostItem;
use Sonnenglas\MyDHL\ValueObjects\LandedCostResult;

final class LandedCostResponseParser
{
    /**
     * DHL returns the same amount in several currencies. `BILLC` is the
     * currency the account is billed in and the one callers care about.
     */
    private const BILLING_CURRENCY_TYPE = 'BILLC';

    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    public function parse(): LandedCostResult
    {
        return new LandedCostResult(
            products: $this->parseProducts(),
            warnings: self::asStringList($this->response['warnings'] ?? []),
        );
    }

    /**
     * @return list<LandedCost>
     */
    private function parseProducts(): array
    {
        $products = [];

        foreach (self::asArrayList($this->response['products'] ?? []) as $product) {
            $products[] = $this->parseProduct($product);
        }

        return $products;
    }

    /**
     * @param array<string, mixed> $product
     */
    private function parseProduct(array $product): LandedCost
    {
        [$totalPrice, $currency] = self::parseTotalPrice(self::asArrayList($product['totalPrice'] ?? []));

        return new LandedCost(
            totalPrice: $totalPrice,
            currency: $currency,
            breakdown: self::parseDetailedPriceBreakdown(
                self::asArrayList($product['detailedPriceBreakdown'] ?? []),
                $currency,
            ),
            items: self::parseItems(self::asArrayList($product['items'] ?? []), $currency),
            productName: self::optionalString($product['productName'] ?? null),
            productCode: self::optionalString($product['productCode'] ?? null),
            localProductCode: self::optionalString($product['localProductCode'] ?? null),
        );
    }

    /**
     * @param list<array<string, mixed>> $prices
     * @return array{0: ?float, 1: ?string}
     */
    private static function parseTotalPrice(array $prices): array
    {
        $fallback = null;

        foreach ($prices as $price) {
            if (!isset($price['price'])) {
                continue;
            }

            $parsed = [Cast::float($price['price']), self::optionalString($price['priceCurrency'] ?? null)];

            if (($price['currencyType'] ?? null) === self::BILLING_CURRENCY_TYPE) {
                return $parsed;
            }

            $fallback ??= $parsed;
        }

        // No price at all is reported as null rather than zero: a landed cost of
        // 0.00 is a plausible number a caller would act on.
        return $fallback ?? [null, null];
    }

    /**
     * @param list<array<string, mixed>> $groups
     * @return list<LandedCostCharge>
     */
    private static function parseDetailedPriceBreakdown(array $groups, ?string $defaultCurrency): array
    {
        $group = self::pickBillingGroup($groups);

        if ($group === null) {
            return [];
        }

        $groupCurrency = self::optionalString($group['priceCurrency'] ?? null) ?? $defaultCurrency;

        $charges = [];

        foreach (self::asArrayList($group['breakdown'] ?? []) as $charge) {
            $charges[] = self::parseCharge($charge, $groupCurrency);
        }

        return $charges;
    }

    /**
     * Landed cost answers with a single breakdown group, but the shared /rates
     * envelope repeats it once per currency. Exactly one group may be taken —
     * concatenating them would double-count every duty, tax and fee.
     *
     * @param list<array<string, mixed>> $groups
     * @return array<string, mixed>|null
     */
    private static function pickBillingGroup(array $groups): ?array
    {
        foreach ($groups as $group) {
            if (($group['currencyType'] ?? null) === self::BILLING_CURRENCY_TYPE) {
                return $group;
            }
        }

        return $groups[0] ?? null;
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<LandedCostItem>
     */
    private static function parseItems(array $items, ?string $defaultCurrency): array
    {
        $parsed = [];

        foreach ($items as $item) {
            $breakdown = [];

            foreach (self::asArrayList($item['breakdown'] ?? []) as $charge) {
                $breakdown[] = self::parseCharge($charge, $defaultCurrency);
            }

            $parsed[] = new LandedCostItem(
                number: isset($item['number']) ? (int) Cast::float($item['number']) : null,
                breakdown: $breakdown,
            );
        }

        return $parsed;
    }

    /**
     * @param array<string, mixed> $charge
     */
    private static function parseCharge(array $charge, ?string $defaultCurrency): LandedCostCharge
    {
        return new LandedCostCharge(
            name: self::optionalString($charge['name'] ?? null) ?? '',
            price: isset($charge['price']) ? Cast::float($charge['price']) : null,
            currency: self::optionalString($charge['priceCurrency'] ?? null) ?? $defaultCurrency,
            typeCode: self::optionalString($charge['typeCode'] ?? null),
            serviceCode: self::optionalString($charge['serviceCode'] ?? null),
            tariffRateFormula: self::optionalString($charge['tariffRateFormula'] ?? null),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function asArrayList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private static function asStringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $result[] = $item;
            }
        }

        return $result;
    }

    private static function optionalString(mixed $value): ?string
    {
        return $value === null ? null : Cast::string($value);
    }
}
