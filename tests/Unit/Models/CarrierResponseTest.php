<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\CarrierResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarriersResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\GetCarrierRatesResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\Carriers\PincodeAvailabilityResponse;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class CarrierResponseTest extends TestCase
{
    public function testGetCarriersResponseFromArray(): void
    {
        $data = [
            'success' => 1,
            'error'   => '',
            'message' => [
                [
                    'id'                => '345',
                    'name'              => 'Xpressbees',
                    'reverse_status'    => true,
                    'ndr_status'        => false,
                    'aggregator_carrier'=> false,
                    'carrier_title'     => 'XB Test',
                ],
                [
                    'id'                => '1',
                    'name'              => 'Bluedart',
                    'reverse_status'    => true,
                    'ndr_status'        => true,
                    'aggregator_carrier'=> false,
                    'carrier_title'     => 'Bluedart Test',
                ],
            ],
        ];

        $response = GetCarriersResponse::fromArray($data);

        $this->assertTrue($response->success);
        $this->assertCount(2, $response->carriers);
        $this->assertInstanceOf(CarrierResponse::class, $response->carriers[0]);
        $this->assertSame('345', $response->carriers[0]->id);
        $this->assertSame('Xpressbees', $response->carriers[0]->name);
    }

    public function testGetCarrierRatesResponseFromArray(): void
    {
        $data = [
            'success'   => 'success',
            'rate_card' => [
                [
                    'carrier_id'       => 7377,
                    'courier_name'     => 'Shipway Bluedart Express (0.5kg)',
                    'delivery_charge'  => 50,
                    'rto_charge'       => 50,
                    'charged_weight'   => 0.5,
                    'zone'             => 1,
                ],
            ],
        ];

        $response = GetCarrierRatesResponse::fromArray($data);

        $this->assertCount(1, $response->carriers);
        $this->assertSame('7377', $response->carriers[0]->id);
        $this->assertSame('Shipway Bluedart Express (0.5kg)', $response->carriers[0]->carrier_title);
        $this->assertSame(50.0, $response->carriers[0]->delivery_charge);
        $this->assertSame(1, $response->carriers[0]->zone);
    }

    public function testPincodeAvailabilityResponseFromArray(): void
    {
        $data = [
            'success' => 1,
            'error'   => '',
            'message' => [
                ['carrier_id' => '345', 'name' => 'Xpressbees', 'carrier_title' => 'XB', 'payment_type' => 'C'],
                ['carrier_id' => '345', 'name' => 'Xpressbees', 'carrier_title' => 'XB', 'payment_type' => 'P'],
            ],
        ];

        $response = PincodeAvailabilityResponse::fromArray($data);

        $this->assertTrue($response->success);
        $this->assertCount(2, $response->carriers);
        $this->assertSame('C', $response->carriers[0]->payment_type);
        $this->assertSame('P', $response->carriers[1]->payment_type);
    }

    public function testCarrierToArray(): void
    {
        $carrier               = new CarrierResponse();
        $carrier->id           = '1';
        $carrier->name         = 'Test';
        $carrier->carrier_title= 'Test carrier';
        $carrier->reverse_status    = true;
        $carrier->ndr_status        = false;
        $carrier->aggregator_carrier= false;
        $carrier->payment_type      = 'P';
        $carrier->delivery_charge   = 45.0;
        $carrier->rto_charge        = 45.0;
        $carrier->charged_weight    = 0.5;
        $carrier->zone              = 2;

        $array = $carrier->toArray();

        $this->assertSame('1', $array['id']);
        $this->assertSame(45.0, $array['delivery_charge']);
    }
}
