<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\EarlyShipmentScreeningResponseParser;
use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningResult;
use Tests\TestCase;

final class EarlyShipmentScreeningResponseParserTest extends TestCase
{
    public function testGreenStatusIsRecognisedAndKeptVerbatim(): void
    {
        $result = (new EarlyShipmentScreeningResponseParser(
            self::loadJsonFixture('fixtures/early_shipment_screening_green.json'),
        ))->parse();

        self::assertSame('GREEN. The shipment is ok to consolidate.', $result->status);
        self::assertSame(EarlyShipmentScreeningResult::RESULT_GREEN, $result->getResultCode());
        self::assertTrue($result->isGreen());
        self::assertSame([], $result->warnings);
    }

    public function testRedStatusIsRecognisedWithItsWarnings(): void
    {
        $result = (new EarlyShipmentScreeningResponseParser(
            self::loadJsonFixture('fixtures/early_shipment_screening_red.json'),
        ))->parse();

        self::assertTrue($result->isRed());
        self::assertFalse($result->isGreen());
        self::assertSame(['some values provided may be invalid'], $result->warnings);
        self::assertArrayHasKey('status', $result->raw);
    }

    /**
     * Only the leading traffic-light word is contractual; DHL is free to
     * reword the sentence after it.
     */
    public function testOnlyTheLeadingWordDecidesTheVerdict(): void
    {
        $result = (new EarlyShipmentScreeningResponseParser([
            'status' => 'green - shipment cleared by an entirely different wording',
        ]))->parse();

        self::assertTrue($result->isGreen());
        self::assertSame('GREEN', $result->getResultCode());
    }

    /**
     * An unrecognised status must never read as a clearance — a silent GREEN
     * here would let a flagged shipment through.
     */
    public function testUnrecognisedStatusIsNeitherGreenNorRed(): void
    {
        $result = (new EarlyShipmentScreeningResponseParser(['status' => 'OK']))->parse();

        self::assertNull($result->getResultCode());
        self::assertFalse($result->isGreen());
        self::assertFalse($result->isRed());
    }

    public function testAnEmptyPayloadDoesNotBlowUp(): void
    {
        $result = (new EarlyShipmentScreeningResponseParser([]))->parse();

        self::assertSame('', $result->status);
        self::assertNull($result->getResultCode());
        self::assertSame([], $result->warnings);
    }
}
