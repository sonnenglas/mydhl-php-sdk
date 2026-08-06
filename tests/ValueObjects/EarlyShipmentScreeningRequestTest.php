<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;
use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningRequest;
use Tests\TestCase;

final class EarlyShipmentScreeningRequestTest extends TestCase
{
    public function testPayloadMatchesTheShapeDhlDocuments(): void
    {
        $payload = self::build()->toQuery();

        self::assertSame('B', $payload['productCode']);
        self::assertSame(
            [
                ['typeCode' => 'shipper', 'number' => '123456789'],
                ['typeCode' => 'payer', 'number' => '123456789'],
            ],
            $payload['accounts'],
        );
        self::assertSame([['value' => 'S345632', 'typeCode' => 'CU']], $payload['customerReferences']);

        $shipper = self::shipperDetails($payload);
        $postalAddress = $shipper['postalAddress'] ?? null;
        $contactInformation = $shipper['contactInformation'] ?? null;
        self::assertIsArray($postalAddress);
        self::assertIsArray($contactInformation);
        self::assertSame('DE', $postalAddress['countryCode'] ?? null);
        self::assertSame('Anna Schmidt', $contactInformation['fullName'] ?? null);
    }

    /**
     * DHL parses the planned date with an explicit GMT offset; a bare local
     * timestamp is rejected with a 422.
     */
    public function testPlannedDateCarriesItsGmtOffset(): void
    {
        $payload = self::build(
            plannedShippingDateAndTime: new DateTimeImmutable('2026-08-20T14:00:00+02:00'),
        )->toQuery();

        self::assertSame('2026-08-20T14:00:00 GMT+02:00', $payload['plannedShippingDateAndTime']);
    }

    public function testImporterAndExporterAreOnlyIncludedWhenSupplied(): void
    {
        self::assertArrayNotHasKey('importerDetails', self::customerDetails(self::build()->toQuery()));

        $withImporter = self::build(
            importerAddress: new Address('Rondo Daszynskiego 1', 'PL', '00-843', 'Warszawa'),
            importerContact: new Contact('+48221234567', 'Redkorn Sp. z o.o.', 'Piotr Nowak'),
        )->toQuery();

        self::assertArrayHasKey('importerDetails', self::customerDetails($withImporter));
    }

    /**
     * Screening has to be tied to a shipment DHL can recognise — a waybill
     * number or a consignor reference. With neither, the call is meaningless.
     */
    public function testShipmentMustBeIdentifiableBySomething(): void
    {
        $this->expectException(MissingArgumentException::class);
        $this->expectExceptionMessage('shipmentId identifier or');

        self::build(shipmentId: null, customerReference: null);
    }

    public function testAtLeastOnePayerAccountIsRequired(): void
    {
        $this->expectException(MissingArgumentException::class);
        $this->expectExceptionMessage("'payer' type code");

        self::build(accounts: [new Account('shipper', '123456789')]);
    }

    public function testMoreAccountsThanDhlAcceptsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must not exceed 3 entries');

        self::build(accounts: [
            new Account('shipper', '123456789'),
            new Account('payer', '123456789'),
            new Account('duties-taxes', '123456789'),
            new Account('payer', '987654321'),
        ]);
    }

    /**
     * The shipment-level reference enum is broad, but this endpoint narrows it
     * down to the consignor reference alone.
     */
    public function testOnlyTheConsignorReferenceTypeIsAccepted(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("only the 'CU' customer reference");

        self::build(customerReference: new CustomerReference('PO-1', CustomerReference::TYPE_PURCHASE_ORDER));
    }

    public function testImporterAddressWithoutItsContactIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('importerAddress and importerContact must be set together');

        self::build(importerAddress: new Address('Rondo Daszynskiego 1', 'PL', '00-843', 'Warszawa'));
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private static function customerDetails(array $payload): array
    {
        $customerDetails = $payload['customerDetails'] ?? null;
        self::assertIsArray($customerDetails);

        /** @var array<string, mixed> $customerDetails */
        return $customerDetails;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private static function shipperDetails(array $payload): array
    {
        $shipper = self::customerDetails($payload)['shipperDetails'] ?? null;
        self::assertIsArray($shipper);

        /** @var array<string, mixed> $shipper */
        return $shipper;
    }

    /**
     * @param list<Account>|null $accounts
     */
    private static function build(
        ?DateTimeImmutable $plannedShippingDateAndTime = null,
        ?array $accounts = null,
        ?string $shipmentId = '8482052644',
        ?CustomerReference $customerReference = null,
        ?Address $importerAddress = null,
        ?Contact $importerContact = null,
    ): EarlyShipmentScreeningRequest {
        return new EarlyShipmentScreeningRequest(
            plannedShippingDateAndTime: $plannedShippingDateAndTime ?? new DateTimeImmutable('2026-08-20T14:00:00+02:00'),
            productCode: EarlyShipmentScreeningRequest::PRODUCT_BREAK_BULK_EXPRESS,
            shipperAddress: new Address('Rathausstrasse 5', 'DE', '10178', 'Berlin'),
            shipperContact: new Contact('+4930123456', 'Sonnenglas GmbH', 'Anna Schmidt'),
            receiverAddress: new Address('Rondo Daszynskiego 1', 'PL', '00-843', 'Warszawa'),
            receiverContact: new Contact('+48221234567', 'Redkorn Sp. z o.o.', 'Piotr Nowak'),
            accounts: $accounts ?? [
                new Account('shipper', '123456789'),
                new Account('payer', '123456789'),
            ],
            shipmentId: $shipmentId,
            customerReference: $customerReference ?? ($shipmentId === null ? null : new CustomerReference('S345632')),
            importerAddress: $importerAddress,
            importerContact: $importerContact,
        );
    }
}
