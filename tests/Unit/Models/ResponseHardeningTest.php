<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use GuzzleHttp\Psr7\Response;
use MimicAk\ShipwayPhpSdk\Client\ResponseHandler;
use MimicAk\ShipwayPhpSdk\Models\OrderListItem;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarrierRatesResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarriersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\PincodeAvailabilityResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\GetOrdersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ManifestResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderOperationResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ShipmentCancelResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Tracking\ShipmentTrackingResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Warehouses\CreateWarehouseResponse;
use MimicAk\ShipwayPhpSdk\Support\Payload;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

/**
 * Shipway returns strings, nulls and objects interchangeably for many fields.
 * None of these payloads may cause a TypeError while hydrating.
 */
class ResponseHardeningTest extends TestCase
{
    public function testCarrierListWithStringMessageBecomesError(): void
    {
        $carriers = GetCarriersResponse::fromArray(['success' => false, 'message' => 'Invalid credentials']);
        $pincode  = PincodeAvailabilityResponse::fromArray(['success' => false, 'message' => 'Pincode not serviceable']);

        $this->assertSame([], $carriers->carriers);
        $this->assertSame('Invalid credentials', $carriers->error);
        $this->assertSame([], $pincode->carriers);
        $this->assertSame('Pincode not serviceable', $pincode->error);
    }

    public function testCarrierListSkipsNonArrayItems(): void
    {
        $carriers = GetCarriersResponse::fromArray([
            'success' => true,
            'message' => [['id' => '1', 'name' => 'DTDC'], 'junk', null],
        ]);

        $this->assertCount(1, $carriers->carriers);
        $this->assertSame('DTDC', $carriers->carriers[0]->name);
    }

    public function testCarrierRatesWithStringRateCard(): void
    {
        $rates = GetCarrierRatesResponse::fromArray(['success' => 'success', 'rate_card' => 'No rates found']);

        $this->assertTrue($rates->success);
        $this->assertSame([], $rates->carriers);
    }

    public function testGetOrdersWithStringMessageAndArrayError(): void
    {
        $response = GetOrdersResponse::fromArray(['success' => false, 'message' => 'No orders found']);
        $this->assertSame('No orders found', $response->error);
        $this->assertSame([], $response->getOrders());

        $response = GetOrdersResponse::fromArray(['success' => false, 'error' => ['Invalid date range']]);
        $this->assertSame('Invalid date range', $response->error);
    }

    public function testOrderListItemWithStringAddressesAndScans(): void
    {
        $item = OrderListItem::fromArray([
            'order_id'             => 'ORD-1',
            'pickup_address'       => 'N/A',
            'return_address'       => null,
            'shipment_status_scan' => 'none',
            'products'             => [['product' => 'Saree'], 'bad'],
        ]);

        $this->assertNull($item->pickup_address);
        $this->assertNull($item->return_address);
        $this->assertSame([], $item->shipment_status_scan);
        $this->assertCount(1, $item->products);
    }

    public function testOrderOperationWithRequestLevelError(): void
    {
        $response = OrderOperationResponse::fromArray(['success' => false, 'message' => 'Invalid order ids']);

        $this->assertCount(1, $response->responses);
        $this->assertFalse($response->isAllSuccessful());
        $this->assertSame('Invalid order ids', $response->responses[0]->message);
    }

    public function testOrderOperationListSkipsScalars(): void
    {
        $response = OrderOperationResponse::fromArray([
            ['order_id' => 101, 'success' => true, 'message' => ['Done']],
            'garbage',
        ]);

        $this->assertCount(1, $response->responses);
        $this->assertSame('101', $response->responses[0]->order_id);
        $this->assertSame('Done', $response->responses[0]->message);
    }

    public function testManifestWithLooseShapes(): void
    {
        $response = ManifestResponse::fromArray([
            'success'        => false,
            'order ids'      => 'TEST123',
            'message'        => ['Order ids not found'],
            'manifest ids'   => [685798, 685799],
            'error_response' => 'Something failed',
        ]);

        $this->assertFalse($response->status);
        $this->assertSame(['TEST123'], $response->order_ids);
        $this->assertSame('Order ids not found', $response->message);
        $this->assertSame('685798,685799', $response->manifest_ids);
        $this->assertSame(['Something failed'], $response->error_response);
    }

    public function testShipmentCancelWithListsAndErrorFlag(): void
    {
        $response = ShipmentCancelResponse::fromArray([
            'error'                             => true,
            'message'                           => 'Some shipments could not be cancelled',
            'shipment_success_tracking_numbers' => ['111', '222'],
            'shipment_failed_tracking_numbers'  => null,
        ]);

        $this->assertTrue($response->error);
        $this->assertFalse($response->success);
        $this->assertSame('111,222', $response->shipment_success_tracking_numbers);
        $this->assertSame('', $response->shipment_failed_tracking_numbers);
    }

    public function testCreateWarehouseWithArrayMessage(): void
    {
        $response = CreateWarehouseResponse::fromArray([
            'success'      => false,
            'message'      => ['pincode' => ['Invalid pincode']],
            'warehouse_id' => '',
        ]);

        $this->assertSame('Invalid pincode', $response->message);
        $this->assertNull($response->warehouseId);
    }

    public function testShipmentTrackingResponseWithMissingFields(): void
    {
        $response = ShipmentTrackingResponse::fromArray(['awb' => 'AWB1', 'tracking_details' => 'pending']);

        $this->assertSame('AWB1', $response->awb);
        $this->assertSame('', $response->tracking_details->shipment_status);
        $this->assertSame([], $response->tracking_details->shipment_details);
    }

    public function testResponseHandlerWrapsBareJsonString(): void
    {
        $data = (new ResponseHandler())->handle(new Response(200, [], '"Invalid credentials"'));

        $this->assertSame(['success' => true, 'message' => 'Invalid credentials'], $data);

        $data = (new ResponseHandler())->handle(new Response(200, [], 'false'));
        $this->assertFalse($data['success']);
    }

    public function testPayloadHelpers(): void
    {
        $this->assertNull(Payload::stringOrNull(''));
        $this->assertNull(Payload::stringOrNull(['x']));
        $this->assertSame('12', Payload::stringOrNull(12));
        $this->assertSame('a; b', Payload::message(['a', ['b', 'a']]));
        $this->assertSame('', Payload::message(true));
        $this->assertTrue(Payload::bool('success'));
        $this->assertFalse(Payload::bool('false'));
        $this->assertFalse(Payload::bool(null));
        $this->assertTrue(Payload::bool(null, true));
    }
}
