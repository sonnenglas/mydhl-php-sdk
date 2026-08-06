<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;

/**
 * Request payload for `PATCH /shipments/{trackingNumber}/upload-image` —
 * (re)uploading Paperless Trade documents for an already created shipment.
 *
 * The shipment must have been created with the `WY` (Paperless Trade) special
 * service, must not have been collected yet, and DHL requires at least ten
 * minutes between the create-shipment call and the first upload.
 *
 * `originalPlannedShippingDate` and `productCode` have to repeat what the
 * shipment was created with — DHL uses them to locate the shipment record.
 */
final class UploadImageRequest
{
    /**
     * @param array<int, mixed> $accounts DHL accounts the shipment was created with
     *        (1-3). Validated at runtime to be a list of Account.
     * @param array<int, mixed> $documentImages Documents to upload (1-999). Validated
     *        at runtime to be a list of DocumentImage.
     */
    public function __construct(
        public readonly DateTimeImmutable $originalPlannedShippingDate,
        public readonly string $productCode,
        public readonly array $accounts,
        public readonly array $documentImages,
    ) {
        if ($this->productCode === '' || strlen($this->productCode) > 6) {
            throw new InvalidArgumentException('productCode must be 1-6 characters.');
        }

        if ($this->accounts === []) {
            throw new MissingArgumentException('Missing argument: at least one account');
        }

        if (count($this->accounts) > 3) {
            throw new InvalidArgumentException('At most 3 accounts may be supplied.');
        }

        foreach ($this->accounts as $account) {
            if (!$account instanceof Account) {
                throw new InvalidArgumentException('accounts must contain only Account instances.');
            }
        }

        if ($this->documentImages === []) {
            throw new MissingArgumentException('Missing argument: at least one document image');
        }

        if (count($this->documentImages) > 999) {
            throw new InvalidArgumentException('At most 999 document images may be uploaded at once.');
        }

        foreach ($this->documentImages as $image) {
            if (!$image instanceof DocumentImage) {
                throw new InvalidArgumentException('documentImages must contain only DocumentImage instances.');
            }
        }
    }

    /**
     * The 3.3.1 schema lists `shipmentTrackingNumber` under `required` without
     * declaring it as a property and then sets `additionalProperties: false`,
     * which no body can satisfy. The tracking number is a path parameter, so it
     * is left out of the body.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $accounts = [];
        foreach ($this->accounts as $account) {
            assert($account instanceof Account);
            $accounts[] = $account->getAsArray();
        }

        $images = [];
        foreach ($this->documentImages as $image) {
            assert($image instanceof DocumentImage);
            $images[] = $image->toArray();
        }

        return [
            'originalPlannedShippingDate' => $this->originalPlannedShippingDate->format('Y-m-d'),
            'productCode' => $this->productCode,
            'accounts' => $accounts,
            'documentImages' => $images,
        ];
    }
}
