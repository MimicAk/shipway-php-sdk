<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\Tracking;

/**
 * Shipment Tracking Response Item
 */
class ShipmentTrackingResponse
{
    /**
     * AWB number (string or numeric from API)
     *
     * @var string|int
     */
    public string|int $awb;

    /**
     * Shipment tracking details
     */
    public TrackingDetails $tracking_details;

    /**
     * Hydrate object from API response array
     */
    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->awb = is_int($data['awb'] ?? null) ? $data['awb'] : (string) ($data['awb'] ?? '');
        $self->tracking_details = TrackingDetails::fromArray(
            is_array($data['tracking_details'] ?? null) ? $data['tracking_details'] : []
        );

        return $self;
    }
}


/**
 * Tracking Details
 */
class TrackingDetails
{
    /**
     * Shipment status (DEL, INT, UND, etc.)
     */
    public string $shipment_status;

    /**
     * Shipment details (usually one entry per AWB)
     *
     * @var ShipmentDetail[]
     */
    public array $shipment_details = [];

    /**
     * Tracking URL
     */
    public string $track_url;

    /**
     * Tracking scan history
     *
     * @var TrackingHistory[]
     */
    public array $tracking_history = [];

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->shipment_status = self::str($data['shipment_status'] ?? '');
        $self->track_url = self::str($data['track_url'] ?? '');

        foreach (is_array($data['shipment_details'] ?? null) ? $data['shipment_details'] : [] as $detail) {
            if (is_array($detail)) {
                $self->shipment_details[] = ShipmentDetail::fromArray($detail);
            }
        }

        foreach (is_array($data['tracking_history'] ?? null) ? $data['tracking_history'] : [] as $history) {
            if (is_array($history)) {
                $self->tracking_history[] = TrackingHistory::fromArray($history);
            }
        }

        return $self;
    }

    /**
     * @internal Scalar-to-string for loosely typed API fields; arrays/null become ''.
     */
    public static function str(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}


/**
 * Shipment Detail
 */
class ShipmentDetail
{
    public string $courier_id;
    public string $courier_name;
    public string $order_id;
    public ?string $pickup_date = null;
    public ?string $delivered_date = null;
    public string $weight;
    public int $packages;
    public string $current_status;
    public ?string $delivered_to = null;
    public string $destination;
    public string $consignee_name;
    public string $origin;

    public static function fromArray(array $data): self
    {
        $self = new self();

        $self->courier_id = TrackingDetails::str($data['courier_id'] ?? '');
        $self->courier_name = TrackingDetails::str($data['courier_name'] ?? '');
        $self->order_id = TrackingDetails::str($data['order_id'] ?? '');
        $self->pickup_date = $data['pickup_date'] ?? null;
        $self->delivered_date = $data['delivered_date'] ?? null;
        $self->weight = TrackingDetails::str($data['weight'] ?? '');
        $self->packages = (int) ($data['packages'] ?? 0);
        $self->current_status = TrackingDetails::str($data['current_status'] ?? '');
        $self->delivered_to = $data['delivered_to'] ?? null;
        $self->destination = TrackingDetails::str($data['destination'] ?? '');
        $self->consignee_name = TrackingDetails::str($data['consignee_name'] ?? '');
        $self->origin = TrackingDetails::str($data['origin'] ?? '');

        return $self;
    }
}


/**
 * Tracking History Entry
 */
class TrackingHistory
{
    public string $status;
    public string $location;
    public string $timestamp;
    public string $remarks;

    public static function fromArray(array $data): self
    {
        $self = new self();

        $self->status = TrackingDetails::str($data['status'] ?? '');
        $self->location = TrackingDetails::str($data['location'] ?? '');
        $self->timestamp = TrackingDetails::str($data['timestamp'] ?? '');
        $self->remarks = TrackingDetails::str($data['remarks'] ?? '');

        return $self;
    }
}