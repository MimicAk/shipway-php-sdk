<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking;

class AwbResponse
{
    public bool $success;
    public string $message;
    public ?string $awb = null;
    public ?string $carrierId = null;
    public ?string $shippingUrl = null;
    public ?array $error = null;

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->success     = (bool) ($data['success'] ?? false);
        $self->message     = $data['message'] ?? '';
        $self->awb         = $data['AWB'] ?? null;
        $self->carrierId   = $data['carrier_id'] ?? null;
        $self->shippingUrl = $data['shipping_url'] ?? null;
        $self->error       = $data['error'] ?? null;
        return $self;
    }

    public function toArray(): array
    {
        return [
            'success'      => $this->success,
            'message'      => $this->message,
            'awb'          => $this->awb,
            'carrier_id'   => $this->carrierId,
            'shipping_url' => $this->shippingUrl,
            'error'        => $this->error,
        ];
    }
}

class OrderResponse
{
    public bool $success;
    public string $message;
    public ?AwbResponse $awbResponse = null;

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->success     = (bool) ($data['success'] ?? false);
        $self->message     = $data['message'] ?? '';
        $self->awbResponse = isset($data['awb_response'])
            ? AwbResponse::fromArray($data['awb_response'])
            : null;
        return $self;
    }

    public function toArray(): array
    {
        return [
            'success'      => $this->success,
            'message'      => $this->message,
            'awb_response' => $this->awbResponse?->toArray(),
        ];
    }

    public function getAwbNumber(): ?string
    {
        return $this->awbResponse?->awb;
    }

    public function getShippingLabelUrl(): ?string
    {
        return $this->awbResponse?->shippingUrl;
    }

    public function isAwbAssigned(): bool
    {
        return $this->awbResponse !== null && $this->awbResponse->success;
    }
}
