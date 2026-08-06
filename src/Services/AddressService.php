<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ResponseParsers\AddressValidateResponseParser;
use Sonnenglas\MyDHL\ValueObjects\AddressValidateRequest;
use Sonnenglas\MyDHL\ValueObjects\AddressValidateResult;

/**
 * `GET /address-validate` — checks whether DHL Express can pick up at, or
 * deliver to, an address before a shipment is booked.
 *
 * An empty result means DHL has no serviceable match; with
 * `strictValidation: false` DHL may answer with nearby matches instead, in
 * which case `getLastWarnings()` explains what was relaxed.
 */
class AddressService
{
    private const ADDRESS_VALIDATE_URL = 'address-validate';

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @return list<AddressValidateResult>
     * @throws ClientException
     */
    public function validate(AddressValidateRequest $request): array
    {
        $this->lastResponse = $this->client->get(self::ADDRESS_VALIDATE_URL, $request->toQuery());

        return (new AddressValidateResponseParser($this->lastResponse))->parse();
    }

    /**
     * Whether DHL returned at least one serviceable address for the request.
     *
     * @throws ClientException
     */
    public function isServiceable(AddressValidateRequest $request): bool
    {
        return $this->validate($request) !== [];
    }

    /**
     * Warnings DHL attached to the last validation, e.g. a loosened match.
     *
     * @return list<string>
     */
    public function getLastWarnings(): array
    {
        return (new AddressValidateResponseParser($this->lastResponse))->parseWarnings();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
