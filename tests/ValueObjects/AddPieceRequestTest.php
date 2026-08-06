<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\AddPieceRequest;
use Sonnenglas\MyDHL\ValueObjects\ImageOption;
use Sonnenglas\MyDHL\ValueObjects\OutputImageProperties;
use Sonnenglas\MyDHL\ValueObjects\Package;
use Tests\TestCase;

final class AddPieceRequestTest extends TestCase
{
    public function testToQueryNestsPackagesUnderContent(): void
    {
        $request = new AddPieceRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10 09:00:00'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 2.5, height: 15.0, length: 20.0, width: 10.0)],
        );

        $query = $request->toQuery();

        self::assertSame('2026-08-10', $query['originalPlannedShippingDate']);
        self::assertFalse($query['getRateEstimates']);
        self::assertArrayNotHasKey('outputImageProperties', $query);

        /** @var array{packages: list<array{weight: float, dimensions: array{length: float, width: float, height: float}}>} $content */
        $content = $query['content'];
        self::assertCount(1, $content['packages']);
        self::assertSame(2.5, $content['packages'][0]['weight']);
        self::assertSame(20.0, $content['packages'][0]['dimensions']['length']);
        self::assertSame(15.0, $content['packages'][0]['dimensions']['height']);
    }

    public function testReturnAllPieceLabelsIsMergedIntoOutputImageProperties(): void
    {
        $request = new AddPieceRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1.0, height: 10.0, length: 10.0, width: 10.0)],
            outputImageProperties: new OutputImageProperties(
                printerDPI: 300,
                encodingFormat: OutputImageProperties::ENCODING_PDF,
                imageOptions: [new ImageOption(typeCode: ImageOption::TYPE_LABEL)],
            ),
            returnAllPieceLabels: true,
        );

        /** @var array{printerDPI: int, encodingFormat: string, returnAllPieceLabels: bool, imageOptions: list<array{typeCode: string}>} $properties */
        $properties = $request->toQuery()['outputImageProperties'];

        self::assertSame(300, $properties['printerDPI']);
        self::assertSame('pdf', $properties['encodingFormat']);
        self::assertTrue($properties['returnAllPieceLabels']);
        self::assertSame('label', $properties['imageOptions'][0]['typeCode']);
    }

    public function testRejectsAnInvoiceImageOption(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AddPieceRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1.0, height: 10.0, length: 10.0, width: 10.0)],
            outputImageProperties: new OutputImageProperties(
                imageOptions: [new ImageOption(typeCode: ImageOption::TYPE_INVOICE)],
            ),
        );
    }

    public function testRejectsInvoiceOnlyFieldsOnALabelImageOption(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AddPieceRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [new Package(weight: 1.0, height: 10.0, length: 10.0, width: 10.0)],
            outputImageProperties: new OutputImageProperties(
                imageOptions: [new ImageOption(typeCode: ImageOption::TYPE_LABEL, languageCode: 'eng')],
            ),
        );
    }

    public function testRequiresAtLeastOnePackage(): void
    {
        $this->expectException(MissingArgumentException::class);

        new AddPieceRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            packages: [],
        );
    }
}
