<?php

declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\PickupRequest;
use Sonnenglas\MyDHL\ValueObjects\PickupShipmentSummary;
use Sonnenglas\MyDHL\ValueObjects\UpdatePickupRequest;

final class PickupServiceTest extends IntegrationTestCase
{
    public function testBookUpdateAndCancelPickup(): void
    {
        try {
            $booking = $this->myDhl->getPickupService()->book($this->buildPickupRequest('+2 weekdays 14:00'));
        } catch (ClientException $e) {
            $body = $e->getResponseBody() ?? $e->getMessage();
            // 8003 means the sandbox account isn't enabled for the Pickup service.
            // Treat that as "feature not available on this credential set" rather than a SDK bug.
            if (str_contains($body, '8003')) {
                self::markTestSkipped('Sandbox credentials not authorized for Pickup service: ' . $body);
            }

            self::fail('Unexpected pickup booking failure: ' . $body);
        }

        $confirmation = $booking->getFirstConfirmationNumber();
        self::assertNotNull($confirmation);
        self::assertNotSame('', $confirmation);

        // Move the booking to another slot — the confirmation number survives.
        $update = $this->myDhl->getPickupService()->update(new UpdatePickupRequest(
            dispatchConfirmationNumber: $confirmation,
            originalShipperAccountNumber: $this->accountNumber,
            pickup: $this->buildPickupRequest('+3 weekdays 11:00'),
        ));

        self::assertSame($confirmation, $update->dispatchConfirmationNumber);

        // Clean up the courier slot we just booked.
        $this->myDhl->getPickupService()->cancel(
            dispatchConfirmationNumber: $confirmation,
            requestorName: 'SDK Integration Test',
            reason: 'wrongdate',
        );
    }

    private function buildPickupRequest(string $when): PickupRequest
    {
        return new PickupRequest(
            plannedPickupDateAndTime: new DateTimeImmutable($when),
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
            shipperAddress: new Address(
                addressLine1: 'Karl-Liebknecht-Straße 13',
                countryCode: 'DE',
                postalCode: '10178',
                cityName: 'Berlin',
            ),
            shipperContact: new Contact(
                phone: '+49301234567',
                companyName: 'Acme Lab',
                fullName: 'John Shipper',
                email: 'shipper@example.com',
            ),
            shipmentDetails: [
                new PickupShipmentSummary(
                    productCode: 'N',
                    isCustomsDeclarable: false,
                    packages: [new Package(weight: 5, height: 20, length: 10, width: 30)],
                ),
            ],
            closeTime: '18:00',
            location: 'reception',
            locationType: PickupRequest::LOCATION_BUSINESS,
        );
    }
}
