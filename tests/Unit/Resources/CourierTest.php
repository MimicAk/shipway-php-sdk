<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Resources;

use MimicAk\ShipwayPhpSdk\Models\Request\Carriers\GetCarrierRates;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarrierRatesResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarriersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\PincodeAvailabilityResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\TrackingResponse;
use MimicAk\ShipwayPhpSdk\Resources\Courier;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class CourierTest extends TestCase
{
    public function testListReturnsGetCarriersResponse(): void
    {
        $apiResponse = [
            'success' => 1,
            'error'   => '',
            'message' => [
                ['id' => '1', 'name' => 'Bluedart', 'reverse_status' => true, 'ndr_status' => true, 'aggregator_carrier' => false, 'carrier_title' => 'Bluedart Test'],
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $courier    = new Courier($httpClient);
        $response   = $courier->list();

        $this->assertInstanceOf(GetCarriersResponse::class, $response);
        $this->assertTrue($response->success);
        $this->assertCount(1, $response->carriers);
        $this->assertSame('Bluedart', $response->carriers[0]->name);
    }

    public function testGetPincodeAvailabilityReturnsResponse(): void
    {
        $apiResponse = [
            'success' => 1,
            'error'   => '',
            'message' => [
                ['carrier_id' => '345', 'name' => 'Xpressbees', 'carrier_title' => 'XB', 'payment_type' => 'C'],
                ['carrier_id' => '345', 'name' => 'Xpressbees', 'carrier_title' => 'XB', 'payment_type' => 'P'],
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $courier    = new Courier($httpClient);
        $response   = $courier->getPincodeAvailability('560001');

        $this->assertInstanceOf(PincodeAvailabilityResponse::class, $response);
        $this->assertCount(2, $response->carriers);
    }

    public function testGetCarrierRatesReturnsResponse(): void
    {
        $apiResponse = [
            'success'   => 'success',
            'rate_card' => [
                ['carrier_id' => 7377, 'courier_name' => 'Bluedart 0.5kg', 'delivery_charge' => 50, 'rto_charge' => 50, 'charged_weight' => 0.5, 'zone' => 1],
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $courier    = new Courier($httpClient);

        $request              = new GetCarrierRates();
        $request->fromPincode = 110001;
        $request->toPincode   = 560001;
        $request->paymentType = 'prepaid';
        $request->weight      = 0.5;

        $response = $courier->getCarrierRates($request);

        $this->assertInstanceOf(GetCarrierRatesResponse::class, $response);
        $this->assertCount(1, $response->carriers);
        $this->assertSame(50.0, $response->carriers[0]->delivery_charge);
    }

    public function testTrackShipmentReturnsTrackingResponse(): void
    {
        $apiResponse = [
            'success' => true,
            'message' => 'OK',
            'data'    => [
                [
                    'awb'              => 'AWB123',
                    'tracking_details' => [
                        'shipment_status'  => 'INT',
                        'track_url'        => 'https://track.url',
                        'shipment_details' => [],
                        'tracking_history' => [],
                    ],
                ],
            ],
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $courier    = new Courier($httpClient);
        $response   = $courier->trackShipment('AWB123');

        $this->assertInstanceOf(TrackingResponse::class, $response);
        $this->assertTrue($response->success);
        $this->assertSame('INT', $response->current_status);
        $this->assertSame('AWB123', $response->awb_number);
    }

    public function testGetCarrierRatesToArray(): void
    {
        $request              = new GetCarrierRates();
        $request->fromPincode = 110001;
        $request->toPincode   = 560001;
        $request->paymentType = 'cod';
        $request->weight      = 1.0;
        $request->length      = 20;
        $request->breadth     = 15;
        $request->height      = 10;

        $array = $request->toArray();

        $this->assertSame(110001, $array['fromPincode']);
        $this->assertSame(560001, $array['toPincode']);
        $this->assertSame('cod', $array['paymentType']);
        $this->assertSame(1.0, $array['weight']);
    }
}
