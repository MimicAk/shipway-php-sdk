<?php

namespace MimicAk\ShipwayPhpSdk\Resources;

use MimicAk\ShipwayPhpSdk\Client\HttpClient;
use MimicAk\ShipwayPhpSdk\Config\API;
use MimicAk\ShipwayPhpSdk\Models\Request\Warehouses\CreateWarehouse;
use MimicAk\ShipwayPhpSdk\Models\Response\Warehouses\CreateWarehouseResponse;

class Warehouse extends AbstractResource
{
    public function __construct(HttpClient $httpClient)
    {
        parent::__construct($httpClient, 'api');
    }

    /**
     * Create a new warehouse / pickup address in Shipway.
     *
     * POST https://app.shipway.com/api/warehouses
     *
     * @param CreateWarehouse $warehouseData
     * @return CreateWarehouseResponse
     */
    public function create(CreateWarehouse $warehouseData): CreateWarehouseResponse
    {
        $this->resourcePath = API::WAREHOUSES;
        $response = $this->post($warehouseData->toArray(), '');
        return CreateWarehouseResponse::fromArray($response);
    }
}
