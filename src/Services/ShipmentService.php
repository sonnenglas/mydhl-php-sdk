<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ResponseParsers\AddPieceResponseParser;
use Sonnenglas\MyDHL\ResponseParsers\ShipmentResponseParser;
use Sonnenglas\MyDHL\ResponseParsers\UploadInvoiceDataResponseParser;
use Sonnenglas\MyDHL\ValueObjects\AddedPieces;
use Sonnenglas\MyDHL\ValueObjects\AddPieceRequest;
use Sonnenglas\MyDHL\ValueObjects\Shipment;
use Sonnenglas\MyDHL\ValueObjects\ShipmentRequest;
use Sonnenglas\MyDHL\ValueObjects\UploadedInvoiceData;
use Sonnenglas\MyDHL\ValueObjects\UploadImageRequest;
use Sonnenglas\MyDHL\ValueObjects\UploadInvoiceDataRequest;

class ShipmentService
{
    private const CREATE_SHIPMENT_URL = 'shipments';

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @throws ClientException
     */
    public function createShipment(ShipmentRequest $request): Shipment
    {
        $this->lastResponse = $this->client->post(self::CREATE_SHIPMENT_URL, $request->toQuery());

        return (new ShipmentResponseParser($this->lastResponse))->parse();
    }

    /**
     * Upload (or replace) Paperless Trade customs documents for a shipment that
     * already exists but has not been collected yet.
     *
     * The shipment must carry the `WY` special service, and DHL requires at
     * least ten minutes between creating the shipment and the first upload —
     * earlier calls are rejected. A successful upload has no response body.
     *
     * @throws ClientException
     */
    public function uploadImage(string $shipmentTrackingNumber, UploadImageRequest $request): void
    {
        $this->lastResponse = $this->client->patch(
            $this->shipmentUri($shipmentTrackingNumber, 'upload-image'),
            $request->toQuery(),
        );
    }

    /**
     * Upload Commercial Invoice (CIN) data for an existing shipment.
     *
     * DHL enables this service per customer only, and the shipment has to be
     * created with the `PM` service code. To upload invoice data before the
     * shipment exists, use `InvoiceService::uploadInvoiceData()` instead.
     *
     * @throws ClientException
     */
    public function uploadInvoiceData(
        string $shipmentTrackingNumber,
        UploadInvoiceDataRequest $request,
    ): UploadedInvoiceData {
        $this->lastResponse = $this->client->patch(
            $this->shipmentUri($shipmentTrackingNumber, 'upload-invoice-data'),
            $request->toShipmentQuery(),
        );

        return (new UploadInvoiceDataResponseParser($this->lastResponse))->parse();
    }

    /**
     * Add pieces to a shipment that has been created but not yet picked up.
     *
     * Access to this endpoint is granted per customer by DHL Express.
     *
     * @throws ClientException
     */
    public function addPieces(string $shipmentTrackingNumber, AddPieceRequest $request): AddedPieces
    {
        $this->lastResponse = $this->client->patch(
            $this->shipmentUri($shipmentTrackingNumber, 'add-piece'),
            $request->toQuery(),
        );

        return (new AddPieceResponseParser($this->lastResponse))->parse();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }

    private function shipmentUri(string $shipmentTrackingNumber, string $operation): string
    {
        if ($shipmentTrackingNumber === '') {
            throw new InvalidArgumentException('shipmentTrackingNumber must not be empty.');
        }

        return self::CREATE_SHIPMENT_URL . '/' . rawurlencode($shipmentTrackingNumber) . '/' . $operation;
    }
}
