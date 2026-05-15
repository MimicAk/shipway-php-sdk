<?php

namespace MimicAk\ShipwayPhpSdk\Resources;

use MimicAk\ShipwayPhpSdk\Client\HttpClient;
use MimicAk\ShipwayPhpSdk\Config\API;
use MimicAk\ShipwayPhpSdk\Models\Request\Carriers\GetCarrierRates;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarrierRatesResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarriersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\PincodeAvailabilityResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\TrackingResponse;

class Courier extends AbstractResource
{
    public function __construct(HttpClient $httpClient)
    {
        parent::__construct($httpClient, 'api');
    }

    /**
     * Get list of all available couriers configured in your Shipway account.
     *
     * GET https://app.shipway.com/api/getcarrier
     *
     * @return GetCarriersResponse
     */
    public function list(): GetCarriersResponse
    {
        $this->resourcePath = API::GET_CARRIERS;
        $response = $this->get('', []);
        return GetCarriersResponse::fromArray($response);
    }

    /**
     * Check which couriers service a given pincode.
     *
     * GET https://app.shipway.com/api/pincodeserviceable
     *
     * @param string $pincode      Destination pincode
     * @param string $paymentType  'C' for COD, 'P' for prepaid, or '' for both
     * @return PincodeAvailabilityResponse
     */
    public function getPincodeAvailability(string $pincode, string $paymentType = ''): PincodeAvailabilityResponse
    {
        $this->resourcePath = 'api';
        $query = array_filter(['pincode' => $pincode, 'payment_type' => $paymentType]);
        $response = $this->get(API::PINCODE_SERVICEABILITY, $query);
        return PincodeAvailabilityResponse::fromArray($response);
    }

    /**
     * Get carrier rate cards for a given route and package dimensions.
     *
     * GET https://app.shipway.com/api/getshipwaycarrierrates
     *
     * @param GetCarrierRates $data
     * @return GetCarrierRatesResponse
     */
    public function getCarrierRates(GetCarrierRates $data): GetCarrierRatesResponse
    {
        $this->resourcePath = 'api';
        $response = $this->get(API::SHIPWAY_CARRIER_RATES, $data->toArray());
        return GetCarrierRatesResponse::fromArray($response);
    }

    /**
     * Track a shipment by AWB number via the courier tracking endpoint.
     *
     * GET https://app.shipway.com/api/tracking
     *
     * @param string $awbNumber       AWB number to track
     * @param int    $trackingHistory 1 to include full scan history
     * @return TrackingResponse
     */
    public function trackShipment(string $awbNumber, int $trackingHistory = 0): TrackingResponse
    {
        $this->resourcePath = 'api';
        $response = $this->get(API::TRACKING, array_filter([
            'awb'              => $awbNumber,
            'tracking_history' => $trackingHistory,
        ]));
        return TrackingResponse::fromArray($response);
    }
}
