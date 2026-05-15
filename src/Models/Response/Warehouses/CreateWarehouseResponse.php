<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\Warehouses;

class CreateWarehouseResponse
{
    public bool $success;
    public string $message;
    public ?int $warehouseId = null;

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->success     = (bool) ($data['success'] ?? false);
        $self->message     = $data['message'] ?? '';
        $self->warehouseId = isset($data['warehouse_id']) ? (int) $data['warehouse_id'] : null;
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
