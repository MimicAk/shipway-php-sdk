<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Resources;

use MimicAk\ShipwayPhpSdk\Exceptions\ValidationException;
use MimicAk\ShipwayPhpSdk\Models\Order;
use MimicAk\ShipwayPhpSdk\Models\Product;
use MimicAk\ShipwayPhpSdk\Models\Request\ShipmentBooking\GetOrdersRequest;
use MimicAk\ShipwayPhpSdk\Models\Request\ShipmentBooking\ManifestRequest;
use MimicAk\ShipwayPhpSdk\Models\Request\ShipmentBooking\ShipmentStatus;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\GetOrdersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ManifestResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderOperationResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ShipmentCancelResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\TrackingResponse;
use MimicAk\ShipwayPhpSdk\Resources\Orders;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class OrdersTest extends TestCase
{
    private function makeOrderData(): array
    {
        return [
            'order_id'           => 'ORD-001',
            'products'           => [['product' => 'Widget', 'price' => '100']],
            'payment_type'       => 'P',
            'order_total'        => '100',
            'email'              => 'test@example.com',
            'billing_address'    => '1 Street',
            'billing_city'       => 'Mumbai',
            'billing_state'      => 'MH',
            'billing_country'    => 'India',
            'billing_firstname'  => 'Test',
            'billing_lastname'   => 'User',
            'billing_phone'      => '9000000000',
            'billing_zipcode'    => '400001',
            'shipping_address'   => '1 Street',
            'shipping_city'      => 'Mumbai',
            'shipping_state'     => 'MH',
            'shipping_country'   => 'India',
            'shipping_firstname' => 'Test',
            'shipping_lastname'  => 'User',
            'shipping_phone'     => '9000000000',
            'shipping_zipcode'   => '400001',
        ];
    }

    public function testCreateOrderReturnsOrderResponse(): void
    {
        $apiResponse = [
            'success' => true,
            'message' => 'Order has been added successfully.',
            'awb_response' => [
                'success'      => true,
                'message'      => 'AWB assigned',
                'AWB'          => 'AWB123',
                'carrier_id'   => '1',
                'shipping_url' => 'https://label.url',
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $response   = $orders->create($this->makeOrderData());

        $this->assertInstanceOf(OrderResponse::class, $response);
        $this->assertTrue($response->success);
        $this->assertSame('AWB123', $response->getAwbNumber());
    }

    public function testCreateWithLabelToleratesStringAwbResponse(): void
    {
        $apiResponse = [
            'success'      => true,
            'message'      => 'Order has been added successfully.',
            'awb_response' => 'Pincode not serviceable by DTDC',
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $response   = $orders->createWithLabel($this->makeOrderData());

        $this->assertInstanceOf(OrderResponse::class, $response);
        $this->assertFalse($response->isAwbAssigned());
        $this->assertSame('Pincode not serviceable by DTDC', $response->getErrorMessage());
    }

    public function testCreateThrowsValidationExceptionOnMissingFields(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Missing required fields');

        $httpClient = $this->makeHttpClient([]);
        $orders     = new Orders($httpClient);
        $orders->create(['order_id' => 'ORD-001']); // missing required fields
    }

    public function testCreateThrowsOnInvalidPaymentType(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid payment_type');

        $data                = $this->makeOrderData();
        $data['payment_type'] = 'X';

        $httpClient = $this->makeHttpClient([]);
        $orders     = new Orders($httpClient);
        $orders->create($data);
    }

    public function testCreateThrowsOnEmptyProducts(): void
    {
        $this->expectException(ValidationException::class);

        $data             = $this->makeOrderData();
        $data['products'] = [];

        $httpClient = $this->makeHttpClient([]);
        $orders     = new Orders($httpClient);
        $orders->create($data);
    }

    public function testCreateAcceptsOrderObject(): void
    {
        $apiResponse = ['success' => true, 'message' => 'OK'];
        $httpClient  = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders      = new Orders($httpClient);

        $product                    = new Product();
        $product->product           = 'Widget';
        $product->price             = '100';

        $order                      = new Order();
        $order->order_id            = 'ORD-001';
        $order->products            = [$product];
        $order->payment_type        = 'P';
        $order->order_total         = '100';
        $order->email               = 'test@example.com';
        $order->billing_address     = '1 St';
        $order->billing_city        = 'Delhi';
        $order->billing_state       = 'DL';
        $order->billing_country     = 'India';
        $order->billing_firstname   = 'A';
        $order->billing_lastname    = 'B';
        $order->billing_phone       = '9999999999';
        $order->billing_zipcode     = '110001';
        $order->shipping_address    = '1 St';
        $order->shipping_city       = 'Delhi';
        $order->shipping_state      = 'DL';
        $order->shipping_country    = 'India';
        $order->shipping_firstname  = 'A';
        $order->shipping_lastname   = 'B';
        $order->shipping_phone      = '9999999999';
        $order->shipping_zipcode    = '110001';

        $response = $orders->create($order);
        $this->assertInstanceOf(OrderResponse::class, $response);
    }

    public function testGetOrdersReturnsGetOrdersResponse(): void
    {
        $apiResponse = [
            'success' => 1,
            'error'   => '',
            'message' => [
                [
                    'order_id'          => 'ORD-001',
                    'tracking_number'   => 'AWB123',
                    'shipment_status'   => 'DEL',
                    'order_total'       => '100',
                    'shipping_cost'     => '0',
                    'other_charges'     => '0',
                    'discount'          => '0',
                    'payment_id'        => '',
                    'payment_method'    => 'P',
                    'b_firstname'       => 'Test',
                    'b_lastname'        => 'User',
                    'b_address'         => '1 St',
                    'b_address_2'       => '',
                    'b_city'            => 'Mumbai',
                    'b_country'         => 'India',
                    'b_state'           => 'MH',
                    'b_zipcode'         => '400001',
                    'b_phone'           => '9000000000',
                    's_firstname'       => 'Test',
                    's_lastname'        => 'User',
                    's_address'         => '1 St',
                    's_address_2'       => '',
                    's_city'            => 'Mumbai',
                    's_state'           => 'MH',
                    's_country'         => 'India',
                    's_zipcode'         => '400001',
                    's_phone'           => '9000000000',
                    'weight'            => '0.5',
                    'box_length'        => '20',
                    'box_breadth'       => '15',
                    'box_height'        => '10',
                    'email'             => 'test@example.com',
                    'status'            => 'G',
                    'invoice_number'    => 'INV-001',
                    'name'              => 'Bluedart',
                    'carrier_title'     => 'Bluedart Test',
                    'shipment_status_name' => 'Delivered',
                    'order_date'        => '2024-05-01',
                    'ezyslip_order_id'  => '',
                    'products'          => [],
                    'order_tags'        => [],
                    'shipment_status_scan' => [],
                ],
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $request    = new GetOrdersRequest();
        $response   = $orders->getOrders($request);

        $this->assertInstanceOf(GetOrdersResponse::class, $response);
        $this->assertTrue($response->isSuccess());
        $this->assertCount(1, $response->getOrders());
        $this->assertSame('ORD-001', $response->getOrders()[0]->order_id);
    }

    public function testCreateManifestReturnsManifestResponse(): void
    {
        $apiResponse = [
            'status'         => true,
            'message'        => 'Manifest created successfully.',
            'manifest ids'   => '685798',
            'error_response' => [],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $request    = new ManifestRequest(['ORD-001', 'ORD-002']);
        $response   = $orders->createManifest($request);

        $this->assertInstanceOf(ManifestResponse::class, $response);
        $this->assertTrue($response->status);
        $this->assertSame('685798', $response->manifest_ids);
    }

    public function testOnHoldOrdersReturnsOperationResponse(): void
    {
        $apiResponse = [
            ['order_id' => 'ORD-001', 'success' => true, 'error' => false, 'message' => 'On hold'],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $request    = new ManifestRequest(['ORD-001']);
        $response   = $orders->onHoldOrders($request);

        $this->assertInstanceOf(OrderOperationResponse::class, $response);
        $this->assertTrue($response->isAllSuccessful());
    }

    public function testCancelOrdersReturnsOperationResponse(): void
    {
        $apiResponse = [
            ['order_id' => 'ORD-001', 'success' => true, 'error' => false, 'message' => 'Cancelled'],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $request    = new ManifestRequest(['ORD-001']);
        $response   = $orders->cancelOrders($request);

        $this->assertInstanceOf(OrderOperationResponse::class, $response);
    }

    public function testCancelShipmentReturnsShipmentCancelResponse(): void
    {
        $apiResponse = [
            'error'                             => false,
            'success'                           => true,
            'message'                           => 'Cancelled',
            'invalid_tracking_numbers'          => '',
            'shipment_success_tracking_numbers' => 'AWB123',
            'shipment_failed_tracking_numbers'  => '',
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $response   = $orders->cancelShipment('AWB123');

        $this->assertInstanceOf(ShipmentCancelResponse::class, $response);
        $this->assertTrue($response->success);
        $this->assertSame('AWB123', $response->shipment_success_tracking_numbers);
    }

    public function testCancelShipmentAcceptsArray(): void
    {
        $apiResponse = [
            'error'                             => false,
            'success'                           => true,
            'message'                           => 'Cancelled',
            'invalid_tracking_numbers'          => '',
            'shipment_success_tracking_numbers' => 'AWB123,AWB456',
            'shipment_failed_tracking_numbers'  => '',
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $response   = $orders->cancelShipment(['AWB123', 'AWB456']);

        $this->assertTrue($response->success);
    }

    public function testTrackReturnsTrackingResponse(): void
    {
        $apiResponse = [
            'success' => true,
            'message' => 'OK',
            'data'    => [
                [
                    'awb'              => 'AWB123',
                    'tracking_details' => [
                        'shipment_status'  => 'DEL',
                        'track_url'        => 'https://track.url',
                        'shipment_details' => [],
                        'tracking_history' => [],
                    ],
                ],
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $orders     = new Orders($httpClient);
        $response   = $orders->track('AWB123');

        $this->assertInstanceOf(TrackingResponse::class, $response);
        $this->assertTrue($response->success);
        $this->assertSame('AWB123', $response->awb_number);
        $this->assertSame('DEL', $response->current_status);
        $this->assertSame('https://track.url', $response->carrier_tracking_url);
    }

    public function testTrackByOrderIdIsUnsupported(): void
    {
        $orders = new Orders($this->makeHttpClient([]));

        $this->expectException(ValidationException::class);
        $orders->trackByOrderId('ORD-001');
    }

    public function testGetOrdersRequestFilterFields(): void
    {
        $request                  = new GetOrdersRequest();
        $request->date_from       = '2024-05-01';
        $request->date_to         = '2024-05-31';
        $request->page            = 2;
        $request->shipment_status = ShipmentStatus::STATUS_DELIVERED;

        $array = $request->toArray();

        $this->assertSame('2024-05-01', $array['date_from']);
        $this->assertSame('DEL', $array['shipment_status']);
        $this->assertSame(2, $array['page']);
    }
}
