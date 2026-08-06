<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use DateTimeImmutable;
use Exception;
use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\Product;
use Sonnenglas\MyDHL\ValueObjects\ProductBreakdownItem;

/**
 * Parses the `{products: [...]}` payload of `GET /products`.
 *
 * Everything except product name and code is optional: DHL omits delivery and
 * pickup capabilities whenever the estimated delivery date was not requested.
 */
final class ProductResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    /**
     * @return list<Product>
     */
    public function parse(): array
    {
        $products = $this->response['products'] ?? [];
        if (!is_array($products)) {
            return [];
        }

        $result = [];
        foreach ($products as $product) {
            if (!is_array($product)) {
                continue;
            }
            /** @var array<string, mixed> $product */
            $result[] = $this->parseProduct($product);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $product
     */
    private function parseProduct(array $product): Product
    {
        $weight = $this->subArray($product, 'weight');
        $delivery = $this->subArray($product, 'deliveryCapabilities');
        $pickup = $this->subArray($product, 'pickupCapabilities');

        return new Product(
            productName: $this->string($product, 'productName') ?? '',
            productCode: $this->string($product, 'productCode') ?? '',
            localProductCode: $this->string($product, 'localProductCode'),
            localProductCountryCode: $this->string($product, 'localProductCountryCode'),
            networkTypeCode: $this->string($product, 'networkTypeCode'),
            isCustomerAgreement: $this->bool($product, 'isCustomerAgreement'),
            weightVolumetric: $this->float($weight, 'volumetric'),
            weightProvided: $this->float($weight, 'provided'),
            weightUnitOfMeasurement: $this->string($weight, 'unitOfMeasurement'),
            breakdown: $this->parseBreakdown($product),
            estimatedDeliveryDateAndTime: $this->dateTime($delivery, 'estimatedDeliveryDateAndTime'),
            deliveryTypeCode: $this->string($delivery, 'deliveryTypeCode'),
            totalTransitDays: $this->int($delivery, 'totalTransitDays'),
            destinationServiceAreaCode: $this->string($delivery, 'destinationServiceAreaCode'),
            originServiceAreaCode: $this->string($pickup, 'originServiceAreaCode'),
            localCutoffDateAndTime: $this->dateTime($pickup, 'localCutoffDateAndTime'),
            pickupNextBusinessDay: $this->bool($pickup, 'nextBusinessDay'),
        );
    }

    /**
     * Warnings DHL attached to the response, e.g. "Limited products
     * capabilities" when only part of the network could be quoted.
     *
     * @return list<string>
     */
    public function parseWarnings(): array
    {
        $warnings = $this->response['warnings'] ?? [];
        if (!is_array($warnings)) {
            return [];
        }

        $result = [];
        foreach ($warnings as $warning) {
            if (is_string($warning)) {
                $result[] = $warning;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $product
     * @return list<ProductBreakdownItem>
     */
    private function parseBreakdown(array $product): array
    {
        $breakdown = $product['breakdown'] ?? [];
        if (!is_array($breakdown)) {
            return [];
        }

        $items = [];
        foreach ($breakdown as $item) {
            if (!is_array($item)) {
                continue;
            }
            /** @var array<string, mixed> $item */
            $items[] = new ProductBreakdownItem(
                name: $this->string($item, 'name') ?? '',
                serviceCode: $this->string($item, 'serviceCode'),
                localServiceCode: $this->string($item, 'localServiceCode'),
                typeCode: $this->string($item, 'typeCode'),
                serviceTypeCode: $this->string($item, 'serviceTypeCode'),
                isCustomerAgreement: $this->bool($item, 'isCustomerAgreement'),
                isMarketedService: $this->bool($item, 'isMarketedService'),
                isBillingServiceIndicator: $this->bool($item, 'isBillingServiceIndicator'),
            );
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, mixed>
     */
    private function subArray(array $source, string $key): array
    {
        $value = $source[$key] ?? null;
        if (!is_array($value)) {
            return [];
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function string(array $source, string $key): ?string
    {
        $value = $source[$key] ?? null;

        return $value === null ? null : Cast::string($value, $key);
    }

    /**
     * The spec types these flags as booleans, but documents pickupCapabilities
     * .nextBusinessDay as carrying "values of Y or N" — a plain (bool) cast
     * would turn the string "N" into true.
     *
     * @param array<string, mixed> $source
     */
    private function bool(array $source, string $key): bool
    {
        $value = $source[$key] ?? null;

        if (is_string($value)) {
            return in_array(strtoupper($value), ['Y', 'TRUE', '1'], true);
        }

        return $value === null ? false : Cast::bool($value);
    }

    /**
     * @param array<string, mixed> $source
     */
    private function float(array $source, string $key): ?float
    {
        $value = $source[$key] ?? null;

        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))
            ? Cast::float($value, $key)
            : null;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function int(array $source, string $key): ?int
    {
        $value = $this->float($source, $key);

        return $value === null ? null : (int) $value;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function dateTime(array $source, string $key): ?DateTimeImmutable
    {
        $value = $this->string($source, $key);
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception) {
            return null;
        }
    }
}
