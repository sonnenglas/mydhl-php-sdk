<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Exceptions\MissingArgumentException;

/**
 * Body of `POST /early-shipment-screening` — Denied Party screening for a
 * break-bulk 'baby' (BBX) shipment before it is consolidated.
 *
 * DHL needs to recognise the shipment it is screening, so either a DHL waybill
 * number (`shipmentId`) or a consignor reference (`CU`) must be supplied; the
 * two identify the same shipment through different systems.
 */
final class EarlyShipmentScreeningRequest
{
    /** Break-bulk express — the product this endpoint exists for. */
    public const PRODUCT_BREAK_BULK_EXPRESS = 'B';

    /** DHL accepts at most three accounts, and one of them must be the payer. */
    public const MAX_ACCOUNTS = 3;

    /**
     * @param list<Account> $accounts
     */
    public function __construct(
        public readonly DateTimeImmutable $plannedShippingDateAndTime,
        public readonly string $productCode,
        public readonly Address $shipperAddress,
        public readonly Contact $shipperContact,
        public readonly Address $receiverAddress,
        public readonly Contact $receiverContact,
        public readonly array $accounts,
        public readonly ?string $shipmentId = null,
        public readonly ?CustomerReference $customerReference = null,
        public readonly ?Address $importerAddress = null,
        public readonly ?Contact $importerContact = null,
        public readonly ?Address $exporterAddress = null,
        public readonly ?Contact $exporterContact = null,
    ) {
        $this->validate();
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $accounts = array_map(static fn (Account $a): array => $a->getAsArray(), $this->accounts);

        $customerDetails = [
            'shipperDetails' => [
                'postalAddress' => $this->shipperAddress->getAsArray(),
                'contactInformation' => $this->shipperContact->getAsArray(),
            ],
            'receiverDetails' => [
                'postalAddress' => $this->receiverAddress->getAsArray(),
                'contactInformation' => $this->receiverContact->getAsArray(),
            ],
        ];

        if ($this->importerAddress !== null && $this->importerContact !== null) {
            $customerDetails['importerDetails'] = [
                'postalAddress' => $this->importerAddress->getAsArray(),
                'contactInformation' => $this->importerContact->getAsArray(),
            ];
        }

        if ($this->exporterAddress !== null && $this->exporterContact !== null) {
            $customerDetails['exporterDetails'] = [
                'postalAddress' => $this->exporterAddress->getAsArray(),
                'contactInformation' => $this->exporterContact->getAsArray(),
            ];
        }

        $payload = [
            'plannedShippingDateAndTime' => $this->plannedShippingDateAndTime->format('Y-m-d\TH:i:s \G\M\TP'),
            'productCode' => $this->productCode,
            'customerDetails' => $customerDetails,
            'accounts' => $accounts,
        ];

        if ($this->customerReference !== null) {
            $payload['customerReferences'] = [$this->customerReference->toArray()];
        }

        if ($this->shipmentId !== null) {
            $payload['identifiers'] = [[
                'typeCode' => 'shipmentId',
                'value' => $this->shipmentId,
            ]];
        }

        return $payload;
    }

    private function validate(): void
    {
        if ($this->productCode === '') {
            throw new MissingArgumentException('productCode must not be empty.');
        }

        if (preg_match('/^[A-Za-z0-9]+$/', $this->productCode) !== 1) {
            throw new InvalidArgumentException('productCode must be alphanumeric.');
        }

        if ($this->accounts === []) {
            throw new MissingArgumentException('EarlyShipmentScreeningRequest requires at least one account.');
        }

        if (count($this->accounts) > self::MAX_ACCOUNTS) {
            throw new InvalidArgumentException(
                'accounts must not exceed ' . self::MAX_ACCOUNTS . ' entries.',
            );
        }

        $this->assertItemsOfType($this->accounts, Account::class, 'accounts');

        $hasPayer = false;
        foreach ($this->accounts as $account) {
            if ($account->getAsArray()['typeCode'] === 'payer') {
                $hasPayer = true;
            }
        }

        if (!$hasPayer) {
            throw new MissingArgumentException("At least one account must have the 'payer' type code.");
        }

        if ($this->shipmentId === null && $this->customerReference === null) {
            throw new MissingArgumentException(
                "Provide either a shipmentId identifier or a 'CU' customer reference to identify the shipment.",
            );
        }

        if ($this->shipmentId !== null && ($this->shipmentId === '' || strlen($this->shipmentId) > 35)) {
            throw new InvalidArgumentException('shipmentId must be 1-35 characters.');
        }

        if ($this->customerReference !== null
            && $this->customerReference->typeCode !== CustomerReference::TYPE_CONSIGNOR
        ) {
            throw new InvalidArgumentException(
                "Early shipment screening accepts only the 'CU' customer reference type code.",
            );
        }

        if (($this->importerAddress === null) !== ($this->importerContact === null)) {
            throw new InvalidArgumentException(
                'importerAddress and importerContact must be set together (or both omitted).',
            );
        }

        if (($this->exporterAddress === null) !== ($this->exporterContact === null)) {
            throw new InvalidArgumentException(
                'exporterAddress and exporterContact must be set together (or both omitted).',
            );
        }
    }

    /**
     * @param array<int, mixed> $items
     * @param class-string $class
     */
    private function assertItemsOfType(array $items, string $class, string $name): void
    {
        foreach ($items as $item) {
            if (!$item instanceof $class) {
                throw new InvalidArgumentException("All {$name} must be instances of {$class}.");
            }
        }
    }
}
