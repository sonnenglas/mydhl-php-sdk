<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Customer-supplied reference (purchase order, order ID, MRN, ...) attached to
 * the shipment as `customerReferences[]`.
 *
 * DHL uses a different, closed `typeCode` enum at every position a reference can
 * appear — the shipment-level list below is much narrower than the package-level
 * one, so codes copied from package examples are rejected here.
 */
final class CustomerReference
{
    public const TYPE_CONSIGNOR = 'CU';
    public const TYPE_PURCHASE_ORDER = 'PON';
    public const TYPE_ORDER_ID = 'OID';
    public const TYPE_CONTRACT_NUMBER = 'CN';
    public const TYPE_CUSTOMER_IDENTIFIER = 'CID';
    public const TYPE_MOVEMENT_REFERENCE = 'MRN';
    public const TYPE_RMA = 'RMA';

    /**
     * Every shipment-level `customerReferences[].typeCode` DHL accepts.
     *
     * @var list<string>
     */
    public const ALLOWED_TYPE_CODES = [
        'AAJ', 'ACL', 'AFE', 'AFM', 'CID', 'CN', 'CU', 'DGC', 'ITN', 'LCQ',
        'MRN', 'OID', 'PON', 'RMA', 'UCN', 'WLK',
    ];

    public function __construct(
        public readonly string $value,
        public readonly string $typeCode = self::TYPE_CONSIGNOR,
    ) {
        if ($this->value === '' || strlen($this->value) > 35) {
            throw new InvalidArgumentException('Customer reference value must be 1-35 characters.');
        }

        if (!in_array($this->typeCode, self::ALLOWED_TYPE_CODES, true)) {
            throw new InvalidArgumentException(
                "Customer reference typeCode '{$this->typeCode}' is not accepted by DHL at shipment level. Allowed: "
                . implode(', ', self::ALLOWED_TYPE_CODES) . '.',
            );
        }
    }

    /**
     * @return array{value: string, typeCode: string}
     */
    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'typeCode' => $this->typeCode,
        ];
    }
}
