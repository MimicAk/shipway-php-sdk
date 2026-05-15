<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\Carriers;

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
        $response->error = $data['error'] ?? '';

        $response->carriers = array_map(function ($item) {
            return CarrierResponse::fromArray($item);
        }, $data['message'] ?? []);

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
