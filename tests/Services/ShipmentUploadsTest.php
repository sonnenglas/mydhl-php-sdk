<?php

declare(strict_types=1);

namespace Tests\Services;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Services\ShipmentService;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\AddPieceRequest;
use Sonnenglas\MyDHL\ValueObjects\DocumentImage;
use Sonnenglas\MyDHL\ValueObjects\ExportDeclaration;
use Sonnenglas\MyDHL\ValueObjects\Incoterm;
use Sonnenglas\MyDHL\ValueObjects\Invoice;
use Sonnenglas\MyDHL\ValueObjects\LineItem;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Sonnenglas\MyDHL\ValueObjects\UploadImageRequest;
use Sonnenglas\MyDHL\ValueObjects\UploadInvoiceDataRequest;
use Tests\TestCase;

/**
 * Covers the three post-creation shipment operations: upload-image,
 * upload-invoice-data and add-piece.
 */
final class ShipmentUploadsTest extends TestCase
{
    public function testUploadImagePatchesTheShipmentSubResource(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('patch')
            ->with(
                'shipments/1234567890/upload-image',
                self::callback(static function (array $payload): bool {
                    /** @var list<array{content: string, typeCode: string}> $images */
                    $images = $payload['documentImages'];

                    return $payload['originalPlannedShippingDate'] === '2026-08-10'
                        && $payload['productCode'] === 'P'
                        && $images[0]['typeCode'] === 'INV'
                        && $images[0]['content'] === base64_encode('%PDF-1.4');
                }),
            )
            ->willReturn([]);

        (new ShipmentService($client))->uploadImage('1234567890', new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            documentImages: [new DocumentImage(content: '%PDF-1.4')],
        ));
    }

    public function testTrackingNumbersAreUrlEncoded(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('patch')
            ->with('shipments/12%2F34/upload-image', self::anything())
            ->willReturn([]);

        (new ShipmentService($client))->uploadImage('12/34', new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            documentImages: [new DocumentImage(content: '%PDF-1.4')],
        ));
    }

    public function testAnEmptyTrackingNumberIsRejectedBeforeTheCallIsMade(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('patch');

        $this->expectException(InvalidArgumentException::class);

        (new ShipmentService($client))->addPieces('', $this->buildAddPieceRequest());
    }

    public function testAddPiecesParsesPieceTrackingNumbersAndLabels(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('patch')
            ->with('shipments/1234567890/add-piece', self::anything())
            ->willReturn(self::loadJsonFixture('fixtures/add_piece_response.json'));

        $result = (new ShipmentService($client))->addPieces('1234567890', $this->buildAddPieceRequest());

        self::assertSame('1234567890', $result->shipmentTrackingNumber);
        self::assertSame(['JD014600011122334455'], $result->getPieceTrackingNumbers());
        self::assertCount(1, $result->documents);
        self::assertSame('label', $result->documents[0]->typeCode);
        self::assertSame("%PDF-1.4\n", $result->documents[0]->content);
        self::assertTrue($result->documents[0]->isPdf());
        self::assertCount(1, $result->warnings);
    }

    /**
     * DHL answers add-piece with an empty body when no labels were requested.
     */
    public function testAddPiecesToleratesAnEmptyResponseBody(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('patch')->willReturn([]);

        $result = (new ShipmentService($client))->addPieces('1234567890', $this->buildAddPieceRequest());

        self::assertNull($result->shipmentTrackingNumber);
        self::assertSame([], $result->packages);
        self::assertSame([], $result->documents);
        self::assertSame([], $result->warnings);
    }

    public function testUploadInvoiceDataSendsTheBodyWithoutTheTrackingNumber(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('patch')
            ->with(
                'shipments/1234567890/upload-invoice-data',
                self::callback(static function (array $payload): bool {
                    return !array_key_exists('shipmentTrackingNumber', $payload)
                        && is_array($payload['content']);
                }),
            )
            ->willReturn([]);

        $result = (new ShipmentService($client))->uploadInvoiceData('1234567890', new UploadInvoiceDataRequest(
            exportDeclarations: [$this->buildExportDeclaration()],
            currency: 'EUR',
            shipmentTrackingNumber: '1234567890',
        ));

        self::assertNull($result->status);
        self::assertSame([], $result->warnings);
    }

    private function buildAddPieceRequest(): AddPieceRequest
    {
        return new AddPieceRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1.0, height: 10.0, length: 10.0, width: 10.0)],
        );
    }

    private function buildExportDeclaration(): ExportDeclaration
    {
        return new ExportDeclaration(
            lineItems: [
                new LineItem(
                    number: 1,
                    description: 'Glass jar',
                    price: 50.0,
                    quantityValue: 1,
                    quantityUnit: LineItem::UNIT_PIECES,
                    manufacturerCountry: 'DE',
                    netWeight: 1.0,
                ),
            ],
            invoice: new Invoice(
                number: 'INV-001',
                date: new DateTimeImmutable('2026-08-10'),
                function: Invoice::FUNCTION_EXPORT,
            ),
            incoterm: new Incoterm('DAP'),
        );
    }
}
