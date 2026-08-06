<?php

declare(strict_types=1);

namespace Tests\Services;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\EarlyShipmentScreeningService;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;
use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningRequest;
use Tests\TestCase;

final class EarlyShipmentScreeningServiceTest extends TestCase
{
    public function testGreenVerdictClearsTheShipmentForConsolidation(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('post')
            ->with('early-shipment-screening', self::isArray())
            ->willReturn(self::loadJsonFixture('fixtures/early_shipment_screening_green.json'));

        $service = new EarlyShipmentScreeningService($client);
        $result = $service->screen(self::buildRequest());

        self::assertTrue($result->isGreen());
        self::assertFalse($result->isRed());
        self::assertSame('GREEN', $result->getResultCode());
    }

    public function testRedVerdictIsReportedWithItsWarnings(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('post')->willReturn(self::loadJsonFixture('fixtures/early_shipment_screening_red.json'));

        $result = (new EarlyShipmentScreeningService($client))->screen(self::buildRequest());

        self::assertTrue($result->isRed());
        self::assertSame('RED. Do not consolidate the shipment.', $result->status);
        self::assertSame(['some values provided may be invalid'], $result->warnings);
    }

    /**
     * Only the leading traffic-light word is contractual. An unrecognised
     * status must not silently read as a clearance.
     */
    public function testUnknownStatusWordingIsNeitherGreenNorRed(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('post')->willReturn(['status' => 'OK']);

        $result = (new EarlyShipmentScreeningService($client))->screen(self::buildRequest());

        self::assertNull($result->getResultCode());
        self::assertFalse($result->isGreen());
        self::assertFalse($result->isRed());
    }

    public function testPayloadCarriesBothPartiesAndTheShipmentIdentifier(): void
    {
        $client = $this->createMock(Client::class);
        $captured = [];
        $client->expects(self::once())
            ->method('post')
            ->willReturnCallback(
                /**
                 * @param array<string, mixed> $query
                 * @return array<string, mixed>
                 */
                static function (string $uri, array $query) use (&$captured): array {
                    $captured = $query;

                    return ['status' => 'GREEN. The shipment is ok to consolidate.'];
                },
            );

        (new EarlyShipmentScreeningService($client))->screen(self::buildRequest());

        self::assertSame('B', $captured['productCode'] ?? null);
        self::assertSame(
            [['typeCode' => 'shipmentId', 'value' => '8482052644']],
            $captured['identifiers'] ?? null,
        );

        $customerDetails = $captured['customerDetails'] ?? null;
        self::assertIsArray($customerDetails);
        self::assertArrayHasKey('shipperDetails', $customerDetails);
        self::assertArrayHasKey('receiverDetails', $customerDetails);
    }

    private static function buildRequest(): EarlyShipmentScreeningRequest
    {
        return new EarlyShipmentScreeningRequest(
            plannedShippingDateAndTime: new DateTimeImmutable('2026-08-20 14:00:00'),
            productCode: EarlyShipmentScreeningRequest::PRODUCT_BREAK_BULK_EXPRESS,
            shipperAddress: new Address(
                addressLine1: 'Rathausstrasse 5',
                countryCode: 'DE',
                postalCode: '10178',
                cityName: 'Berlin',
            ),
            shipperContact: new Contact(
                phone: '+4930123456',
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
                new Account('shipper', '123456789'),
                new Account('payer', '123456789'),
            ],
            shipmentId: '8482052644',
            customerReference: new CustomerReference('S345632'),
        );
    }
}
