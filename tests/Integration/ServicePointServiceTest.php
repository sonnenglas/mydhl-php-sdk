<?php

declare(strict_types=1);

namespace Tests\Integration;

use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ValueObjects\ServicePointRequest;

/**
 * The servicepoint locator proxies DHL's Global Service Point Locator, which
 * is a separate platform from the Express sandbox. Credentials are entitled
 * for it separately, so a 401/403/404 here means "not enabled for this
 * account", not "the SDK built a bad request".
 */
final class ServicePointServiceTest extends IntegrationTestCase
{
    public function testFindsServicePointsAroundABerlinAddress(): void
    {
        try {
            $result = $this->myDhl->getServicePointService()->search(
                ServicePointRequest::byAddress('Alexanderplatz, Berlin', 'DE', 5),
            );
        } catch (ClientException $e) {
            $status = $e->getStatusCode();
            $body = $e->getResponseBody() ?? '';

            if (in_array($status, [401, 403, 404], true)) {
                self::markTestSkipped("Sandbox account not entitled for /servicepoints: HTTP {$status} — {$body}");
            }

            self::fail("Unexpected status for /servicepoints: HTTP {$status} — {$body}");
        }

        if ($result->isEmpty()) {
            self::markTestSkipped('The sandbox locator returned no service points for the search address.');
        }

        $point = $result->first();
        self::assertNotNull($point);
        self::assertNotNull($point->servicePointName);
        self::assertNotNull($point->address);
        self::assertSame('DE', $point->address->country);
    }
}
