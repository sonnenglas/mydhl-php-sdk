<?php

declare(strict_types=1);

namespace Tests\Integration;

use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Services\ReferenceDataService;

final class ReferenceDataServiceTest extends IntegrationTestCase
{
    /**
     * Filtered on purpose: the unfiltered `country` dataset is every country
     * DHL knows, which is a needlessly large sandbox response.
     */
    public function testLooksUpGermanyInTheCountryDataset(): void
    {
        try {
            $dataset = $this->myDhl->getReferenceDataService()->getDataset(
                ReferenceDataService::DATASET_COUNTRY,
                'countryCode',
                'DE',
            );
        } catch (ClientException $e) {
            $status = $e->getStatusCode();
            $body = $e->getResponseBody() ?? '';

            if (in_array($status, [401, 403, 404], true)) {
                self::markTestSkipped("Sandbox account not entitled for /reference-data: HTTP {$status} — {$body}");
            }

            self::fail("Unexpected status for /reference-data: HTTP {$status} — {$body}");
        }

        self::assertNotNull($dataset);
        self::assertSame(ReferenceDataService::DATASET_COUNTRY, $dataset->datasetName);
        self::assertNotSame(0, $dataset->count());
        self::assertContains('DE', $dataset->column('countryCode'));
    }
}
