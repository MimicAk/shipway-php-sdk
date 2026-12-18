<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\Warehouses;

use MimicAk\ShipwayPhpSdk\Support\Payload;

class CreateWarehouseResponse
{
    public bool $success;
    public string $message;
    public ?int $warehouseId = null;

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->success     = (bool) ($data['success'] ?? false);
        $self->message     = Payload::message($data['message'] ?? $data['error'] ?? '');
        $self->warehouseId = is_numeric($data['warehouse_id'] ?? null) ? (int) $data['warehouse_id'] : null;
        return $self;
    }

    public function toArray(): array
    {
        return [
            'success'      => $this->success,
            'message'      => $this->message,
            'warehouse_id' => $this->warehouseId,
        ];
    }
}
