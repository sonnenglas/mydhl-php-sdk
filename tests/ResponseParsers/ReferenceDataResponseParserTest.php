<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\ReferenceDataResponseParser;
use Sonnenglas\MyDHL\ValueObjects\ReferenceDataResult;
use Tests\TestCase;

final class ReferenceDataResponseParserTest extends TestCase
{
    /**
     * DHL sends each row as a list of `{attribute, value}` pairs rather than an
     * object, so the parser has to flatten it before it is usable.
     */
    public function testAttributeValuePairsAreFlattenedIntoRows(): void
    {
        $dataset = self::parseFixture()->getDataset('country');

        self::assertNotNull($dataset);
        self::assertSame(2, $dataset->count());
        self::assertSame(
            [
                'countryCode' => 'DE',
                'countryName' => 'GERMANY',
                'regionCode' => 'EU',
                'unitOfMeasureWeight' => 'KG',
                'currencyCode' => 'EUR',
            ],
            $dataset->rows[0],
        );
    }

    public function testDatasetMetadataAndWarningsAreKept(): void
    {
        $result = self::parseFixture();
        $dataset = $result->first();

        self::assertNotNull($dataset);
        self::assertSame('country', $dataset->datasetName);
        self::assertSame('Country reference data', $dataset->dataSetCaptions);
        self::assertSame(['some values provided may be invalid'], $result->warnings);
        self::assertArrayHasKey('referenceData', $result->raw);
    }

    public function testColumnAndRowLookupsWorkAcrossRows(): void
    {
        $dataset = self::parseFixture()->first();

        self::assertNotNull($dataset);
        self::assertSame(['GERMANY', 'POLAND'], $dataset->column('countryName'));
        self::assertSame([], $dataset->column('nonExistentAttribute'));

        $poland = $dataset->findRow('countryCode', 'PL');
        self::assertNotNull($poland);
        self::assertSame('PLN', $poland['currencyCode']);
        self::assertNull($dataset->findRow('countryCode', 'ZZ'));
    }

    public function testUnknownDatasetLookupReturnsNull(): void
    {
        self::assertNull(self::parseFixture()->getDataset('incoterm'));
    }

    public function testAnEmptyPayloadDoesNotBlowUp(): void
    {
        $result = (new ReferenceDataResponseParser([]))->parse();

        self::assertSame([], $result->datasets);
        self::assertSame([], $result->warnings);
        self::assertNull($result->first());
    }

    public function testIncompletePairsAreSkippedRatherThanFatal(): void
    {
        $result = (new ReferenceDataResponseParser([
            'referenceData' => [
                [
                    'datasetName' => 'incoterm',
                    'data' => [
                        [
                            ['attribute' => 'incoterm', 'value' => 'DAP'],
                            ['attribute' => 'description'],
                            'not-a-pair',
                        ],
                    ],
                ],
                'not-a-dataset',
            ],
        ]))->parse();

        self::assertCount(1, $result->datasets);
        self::assertSame([['incoterm' => 'DAP']], $result->datasets[0]->rows);
    }

    private static function parseFixture(): ReferenceDataResult
    {
        return (new ReferenceDataResponseParser(
            self::loadJsonFixture('fixtures/reference_data_country.json'),
        ))->parse();
    }
}
