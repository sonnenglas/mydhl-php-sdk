<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * A single Paperless Trade document sent to
 * `PATCH /shipments/{trackingNumber}/upload-image`.
 *
 * `content` holds the raw bytes of the file — the base64 encoding DHL expects
 * on the wire happens in {@see toArray()}, mirroring how {@see DhlDocument}
 * hands back decoded bytes on the way in. Use {@see fromBase64()} when the
 * document is already encoded.
 */
final class DocumentImage
{
    public const TYPE_INVOICE = 'INV';
    public const TYPE_PROFORMA = 'PNV';
    public const TYPE_CERTIFICATE_OF_ORIGIN = 'COO';
    public const TYPE_NAFTA_CERTIFICATE_OF_ORIGIN = 'NAF';
    public const TYPE_COMMERCIAL_INVOICE = 'CIN';
    public const TYPE_CUSTOMS_DECLARATION = 'DCL';
    public const TYPE_WAYBILL = 'AWB';

    public const FORMAT_PDF = 'PDF';
    public const FORMAT_PNG = 'PNG';
    public const FORMAT_GIF = 'GIF';
    public const FORMAT_TIFF = 'TIFF';
    public const FORMAT_JPEG = 'JPEG';

    /** @var list<string> */
    public const ALLOWED_TYPE_CODES = [
        self::TYPE_INVOICE,
        self::TYPE_PROFORMA,
        self::TYPE_CERTIFICATE_OF_ORIGIN,
        self::TYPE_COMMERCIAL_INVOICE,
        self::TYPE_CUSTOMS_DECLARATION,
        self::TYPE_WAYBILL,
        self::TYPE_NAFTA_CERTIFICATE_OF_ORIGIN,
    ];

    /** @var list<string> */
    public const ALLOWED_IMAGE_FORMATS = [
        self::FORMAT_PDF,
        self::FORMAT_PNG,
        self::FORMAT_GIF,
        self::FORMAT_TIFF,
        self::FORMAT_JPEG,
    ];

    /**
     * @param string $content Raw (not base64-encoded) file contents.
     */
    public function __construct(
        public readonly string $content,
        public readonly string $typeCode = self::TYPE_INVOICE,
        public readonly string $imageFormat = self::FORMAT_PDF,
    ) {
        if ($this->content === '') {
            throw new InvalidArgumentException('DocumentImage content must not be empty.');
        }

        if (!in_array($this->typeCode, self::ALLOWED_TYPE_CODES, true)) {
            throw new InvalidArgumentException(
                "DocumentImage typeCode '{$this->typeCode}' is not accepted by DHL. Allowed: "
                . implode(', ', self::ALLOWED_TYPE_CODES) . '.',
            );
        }

        if (!in_array($this->imageFormat, self::ALLOWED_IMAGE_FORMATS, true)) {
            throw new InvalidArgumentException(
                "DocumentImage imageFormat '{$this->imageFormat}' is not accepted by DHL. Allowed: "
                . implode(', ', self::ALLOWED_IMAGE_FORMATS) . '.',
            );
        }
    }

    public static function fromBase64(
        string $encodedContent,
        string $typeCode = self::TYPE_INVOICE,
        string $imageFormat = self::FORMAT_PDF,
    ): self {
        $decoded = base64_decode($encodedContent, true);
        if ($decoded === false) {
            throw new InvalidArgumentException('DocumentImage content is not valid base64.');
        }

        return new self($decoded, $typeCode, $imageFormat);
    }

    /**
     * @return array{typeCode: string, imageFormat: string, content: string}
     */
    public function toArray(): array
    {
        return [
            'typeCode' => $this->typeCode,
            'imageFormat' => $this->imageFormat,
            'content' => base64_encode($this->content),
        ];
    }
}
