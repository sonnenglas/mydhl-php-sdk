<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Tax/regulatory identifier attached to a customer (shipper, receiver, importer,
 * exporter, ...).
 *
 * The type codes are a closed enum capped at three characters, so the intuitive
 * spellings are not the wire values: EORI is `EOR`, and the Import One-Stop-Shop
 * is folded into `SDT` together with the other overseas-supplier registrations.
 * `IMS` is the UK Internal Market Scheme, not IOSS.
 */
final class RegistrationNumber
{
    public const TYPE_VAT = 'VAT';
    public const TYPE_EORI = 'EOR';
    public const TYPE_IOSS = 'SDT';
    public const TYPE_EIN = 'EIN';
    public const TYPE_FTZ = 'FTZ';
    public const TYPE_MRN = 'MRN';

    /**
     * Every `registrationNumbers[].typeCode` DHL accepts.
     *
     * @var list<string>
     */
    public const ALLOWED_TYPE_CODES = [
        'VAT', 'EIN', 'SSN', 'EOR', 'DUN', 'FED', 'STA', 'CNP', 'IE', 'INN',
        'KPP', 'OGR', 'OKP', 'MRN', 'SDT', 'FTZ', 'DAN', 'TAN', 'DTF', 'RGP',
        'NID', 'PAS', 'IMS', 'EIC', 'FTN', 'CIC', 'PEP', 'FII',
    ];

    public function __construct(
        public readonly string $typeCode,
        public readonly string $number,
        public readonly string $issuerCountryCode,
    ) {
        if (!in_array($this->typeCode, self::ALLOWED_TYPE_CODES, true)) {
            throw new InvalidArgumentException(
                "RegistrationNumber typeCode '{$this->typeCode}' is not accepted by DHL. Allowed: "
                . implode(', ', self::ALLOWED_TYPE_CODES) . '.',
            );
        }

        if ($this->number === '') {
            throw new InvalidArgumentException('RegistrationNumber number must not be empty.');
        }

        if (strlen($this->issuerCountryCode) !== 2) {
            throw new InvalidArgumentException('RegistrationNumber issuerCountryCode must be a 2-letter ISO code.');
        }
    }

    /**
     * @return array{typeCode: string, number: string, issuerCountryCode: string}
     */
    public function toArray(): array
    {
        return [
            'typeCode' => $this->typeCode,
            'number' => $this->number,
            'issuerCountryCode' => strtoupper($this->issuerCountryCode),
        ];
    }
}
