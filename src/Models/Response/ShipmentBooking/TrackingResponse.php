<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking;

use MimicAk\ShipwayPhpSdk\Models\Response\Tracking\ShipmentTrackingResponse;

class TrackingResponse
{
    public bool $success;
    public string $message;

    /** @var ShipmentTrackingResponse[] */
    public array $shipments = [];

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->success = (bool) ($data['success'] ?? false);
        $self->message = $data['message'] ?? '';

        foreach ($data['data'] ?? [] as $item) {
            $self->shipments[] = ShipmentTrackingResponse::fromArray($item);
        }

        return $self;
    }
}
