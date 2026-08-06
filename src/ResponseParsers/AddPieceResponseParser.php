<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\AddedPieces;
use Sonnenglas\MyDHL\ValueObjects\DhlDocument;

/**
 * Parses the answer to `PATCH /shipments/{trackingNumber}/add-piece`.
 *
 * The spec documents no success schema, so every field is treated as optional.
 * Documents come back with `imageFormat` here (as in create-shipment) rather
 * than the `encodingFormat` used by `/get-image`; both spellings are accepted.
 */
final class AddPieceResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    public function parse(): AddedPieces
    {
        return new AddedPieces(
            shipmentTrackingNumber: isset($this->response['shipmentTrackingNumber'])
                ? Cast::string($this->response['shipmentTrackingNumber'])
                : null,
            packages: self::asListOfArrays($this->response['packages'] ?? []),
            documents: $this->parseDocuments(),
            warnings: self::asListOfStrings($this->response['warnings'] ?? []),
        );
    }

    /**
     * @return list<DhlDocument>
     */
    private function parseDocuments(): array
    {
        $documents = [];
        foreach (self::asListOfArrays($this->response['documents'] ?? []) as $document) {
            $rawContent = Cast::string($document['content'] ?? '');
            $decoded = base64_decode($rawContent, true);
            $format = $document['encodingFormat'] ?? $document['imageFormat'] ?? '';

            $documents[] = new DhlDocument(
                typeCode: Cast::string($document['typeCode'] ?? ''),
                encodingFormat: Cast::string($format),
                content: $decoded === false ? '' : $decoded,
                originalContent: $rawContent,
            );
        }

        return $documents;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function asListOfArrays(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private static function asListOfStrings(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $result[] = $item;
            }
        }

        return $result;
    }
}
