<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use DateTimeImmutable;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * Query for `GET /products` — the same input as a rate request, but the answer
 * lists product capabilities without pricing.
 */
final class ProductRequest
{
    public const UNIT_METRIC = 'metric';
    public const UNIT_IMPERIAL = 'imperial';

    /** Fastest transit time, ignoring customs clearance. */
    public const EDD_QDDF = 'QDDF';

    /** DHL's service commitment, clearance time included. */
    public const EDD_QDDC = 'QDDC';

    /**
     * @throws InvalidArgumentException
     */
    public function __construct(
        public readonly string $accountNumber,
        public readonly RateAddress $originAddress,
        public readonly RateAddress $destinationAddress,
        public readonly Package $package,
        public readonly DateTimeImmutable $shippingDate,
        public readonly bool $isCustomsDeclarable = false,
        public readonly bool $nextBusinessDay = false,
        public readonly string $unitOfMeasurement = self::UNIT_METRIC,
        public readonly bool $strictValidation = false,
        public readonly bool $getAllValueAddedServices = false,
        public readonly bool $requestEstimatedDeliveryDate = true,
        public readonly string $estimatedDeliveryDateType = self::EDD_QDDC,
    ) {
        if ($this->accountNumber === '') {
            throw new InvalidArgumentException('Account number must not be empty.');
        }

        if ($this->unitOfMeasurement !== self::UNIT_METRIC && $this->unitOfMeasurement !== self::UNIT_IMPERIAL) {
            throw new InvalidArgumentException(
                "Unit of measurement must be '" . self::UNIT_METRIC . "' or '" . self::UNIT_IMPERIAL . "'.",
            );
        }

        if ($this->estimatedDeliveryDateType !== self::EDD_QDDC && $this->estimatedDeliveryDateType !== self::EDD_QDDF) {
            throw new InvalidArgumentException(
                "Estimated delivery date type must be '" . self::EDD_QDDC . "' or '" . self::EDD_QDDF . "'.",
            );
        }
    }

    /**
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [
            'accountNumber' => $this->accountNumber,
            'originCountryCode' => $this->originAddress->getCountryCode(),
            'originPostalCode' => $this->originAddress->getPostalCode(),
            'originCityName' => $this->originAddress->getCityName(),
            'destinationCountryCode' => $this->destinationAddress->getCountryCode(),
            'destinationPostalCode' => $this->destinationAddress->getPostalCode(),
            'destinationCityName' => $this->destinationAddress->getCityName(),
            'weight' => (string) $this->package->getWeight(),
            'length' => (string) $this->package->getLength(),
            'height' => (string) $this->package->getHeight(),
            'width' => (string) $this->package->getWidth(),
            'plannedShippingDate' => $this->shippingDate->format('Y-m-d'),
            'isCustomsDeclarable' => $this->isCustomsDeclarable ? 'true' : 'false',
            'unitOfMeasurement' => $this->unitOfMeasurement,
            'nextBusinessDay' => $this->nextBusinessDay ? 'true' : 'false',
            'strictValidation' => $this->strictValidation ? 'true' : 'false',
            'getAllValueAddedServices' => $this->getAllValueAddedServices ? 'true' : 'false',
            'requestEstimatedDeliveryDate' => $this->requestEstimatedDeliveryDate ? 'true' : 'false',
        ];

        if ($this->requestEstimatedDeliveryDate) {
            $query['estimatedDeliveryDateType'] = $this->estimatedDeliveryDateType;
        }

        return $query;
    }
}
