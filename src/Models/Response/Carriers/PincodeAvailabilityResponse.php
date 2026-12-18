<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\Carriers;

use MimicAk\ShipwayPhpSdk\Support\Payload;

class PincodeAvailabilityResponse
{
    public bool $success;
    public string $error;

    /** @var CarrierResponse[] */
    public array $carriers = [];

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

    public function toArray(): array
    {
        return [
            'success'  => $this->success,
            'error'    => $this->error,
            'carriers' => array_map(fn($c) => $c->toArray(), $this->carriers),
        ];
    }
}
