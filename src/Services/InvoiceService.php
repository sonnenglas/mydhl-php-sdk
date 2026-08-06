<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ResponseParsers\UploadInvoiceDataResponseParser;
use Sonnenglas\MyDHL\ValueObjects\UploadedInvoiceData;
use Sonnenglas\MyDHL\ValueObjects\UploadInvoiceDataRequest;

/**
 * `POST /invoices/upload-invoice-data` — upload Commercial Invoice (CIN) data
 * without a shipment. DHL merges it with the shipment data later, either
 * because the shipment does not exist yet or because it was created separately.
 *
 * When the invoice data arrives first, DHL needs a shipper account number and
 * an invoice-level customer reference of type `CU` to perform that merge; when
 * the shipment already exists, prefer
 * `ShipmentService::uploadInvoiceData()`, which addresses it by tracking number.
 *
 * The service is disabled by default — ask your DHL Express IT representative
 * to enable it together with the `PM` service code on the account.
 */
class InvoiceService
{
    private const UPLOAD_INVOICE_DATA_URL = 'invoices/upload-invoice-data';

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @throws InvalidArgumentException when the request cannot be merged by DHL:
     *         without a `shipmentTrackingNumber` a shipper account and a `CU`
     *         invoice reference are mandatory.
     * @throws ClientException
     */
    public function uploadInvoiceData(UploadInvoiceDataRequest $request): UploadedInvoiceData
    {
        $this->lastResponse = $this->client->post(self::UPLOAD_INVOICE_DATA_URL, $request->toQuery());

        return (new UploadInvoiceDataResponseParser($this->lastResponse))->parse();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
