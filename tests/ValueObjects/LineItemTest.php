<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Tests\ValueObjects;

use PHPUnit\Framework\TestCase;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\LineItem;

class LineItemTest extends TestCase
{
    public function testToArrayIncludesOutboundCommodityCode(): void
    {
        $item = new LineItem(
            number: 1,
            description: 'Solar LED lamp',
            price: 29.90,
            quantityValue: 10,
            quantityUnit: LineItem::UNIT_PIECES,
            manufacturerCountry: 'ZA',
            netWeight: 8.5,
            commodityCode: '940541',
        );

        $result = $item->toArray();

        self::assertSame(
            [['typeCode' => 'outbound', 'value' => '940541']],
            $result['commodityCodes'],
        );
    }

    public function testToArrayOmitsCommodityCodesWhenNotProvided(): void
    {
        $item = new LineItem(
            number: 1,
            description: 'Solar LED lamp',
            price: 29.90,
            quantityValue: 1,
            quantityUnit: LineItem::UNIT_PIECES,
            manufacturerCountry: 'ZA',
            grossWeight: 1.2,
        );

        self::assertArrayNotHasKey('commodityCodes', $item->toArray());
    }

    public function testRejectsTooShortCommodityCode(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('commodityCode must be 2-18 characters');

        new LineItem(
            number: 1,
            description: 'Solar LED lamp',
            price: 29.90,
            quantityValue: 1,
            quantityUnit: LineItem::UNIT_PIECES,
            manufacturerCountry: 'ZA',
            netWeight: 1.0,
            commodityCode: '9',
        );
    }
}
