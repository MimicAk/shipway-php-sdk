<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking;

use MimicAk\ShipwayPhpSdk\Support\Payload;

// Failure
// {
//   "order ids": [
//     "TEST123",
//     "test2",
//     "Test3"
//   ],
//   "error": true,
//   "success": false,
//   "message": "Order ids not found"
// }

// Success
// {
//   "status": true,
//   "message": "Manifest created successfully.",
//   "manifest ids": "685798",
//   "error_response": []
// }

class ManifestResponse
{
    public bool $status;
    public array $order_ids;

    public string $message;
    public ?string $manifest_ids = null;
    public ?array $error_response = null;

    /**
     * Create ManifestResponse from array
     */
    public static function fromArray(array $data): self
    {
        $response = new self();
        $response->status = Payload::bool($data['status'] ?? $data['success'] ?? false);

        $orderIds = $data['order ids'] ?? $data['order_ids'] ?? [];
        $response->order_ids = is_array($orderIds)
            ? array_values($orderIds)
            : (Payload::stringOrNull($orderIds) === null ? [] : [Payload::stringOrNull($orderIds)]);

        $response->message = Payload::message($data['message'] ?? '');

        $manifestIds = $data['manifest ids'] ?? $data['manifest_ids'] ?? null;
        $response->manifest_ids = is_array($manifestIds)
            ? (implode(',', array_filter(array_map([Payload::class, 'stringOrNull'], $manifestIds))) ?: null)
            : Payload::stringOrNull($manifestIds);

        $errorResponse = $data['error_response'] ?? null;
        if (is_array($errorResponse)) {
            $response->error_response = $errorResponse;
        } elseif (Payload::stringOrNull($errorResponse) !== null) {
            $response->error_response = [Payload::stringOrNull($errorResponse)];
        }
        return $response;
    }
}