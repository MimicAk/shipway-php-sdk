<?php

// {
//   "success": 1,
//   "error": "",
//   "message": [
//     {
//       "id": "18708",
//       "name": "Sequel Logistics",
//       "reverse_status": true,
//       "ndr_status": false,
//       "aggregator_carrier": false,
//       "carrier_title": "A Sequel swati test credential"
//     },
//     {
//       "id": "1",
//       "name": "Bluedart",
//       "reverse_status": true,
//       "ndr_status": true,
//       "aggregator_carrier": false,
//       "carrier_title": "Bluedart test"
//     },]}


namespace MimicAk\ShipwayPhpSdk\Models\Response\Carriers;

use MimicAk\ShipwayPhpSdk\Support\Payload;

class GetCarriersResponse
{

    /** @var CarrierResponse[] */
    public array $carriers = [];


    public bool $success;
    public string $error;

    /**
     * Create GetCarriersResponse from array
     */
    public static function fromArray(array $data): self
    {
        $response = new self();

        $response->success = (bool) ($data['success'] ?? false);
        $response->error = Payload::message($data['error'] ?? '');

        $response->carriers = array_map(function ($item) {
            return CarrierResponse::fromArray($item);
        }, Payload::listOfArrays($data['message'] ?? []));

        // On failure Shipway puts the reason in `message` as a plain string.
        if ($response->error === '' && is_string($data['message'] ?? null)) {
            $response->error = trim($data['message']);
        }
        return $response;
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'error' => $this->error,
            'carriers' => array_map(fn($c) => $c->toArray(), $this->carriers)
        ];
    }

}