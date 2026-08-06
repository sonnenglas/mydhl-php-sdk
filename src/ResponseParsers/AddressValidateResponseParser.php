<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\AddressValidateResult;

/**
 * Parses the `{address: [...], warnings: [...]}` payload of
 * `GET /address-validate`.
 */
final class AddressValidateResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    /**
     * @return list<AddressValidateResult>
     */
    public function parse(): array
    {
        $addresses = $this->response['address'] ?? [];
        if (!is_array($addresses)) {
            return [];
        }

        $result = [];
        foreach ($addresses as $address) {
            if (!is_array($address)) {
                continue;
            }
            /** @var array<string, mixed> $address */
            $result[] = $this->parseAddress($address);
        }

        return $result;
    }

    /**
     * Warnings DHL attached to the response, e.g. when a loose match was
     * returned because strict validation was switched off.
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
     * @param array<string, mixed> $address
     */
    private function parseAddress(array $address): AddressValidateResult
    {
        $serviceArea = $address['serviceArea'] ?? null;
        if (!is_array($serviceArea)) {
            $serviceArea = [];
        }
        /** @var array<string, mixed> $serviceArea */

        return new AddressValidateResult(
            countryCode: $this->string($address, 'countryCode') ?? '',
            postalCode: $this->string($address, 'postalCode') ?? '',
            cityName: $this->string($address, 'cityName'),
            countyName: $this->string($address, 'countyName'),
            serviceAreaCode: $this->string($serviceArea, 'code'),
            serviceAreaDescription: $this->string($serviceArea, 'description'),
            gmtOffset: $this->string($serviceArea, 'GMTOffset'),
        );
    }

    /**
     * @param array<string, mixed> $source
     */
    private function string(array $source, string $key): ?string
    {
        $value = $source[$key] ?? null;

        return $value === null ? null : Cast::string($value, $key);
    }
}
