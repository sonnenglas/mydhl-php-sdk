<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL;

use GuzzleHttp\Client as GuzzleClient;
use Sonnenglas\MyDHL\Services\AddressService;
use Sonnenglas\MyDHL\Services\EarlyShipmentScreeningService;
use Sonnenglas\MyDHL\Services\IdentifierService;
use Sonnenglas\MyDHL\Services\ImageService;
use Sonnenglas\MyDHL\Services\InvoiceService;
use Sonnenglas\MyDHL\Services\LandedCostService;
use Sonnenglas\MyDHL\Services\PickupService;
use Sonnenglas\MyDHL\Services\ProductService;
use Sonnenglas\MyDHL\Services\ProofOfDeliveryService;
use Sonnenglas\MyDHL\Services\RateService;
use Sonnenglas\MyDHL\Services\ReferenceDataService;
use Sonnenglas\MyDHL\Services\ServicePointService;
use Sonnenglas\MyDHL\Services\ShipmentService;
use Sonnenglas\MyDHL\Services\TrackingService;

class MyDHL
{
    protected Client $client;

    /**
     * Services are handed out as singletons: each one keeps the raw payload of
     * its last call, and handing back a fresh instance every time would make
     * `getLastRawResponse()` return an empty array for anyone who does not
     * hold on to the instance they called the endpoint on.
     *
     * @var array<class-string, object>
     */
    private array $services = [];

    public function __construct(
        string $username,
        string $password,
        bool $testMode = false,
        ?GuzzleClient $httpClient = null,
    ) {
        $this->client = new Client($username, $password, $testMode, $httpClient);
    }

    public function getRateService(): RateService
    {
        return $this->service(RateService::class);
    }

    public function getShipmentService(): ShipmentService
    {
        return $this->service(ShipmentService::class);
    }

    public function getTrackingService(): TrackingService
    {
        return $this->service(TrackingService::class);
    }

    public function getPickupService(): PickupService
    {
        return $this->service(PickupService::class);
    }

    public function getImageService(): ImageService
    {
        return $this->service(ImageService::class);
    }

    public function getProofOfDeliveryService(): ProofOfDeliveryService
    {
        return $this->service(ProofOfDeliveryService::class);
    }

    public function getLandedCostService(): LandedCostService
    {
        return $this->service(LandedCostService::class);
    }

    public function getProductService(): ProductService
    {
        return $this->service(ProductService::class);
    }

    public function getIdentifierService(): IdentifierService
    {
        return $this->service(IdentifierService::class);
    }

    public function getAddressService(): AddressService
    {
        return $this->service(AddressService::class);
    }

    public function getInvoiceService(): InvoiceService
    {
        return $this->service(InvoiceService::class);
    }

    public function getServicePointService(): ServicePointService
    {
        return $this->service(ServicePointService::class);
    }

    public function getReferenceDataService(): ReferenceDataService
    {
        return $this->service(ReferenceDataService::class);
    }

    public function getEarlyShipmentScreeningService(): EarlyShipmentScreeningService
    {
        return $this->service(EarlyShipmentScreeningService::class);
    }

    /**
     * @template TService of object
     * @param class-string<TService> $serviceClass
     * @return TService
     */
    private function service(string $serviceClass): object
    {
        if (!isset($this->services[$serviceClass])) {
            $this->services[$serviceClass] = new $serviceClass($this->client);
        }

        /** @var TService $service */
        $service = $this->services[$serviceClass];

        return $service;
    }
}
