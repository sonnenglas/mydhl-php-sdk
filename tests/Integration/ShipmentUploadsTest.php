<?php

declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\AddPieceRequest;
use Sonnenglas\MyDHL\ValueObjects\Address;
use Sonnenglas\MyDHL\ValueObjects\Contact;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;
use Sonnenglas\MyDHL\ValueObjects\DocumentImage;
use Sonnenglas\MyDHL\ValueObjects\ExportDeclaration;
use Sonnenglas\MyDHL\ValueObjects\Incoterm;
use Sonnenglas\MyDHL\ValueObjects\Invoice;
use Sonnenglas\MyDHL\ValueObjects\LineItem;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\Pickup;
use Sonnenglas\MyDHL\ValueObjects\ShipmentRequest;
use Sonnenglas\MyDHL\ValueObjects\UploadImageRequest;
use Sonnenglas\MyDHL\ValueObjects\UploadInvoiceDataRequest;

/**
 * Post-creation operations on a shipment: upload-image, upload-invoice-data and
 * add-piece.
 *
 * All three need a shipment to work on, so one is created once for the whole
 * class and reused — the run costs 4 sandbox calls against the daily 500-call
 * quota.
 *
 * The three operations are gated on the DHL side: upload-image needs the `WY`
 * special service on the shipment plus a ten-minute cool-down after creation,
 * upload-invoice-data needs the `PM` service code, and add-piece has to be
 * unlocked per customer. Sandbox credentials rarely have all of them, so a
 * permission or lookup rejection is reported as a skip rather than a failure —
 * what these tests pin down is that the SDK builds a request DHL accepts as
 * well-formed. A 400 or 422 means exactly the opposite and must fail.
 */
final class ShipmentUploadsTest extends IntegrationTestCase
{
    private static ?string $trackingNumber = null;
    private static ?DateTimeImmutable $plannedShippingDate = null;

    public function testUploadsPaperlessTradeDocument(): void
    {
        $request = new UploadImageRequest(
            originalPlannedShippingDate: $this->plannedShippingDate(),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
            documentImages: [
                new DocumentImage(
                    content: $this->minimalPdf(),
                    typeCode: DocumentImage::TYPE_COMMERCIAL_INVOICE,
                ),
            ],
        );

        $service = $this->myDhl->getShipmentService();

        try {
            $service->uploadImage($this->trackingNumber(), $request);
        } catch (ClientException $e) {
            self::skipUnlessMalformed('upload-image', $e);
        }

        // DHL answers a successful upload with 200 and no body.
        self::assertSame([], $service->getLastRawResponse());
    }

    public function testUploadsCommercialInvoiceDataForTheShipment(): void
    {
        $request = new UploadInvoiceDataRequest(
            exportDeclarations: [
                new ExportDeclaration(
                    lineItems: [
                        new LineItem(
                            number: 1,
                            description: 'Glass jar with embedded solar panel',
                            price: 50.0,
                            quantityValue: 1,
                            quantityUnit: LineItem::UNIT_PIECES,
                            manufacturerCountry: 'DE',
                            netWeight: 2.0,
                            grossWeight: 2.5,
                            exportReasonType: LineItem::REASON_PERMANENT,
                        ),
                    ],
                    invoice: new Invoice(
                        number: 'CIN-' . date('YmdHis'),
                        date: new DateTimeImmutable('today'),
                        function: Invoice::FUNCTION_EXPORT,
                        customerReferences: [
                            new CustomerReference(
                                value: $this->accountNumber,
                                typeCode: CustomerReference::TYPE_CONSIGNOR,
                            ),
                        ],
                    ),
                    exportReasonType: LineItem::REASON_PERMANENT,
                    incoterm: new Incoterm('DAP'),
                ),
            ],
            currency: 'EUR',
            plannedShipDate: $this->plannedShippingDate(),
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
        );

        try {
            $result = $this->myDhl->getShipmentService()->uploadInvoiceData($this->trackingNumber(), $request);
        } catch (ClientException $e) {
            self::skipUnlessMalformed('upload-invoice-data', $e);
        }

        self::assertSame([], $result->warnings);
    }

    public function testAddsAPieceToTheShipment(): void
    {
        $request = new AddPieceRequest(
            originalPlannedShippingDate: $this->plannedShippingDate(),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
            packages: [new Package(weight: 1.0, height: 10.0, length: 15.0, width: 15.0)],
        );

        try {
            $result = $this->myDhl->getShipmentService()->addPieces($this->trackingNumber(), $request);
        } catch (ClientException $e) {
            self::skipUnlessMalformed('add-piece', $e);
        }

        self::assertNotSame([], $result->getPieceTrackingNumbers());
    }

    /**
     * DHL error codes that mean "this account may not call the operation".
     * They arrive as 400/403 and say nothing about the payload.
     */
    private const NOT_ENTITLED_CODES = ['7115', '8032', '5032', '3501'];

    /**
     * Skips when DHL turned the operation down for account reasons, but lets a
     * schema rejection through as a failure: those say the SDK built a body the
     * API rejects, which is what these tests exist to catch.
     */
    private static function skipUnlessMalformed(string $operation, ClientException $e): never
    {
        $body = $e->getResponseBody() ?? $e->getMessage();

        foreach (self::NOT_ENTITLED_CODES as $code) {
            if (str_contains($body, $code . ':')) {
                self::markTestSkipped("Sandbox account not entitled for {$operation}: {$body}");
            }
        }

        if ($e->getStatusCode() === 400 || $e->getStatusCode() === 422) {
            self::fail(
                "DHL rejected the {$operation} payload as malformed (HTTP {$e->getStatusCode()}): {$body}",
            );
        }

        self::markTestSkipped("DHL rejected {$operation}: " . $e->getMessage());
    }

    /**
     * Creates the shared shipment on first use and reuses it afterwards.
     */
    private function trackingNumber(): string
    {
        if (self::$trackingNumber !== null) {
            return self::$trackingNumber;
        }

        $shipment = $this->myDhl->getShipmentService()->createShipment(new ShipmentRequest(
            plannedShippingDateAndTime: $this->plannedShippingDate()->setTime(14, 0),
            productCode: 'P',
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
            receiverAddress: new Address(
                addressLine1: 'Bahnhofstrasse 1',
                countryCode: 'CH',
                postalCode: '8001',
                cityName: 'Zurich',
            ),
            receiverContact: new Contact(
                phone: '+41441234567',
                companyName: 'Acme Zurich',
                fullName: 'Anna Receiver',
                email: 'receiver@example.com',
            ),
            accounts: [new Account(typeCode: 'shipper', number: $this->accountNumber)],
            packages: [new Package(weight: 2.5, height: 15, length: 20, width: 20)],
            pickup: Pickup::notRequested(),
            description: 'SDK uploads integration test',
            isCustomsDeclarable: true,
            incoterm: new Incoterm('DAP'),
            declaredValue: 50.0,
            declaredValueCurrency: 'EUR',
            exportDeclaration: new ExportDeclaration(
                lineItems: [
                    new LineItem(
                        number: 1,
                        description: 'Glass jar with embedded solar panel',
                        price: 50.0,
                        quantityValue: 1,
                        quantityUnit: LineItem::UNIT_PIECES,
                        manufacturerCountry: 'DE',
                        netWeight: 2.0,
                        grossWeight: 2.5,
                        exportReasonType: LineItem::REASON_PERMANENT,
                    ),
                ],
                invoice: new Invoice(number: 'INV-' . date('YmdHis'), date: new DateTimeImmutable('today')),
                exportReasonType: LineItem::REASON_PERMANENT,
            ),
        ));

        self::$trackingNumber = $shipment->getShipmentTrackingNumber();

        return self::$trackingNumber;
    }

    private function plannedShippingDate(): DateTimeImmutable
    {
        return self::$plannedShippingDate ??= new DateTimeImmutable('+2 weekdays 00:00');
    }

    /**
     * Smallest structurally valid PDF DHL will accept as a customs document.
     */
    private function minimalPdf(): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            . "2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            . "3 0 obj<</Type/Page/MediaBox[0 0 200 200]/Parent 2 0 R>>endobj\n"
            . "trailer<</Root 1 0 R>>\n%%EOF\n";
    }
}
