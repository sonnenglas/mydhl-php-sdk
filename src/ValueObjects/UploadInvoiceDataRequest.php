<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Commercial Invoice (CIN) data upload payload, shared by both DHL endpoints:
 *
 * - `PATCH /shipments/{trackingNumber}/upload-invoice-data` — the shipment
 *   already exists and is identified by the path; use {@see toShipmentQuery()},
 *   which leaves `shipmentTrackingNumber` out of the body.
 * - `POST /invoices/upload-invoice-data` — standalone upload; use
 *   {@see toQuery()}. When the invoice data is uploaded *before* the shipment
 *   exists, DHL requires a shipper account plus an invoice-level customer
 *   reference of type `CU` ({@see CustomerReference::TYPE_CONSIGNOR}) on
 *   {@see Invoice} so it can merge the two records later.
 *
 * The service is off by default: DHL enables it per customer and the shipment
 * has to be created with the `PM` service code.
 */
final class UploadInvoiceDataRequest
{
    public const UNIT_METRIC = 'metric';
    public const UNIT_IMPERIAL = 'imperial';

    /**
     * @param array<int, mixed> $exportDeclarations One entry per invoice (1-100).
     *        Validated at runtime to be a list of ExportDeclaration.
     * @param array<int, mixed> $accounts DHL accounts (0-2); a `shipper` account is
     *        mandatory for the standalone upload. Validated at runtime to be a list
     *        of Account.
     * @param OutputImageProperties|null $outputImageProperties Only the invoice
     *        image option is accepted here — see {@see assertInvoiceImageProperties()}.
     */
    public function __construct(
        public readonly array $exportDeclarations,
        public readonly string $currency,
        public readonly ?string $shipmentTrackingNumber = null,
        public readonly ?DateTimeImmutable $plannedShipDate = null,
        public readonly array $accounts = [],
        public readonly string $unitOfMeasurement = self::UNIT_METRIC,
        public readonly ?InvoiceParty $sellerDetails = null,
        public readonly ?InvoiceParty $buyerDetails = null,
        public readonly ?InvoiceParty $importerDetails = null,
        public readonly ?InvoiceParty $exporterDetails = null,
        public readonly ?OutputImageProperties $outputImageProperties = null,
    ) {
        if ($this->exportDeclarations === []) {
            throw new InvalidArgumentException('At least one export declaration is required.');
        }

        if (count($this->exportDeclarations) > 100) {
            throw new InvalidArgumentException('At most 100 export declarations may be supplied.');
        }

        foreach ($this->exportDeclarations as $declaration) {
            if (!$declaration instanceof ExportDeclaration) {
                throw new InvalidArgumentException(
                    'exportDeclarations must contain only ExportDeclaration instances.',
                );
            }

            // createShipment leaves both optional, but this schema requires them.
            if ($declaration->incoterm === null) {
                throw new InvalidArgumentException(
                    'Each export declaration must carry an incoterm when uploading commercial invoice data.',
                );
            }

            if ($declaration->invoice === null) {
                throw new InvalidArgumentException(
                    'Each export declaration must carry an invoice when uploading commercial invoice data.',
                );
            }

            if ($declaration->invoice->function === null) {
                throw new InvalidArgumentException(
                    'Each invoice must carry a function (import, export or both) '
                    . 'when uploading commercial invoice data.',
                );
            }
        }

        if (strlen($this->currency) !== 3) {
            throw new InvalidArgumentException('currency must be a 3-letter ISO code.');
        }

        if (count($this->accounts) > 2) {
            throw new InvalidArgumentException('At most 2 accounts may be supplied.');
        }

        foreach ($this->accounts as $account) {
            if (!$account instanceof Account) {
                throw new InvalidArgumentException('accounts must contain only Account instances.');
            }
        }

        if ($this->shipmentTrackingNumber === '') {
            throw new InvalidArgumentException('shipmentTrackingNumber must not be an empty string.');
        }

        if (
            $this->unitOfMeasurement !== self::UNIT_METRIC
            && $this->unitOfMeasurement !== self::UNIT_IMPERIAL
        ) {
            throw new InvalidArgumentException(
                "Unit of measurement must be '" . self::UNIT_METRIC . "' or '" . self::UNIT_IMPERIAL . "'.",
            );
        }

        if ($this->outputImageProperties !== null) {
            self::assertInvoiceImageProperties($this->outputImageProperties);
        }
    }

    /**
     * Body for the standalone `POST /invoices/upload-invoice-data`.
     *
     * Without a `shipmentTrackingNumber` DHL has nothing to merge the invoice
     * onto, so it demands a shipper account plus an invoice-level `CU`
     * reference instead; the API answers a request missing either with error
     * 7099.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $query = $this->toShipmentQuery();

        if ($this->shipmentTrackingNumber === null) {
            $this->assertMergeableWithoutTrackingNumber();

            return $query;
        }

        return ['shipmentTrackingNumber' => $this->shipmentTrackingNumber] + $query;
    }

    /**
     * Body for `PATCH /shipments/{trackingNumber}/upload-invoice-data`. That
     * schema forbids `shipmentTrackingNumber` in the body — it comes from the
     * path — so it is omitted here.
     *
     * @return array<string, mixed>
     */
    public function toShipmentQuery(): array
    {
        $declarations = [];
        foreach ($this->exportDeclarations as $declaration) {
            assert($declaration instanceof ExportDeclaration);
            $declarations[] = $declaration->toInvoiceDataArray();
        }

        $query = [
            'content' => [
                'exportDeclaration' => $declarations,
                'currency' => strtoupper($this->currency),
                'unitOfMeasurement' => $this->unitOfMeasurement,
            ],
        ];

        if ($this->plannedShipDate !== null) {
            $query['plannedShipDate'] = $this->plannedShipDate->format('Y-m-d');
        }

        if ($this->accounts !== []) {
            $accounts = [];
            foreach ($this->accounts as $account) {
                assert($account instanceof Account);
                $accounts[] = $account->getAsArray();
            }
            $query['accounts'] = $accounts;
        }

        $customerDetails = array_filter([
            'sellerDetails' => $this->sellerDetails?->toArray(),
            'buyerDetails' => $this->buyerDetails?->toArray(),
            'importerDetails' => $this->importerDetails?->toArray(),
            'exporterDetails' => $this->exporterDetails?->toArray(),
        ], static fn (?array $v): bool => $v !== null);

        if ($customerDetails !== []) {
            $query['customerDetails'] = $customerDetails;
        }

        $imageProperties = $this->outputImageProperties?->toArray() ?? [];
        if ($imageProperties !== []) {
            $query['outputImageProperties'] = $imageProperties;
        }

        return $query;
    }

    /**
     * The upload-invoice-data schema declares `imageOptions` as the only
     * property of `outputImageProperties` and closes both objects with
     * `additionalProperties: false`, so the label-oriented fields an
     * {@see OutputImageProperties} can carry are rejected with a 422 rather
     * than ignored.
     */
    private static function assertInvoiceImageProperties(OutputImageProperties $properties): void
    {
        if (
            $properties->printerDPI !== null
            || $properties->encodingFormat !== null
            || $properties->splitTransportAndWaybillDocLabels !== null
            || $properties->allDocumentsInOneImage !== null
        ) {
            throw new InvalidArgumentException(
                'upload-invoice-data accepts only imageOptions inside outputImageProperties.',
            );
        }

        if (count($properties->imageOptions) > 1) {
            throw new InvalidArgumentException('upload-invoice-data accepts at most one image option.');
        }

        foreach ($properties->imageOptions as $option) {
            assert($option instanceof ImageOption);

            if ($option->typeCode !== ImageOption::TYPE_INVOICE) {
                throw new InvalidArgumentException(
                    "upload-invoice-data image options must use typeCode '" . ImageOption::TYPE_INVOICE . "'.",
                );
            }

            if (
                $option->hideAccountNumber !== null
                || $option->numberOfCopies !== null
                || $option->invoiceType !== null
                || $option->languageCode !== null
                || $option->languageCountryCode !== null
                || $option->encodingFormat !== null
            ) {
                throw new InvalidArgumentException(
                    'upload-invoice-data image options accept only templateName and isRequested.',
                );
            }
        }
    }

    private function assertMergeableWithoutTrackingNumber(): void
    {
        $hasShipperAccount = false;
        foreach ($this->accounts as $account) {
            assert($account instanceof Account);
            if ($account->getAsArray()['typeCode'] === 'shipper') {
                $hasShipperAccount = true;
                break;
            }
        }

        if (!$hasShipperAccount) {
            throw new InvalidArgumentException(
                'A shipper account is required when uploading invoice data without a shipmentTrackingNumber.',
            );
        }

        foreach ($this->exportDeclarations as $declaration) {
            assert($declaration instanceof ExportDeclaration);
            $invoice = $declaration->invoice;
            if ($invoice === null) {
                continue;
            }

            foreach ($invoice->customerReferences as $reference) {
                assert($reference instanceof CustomerReference);
                if ($reference->typeCode === CustomerReference::TYPE_CONSIGNOR) {
                    return;
                }
            }
        }

        throw new InvalidArgumentException(
            "An invoice customer reference of type '" . CustomerReference::TYPE_CONSIGNOR
            . "' is required when uploading invoice data without a shipmentTrackingNumber.",
        );
    }
}
