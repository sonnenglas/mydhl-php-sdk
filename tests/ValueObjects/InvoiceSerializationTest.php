<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\ExportDeclaration;
use Sonnenglas\MyDHL\ValueObjects\Incoterm;
use Sonnenglas\MyDHL\ValueObjects\Invoice;
use Sonnenglas\MyDHL\ValueObjects\LineItem;

/**
 * DHL declares two different `exportDeclaration` / `invoice` shapes, both with
 * `additionalProperties: false`. A field that belongs to one shape is rejected
 * with HTTP 422 by the other, so the two serializers must stay disjoint.
 */
final class InvoiceSerializationTest extends TestCase
{
    public function testCreateShipmentInvoiceOmitsTheUploadOnlyFunction(): void
    {
        $invoice = new Invoice(
            number: 'INV-001',
            date: new DateTimeImmutable('2026-08-10'),
            signatureName: 'Jane Doe',
            totalNetWeight: 2.0,
            function: Invoice::FUNCTION_EXPORT,
        );

        self::assertArrayNotHasKey('function', $invoice->toArray());
        self::assertSame('Jane Doe', $invoice->toArray()['signatureName']);
    }

    public function testInvoiceDataShapeOmitsTheCreateShipmentOnlyFields(): void
    {
        $invoice = new Invoice(
            number: 'INV-001',
            date: new DateTimeImmutable('2026-08-10'),
            signatureName: 'Jane Doe',
            signatureTitle: 'Head of Logistics',
            totalNetWeight: 2.0,
            totalGrossWeight: 2.5,
            function: Invoice::FUNCTION_EXPORT,
        );

        $payload = $invoice->toInvoiceDataArray();

        self::assertSame(Invoice::FUNCTION_EXPORT, $payload['function']);

        foreach (['signatureName', 'signatureTitle', 'totalNetWeight', 'totalGrossWeight'] as $forbidden) {
            self::assertArrayNotHasKey($forbidden, $payload);
        }
    }

    public function testInvoiceDataShapeRequiresAFunction(): void
    {
        $invoice = new Invoice(number: 'INV-001', date: new DateTimeImmutable('2026-08-10'));

        $this->expectException(InvalidArgumentException::class);

        $invoice->toInvoiceDataArray();
    }

    public function testCreateShipmentDeclarationOmitsTheUploadOnlyIncoterm(): void
    {
        $payload = $this->declaration()->toArray();

        self::assertArrayNotHasKey('incoterm', $payload);
        self::assertSame('Sale', $payload['exportReason']);
    }

    public function testInvoiceDataDeclarationCarriesTheIncotermAndDropsExportReason(): void
    {
        $payload = $this->declaration()->toInvoiceDataArray();

        self::assertSame('DAP', $payload['incoterm']);
        self::assertArrayNotHasKey('exportReason', $payload);

        $invoice = $payload['invoice'];
        self::assertIsArray($invoice);
        self::assertSame(Invoice::FUNCTION_EXPORT, $invoice['function'] ?? null);
    }

    public function testInvoiceDataDeclarationRequiresAnIncoterm(): void
    {
        $declaration = new ExportDeclaration(
            lineItems: [$this->lineItem()],
            invoice: new Invoice(
                number: 'INV-001',
                date: new DateTimeImmutable('2026-08-10'),
                function: Invoice::FUNCTION_EXPORT,
            ),
        );

        $this->expectException(InvalidArgumentException::class);

        $declaration->toInvoiceDataArray();
    }

    private function declaration(): ExportDeclaration
    {
        return new ExportDeclaration(
            lineItems: [$this->lineItem()],
            invoice: new Invoice(
                number: 'INV-001',
                date: new DateTimeImmutable('2026-08-10'),
                function: Invoice::FUNCTION_EXPORT,
            ),
            exportReason: 'Sale',
            incoterm: new Incoterm('DAP'),
        );
    }

    private function lineItem(): LineItem
    {
        return new LineItem(
            number: 1,
            description: 'Glass jar',
            price: 50.0,
            quantityValue: 1,
            quantityUnit: LineItem::UNIT_PIECES,
            manufacturerCountry: 'DE',
            netWeight: 1.0,
        );
    }
}
