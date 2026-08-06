<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Result of an upload-invoice-data call, for both the shipment-scoped
 * (`PATCH /shipments/{trackingNumber}/upload-invoice-data`) and the standalone
 * (`POST /invoices/upload-invoice-data`) variant.
 *
 * DHL answers the shipment-scoped variant with an empty body, so `status` is
 * null there; a successful upload is signalled by the absence of an exception.
 */
final class UploadedInvoiceData
{
    /**
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly ?string $status = null,
        public readonly array $warnings = [],
    ) {
    }
}
