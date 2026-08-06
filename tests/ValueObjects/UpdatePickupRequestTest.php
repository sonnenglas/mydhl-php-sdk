<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use DateTimeZone;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\PickupRequest;
use Sonnenglas\MyDHL\ValueObjects\PickupShipmentSummary;
use Sonnenglas\MyDHL\ValueObjects\UpdatePickupRequest;
use Tests\TestCase;

final class UpdatePickupRequestTest extends TestCase
{
    public function testQueryCarriesTheUpdateIdentifiersOnTopOfThePickup(): void
    {
        $query = $this->buildRequest()->toQuery();

        self::assertSame('PRG999126012345', $query['dispatchConfirmationNumber']);
        self::assertSame('123456789', $query['originalShipperAccountNumber']);

        // Everything the create endpoint expects must survive the merge.
        self::assertSame('2026-08-04T12:00:00 GMT+02:00', $query['plannedPickupDateAndTime']);
        self::assertSame('16:00', $query['closeTime']);
        self::assertSame(PickupRequest::LOCATION_BUSINESS, $query['locationType']);
        self::assertSame([['typeCode' => 'shipper', 'number' => '123456789']], $query['accounts']);

        $customerDetails = $query['customerDetails'];
        self::assertIsArray($customerDetails);
        self::assertArrayHasKey('shipperDetails', $customerDetails);

        $shipmentDetails = $query['shipmentDetails'];
        self::assertIsArray($shipmentDetails);
        self::assertCount(1, $shipmentDetails);

        $firstShipment = $shipmentDetails[0];
        self::assertIsArray($firstShipment);
        self::assertSame('8339307760', $firstShipment['shipmentTrackingNumber']);
    }

    public function testEmptyDispatchConfirmationNumberIsRejected(): void
    {
        $this->expectException(MissingArgumentException::class);

        new UpdatePickupRequest(
            dispatchConfirmationNumber: '',
            originalShipperAccountNumber: '123456789',
            pickup: $this->buildPickup(),
        );
    }

    public function testEmptyOriginalShipperAccountNumberIsRejected(): void
    {
        $this->expectException(MissingArgumentException::class);

        new UpdatePickupRequest(
            dispatchConfirmationNumber: 'PRG999126012345',
            originalShipperAccountNumber: '',
            pickup: $this->buildPickup(),
        );
    }

    private function buildRequest(): UpdatePickupRequest
    {
        return new UpdatePickupRequest(
            dispatchConfirmationNumber: 'PRG999126012345',
            originalShipperAccountNumber: '123456789',
            pickup: $this->buildPickup(),
        );
    }

    private function buildPickup(): PickupRequest
    {
        return new PickupRequest(
            plannedPickupDateAndTime: new DateTimeImmutable(
                '2026-08-04 12:00:00',
                new DateTimeZone('Europe/Berlin'),
            ),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            shipperAddress: new Address(
                addressLine1: 'Marschstr. 94',
                countryCode: 'DE',
                postalCode: '25704',
                cityName: 'Meldorf',
            ),
            shipperContact: new Contact(
                phone: '+494832999868',
                companyName: 'Acme Lab',
                fullName: 'John Shipper',
            ),
            shipmentDetails: [
                new PickupShipmentSummary(
                    productCode: 'P',
                    isCustomsDeclarable: true,
                    packages: [new Package(weight: 1.3, height: 16, length: 43, width: 30)],
                    shipmentTrackingNumber: '8339307760',
                    declaredValue: 90.0,
                    declaredValueCurrency: 'EUR',
                ),
            ],
            closeTime: '16:00',
            locationType: PickupRequest::LOCATION_BUSINESS,
        );
    }
}
