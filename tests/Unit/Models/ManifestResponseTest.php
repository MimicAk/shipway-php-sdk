<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ManifestResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderOperationResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ShipmentCancelResponse;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class ManifestResponseTest extends TestCase
{
    public function testManifestResponseSuccess(): void
    {
        $data = [
            'status'         => true,
            'message'        => 'Manifest created successfully.',
            'manifest ids'   => '685798',
            'error_response' => [],
        ];

        $response = ManifestResponse::fromArray($data);

        $this->assertTrue($response->status);
        $this->assertSame('685798', $response->manifest_ids);
        $this->assertSame('Manifest created successfully.', $response->message);
    }

    public function testManifestResponseFailure(): void
    {
        $data = [
            'order ids' => ['TEST123', 'test2'],
            'error'     => true,
            'success'   => false,
            'message'   => 'Order ids not found',
        ];

        $response = ManifestResponse::fromArray($data);

        $this->assertFalse($response->status);
        $this->assertSame(['TEST123', 'test2'], $response->order_ids);
    }

    public function testOrderOperationResponse(): void
    {
        $data = [
            ['order_id' => 'ORD-001', 'success' => true,  'error' => false, 'message' => 'OK'],
            ['order_id' => 'ORD-002', 'success' => false, 'error' => true,  'message' => 'Not found'],
        ];

        $response = OrderOperationResponse::fromArray($data);

        $this->assertSame(2, count($response->responses));
        $this->assertSame(1, $response->success_count);
        $this->assertSame(1, $response->failure_count);
        $this->assertFalse($response->overall_success);
        $this->assertTrue($response->hasFailures());
        $this->assertFalse($response->isAllSuccessful());

        $summary = $response->getSummary();
        $this->assertSame(50.0, $summary['success_rate']);
    }

    public function testOrderOperationResponseAllSuccess(): void
    {
        $data = [
            ['order_id' => 'ORD-001', 'success' => true, 'error' => false, 'message' => 'OK'],
            ['order_id' => 'ORD-002', 'success' => true, 'error' => false, 'message' => 'OK'],
        ];

        $response = OrderOperationResponse::fromArray($data);

        $this->assertTrue($response->isAllSuccessful());
        $this->assertFalse($response->hasFailures());
    }

    public function testShipmentCancelResponse(): void
    {
        $data = [
            'error'                              => false,
            'success'                            => true,
            'message'                            => 'Cancelled successfully.',
            'invalid_tracking_numbers'           => '',
            'shipment_success_tracking_numbers'  => '81126908074',
            'shipment_failed_tracking_numbers'   => '',
        ];

        $response = ShipmentCancelResponse::fromArray($data);

        $this->assertTrue($response->success);
        $this->assertSame('81126908074', $response->shipment_success_tracking_numbers);
        $this->assertSame('', $response->shipment_failed_tracking_numbers);
    }
}
