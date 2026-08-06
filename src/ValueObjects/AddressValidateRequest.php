<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Query for `GET /address-validate` — asks whether DHL Express can pick up at,
 * or deliver to, the given place.
 */
final class AddressValidateRequest
{
    public const TYPE_PICKUP = 'pickup';
    public const TYPE_DELIVERY = 'delivery';

    private const MAX_CITY_NAME_LENGTH = 45;
    private const MAX_COUNTY_NAME_LENGTH = 45;
    private const MAX_POSTAL_CODE_LENGTH = 12;

    public readonly string $countryCode;
    public readonly ?string $postalCode;
    public readonly ?string $cityName;
    public readonly ?string $countyName;

    /**
     * @param bool $strictValidation When true DHL returns no records unless the address matches exactly.
     * @throws InvalidArgumentException
     */
    public function __construct(
        public readonly string $type,
        string $countryCode,
        ?string $postalCode = null,
        ?string $cityName = null,
        ?string $countyName = null,
        public readonly bool $strictValidation = true,
    ) {
        // A blank optional query parameter is not the same as an omitted one:
        // DHL treats `postalCode=` as a value and rejects the request.
        $this->countryCode = strtoupper(trim($countryCode));
        $this->postalCode = self::optional($postalCode);
        $this->cityName = self::optional($cityName);
        $this->countyName = self::optional($countyName);

        if ($this->type !== self::TYPE_PICKUP && $this->type !== self::TYPE_DELIVERY) {
            throw new InvalidArgumentException(
                "Type must be '" . self::TYPE_PICKUP . "' or '" . self::TYPE_DELIVERY . "'. Entered: {$this->type}",
            );
        }

        if (strlen($this->countryCode) !== 2) {
            throw new InvalidArgumentException(
                "Country Code must be 2 characters long. Entered: {$this->countryCode}",
            );
        }

        if ($this->postalCode !== null && strlen($this->postalCode) > self::MAX_POSTAL_CODE_LENGTH) {
            throw new InvalidArgumentException(
                'Postal code must not exceed ' . self::MAX_POSTAL_CODE_LENGTH . ' characters.',
            );
        }

        if ($this->cityName !== null && strlen($this->cityName) > self::MAX_CITY_NAME_LENGTH) {
            throw new InvalidArgumentException(
                'City name must not exceed ' . self::MAX_CITY_NAME_LENGTH . ' characters.',
            );
        }

        if ($this->countyName !== null && strlen($this->countyName) > self::MAX_COUNTY_NAME_LENGTH) {
            throw new InvalidArgumentException(
                'County name must not exceed ' . self::MAX_COUNTY_NAME_LENGTH . ' characters.',
            );
        }

        if ($this->postalCode === null && $this->cityName === null) {
            throw new InvalidArgumentException('Either postal code or city name must be provided.');
        }
    }

    private static function optional(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [
            'type' => $this->type,
            'countryCode' => $this->countryCode,
        ];

        if ($this->postalCode !== null) {
            $query['postalCode'] = $this->postalCode;
        }

        if ($this->cityName !== null) {
            $query['cityName'] = $this->cityName;
        }

        if ($this->countyName !== null) {
            $query['countyName'] = $this->countyName;
        }

        $query['strictValidation'] = $this->strictValidation ? 'true' : 'false';

        return $query;
    }
}
