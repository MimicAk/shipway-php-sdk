<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\TrackingResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Tracking\ShipmentTrackingResponse;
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

    public function testFromArrayHydratesShipments(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());

        $this->assertTrue($response->success);
        $this->assertCount(1, $response->shipments);
        $this->assertInstanceOf(ShipmentTrackingResponse::class, $response->shipments[0]);
    }

    public function testTrackingDetailsArePopulated(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());
        $shipment = $response->shipments[0];

        $this->assertSame('1333110020164', $shipment->awb);
        $this->assertSame('DEL', $shipment->tracking_details->shipment_status);
        $this->assertCount(1, $shipment->tracking_details->shipment_details);
        $this->assertCount(1, $shipment->tracking_details->tracking_history);
    }

    public function testShipmentDetailsAreHydrated(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());
        $detail   = $response->shipments[0]->tracking_details->shipment_details[0];

        $this->assertSame('Bluedart', $detail->courier_name);
        $this->assertSame('ORD-001', $detail->order_id);
        $this->assertSame('Delivered', $detail->current_status);
    }

    public function testTrackingHistoryIsHydrated(): void
    {
        $response = TrackingResponse::fromArray($this->trackingPayload());
        $history  = $response->shipments[0]->tracking_details->tracking_history[0];

        $this->assertSame('Delivered', $history->status);
        $this->assertSame('Mumbai', $history->location);
    }

    public function testEmptyDataArray(): void
    {
        $response = TrackingResponse::fromArray(['success' => false, 'message' => 'Not found', 'data' => []]);

        $this->assertFalse($response->success);
        $this->assertEmpty($response->shipments);
    }
}
