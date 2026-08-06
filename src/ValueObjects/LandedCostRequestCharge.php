<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Additional charge the merchant wants folded into the landed cost total —
 * `charges[]` of the `POST /landed-cost` request.
 */
final class LandedCostRequestCharge
{
    public const TYPE_FREIGHT = 'freight';
    public const TYPE_ADDITIONAL = 'additional';
    public const TYPE_INSURANCE = 'insurance';

    private const TYPE_CODES = [
        self::TYPE_FREIGHT,
        self::TYPE_ADDITIONAL,
        self::TYPE_INSURANCE,
    ];

    public function __construct(
        public readonly string $typeCode,
        public readonly float $amount,
        public readonly string $currencyCode,
    ) {
        if (!in_array($this->typeCode, self::TYPE_CODES, true)) {
            throw new InvalidArgumentException(
                'Charge typeCode must be one of: ' . implode(', ', self::TYPE_CODES) . '.',
            );
        }

        if ($this->amount < 0.0) {
            throw new InvalidArgumentException('Charge amount must be non-negative.');
        }

        if (strlen($this->currencyCode) !== 3) {
            throw new InvalidArgumentException('Charge currencyCode must be a 3-letter ISO code.');
        }
    }

    /**
     * @return array{typeCode: string, amount: float, currencyCode: string}
     */
    public function toArray(): array
    {
        return [
            'typeCode' => $this->typeCode,
            'amount' => $this->amount,
            'currencyCode' => strtoupper($this->currencyCode),
        ];
    }
}
