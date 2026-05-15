<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\AwbResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderResponse;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class OrderResponseTest extends TestCase
{
    public function testFromArraySuccess(): void
    {
        $data = [
            'success' => true,
            'message' => 'Order has been added successfully.',
            'awb_response' => [
                'success'      => true,
                'message'      => 'AWB No. assigned Successfully',
                'AWB'          => '1333110020164',
                'carrier_id'   => '3411',
                'shipping_url' => 'https://app.shipway.com/shipping_labels/label.pdf',
            ],
        ];

        $response = OrderResponse::fromArray($data);

        $this->assertTrue($response->success);
        $this->assertSame('Order has been added successfully.', $response->message);
        $this->assertInstanceOf(AwbResponse::class, $response->awbResponse);
        $this->assertSame('1333110020164', $response->getAwbNumber());
        $this->assertSame('https://app.shipway.com/shipping_labels/label.pdf', $response->getShippingLabelUrl());
        $this->assertTrue($response->isAwbAssigned());
    }

    public function testFromArrayFailure(): void
    {
        $data = [
            'success' => false,
            'message' => 'Duplicate order ID.',
        ];

        $response = OrderResponse::fromArray($data);

        $this->assertFalse($response->success);
        $this->assertNull($response->awbResponse);
        $this->assertNull($response->getAwbNumber());
        $this->assertFalse($response->isAwbAssigned());
    }

    public function testToArrayRoundTrip(): void
    {
        $data = [
            'success' => true,
            'message' => 'OK',
            'awb_response' => [
                'success'      => true,
                'message'      => 'Assigned',
                'AWB'          => 'TEST123',
                'carrier_id'   => '1',
                'shipping_url' => 'http://label.url',
            ],
        ];

        $response = OrderResponse::fromArray($data);
        $array    = $response->toArray();

        $this->assertTrue($array['success']);
        $this->assertSame('TEST123', $array['awb_response']['awb']);
    }
}
