<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Resources;

use MimicAk\ShipwayPhpSdk\Models\Request\Warehouses\CreateWarehouse;
use MimicAk\ShipwayPhpSdk\Models\Response\Warehouses\CreateWarehouseResponse;
use MimicAk\ShipwayPhpSdk\Resources\Warehouse;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class WarehouseTest extends TestCase
{
    public function testCreateReturnsCreateWarehouseResponse(): void
    {
        $apiResponse = [
            'success'      => true,
            'message'      => 'Warehouse created successfully.',
            'warehouse_id' => 42,
        ];

        $httpClient = $this->makeHttpClient([$this->jsonResponse($apiResponse)]);
        $warehouse  = new Warehouse($httpClient);

        $w          = new CreateWarehouse();
        $w->name    = 'Main WH';
        $w->phone   = '9000000000';
        $w->address = '15 Industrial Area';
        $w->city    = 'Delhi';
        $w->state   = 'Delhi';
        $w->country = 'India';
        $w->pincode = '110020';

        $response = $warehouse->create($w);

        $this->assertInstanceOf(CreateWarehouseResponse::class, $response);
        $this->assertTrue($response->success);
        $this->assertSame(42, $response->warehouseId);
    }

    public function testCreateWarehouseToArrayFiltersNulls(): void
    {
        $w          = new CreateWarehouse();
        $w->name    = 'WH';
        $w->phone   = '9000000000';
        $w->address = '15 St';
        $w->city    = 'Delhi';
        $w->state   = 'Delhi';
        $w->country = 'India';
        $w->pincode = '110020';

        $array = $w->toArray();

        $this->assertArrayHasKey('name', $array);
        $this->assertArrayNotHasKey('email', $array);
        $this->assertArrayNotHasKey('gstin', $array);
    }
}
