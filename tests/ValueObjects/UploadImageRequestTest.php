<?php

declare(strict_types=1);

namespace Tests\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;
use Sonnenglas\MyDHL\ValueObjects\Account;
use Sonnenglas\MyDHL\ValueObjects\DocumentImage;
use Sonnenglas\MyDHL\ValueObjects\UploadImageRequest;
use Tests\TestCase;

final class UploadImageRequestTest extends TestCase
{
    public function testToQueryBase64EncodesDocumentsAndFormatsTheDate(): void
    {
        $request = new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10 14:30:00'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            documentImages: [
                new DocumentImage(
                    content: '%PDF-1.4 invoice',
                    typeCode: DocumentImage::TYPE_COMMERCIAL_INVOICE,
                ),
            ],
        );

        $query = $request->toQuery();

        self::assertSame('2026-08-10', $query['originalPlannedShippingDate']);
        self::assertSame('P', $query['productCode']);

        /** @var list<array{number: string}> $accounts */
        $accounts = $query['accounts'];
        self::assertSame('123456789', $accounts[0]['number']);

        /** @var list<array{typeCode: string, imageFormat: string, content: string}> $images */
        $images = $query['documentImages'];
        self::assertSame('CIN', $images[0]['typeCode']);
        self::assertSame('PDF', $images[0]['imageFormat']);
        self::assertSame(base64_encode('%PDF-1.4 invoice'), $images[0]['content']);
    }

    public function testFromBase64KeepsTheDecodedContent(): void
    {
        $image = DocumentImage::fromBase64(base64_encode('binary'));

        self::assertSame('binary', $image->content);
        self::assertSame(base64_encode('binary'), $image->toArray()['content']);
    }

    public function testRejectsUnknownDocumentType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DocumentImage(content: 'x', typeCode: 'ZZZ');
    }

    public function testRequiresAtLeastOneDocument(): void
    {
        $this->expectException(MissingArgumentException::class);

        new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-08-10'),
            productCode: 'P',
            accounts: [new Account(typeCode: 'shipper', number: '123456789')],
            documentImages: [],
        );
    }
}
