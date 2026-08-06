<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Tests\ValueObjects;

use PHPUnit\Framework\TestCase;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;

class CustomerReferenceTest extends TestCase
{
    public function testDefaultsToTheConsignorReference(): void
    {
        $reference = new CustomerReference(value: 'ORDER-1001');

        self::assertSame(['value' => 'ORDER-1001', 'typeCode' => 'CU'], $reference->toArray());
    }

    public function testPurchaseOrderUsesThePonCode(): void
    {
        $reference = new CustomerReference(
            value: 'PO-12345',
            typeCode: CustomerReference::TYPE_PURCHASE_ORDER,
        );

        self::assertSame(['value' => 'PO-12345', 'typeCode' => 'PON'], $reference->toArray());
    }

    /**
     * DHL uses a narrower enum at shipment level than at package level, so a
     * code lifted from a package example has to be rejected here.
     */
    public function testRejectsCodeThatIsOnlyValidAtPackageLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("typeCode 'ABW' is not accepted");

        new CustomerReference(value: 'PO-12345', typeCode: 'ABW');
    }

    public function testRejectsUnknownTypeCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CustomerReference(value: 'PO-12345', typeCode: 'CO');
    }

    public function testRejectsOverlongValue(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CustomerReference(value: str_repeat('X', 36));
    }
}
