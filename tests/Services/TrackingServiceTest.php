<?php

declare(strict_types=1);

namespace Tests\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Services\TrackingService;
use Sonnenglas\MyDHL\ValueObjects\PickupStatus;
use Tests\TestCase;

final class TrackingServiceTest extends TestCase
{
    public function testGetPickupStatusReadsTheCollectionOffTheScans(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'shipments/8339307760/tracking',
                [
                    'trackingView' => TrackingService::VIEW_ALL_CHECKPOINTS,
                    'levelOfDetail' => TrackingService::DETAIL_ALL,
                    'requestGMTOffsetPerEvent' => 'true',
                ],
            )
            ->willReturn(self::loadJsonFixture('fixtures/tracking_picked_up.json'));

        $status = (new TrackingService($client))->getPickupStatus('8339307760');

        self::assertSame(PickupStatus::Collected, $status);
    }

    public function testGetPickupStatusReportsAParcelDhlNeverReceived(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(self::loadJsonFixture('fixtures/tracking_never_collected.json'));

        $status = (new TrackingService($client))->getPickupStatus('8339307760');

        self::assertSame(PickupStatus::NotCollected, $status);
    }

    /**
     * An unknown waybill must not read as "not collected" — we simply have no
     * answer, and callers need to tell the two apart.
     */
    public function testGetPickupStatusIsNullForAnUnknownWaybill(): void
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willReturn(['shipments' => []]);

        $status = (new TrackingService($client))->getPickupStatus('8339307760');

        self::assertNull($status);
    }

    /**
     * The view constants have to reach DHL verbatim — they are an API enum, and
     * anything outside it is rejected.
     */
    public function testTrackingViewIsPassedThroughToTheApi(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'shipments/8339307760/tracking',
                [
                    'trackingView' => 'shipment-details-only',
                    'levelOfDetail' => 'shipment',
                    'requestGMTOffsetPerEvent' => 'true',
                ],
            )
            ->willReturn(['shipments' => []]);

        (new TrackingService($client))->track(
            '8339307760',
            TrackingService::VIEW_SHIPMENT_DETAILS,
            TrackingService::DETAIL_SHIPMENT,
        );
    }

    public function testTrackBatchRejectsMoreWaybillsThanDhlAccepts(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must not exceed 200');

        $waybills = array_map(
            static fn (int $i): string => (string) (1000000000 + $i),
            range(1, TrackingService::MAX_BATCH_SIZE + 1),
        );

        (new TrackingService($client))->trackBatch($waybills);
    }
}
