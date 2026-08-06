<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\ResponseParsers\ProductResponseParser;
use Sonnenglas\MyDHL\ValueObjects\Product;
use Sonnenglas\MyDHL\ValueObjects\ProductRequest;

/**
 * `GET /products` — which DHL Express products can move a given shipment.
 *
 * Use this instead of `RateService` when only the capabilities matter (product
 * codes, transit times, available value added services) and prices do not.
 */
class ProductService
{
    private const RETRIEVE_PRODUCTS_URL = 'products';

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @return list<Product>
     * @throws ClientException
     */
    public function getProducts(ProductRequest $request): array
    {
        $this->lastResponse = $this->client->get(self::RETRIEVE_PRODUCTS_URL, $request->toQuery());

        return (new ProductResponseParser($this->lastResponse))->parse();
    }

    /**
     * Warnings DHL attached to the last lookup, e.g. when only part of its
     * product range could be quoted for the requested lane.
     *
     * @return list<string>
     */
    public function getLastWarnings(): array
    {
        return (new ProductResponseParser($this->lastResponse))->parseWarnings();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
