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

/**
 * Orders API resource for Shipway v2 API
 */
class Orders extends AbstractResource
{
    public function __construct(HttpClient $httpClient)
    {
        parent::__construct($httpClient, 'api');
    }

    /**
     * Push/Create a new order (Shipment Booking)
     * POST https://app.shipway.com/api/v2orders
     * 
     * @param array|Order $orderData Order data or Order object
     * @return OrderResponse API response
     */
    public function create($orderData): OrderResponse
    {
        if ($orderData instanceof Order) {
            $data = $orderData->toArray();
        } else {
            $data = $orderData;
        }

        $this->validateOrderData($data);
        $response = $this->post($data, API::PUSH_ORDER);

        return OrderResponse::fromArray($response);
    }


    /**
     * Handles order push with label generation.
     *
     * Includes courier selection, warehouse selection,
     * and return warehouse assignment for the order.
     * @param array|Order $orderData Order data or Order object
     * @return OrderResponse API response
     * 
     * @property int|null $carrier_id         Selected courier/carrier ID.
     * @property int|null $warehouse_id       Source warehouse ID.
     * @property int|null $return_warehouse_id Return warehouse ID.
     */
    public function createWithLabel(array|Order $orderData): OrderResponse
    {
        $data = $orderData instanceof Order
            ? $orderData->toArray()
            : $orderData;

        $response = $this->post($data, API::PUSH_ORDER);

        return OrderResponse::fromArray($response);
    }



    /**
     * Get orders
     * 
     * @param GetOrdersRequest $request The request object containing order ID
     * @return GetOrdersResponse Order data
     */
    public function getOrders(GetOrdersRequest $request): GetOrdersResponse
    {
        $this->resourcePath = API::GET_ORDER;

        $response = $this->get("", $request->toArray());

        return GetOrdersResponse::fromArray($response);
    }

    /**
     * Create Manifest for multiple orders
     * @param ManifestRequest $orderIds
     * @return ManifestResponse
     */
    public function createManifest(ManifestRequest $orderIds): ManifestResponse
    {
        $this->resourcePath = API::MANIFEST;

        $response = $this->post($orderIds->toArray(), '');

        return ManifestResponse::fromArray($response);
    }

    public function onHoldOrders(ManifestRequest $orderIds): OrderOperationResponse
    {
        $this->resourcePath = API::ONHOLD_ORDER;

        $response = $this->post($orderIds->toArray(), '');

        return OrderOperationResponse::fromArray($response);
    }

    public function cancelOrders(ManifestRequest $orderIds): OrderOperationResponse
    {
        $this->resourcePath = API::CANCEL_ORDER;

        $response = $this->post($orderIds->toArray(), '');

        return OrderOperationResponse::fromArray($response);
    }

    public function cancelShipment(array $awbNumber): ShipmentCancelResponse
    {
        $this->resourcePath = API::CANCEL_SHIPMENT;

        $response = $this->post(['awb_number' => $awbNumber], '');

        return ShipmentCancelResponse::fromArray($response);
    }

    /**
     * Track shipment by AWB number
     */
    public function track(string $awbNumber, int $trackingHistory = 0): TrackingResponse
    {
        $response = $this->get(API::TRACKING, array_filter([
            'awb'              => $awbNumber,
            'tracking_history' => $trackingHistory,
        ]));

        return TrackingResponse::fromArray($response);
    }

    /**
     * Track shipment by internal order ID (as registered in Shipway)
     */
    public function trackByOrderId(string $orderId, int $trackingHistory = 0): TrackingResponse
    {
        $response = $this->get(API::TRACKING, array_filter([
            'order_id'         => $orderId,
            'tracking_history' => $trackingHistory,
        ]));

        return TrackingResponse::fromArray($response);
    }


    /**
     * Validate order data before sending to API
     * 
     * @param array $data Order data
     * @throws ValidationException
     */
    private function validateOrderData(array $data): void
    {
        // Update validation based on actual Shipway API requirements
        $required = [
            'order_id',
            'products',
            'payment_type',
            'shipping_country',    // Required according to table
            'shipping_phone',      // Required according to table
            'shipping_zipcode',    // Required according to table
        ];

        $missing = [];

        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $missing[] = $field;
            }
        }

        if (!empty($missing)) {
            throw new ValidationException(
                'Missing required fields: ' . implode(', ', $missing),
                422,
                ['missing_fields' => $missing]
            );
        }

        // Validate products
        if (!isset($data['products']) || !is_array($data['products']) || empty($data['products'])) {
            throw new ValidationException('At least one product is required', 422);
        }

        // Validate payment type
        $validPaymentTypes = ['P', 'C']; // P = Prepaid, C = COD
        if (!in_array($data['payment_type'], $validPaymentTypes)) {
            throw new ValidationException(
                'Invalid payment_type. Must be one of: ' . implode(', ', $validPaymentTypes),
                422
            );
        }

        // Validate products structure
        foreach ($data['products'] as $index => $product) {
            if (!isset($product['product']) || empty($product['product'])) {
                throw new ValidationException("Product name is required for product at index {$index}", 422);
            }
            if (!isset($product['price']) || empty($product['price'])) {
                throw new ValidationException("Product price is required for product at index {$index}", 422);
            }
        }
    }
}