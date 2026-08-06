<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\IdentifierResponseParser;
use Tests\TestCase;

final class IdentifierResponseParserTest extends TestCase
{
    public function testParsesAllocatedIdentifiersGroupedByType(): void
    {
        $identifiers = (new IdentifierResponseParser(self::loadJsonFixture('fixtures/identifiers.json')))->parse();

        self::assertCount(1, $identifiers);
        self::assertSame('SID', $identifiers[0]->typeCode);
        self::assertSame(['1234567890', '1234567891', '1234567892'], $identifiers[0]->identifiers);
        self::assertSame(3, $identifiers[0]->count());
        self::assertSame('1234567890', $identifiers[0]->first());
    }

    /**
     * Identifiers are numeric strings, but DHL has been seen returning them as
     * JSON numbers — both must come back as strings so leading zeros and
     * comparisons behave.
     */
    public function testCoercesNumericIdentifiersToStrings(): void
    {
        $identifiers = (new IdentifierResponseParser([
            'identifiers' => [['typeCode' => 'PID', 'list' => [1234567890, '0987654321']]],
        ]))->parse();

        self::assertSame(['1234567890', '0987654321'], $identifiers[0]->identifiers);
    }

    public function testReturnsNoIdentifiersForAnEmptyOrMalformedPayload(): void
    {
        self::assertSame([], (new IdentifierResponseParser([]))->parse());
        self::assertSame([], (new IdentifierResponseParser(['identifiers' => 'nope']))->parse());

        $partial = (new IdentifierResponseParser(['identifiers' => [['typeCode' => 'SID']]]))->parse();
        self::assertSame([], $partial[0]->identifiers);
        self::assertNull($partial[0]->first());
    }
}
