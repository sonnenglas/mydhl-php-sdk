<?php

declare(strict_types=1);

namespace Tests\Services;

use DateTimeImmutable;
use DateTimeZone;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\PickupService;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\PickupRequest;
use Sonnenglas\MyDHL\ValueObjects\PickupShipmentSummary;
use Sonnenglas\MyDHL\ValueObjects\UpdatePickupRequest;
use Tests\TestCase;

final class PickupServiceTest extends TestCase
{
    public function testUpdatePatchesTheBookingAndParsesTheResponse(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('patch')
            ->with(
                'pickups/PRG260804152188',
                self::callback(static function (array $payload): bool {
                    return $payload['dispatchConfirmationNumber'] === 'PRG260804152188'
                        && $payload['originalShipperAccountNumber'] === '123456789'
                        && $payload['plannedPickupDateAndTime'] === '2026-08-04T12:00:00 GMT+02:00';
                }),
            )
            ->willReturn([
                'dispatchConfirmationNumber' => 'PRG260804152188',
                'readyByTime' => '12:00',
                'nextPickupDate' => '2026-08-05',
                'warnings' => ['Pickup close time adjusted'],
            ]);

        $update = (new PickupService($client))->update($this->buildRequest());

        self::assertSame('PRG260804152188', $update->dispatchConfirmationNumber);
        self::assertSame('12:00', $update->readyByTime);
        self::assertSame('2026-08-05', $update->nextPickupDate);
        self::assertSame(['Pickup close time adjusted'], $update->warnings);
    }

    /**
     * DHL answers a successful update with an empty body often enough that the
     * parser must not depend on any field being present.
     */
    public function testUpdateToleratesAnEmptyResponseBody(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('patch')->willReturn([]);

        $update = (new PickupService($client))->update($this->buildRequest());

        self::assertNull($update->dispatchConfirmationNumber);
        self::assertNull($update->readyByTime);
        self::assertNull($update->nextPickupDate);
        self::assertSame([], $update->warnings);
    }

    private function buildRequest(): UpdatePickupRequest
    {
        return new UpdatePickupRequest(
            dispatchConfirmationNumber: 'PRG260804152188',
            originalShipperAccountNumber: '123456789',
            pickup: new PickupRequest(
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
            ),
        );
    }
}
