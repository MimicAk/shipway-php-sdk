<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking;

use MimicAk\ShipwayPhpSdk\Support\Payload;

/**
 * Response model for the Shipway order tracking API.
 *
 * GET https://app.shipway.com/api/tracking?awb_numbers={awb}&tracking_history=1
 *
 * Shipway returns a TOP-LEVEL JSON array, one entry per requested AWB:
 * [
 *   {
 *     "awb": 153416250917692,
 *     "tracking_details": {
 *       "shipment_status": "DELIVERED",
 *       "reason_code": "DELIVERED",
 *       "description": "DELIVERED",
 *       "shipment_details": [
 *         { "courier_name": "...", "order_id": "...", "delivered_date": "...",
 *           "destination": "...", "origin": "...", "consignee_name": "..." }
 *       ],
 *       "track_url": "https://...",
 *       "shipment_track_activities": [
 *         { "date": "2026-06-12 17:30:00", "activity": "Delivered", "location": "Chennai" }
 *       ]
 *     }
 *   }
 * ]
 *
 * Per-AWB error entry:  { "awb": "X", "error": "AWB not found" }
 * Request-level error:  { "message": "awb_numbers is required" }
 *
 * The authoritative status is `tracking_details.shipment_status` — NOT
 * `shipment_details[].current_status`, which carries an unrelated internal value.
 *
 * This model flattens the first shipment into convenience fields so callers can
 * read current_status / carrier_name directly.
 */
class TrackingResponse
{
    public bool $success = false;
    public string $message = '';
    public ?string $awb_number = null;
    public ?string $current_status = null;
    public ?string $current_status_description = null;
    public ?string $expected_delivery = null;
    public ?string $delivered_date = null;
    public ?string $carrier_name = null;
    public ?string $order_id = null;
    public ?string $destination = null;
    public ?string $carrier_tracking_url = null;

    /** @var TrackingEvent[] */
    public array $shipment_track = [];

    public static function fromArray(array $data): self
    {
        $response = new self();

        // Tolerate a { "data": [...] } wrapper; otherwise use the payload as-is.
        $shipments = (isset($data['data']) && is_array($data['data'])) ? $data['data'] : $data;

        // Request-level error or empty: payload is an associative object, not a list.
        if (empty($shipments) || !array_is_list($shipments)) {
            $response->success = false;
            $response->message = Payload::message($data['message'] ?? ($shipments['message'] ?? ''))
                ?: 'No tracking data available.';
            return $response;
        }

        $first = Payload::arrayOrEmpty($shipments[0]);
        $response->awb_number = Payload::stringOrNull($first['awb'] ?? null);

        // Per-AWB error, e.g. { "awb": "X", "error": "AWB not found" }
        if (!empty($first['error']) || empty($first['tracking_details']) || !is_array($first['tracking_details'])) {
            $response->success = false;
            $response->message = Payload::message($first['error'] ?? $first['tracking_details'] ?? '')
                ?: 'No tracking data available for this AWB.';
            return $response;
        }

        $details  = $first['tracking_details'];
        $shipment = Payload::arrayOrEmpty(Payload::arrayOrEmpty($details['shipment_details'] ?? null)[0] ?? null);

        $response->success                    = true;
        $response->current_status             = Payload::stringOrNull($details['shipment_status'] ?? null);
        $response->current_status_description = Payload::stringOrNull($details['description'] ?? $details['reason_code'] ?? null);
        $response->carrier_name               = Payload::stringOrNull($shipment['courier_name'] ?? null);
        $response->order_id                   = Payload::stringOrNull($shipment['order_id'] ?? null);
        $response->destination                = Payload::stringOrNull($shipment['destination'] ?? null);
        $response->delivered_date             = Payload::stringOrNull($shipment['delivered_date'] ?? null);
        $response->expected_delivery          = Payload::stringOrNull($shipment['expected_delivery'] ?? $shipment['delivered_date'] ?? null);
        $response->carrier_tracking_url       = Payload::stringOrNull($details['track_url'] ?? null);

        $activities = $details['shipment_track_activities'] ?? $details['tracking_history'] ?? [];
        foreach (Payload::arrayOrEmpty($activities) as $event) {
            if (is_array($event)) {
                $response->shipment_track[] = TrackingEvent::fromArray($event);
            }
        }

        return $response;
    }

    public function isDelivered(): bool
    {
        return strtoupper($this->current_status ?? '') === 'DELIVERED';
    }

    public function toArray(): array
    {
        return [
            'success'                    => $this->success,
            'message'                    => $this->message,
            'awb_number'                 => $this->awb_number,
            'current_status'             => $this->current_status,
            'current_status_description' => $this->current_status_description,
            'expected_delivery'          => $this->expected_delivery,
            'delivered_date'             => $this->delivered_date,
            'carrier_name'               => $this->carrier_name,
            // Alias so callers expecting Shipway's native key also work.
            'courier_name'               => $this->carrier_name,
            'order_id'                   => $this->order_id,
            'destination'                => $this->destination,
            'carrier_tracking_url'       => $this->carrier_tracking_url,
            'shipment_track'             => array_map(fn ($e) => $e->toArray(), $this->shipment_track),
        ];
    }
}

class TrackingEvent
{
    public ?string $date = null;
    public ?string $time = null;
    public ?string $activity = null;
    public ?string $location = null;

    public static function fromArray(array $data): self
    {
        $event = new self();
        $event->date     = Payload::stringOrNull($data['date'] ?? null);
        $event->time     = Payload::stringOrNull($data['time'] ?? null);
        $event->activity = Payload::stringOrNull($data['activity'] ?? $data['status'] ?? null);
        $event->location = Payload::stringOrNull($data['location'] ?? $data['city'] ?? null);
        return $event;
    }

    public function toArray(): array
    {
        return [
            'date'     => $this->date,
            'time'     => $this->time,
            'activity' => $this->activity,
            'location' => $this->location,
        ];
    }
}
