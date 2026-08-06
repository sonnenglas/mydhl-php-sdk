<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ResponseParsers\ServicePointResponseParser;
use Sonnenglas\MyDHL\ValueObjects\ServicePoint;
use Sonnenglas\MyDHL\ValueObjects\ServicePointRequest;
use Sonnenglas\MyDHL\ValueObjects\ServicePointSearchResult;

/**
 * `GET /servicepoints` — find DHL Express Service Points where a shipment can
 * be dropped off or collected.
 *
 * This endpoint is a proxy in front of DHL's Global Service Point Locator and
 * returns considerably more per location than is modelled: capacity data,
 * promotions and pre-rendered HTML fragments live on `ServicePoint::$raw` and
 * on `getLastRawResponse()`.
 */
class ServicePointService
{
    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @throws ClientException
     */
    public function search(ServicePointRequest $request): ServicePointSearchResult
    {
        $this->lastResponse = $this->client->get('servicepoints', $request->toQuery());

        return (new ServicePointResponseParser($this->lastResponse))->parse();
    }

    /**
     * Service points near a postal address.
     *
     * @return list<ServicePoint>
     * @throws ClientException
     */
    public function findByAddress(string $address, string $countryCode, int $maxResults = 10): array
    {
        return $this->search(ServicePointRequest::byAddress($address, $countryCode, $maxResults))->servicePoints;
    }

    /**
     * Service points near a geo position.
     *
     * @return list<ServicePoint>
     * @throws ClientException
     */
    public function findByCoordinates(
        string $latitude,
        string $longitude,
        string $countryCode = '',
        int $maxResults = 10,
    ): array {
        return $this->search(
            ServicePointRequest::byCoordinates($latitude, $longitude, $countryCode, $maxResults),
        )->servicePoints;
    }

    /**
     * One service point by its 6-character ID, e.g. 'BRU001'.
     *
     * @throws ClientException
     */
    public function findByServicePointId(string $servicePointId): ?ServicePoint
    {
        return $this->search(ServicePointRequest::byServicePointId($servicePointId))->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
