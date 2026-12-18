<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\TrackingResponse;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class TrackingResponseTest extends TestCase
{
    private function trackingPayload(): array
    {
        return [
            'success' => true,
            'message' => 'Tracking details fetched',
            'data'    => [
                [
                    'awb'              => '1333110020164',
                    'tracking_details' => [
                        'shipment_status'  => 'DEL',
                        'track_url'        => 'https://track.shipway.com/order/1333110020164',
                        'shipment_details' => [
                            [
                                'courier_id'     => '3411',
                                'courier_name'   => 'Bluedart',
                                'order_id'       => 'ORD-001',
                                'pickup_date'    => '2024-05-01',
                                'delivered_date' => '2024-05-03',
                                'weight'         => '0.5',
                                'packages'       => 1,
                                'current_status' => 'Delivered',
                                'destination'    => 'Mumbai',
                                'consignee_name' => 'Ravi Kumar',
                                'origin'         => 'Delhi',
                            ],
                        ],
                        'tracking_history' => [
                            [
                                'status'    => 'Delivered',
                                'location'  => 'Mumbai',
                                'timestamp' => '2024-05-03 14:30:00',
                                'remarks'   => 'Delivered to customer',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function testFromArrayFlattensFirstShipment(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());

        $this->assertTrue($response->success);
        $this->assertSame('1333110020164', $response->awb_number);
        $this->assertSame('DEL', $response->current_status);
        $this->assertSame('https://track.shipway.com/order/1333110020164', $response->carrier_tracking_url);
    }

    public function testShipmentDetailsAreHydrated(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());

        $this->assertSame('Bluedart', $response->carrier_name);
        $this->assertSame('ORD-001', $response->order_id);
        $this->assertSame('Mumbai', $response->destination);
        $this->assertSame('2024-05-03', $response->delivered_date);
    }

    public function testTrackingHistoryIsHydrated(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());

        $this->assertCount(1, $response->shipment_track);
        $this->assertSame('Delivered', $response->shipment_track[0]->activity);
        $this->assertSame('Mumbai', $response->shipment_track[0]->location);
    }

    public function testEmptyDataArray(): void
    {
        $response = TrackingResponse::fromArray(['success' => false, 'message' => 'Not found', 'data' => []]);

        $this->assertFalse($response->success);
        $this->assertSame('Not found', $response->message);
        $this->assertEmpty($response->shipment_track);
    }

    public function testPerAwbErrorEntry(): void
    {
        $response = TrackingResponse::fromArray([['awb' => 'X1', 'error' => ['AWB not found']]]);

        $this->assertFalse($response->success);
        $this->assertSame('X1', $response->awb_number);
        $this->assertSame('AWB not found', $response->message);
    }

    public function testTrackingDetailsAsStringIsTreatedAsError(): void
    {
        $response = TrackingResponse::fromArray([['awb' => 123, 'tracking_details' => 'No scans yet']]);

        $this->assertFalse($response->success);
        $this->assertSame('123', $response->awb_number);
        $this->assertSame('No scans yet', $response->message);
    }

    public function testNonArrayShipmentEntryDoesNotCrash(): void
    {
        $response = TrackingResponse::fromArray(['not-an-object']);

        $this->assertFalse($response->success);
        $this->assertNull($response->awb_number);
    }
}
