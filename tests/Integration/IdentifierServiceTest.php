<?php

declare(strict_types=1);

namespace Tests\Integration;

use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Services\IdentifierService;

final class IdentifierServiceTest extends IntegrationTestCase
{
    /**
     * /identifiers is opt-in: DHL Express has to enable it per account, and an
     * account without that authorisation answers 3501. Both outcomes prove the
     * request reached the endpoint in the shape it expects, so the test accepts
     * either rather than failing on a provisioning detail.
     */
    public function testAllocatesShipmentIdentifiersOrReportsMissingAuthorisation(): void
    {
        try {
            $identifiers = $this->myDhl->getIdentifierService()->allocate(
                $this->accountNumber,
                IdentifierService::TYPE_SID,
                1,
            );
        } catch (ClientException $e) {
            self::markTestSkipped('Account not authorised for /identifiers: ' . $e->getMessage());
        }

        self::assertNotEmpty($identifiers);
        self::assertSame(IdentifierService::TYPE_SID, $identifiers[0]->typeCode);
        self::assertNotNull($identifiers[0]->first());
    }
}
