<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;
use Sonnenglas\MyDHL\ValueObjects\CustomerTypeCode;
use Sonnenglas\MyDHL\ValueObjects\ExportDeclaration;
use Sonnenglas\MyDHL\ValueObjects\ImageOption;
use Sonnenglas\MyDHL\ValueObjects\Incoterm;
use Sonnenglas\MyDHL\ValueObjects\Invoice;
use Sonnenglas\MyDHL\ValueObjects\InvoiceParty;
use Sonnenglas\MyDHL\ValueObjects\LineItem;
use Sonnenglas\MyDHL\ValueObjects\OutputImageProperties;
use Sonnenglas\MyDHL\ValueObjects\RegistrationNumber;
use Sonnenglas\MyDHL\ValueObjects\UploadInvoiceDataRequest;
use Tests\TestCase;

final class UploadInvoiceDataRequestTest extends TestCase
{
    public function testStandaloneQueryCarriesTheTrackingNumberAndTheCuReference(): void
    {
        $query = $this->buildRequest()->toQuery();

        self::assertSame('1234567890', $query['shipmentTrackingNumber']);
        self::assertSame('2026-08-10', $query['plannedShipDate']);

        /** @var array{exportDeclaration: list<array{invoice: array{number: string, function: string, customerReferences: list<array{typeCode: string, value: string}>}}>, currency: string, unitOfMeasurement: string} $content */
        $content = $query['content'];
        self::assertSame('SGD', $content['currency']);
        self::assertSame('metric', $content['unitOfMeasurement']);

        $invoice = $content['exportDeclaration'][0]['invoice'];
        self::assertSame('INV-001', $invoice['number']);
        self::assertSame(Invoice::FUNCTION_IMPORT, $invoice['function']);
        self::assertSame('CU', $invoice['customerReferences'][0]['typeCode']);
        self::assertSame('123456789', $invoice['customerReferences'][0]['value']);

        /** @var array{sellerDetails: array{typeCode: string, registrationNumbers: list<array{number: string}>}, buyerDetails: array{postalAddress: array{countryCode: string}}} $customerDetails */
        $customerDetails = $query['customerDetails'];
        self::assertSame('business', $customerDetails['sellerDetails']['typeCode']);
        self::assertSame('SG123456789', $customerDetails['sellerDetails']['registrationNumbers'][0]['number']);
        self::assertSame('AU', $customerDetails['buyerDetails']['postalAddress']['countryCode']);

        /** @var list<array{typeCode: string}> $accounts */
        $accounts = $query['accounts'];
        self::assertSame('shipper', $accounts[0]['typeCode']);
    }

    /**
     * The shipment-scoped endpoint takes the tracking number from the path and
     * its schema forbids it in the body.
     */
    public function testShipmentQueryOmitsTheTrackingNumber(): void
    {
        $query = $this->buildRequest()->toShipmentQuery();

        self::assertArrayNotHasKey('shipmentTrackingNumber', $query);
        self::assertArrayHasKey('content', $query);
    }

    public function testRejectsANonIsoCurrency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EURO',
        );
    }

    public function testRejectsMoreThanTwoAccounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EUR',
            accounts: [
                new Account(typeCode: 'shipper', number: '1'),
                new Account(typeCode: 'payer', number: '2'),
                new Account(typeCode: 'duties-taxes', number: '3'),
            ],
        );
    }

    /**
     * `function` and `customerReferences` were added to Invoice for this
     * endpoint; createShipment builds the same VO without them and must keep
     * producing the exact payload it produced before.
     */
    public function testInvoiceStaysBackwardCompatibleWhenTheNewFieldsAreUnset(): void
    {
        $invoice = new Invoice(
            number: 'INV-001',
            date: new DateTimeImmutable('2026-08-10'),
            signatureName: 'John Shipper',
            signatureTitle: 'Manager',
            totalNetWeight: 1.5,
            totalGrossWeight: 2.0,
        );

        self::assertSame([
            'number' => 'INV-001',
            'date' => '2026-08-10',
            'signatureName' => 'John Shipper',
            'signatureTitle' => 'Manager',
            'totalNetWeight' => 1.5,
            'totalGrossWeight' => 2.0,
        ], $invoice->toArray());
    }

    public function testStandaloneQueryRequiresAShipperAccountWithoutATrackingNumber(): void
    {
        $request = new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EUR',
        );

        $this->expectException(InvalidArgumentException::class);

        $request->toQuery();
    }

    public function testStandaloneQueryRequiresACuReferenceWithoutATrackingNumber(): void
    {
        $request = new UploadInvoiceDataRequest(
            exportDeclarations: [
                new ExportDeclaration(
                    lineItems: [
                        new LineItem(
                            number: 1,
                            description: 'Sample clothes size S',
                            price: 150.0,
                            quantityValue: 1,
                            quantityUnit: LineItem::UNIT_PIECES,
                            manufacturerCountry: 'SG',
                            netWeight: 1.0,
                        ),
                    ],
                    invoice: new Invoice(
                        number: 'INV-001',
                        date: new DateTimeImmutable('2026-08-10'),
                        function: Invoice::FUNCTION_EXPORT,
                    ),
                    incoterm: new Incoterm('DAP'),
                ),
            ],
            currency: 'EUR',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
        );

        $this->expectException(InvalidArgumentException::class);

        $request->toQuery();
    }

    public function testRejectsLabelOnlyOutputImageProperties(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EUR',
            outputImageProperties: new OutputImageProperties(encodingFormat: OutputImageProperties::ENCODING_PDF),
        );
    }

    public function testRejectsANonInvoiceImageOption(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EUR',
            outputImageProperties: new OutputImageProperties(
                imageOptions: [new ImageOption(typeCode: ImageOption::TYPE_LABEL)],
            ),
        );
    }

    public function testAcceptsTheInvoiceImageOption(): void
    {
        $request = new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EUR',
            shipmentTrackingNumber: '1234567890',
            outputImageProperties: new OutputImageProperties(
                imageOptions: [
                    new ImageOption(
                        typeCode: ImageOption::TYPE_INVOICE,
                        templateName: 'COMMERCIAL_INVOICE_P_10',
                        isRequested: true,
                    ),
                ],
            ),
        );

        /** @var array<string, mixed> $properties */
        $properties = $request->toQuery()['outputImageProperties'];

        self::assertSame(['imageOptions'], array_keys($properties));

        /** @var list<array{typeCode: string, templateName: string}> $options */
        $options = $properties['imageOptions'];
        self::assertSame('invoice', $options[0]['typeCode']);
        self::assertSame('COMMERCIAL_INVOICE_P_10', $options[0]['templateName']);
    }

    private function buildRequest(): UploadInvoiceDataRequest
    {
        return new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'sgd',
            shipmentTrackingNumber: '1234567890',
            plannedShipDate: new DateTimeImmutable('2026-08-10 08:00:00'),
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            sellerDetails: new InvoiceParty(
                address: new Address(
                    addressLine1: '28A Temple Street',
                    countryCode: 'SG',
                    postalCode: '058573',
                    cityName: 'Singapore',
                ),
                contact: new Contact(
                    phone: '+6572436020',
                    companyName: 'Olson Electronics',
                    fullName: 'Chi Yu Fei',
                ),
                typeCode: new CustomerTypeCode('business'),
                registrationNumbers: [
                    new RegistrationNumber(
                        typeCode: RegistrationNumber::TYPE_VAT,
                        number: 'SG123456789',
                        issuerCountryCode: 'SG',
                    ),
                ],
            ),
            buyerDetails: new InvoiceParty(
                address: new Address(
                    addressLine1: '10000 HWY 16 Queen Charlotte',
                    countryCode: 'AU',
                    postalCode: '6105',
                    cityName: 'Perth',
                ),
                contact: new Contact(
                    phone: '+61724666020',
                    companyName: 'Mastercared Associates',
                    fullName: 'Nigel Finley',
                ),
            ),
        );
    }

    private function buildExportDeclaration(): ExportDeclaration
    {
        return new ExportDeclaration(
            lineItems: [
                new LineItem(
                    number: 1,
                    description: 'Sample clothes size S',
                    price: 150.0,
                    quantityValue: 1,
                    quantityUnit: LineItem::UNIT_PIECES,
                    manufacturerCountry: 'SG',
                    netWeight: 1.0,
                    grossWeight: 1.0,
                    exportReasonType: LineItem::REASON_PERMANENT,
                ),
            ],
            invoice: new Invoice(
                number: 'INV-001',
                date: new DateTimeImmutable('2026-08-10'),
                function: Invoice::FUNCTION_IMPORT,
                customerReferences: [
                    new CustomerReference(value: '123456789', typeCode: CustomerReference::TYPE_CONSIGNOR),
                ],
            ),
            exportReasonType: LineItem::REASON_PERMANENT,
            incoterm: new Incoterm('DAP'),
        );
    }
}
