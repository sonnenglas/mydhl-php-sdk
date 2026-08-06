<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;

/**
 * One party inside `customerDetails` of an upload-invoice-data request
 * (seller, buyer, importer, exporter). Address and contact are mandatory for
 * every party DHL accepts here.
 */
final class InvoiceParty
{
    /**
     * @param array<int, mixed> $registrationNumbers Validated at runtime to be a list
     *        of RegistrationNumber.
     */
    public function __construct(
        public readonly Address $address,
        public readonly Contact $contact,
        public readonly ?CustomerTypeCode $typeCode = null,
        public readonly array $registrationNumbers = [],
    ) {
        foreach ($this->registrationNumbers as $number) {
            if (!$number instanceof RegistrationNumber) {
                throw new InvalidArgumentException(
                    'registrationNumbers must contain only RegistrationNumber instances.',
                );
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'postalAddress' => $this->address->getAsArray(),
            'contactInformation' => $this->contact->getAsArray(),
        ];

        if ($this->typeCode !== null) {
            $result['typeCode'] = (string) $this->typeCode;
        }

        if ($this->registrationNumbers !== []) {
            $numbers = [];
            foreach ($this->registrationNumbers as $number) {
                assert($number instanceof RegistrationNumber);
                $numbers[] = $number->toArray();
            }
            $result['registrationNumbers'] = $numbers;
        }

        return $result;
    }
}
