<?php

declare(strict_types=1);

namespace Tests\Services;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Services\InvoiceService;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\CustomerReference;
use Sonnenglas\MyDHL\ValueObjects\ExportDeclaration;
use Sonnenglas\MyDHL\ValueObjects\Incoterm;
use Sonnenglas\MyDHL\ValueObjects\Invoice;
use Sonnenglas\MyDHL\ValueObjects\LineItem;
use Sonnenglas\MyDHL\ValueObjects\UploadInvoiceDataRequest;
use Tests\TestCase;

final class InvoiceServiceTest extends TestCase
{
    public function testUploadInvoiceDataPostsToTheStandaloneEndpoint(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('post')
            ->with(
                'invoices/upload-invoice-data',
                self::callback(static function (array $payload): bool {
                    /** @var array{currency: string} $content */
                    $content = $payload['content'];

                    return $payload['shipmentTrackingNumber'] === '1234567890'
                        && $content['currency'] === 'EUR';
                }),
            )
            ->willReturn([
                'status' => 'OK',
                'warnings' => ['Some of the values provided may be invalid'],
            ]);

        $result = (new InvoiceService($client))->uploadInvoiceData($this->buildRequest());

        self::assertSame('OK', $result->status);
        self::assertSame(['Some of the values provided may be invalid'], $result->warnings);
    }

    public function testAnEmptyResponseBodyParsesIntoAnEmptyResult(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('post')->willReturn([]);

        $service = new InvoiceService($client);
        $result = $service->uploadInvoiceData($this->buildRequest());

        self::assertNull($result->status);
        self::assertSame([], $result->warnings);
        self::assertSame([], $service->getLastRawResponse());
    }

    private function buildRequest(): UploadInvoiceDataRequest
    {
        return new UploadInvoiceDataRequest(
            exportDeclarations: [
                new ExportDeclaration(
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
                        customerReferences: [
                            new CustomerReference(value: '123456789', typeCode: CustomerReference::TYPE_CONSIGNOR),
                        ],
                    ),
                    incoterm: new Incoterm('DAP'),
                ),
            ],
            currency: 'EUR',
            shipmentTrackingNumber: '1234567890',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
        );
    }
}
