<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ResponseParsers\LandedCostResponseParser;
use Sonnenglas\MyDHL\ValueObjects\LandedCostRequest;
use Sonnenglas\MyDHL\ValueObjects\LandedCostResult;

class LandedCostService
{
    private const LANDED_COST_URL = 'landed-cost';

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @throws ClientException
     */
    public function getLandedCost(LandedCostRequest $request): LandedCostResult
    {
        $this->lastResponse = $this->client->post(self::LANDED_COST_URL, $request->toQuery());

        return (new LandedCostResponseParser($this->lastResponse))->parse();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
