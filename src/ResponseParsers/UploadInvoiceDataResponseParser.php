<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\UploadedInvoiceData;

/**
 * Parses the answer to either upload-invoice-data endpoint. The shipment-scoped
 * variant replies with an empty body, so a missing `status` is not an error.
 */
final class UploadInvoiceDataResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    public function parse(): UploadedInvoiceData
    {
        $warnings = [];
        $rawWarnings = $this->response['warnings'] ?? [];
        if (is_array($rawWarnings)) {
            foreach ($rawWarnings as $warning) {
                if (is_string($warning)) {
                    $warnings[] = $warning;
                }
            }
        }

        return new UploadedInvoiceData(
            status: isset($this->response['status']) ? Cast::string($this->response['status']) : null,
            warnings: $warnings,
        );
    }
}
