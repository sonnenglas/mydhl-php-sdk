<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ResponseParsers\EarlyShipmentScreeningResponseParser;
use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningRequest;
use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningResult;

/**
 * `POST /early-shipment-screening` — Denied Party screening for break-bulk
 * 'baby' (BBX) shipments before they are consolidated.
 *
 * A GREEN result clears the shipment for consolidation; RED means it must not
 * be consolidated. Screening is advisory only: it neither creates nor holds a
 * shipment, and DHL will not say which data caused a RED verdict.
 */
class EarlyShipmentScreeningService
{
    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @throws ClientException
     */
    public function screen(EarlyShipmentScreeningRequest $request): EarlyShipmentScreeningResult
    {
        $this->lastResponse = $this->client->post('early-shipment-screening', $request->toQuery());

        return (new EarlyShipmentScreeningResponseParser($this->lastResponse))->parse();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
