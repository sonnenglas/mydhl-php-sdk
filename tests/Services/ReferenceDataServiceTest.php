<?php

declare(strict_types=1);

namespace Tests\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Services\ReferenceDataService;
use Tests\TestCase;

final class ReferenceDataServiceTest extends TestCase
{
    public function testUnfilteredLookupAsksForTheWholeDataset(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with('reference-data', ['datasetName' => 'country'])
            ->willReturn(self::loadJsonFixture('fixtures/reference_data_country.json'));

        $result = (new ReferenceDataService($client))->get(ReferenceDataService::DATASET_COUNTRY);

        self::assertCount(1, $result->datasets);
        self::assertSame(['some values provided may be invalid'], $result->warnings);
    }

    /**
     * DHL only applies a filter when attribute, value and operator travel
     * together — sending the attribute alone silently returns the bulk table.
     */
    public function testFilterIsSentWithItsComparisonOperator(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'reference-data',
                [
                    'datasetName' => 'country',
                    'filterByAttribute' => 'countryCode',
                    'filterByValue' => 'DE',
                    'comparisonOperator' => 'equal',
                ],
            )
            ->willReturn(self::loadJsonFixture('fixtures/reference_data_country.json'));

        $dataset = (new ReferenceDataService($client))->getDataset(
            ReferenceDataService::DATASET_COUNTRY,
            'countryCode',
            'DE',
        );

        self::assertNotNull($dataset);
        self::assertSame('country', $dataset->datasetName);
        self::assertSame(['DE', 'PL'], $dataset->column('countryCode'));
    }

    public function testExtraQueryStringFiltersAreJoinedWithCommas(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'reference-data',
                [
                    'datasetName' => 'returnStatusMessage',
                    'queryString' => 'operationName:shipments:equal,protocol:REST:equal',
                ],
            )
            ->willReturn(['referenceData' => []]);

        (new ReferenceDataService($client))->get(
            ReferenceDataService::DATASET_RETURN_STATUS_MESSAGE,
            queryString: ['operationName:shipments:equal', 'protocol:REST:equal'],
        );
    }

    public function testUnknownDatasetIsRejectedBeforeTheCall(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Unknown datasetName 'countries'");

        (new ReferenceDataService($client))->get('countries');
    }

    public function testHalfSpecifiedFilterIsRejected(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be provided together');

        (new ReferenceDataService($client))->get(ReferenceDataService::DATASET_COUNTRY, 'countryCode');
    }

    public function testMoreThanThreeQueryStringFiltersAreRejected(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at most 3 filters');

        (new ReferenceDataService($client))->get(
            ReferenceDataService::DATASET_COUNTRY,
            queryString: ['a:1:equal', 'b:2:equal', 'c:3:equal', 'd:4:equal'],
        );
    }
}
