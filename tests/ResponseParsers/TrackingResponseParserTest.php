<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\TrackingResponseParser;
use Sonnenglas\MyDHL\ValueObjects\PickupStatus;
use Sonnenglas\MyDHL\ValueObjects\TrackedShipment;
use Tests\TestCase;

final class TrackingResponseParserTest extends TestCase
{
    /**
     * Real production payload of a shipment DHL accepted but never collected:
     * a booked pickup, a valid waybill — and not a single scan.
     */
    public function testShipmentWithoutAnyScanIsNotCollected(): void
    {
        $shipment = $this->parseFixture('fixtures/tracking_never_collected.json');

        self::assertSame(PickupStatus::NotCollected, $shipment->getPickupStatus());
        self::assertFalse($shipment->getPickupStatus()->hasEnteredNetwork());
        self::assertFalse($shipment->hasAnyScan());
        self::assertNull($shipment->getPickupEvent());
        self::assertNull($shipment->getPickedUpAt());
    }

    public function testPickupScanIsFoundAmongOtherEvents(): void
    {
        $shipment = $this->parseFixture('fixtures/tracking_picked_up.json');

        self::assertSame(PickupStatus::Collected, $shipment->getPickupStatus());
        self::assertTrue($shipment->getPickupStatus()->hasEnteredNetwork());

        $pickup = $shipment->getPickupEvent();
        self::assertNotNull($pickup);
        self::assertSame('Shipment picked up', $pickup->description);
        self::assertSame(
            '2026-08-04 13:12:00+02:00',
            $shipment->getPickedUpAt()?->format('Y-m-d H:i:sP'),
        );
    }

    /**
     * DHL attaches scans to pieces without always mirroring them onto the
     * shipment, so a piece-only pickup scan still counts as collected.
     */
    public function testPickupScanOnAPieceCountsForTheShipment(): void
    {
        $parser = new TrackingResponseParser([
            'shipments' => [
                [
                    'shipmentTrackingNumber' => '8339307760',
                    'status' => 'Success',
                    'events' => [],
                    'pieces' => [
                        [
                            'number' => 1,
                            'trackingNumber' => 'JD014600012766015192',
                            'weight' => 1.3,
                            'events' => [
                                [
                                    'date' => '2026-08-04',
                                    'time' => '13:12:00',
                                    'GMTOffset' => '+02:00',
                                    'typeCode' => 'PU',
                                    'description' => 'Shipment picked up',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $shipment = $parser->parse()[0];

        self::assertSame(PickupStatus::Collected, $shipment->getPickupStatus());
        self::assertCount(1, $shipment->pieces);
        self::assertSame(1, $shipment->pieces[0]->number);
        self::assertSame('JD014600012766015192', $shipment->pieces[0]->trackingNumber);
    }

    /**
     * Parcels handed in at a service point move without a pickup scan — they
     * are in the network, which is not the same as a confirmed collection.
     */
    public function testScansWithoutAPickupEventAreReportedSeparately(): void
    {
        $parser = new TrackingResponseParser([
            'shipments' => [
                [
                    'shipmentTrackingNumber' => '8339307760',
                    'status' => 'Success',
                    'events' => [
                        [
                            'date' => '2026-08-04',
                            'time' => '16:41:00',
                            'typeCode' => 'PL',
                            'description' => 'Processed at KEL - Neumuenster-DE',
                        ],
                    ],
                ],
            ],
        ]);

        $shipment = $parser->parse()[0];

        self::assertSame(PickupStatus::Scanned, $shipment->getPickupStatus());
        self::assertTrue($shipment->getPickupStatus()->hasEnteredNetwork());
        self::assertTrue($shipment->hasAnyScan());
        self::assertNull($shipment->getPickupEvent());
    }

    public function testMissingPiecesKeyLeavesTheShipmentUsable(): void
    {
        $parser = new TrackingResponseParser([
            'shipments' => [
                ['shipmentTrackingNumber' => '8339307760', 'status' => 'Success'],
            ],
        ]);

        $shipment = $parser->parse()[0];

        self::assertSame([], $shipment->pieces);
        self::assertSame([], $shipment->getAllEvents());
        self::assertSame(PickupStatus::NotCollected, $shipment->getPickupStatus());
    }

    private function parseFixture(string $path): TrackedShipment
    {
        $shipments = (new TrackingResponseParser(self::loadJsonFixture($path)))->parse();
        self::assertCount(1, $shipments);

        return $shipments[0];
    }
}
