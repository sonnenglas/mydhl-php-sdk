<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ResponseParsers\TrackingResponseParser;
use Sonnenglas\MyDHL\ValueObjects\PickupStatus;
use Sonnenglas\MyDHL\ValueObjects\TrackedShipment;

class TrackingService
{
    public const VIEW_ALL_CHECKPOINTS = 'all-checkpoints';
    public const VIEW_ALL_CHECKPOINTS_WITH_REMARKS = 'all-checkpoints-with-remarks';
    public const VIEW_LAST_CHECKPOINT = 'last-checkpoint';
    public const VIEW_SHIPMENT_DETAILS = 'shipment-details-only';
    public const VIEW_ADVANCE_SHIPMENT = 'advance-shipment';
    public const VIEW_BBX_CHILDREN = 'bbx-children';

    public const DETAIL_SHIPMENT = 'shipment';
    public const DETAIL_PIECE = 'piece';
    public const DETAIL_ALL = 'all';

    /** Waybills DHL accepts in one `GET /tracking` call. */
    public const MAX_BATCH_SIZE = 200;

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Track a single shipment by its waybill number.
     *
     * DHL omits the GMT offset of every scan unless it is asked for, which would
     * leave `TrackingEvent::getOccurredAt()` interpreting timestamps in the local
     * timezone of whatever machine runs this code — so we always ask.
     *
     * @throws ClientException
     */
    public function track(
        string $shipmentTrackingNumber,
        string $trackingView = self::VIEW_ALL_CHECKPOINTS,
        string $levelOfDetail = self::DETAIL_ALL,
    ): ?TrackedShipment {
        if ($shipmentTrackingNumber === '') {
            throw new InvalidArgumentException('shipmentTrackingNumber must not be empty.');
        }

        $uri = 'shipments/' . rawurlencode($shipmentTrackingNumber) . '/tracking';
        $this->lastResponse = $this->client->get($uri, [
            'trackingView' => $trackingView,
            'levelOfDetail' => $levelOfDetail,
            'requestGMTOffsetPerEvent' => 'true',
        ]);

        $shipments = (new TrackingResponseParser($this->lastResponse))->parse();

        return $shipments[0] ?? null;
    }

    /**
     * Track up to `self::MAX_BATCH_SIZE` shipments in a single call.
     *
     * Note that the batch endpoint has no GMT-offset option, so scans returned
     * here carry no timezone — use `track()` when event timestamps matter.
     *
     * @param list<string> $shipmentTrackingNumbers
     * @return list<TrackedShipment>
     * @throws ClientException
     */
    public function trackBatch(
        array $shipmentTrackingNumbers,
        string $trackingView = self::VIEW_ALL_CHECKPOINTS,
        string $levelOfDetail = self::DETAIL_ALL,
    ): array {
        if ($shipmentTrackingNumbers === []) {
            throw new InvalidArgumentException('shipmentTrackingNumbers must not be empty.');
        }

        if (count($shipmentTrackingNumbers) > self::MAX_BATCH_SIZE) {
            throw new InvalidArgumentException(
                'shipmentTrackingNumbers must not exceed ' . self::MAX_BATCH_SIZE . ' entries per call.',
            );
        }

        $this->lastResponse = $this->client->get('tracking', [
            'shipmentTrackingNumber' => implode(',', $shipmentTrackingNumbers),
            'trackingView' => $trackingView,
            'levelOfDetail' => $levelOfDetail,
        ]);

        return (new TrackingResponseParser($this->lastResponse))->parse();
    }

    /**
     * Whether DHL actually collected a shipment.
     *
     * A booked pickup cannot be queried — MyDHL offers no GET on `/pickups`, so
     * a dispatch confirmation number only proves the booking was accepted, not
     * that a courier came. The scans are the sole evidence: no scan at all
     * means the parcel never reached DHL, however long ago it was booked.
     *
     * Returns null when DHL does not know the waybill.
     *
     * @throws ClientException
     */
    public function getPickupStatus(string $shipmentTrackingNumber): ?PickupStatus
    {
        return $this->track($shipmentTrackingNumber)?->getPickupStatus();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
