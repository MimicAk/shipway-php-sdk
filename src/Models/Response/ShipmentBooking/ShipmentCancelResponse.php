<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking;

use MimicAk\ShipwayPhpSdk\Support\Payload;

class ShipmentCancelResponse
{
    public bool $error;
    public bool $success;
    public string $message;
    public string $invalid_tracking_numbers;
    public string $shipment_success_tracking_numbers;
    public string $shipment_failed_tracking_numbers;

    public static function fromArray(array $data): self
    {
        $response = new self();
        $response->error                             = Payload::bool($data['error'] ?? false);
        $response->success                           = Payload::bool($data['success'] ?? !$response->error);
        $response->message                           = Payload::message($data['message'] ?? '');
        $response->invalid_tracking_numbers          = self::numberList($data['invalid_tracking_numbers'] ?? '');
        $response->shipment_success_tracking_numbers = self::numberList($data['shipment_success_tracking_numbers'] ?? '');
        $response->shipment_failed_tracking_numbers  = self::numberList($data['shipment_failed_tracking_numbers'] ?? '');
        return $response;
    }

    /**
     * Shipway sends these as a comma-separated string, but may send a list.
     */
    private static function numberList(mixed $value): string
    {
        if (is_array($value)) {
            return implode(',', array_filter(array_map([Payload::class, 'stringOrNull'], $value)));
        }

        return Payload::stringOrNull($value) ?? '';
    }

    public function toArray(): array
    {
        return [
            'error'                             => $this->error,
            'success'                           => $this->success,
            'message'                           => $this->message,
            'invalid_tracking_numbers'          => $this->invalid_tracking_numbers,
            'shipment_success_tracking_numbers' => $this->shipment_success_tracking_numbers,
            'shipment_failed_tracking_numbers'  => $this->shipment_failed_tracking_numbers,
        ];
    }
}
