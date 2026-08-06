<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Commercial / proforma invoice metadata embedded in `exportDeclaration.invoice`.
 *
 * DHL declares two different invoice shapes, both with `additionalProperties:
 * false`, so the two serializers below are not interchangeable:
 *
 * - `toArray()` for createShipment, which accepts the signature and total-weight
 *   fields but rejects `function`;
 * - `toInvoiceDataArray()` for upload-invoice-data, which requires `function`
 *   and rejects the signature and total-weight fields.
 */
final class Invoice
{
    public const FUNCTION_IMPORT = 'import';
    public const FUNCTION_EXPORT = 'export';
    public const FUNCTION_BOTH = 'both';

    private const ALLOWED_FUNCTIONS = [self::FUNCTION_IMPORT, self::FUNCTION_EXPORT, self::FUNCTION_BOTH];

    /**
     * @param array<int, mixed> $customerReferences Invoice-level references, validated
     *        at runtime to be a list of CustomerReference. An entry with typeCode `CU`
     *        is mandatory when commercial invoice data is uploaded before the shipment
     *        exists — see {@see UploadInvoiceDataRequest}.
     */
    public function __construct(
        public readonly string $number,
        public readonly DateTimeImmutable $date,
        public readonly ?string $signatureName = null,
        public readonly ?string $signatureTitle = null,
        public readonly ?float $totalNetWeight = null,
        public readonly ?float $totalGrossWeight = null,
        public readonly ?string $function = null,
        public readonly array $customerReferences = [],
    ) {
        if ($this->number === '' || strlen($this->number) > 35) {
            throw new InvalidArgumentException('Invoice number must be 1-35 characters.');
        }

        if ($this->function !== null && !in_array($this->function, self::ALLOWED_FUNCTIONS, true)) {
            throw new InvalidArgumentException(
                'Invoice function must be one of: ' . implode(', ', self::ALLOWED_FUNCTIONS) . '.',
            );
        }

        foreach ($this->customerReferences as $reference) {
            if (!$reference instanceof CustomerReference) {
                throw new InvalidArgumentException(
                    'customerReferences must contain only CustomerReference instances.',
                );
            }
        }
    }

    /**
     * Shape for `createShipment`, which has no `function` property.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'number' => $this->number,
            'date' => $this->date->format('Y-m-d'),
            'signatureName' => $this->signatureName,
            'signatureTitle' => $this->signatureTitle,
            'totalNetWeight' => $this->totalNetWeight,
            'totalGrossWeight' => $this->totalGrossWeight,
            'customerReferences' => $this->referencesToArray(),
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * Shape for `upload-invoice-data`, which requires `function` and rejects
     * the signature and total-weight fields.
     *
     * @return array<string, mixed>
     */
    public function toInvoiceDataArray(): array
    {
        if ($this->function === null) {
            throw new InvalidArgumentException(
                'Invoice function is required when uploading commercial invoice data. '
                . 'Pass one of: ' . implode(', ', self::ALLOWED_FUNCTIONS) . '.',
            );
        }

        return array_filter([
            'number' => $this->number,
            'date' => $this->date->format('Y-m-d'),
            'function' => $this->function,
            'customerReferences' => $this->referencesToArray(),
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @return ?list<array<string, mixed>>
     */
    private function referencesToArray(): ?array
    {
        $references = [];
        foreach ($this->customerReferences as $reference) {
            assert($reference instanceof CustomerReference);
            $references[] = $reference->toArray();
        }

        return $references === [] ? null : $references;
    }
}
