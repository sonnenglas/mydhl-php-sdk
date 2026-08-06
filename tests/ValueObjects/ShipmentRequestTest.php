<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Tests\ValueObjects;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\Incoterm;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\Pickup;
use Sonnenglas\MyDHL\ValueObjects\ShipmentRequest;

class ShipmentRequestTest extends TestCase
{
    public function testContentCarriesDescriptionAndIncoterm(): void
    {
        $query = $this->buildRequest()->toQuery();

        /** @var array{description: string, incoterm: string} $content */
        $content = $query['content'];

        self::assertSame('Glass solar lamps', $content['description']);
        self::assertSame('DAP', $content['incoterm']);
    }

    /**
     * DHL requires content.description on every shipment and rejects an empty
     * string, so an omitted description has to fail before the call goes out.
     */
    public function testRejectsEmptyDescription(): void
    {
        $this->expectException(MissingArgumentException::class);
        $this->expectExceptionMessage('description is required');

        $this->buildRequest(description: '');
    }

    public function testRejectsOverlongDescription(): void
    {
        $this->expectException(MissingArgumentException::class);

        $this->buildRequest(description: str_repeat('X', 71));
    }

    /**
     * content.incoterm is required for every shipment, not only the
     * customs-declarable ones.
     */
    public function testRejectsMissingIncotermOnDomesticShipment(): void
    {
        $this->expectException(MissingArgumentException::class);
        $this->expectExceptionMessage('Incoterm is required');

        $this->buildRequest(incoterm: null);
    }

    private function buildRequest(
        string $description = 'Glass solar lamps',
        ?Incoterm $incoterm = new Incoterm('DAP'),
    ): ShipmentRequest {
        $address = new Address(
            addressLine1: 'Karl-Liebknecht-Strasse 13',
            countryCode: 'DE',
            postalCode: '10178',
            cityName: 'Berlin',
        );

        $contact = new Contact(
            phone: '+49301234567',
            companyName: 'Acme Lab',
            fullName: 'John Shipper',
        );

        return new ShipmentRequest(
            plannedShippingDateAndTime: new DateTimeImmutable('2026-08-10 14:00'),
            productCode: 'N',
            shipperAddress: $address,
            shipperContact: $contact,
            receiverAddress: $address,
            receiverContact: $contact,
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 5, height: 20, length: 10, width: 30)],
            pickup: Pickup::notRequested(),
            description: $description,
            incoterm: $incoterm,
        );
    }
}
