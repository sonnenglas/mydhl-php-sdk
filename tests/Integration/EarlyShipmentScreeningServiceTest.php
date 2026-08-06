<?php

declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;
use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningRequest;

/**
 * Early shipment screening is a break-bulk (BBX) product feature that has to
 * be enabled per account by the country CFIT team, so most sandbox accounts
 * answer 403/404 here. Screening creates nothing, so the call is safe to make.
 */
final class EarlyShipmentScreeningServiceTest extends IntegrationTestCase
{
    public function testScreensABreakBulkShipment(): void
    {
        $request = new EarlyShipmentScreeningRequest(
            plannedShippingDateAndTime: new DateTimeImmutable('tomorrow 14:00'),
            productCode: EarlyShipmentScreeningRequest::PRODUCT_BREAK_BULK_EXPRESS,
            shipperAddress: new Address(
                addressLine1: 'Rathausstrasse 5',
                countryCode: 'DE',
                postalCode: '10178',
                cityName: 'Berlin',
            ),
            shipperContact: new Contact(
                phone: '+493012345678',
                companyName: 'Sonnenglas GmbH',
                fullName: 'Anna Schmidt',
            ),
            receiverAddress: new Address(
                addressLine1: 'Rondo Daszynskiego 1',
                countryCode: 'PL',
                postalCode: '00-843',
                cityName: 'Warszawa',
            ),
            receiverContact: new Contact(
                phone: '+48221234567',
                companyName: 'Redkorn Sp. z o.o.',
                fullName: 'Piotr Nowak',
            ),
            accounts: [
                new Account('shipper', $this->accountNumber),
                new Account('payer', $this->accountNumber),
            ],
            customerReference: new CustomerReference('SG-SCREEN-001'),
        );

        try {
            $result = $this->myDhl->getEarlyShipmentScreeningService()->screen($request);
        } catch (ClientException $e) {
            $status = $e->getStatusCode();
            $body = $e->getResponseBody() ?? '';

            if (in_array($status, [401, 403, 404, 422], true)) {
                self::markTestSkipped(
                    "Sandbox account not enabled for break-bulk screening: HTTP {$status} — {$body}",
                );
            }

            self::fail("Unexpected status for /early-shipment-screening: HTTP {$status} — {$body}");
        }

        self::assertNotSame('', $result->status);
        self::assertContains($result->getResultCode(), ['GREEN', 'RED']);
    }
}
