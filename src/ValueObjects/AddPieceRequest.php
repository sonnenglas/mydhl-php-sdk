<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;

/**
 * Request payload for `PATCH /shipments/{trackingNumber}/add-piece` — adding
 * pieces to a shipment that exists but has not been collected yet.
 *
 * `originalPlannedShippingDate`, `productCode` and `accounts` have to repeat
 * what the shipment was created with; DHL uses them to locate the shipment.
 *
 * Access to this endpoint is granted per customer by DHL Express.
 *
 * Only the label-related `imageOptions` fields are accepted here — setting
 * `invoiceType`, `languageCode`, `languageCountryCode` or `encodingFormat` on
 * an {@see ImageOption} passed in `outputImageProperties` makes DHL reject the
 * request, so the constructor refuses them up front.
 */
final class AddPieceRequest
{
    /**
     * @param array<int, mixed> $accounts DHL accounts the shipment was created with
     *        (1-3). Validated at runtime to be a list of Account.
     * @param array<int, mixed> $packages Pieces to add (1-999). Validated at runtime
     *        to be a list of Package.
     * @param bool|null $returnAllPieceLabels When true DHL returns labels for every
     *        piece of the shipment, not just the newly added ones.
     */
    public function __construct(
        public readonly DateTimeImmutable $originalPlannedShippingDate,
        public readonly string $productCode,
        public readonly array $accounts,
        public readonly array $packages,
        public readonly ?OutputImageProperties $outputImageProperties = null,
        public readonly ?bool $returnAllPieceLabels = null,
        public readonly bool $getRateEstimates = false,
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

        if ($this->packages === []) {
            throw new MissingArgumentException('Missing argument: at least one package');
        }

        if (count($this->packages) > 999) {
            throw new InvalidArgumentException('At most 999 packages may be added.');
        }

        foreach ($this->packages as $package) {
            if (!$package instanceof Package) {
                throw new InvalidArgumentException('packages must contain only Package instances.');
            }
        }

        if ($this->outputImageProperties !== null) {
            self::assertLabelImageProperties($this->outputImageProperties);
        }
    }

    /**
     * The add-piece schema closes `imageOptions[]` with
     * `additionalProperties: false` and narrows its `typeCode` to the two
     * transport-document types, so anything invoice-related is a 422 rather
     * than an ignored field.
     */
    private static function assertLabelImageProperties(OutputImageProperties $properties): void
    {
        foreach ($properties->imageOptions as $option) {
            assert($option instanceof ImageOption);

            if ($option->typeCode !== ImageOption::TYPE_LABEL && $option->typeCode !== ImageOption::TYPE_WAYBILL) {
                throw new InvalidArgumentException(
                    "add-piece image options must use typeCode '" . ImageOption::TYPE_LABEL
                    . "' or '" . ImageOption::TYPE_WAYBILL . "'.",
                );
            }

            if (
                $option->invoiceType !== null
                || $option->languageCode !== null
                || $option->languageCountryCode !== null
                || $option->encodingFormat !== null
            ) {
                throw new InvalidArgumentException(
                    'add-piece image options accept only templateName, isRequested, hideAccountNumber '
                    . 'and numberOfCopies.',
                );
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $accounts = [];
        foreach ($this->accounts as $account) {
            assert($account instanceof Account);
            $accounts[] = $account->getAsArray();
        }

        $packages = [];
        foreach ($this->packages as $package) {
            assert($package instanceof Package);
            $packages[] = [
                'weight' => $package->getWeight(),
                'dimensions' => [
                    'length' => $package->getLength(),
                    'width' => $package->getWidth(),
                    'height' => $package->getHeight(),
                ],
            ];
        }

        $query = [
            'originalPlannedShippingDate' => $this->originalPlannedShippingDate->format('Y-m-d'),
            'productCode' => $this->productCode,
            'accounts' => $accounts,
            'content' => ['packages' => $packages],
            'getRateEstimates' => $this->getRateEstimates,
        ];

        $imageProperties = $this->outputImageProperties?->toArray() ?? [];
        if ($this->returnAllPieceLabels !== null) {
            $imageProperties['returnAllPieceLabels'] = $this->returnAllPieceLabels;
        }

        if ($imageProperties !== []) {
            $query['outputImageProperties'] = $imageProperties;
        }

        return $query;
    }
}
