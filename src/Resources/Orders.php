<?php

namespace MimicAk\ShipwayPhpSdk\Resources;

use MimicAk\ShipwayPhpSdk\Client\HttpClient;
use MimicAk\ShipwayPhpSdk\Config\API;
use MimicAk\ShipwayPhpSdk\Models\Order;
use MimicAk\ShipwayPhpSdk\Exceptions\ValidationException;
use MimicAk\ShipwayPhpSdk\Models\Request\ShipmentBooking\GetOrdersRequest;
use MimicAk\ShipwayPhpSdk\Models\Request\ShipmentBooking\ManifestRequest;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\GetOrdersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ManifestResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderOperationResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\ShipmentCancelResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\TrackingResponse;

class Orders extends AbstractResource
{
    public function __construct(HttpClient $httpClient)
    {
        parent::__construct($httpClient, 'api');
    }

    /**
     * Create (push) a new order — Shipway auto-assigns carrier.
     *
     * POST https://app.shipway.com/api/v2orders
     *
     * @param array|Order $orderData
     * @return OrderResponse
     */
    public function create(array|Order $orderData): OrderResponse
    {
        $data = $orderData instanceof Order ? $orderData->toArray() : $orderData;
        $this->validateOrderData($data);
        $response = $this->post($data, API::PUSH_ORDER);
        return OrderResponse::fromArray($response);
    }

    /**
     * Create order and generate shipping label with explicit carrier/warehouse.
     *
     * Supply carrier_id, warehouse_id, and optionally return_warehouse_id in the data.
     *
     * @param array|Order $orderData
     * @return OrderResponse
     */
    public function createWithLabel(array|Order $orderData): OrderResponse
    {
        $data = $orderData instanceof Order ? $orderData->toArray() : $orderData;
        $this->validateOrderData($data);
        $response = $this->post($data, API::PUSH_ORDER);
        return OrderResponse::fromArray($response);
    }

    /**
     * Fetch orders with optional filters.
     *
     * GET https://app.shipway.com/api/getorders
     *
     * @param GetOrdersRequest $request
     * @return GetOrdersResponse
     */
    public function getOrders(GetOrdersRequest $request): GetOrdersResponse
    {
        $this->resourcePath = API::GET_ORDER;
        $response = $this->get('', $request->toArray());
        return GetOrdersResponse::fromArray($response);
    }

    /**
     * Create a manifest for one or more orders.
     *
     * POST https://app.shipway.com/api/Createmanifest
     *
     * @param ManifestRequest $request
     * @return ManifestResponse
     */
    public function createManifest(ManifestRequest $request): ManifestResponse
    {
        $this->resourcePath = API::MANIFEST;
        $response = $this->post($request->toArray(), '');
        return ManifestResponse::fromArray($response);
    }

    /**
     * Put orders on hold.
     *
     * POST https://app.shipway.com/api/Onholdorders
     *
     * @param ManifestRequest $request
     * @return OrderOperationResponse
     */
    public function onHoldOrders(ManifestRequest $request): OrderOperationResponse
    {
        $this->resourcePath = API::ONHOLD_ORDER;
        $response = $this->post($request->toArray(), '');
        return OrderOperationResponse::fromArray($response);
    }

    /**
     * Cancel orders (before shipment booking).
     *
     * POST https://app.shipway.com/api/Cancelorders
     *
     * @param ManifestRequest $request
     * @return OrderOperationResponse
     */
    public function cancelOrders(ManifestRequest $request): OrderOperationResponse
    {
        $this->resourcePath = API::CANCEL_ORDER;
        $response = $this->post($request->toArray(), '');
        return OrderOperationResponse::fromArray($response);
    }

    /**
     * Cancel a booked shipment by AWB number(s).
     *
     * POST https://app.shipway.com/api/Cancel
     *
     * @param string|string[] $awbNumbers Single AWB or array of AWBs
     * @return ShipmentCancelResponse
     */
    public function cancelShipment(string|array $awbNumbers): ShipmentCancelResponse
    {
        $this->resourcePath = API::CANCEL_SHIPMENT;
        $awb = is_string($awbNumbers) ? [$awbNumbers] : $awbNumbers;
        $response = $this->post(['awb_number' => $awb], '');
        return ShipmentCancelResponse::fromArray($response);
    }

    /**
     * Track a shipment by AWB number.
     *
     * GET https://app.shipway.com/api/tracking
     *
     * @param string $awbNumber
     * @param int    $trackingHistory 1 to include full scan history
     * @return TrackingResponse
     */
    public function track(string|array $awbNumbers, int $trackingHistory = 1): TrackingResponse
    {
        // Shipway expects the `awb_numbers` query param (plural); multiple AWBs
        // are comma-separated.
        $awb = is_array($awbNumbers) ? implode(',', $awbNumbers) : $awbNumbers;

        $this->resourcePath = 'api';
        $response = $this->get(API::TRACKING, [
            'awb_numbers'      => $awb,
            'tracking_history' => $trackingHistory,
        ]);

        return TrackingResponse::fromArray($response);
    }

    /**
     * Track a shipment by the merchant's own order ID.
     *
     * NOTE: Shipway's /api/tracking endpoint only accepts `awb_numbers`; it does
     * not support lookups by merchant order_id. Resolve the AWB first, then call
     * track(). This method is kept for API compatibility but is unsupported.
     *
     * @param string $orderId
     * @param int    $trackingHistory 1 to include full scan history
     * @return TrackingResponse
     * @throws ValidationException
     */
    public function trackByOrderId(string $orderId, int $trackingHistory = 1): TrackingResponse
    {
        throw new ValidationException(
            'Tracking by order_id is not supported by the Shipway tracking endpoint; track by AWB instead.',
            422
        );
    }

    private function validateOrderData(array $data): void
    {
        $required = [
            'order_id',
            'products',
            'payment_type',
            'shipping_country',
            'shipping_phone',
            'shipping_zipcode',
        ];

        $missing = array_filter($required, fn($f) => empty($data[$f]));

        if (!empty($missing)) {
            throw new ValidationException(
                'Missing required fields: ' . implode(', ', array_values($missing)),
                422,
                ['missing_fields' => array_values($missing)]
            );
        }

        if (!is_array($data['products']) || empty($data['products'])) {
            throw new ValidationException('At least one product is required', 422);
        }

        if (!in_array($data['payment_type'], ['P', 'C'])) {
            throw new ValidationException('Invalid payment_type. Must be P (prepaid) or C (COD)', 422);
        }

        foreach ($data['products'] as $i => $product) {
            if (empty($product['product'])) {
                throw new ValidationException("Product name is required for product at index {$i}", 422);
            }
            if (empty($product['price'])) {
                throw new ValidationException("Product price is required for product at index {$i}", 422);
            }
        }
    }
}
