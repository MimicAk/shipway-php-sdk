<?php

namespace MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking;

use MimicAk\ShipwayPhpSdk\Exceptions\ApiException;
use MimicAk\ShipwayPhpSdk\Support\Payload;

/**
 * The `awb_response` block of Shipway's push-order (v2orders) response.
 *
 * Shipway sends this field in several shapes:
 *  - an object:  { "success": true, "AWB": "1333110020164", "carrier_id": "3411", "shipping_url": "..." }
 *  - an object describing a failure: { "success": false, "error": ["Pincode not serviceable"] }
 *  - a plain string: either the AWB number itself, or a failure/info message
 *    such as "AWB already assigned" or "Carrier not serviceable"
 *  - null / "" / [] when no AWB was requested
 *
 * Use {@see AwbResponse::fromValue()} to hydrate from any of these.
 */
class AwbResponse
{
    public bool $success = false;
    public string $message = '';
    public ?string $awb = null;
    public ?string $carrierId = null;
    public ?string $shippingUrl = null;
    public ?array $error = null;

    /**
     * Hydrate from whatever Shipway put in `awb_response`. Returns null when the
     * field is absent or empty.
     */
    public static function fromValue(mixed $value): ?self
    {
        if ($value === null || $value === '' || $value === [] || is_bool($value)) {
            return null;
        }

        if (is_array($value)) {
            return self::fromArray($value);
        }

        if (is_int($value) || is_float($value)) {
            return self::fromString((string) $value);
        }

        if (is_string($value)) {
            return trim($value) === '' ? null : self::fromString($value);
        }

        return null;
    }

    /**
     * Hydrate from a plain string: an AWB number, or a message from Shipway.
     */
    public static function fromString(string $value): self
    {
        $self  = new self();
        $value = trim($value);

        if (self::looksLikeAwb($value)) {
            $self->success = true;
            $self->awb     = $value;
            return $self;
        }

        $self->success = false;
        $self->message = $value;
        $self->error   = $value === '' ? null : [$value];
        return $self;
    }

    public static function fromArray(array $data): self
    {
        $self = new self();

        $self->awb         = Payload::stringOrNull($data['AWB'] ?? $data['awb'] ?? $data['awb_number'] ?? null);
        $self->carrierId   = Payload::stringOrNull($data['carrier_id'] ?? null);
        $self->shippingUrl = Payload::stringOrNull($data['shipping_url'] ?? $data['label_url'] ?? null);
        $self->message     = Payload::message($data['message'] ?? '');

        $error = $data['error'] ?? null;
        if (is_array($error)) {
            $self->error = $error === [] ? null : $error;
        } elseif (is_string($error) || is_int($error) || is_float($error)) {
            $text        = trim((string) $error);
            $self->error = $text === '' ? null : [$text];
        }

        $self->success = array_key_exists('success', $data)
            ? Payload::bool($data['success'])
            : ($self->awb !== null && $self->error === null && $error !== true);

        return $self;
    }

    /**
     * A readable description of why AWB assignment failed, or null when it succeeded.
     */
    public function getErrorMessage(): ?string
    {
        if ($this->success && $this->error === null) {
            return null;
        }

        $text = Payload::message($this->error);
        if ($text === '') {
            $text = $this->message;
        }

        return $text === '' ? 'AWB assignment failed.' : $text;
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

    /**
     * A bare token of letters/digits (optionally with - or /), containing at least
     * one digit and no whitespace, is treated as an AWB number; anything else is a
     * human-readable message.
     */
    private static function looksLikeAwb(string $value): bool
    {
        return (bool) preg_match('/^(?=.*\d)[A-Za-z0-9][A-Za-z0-9\-\/]{3,39}$/', $value);
    }
}

/**
 * Response of Shipway's push-order endpoint (POST /api/v2orders).
 *
 * Success:  { "success": true, "message": "Order has been added successfully.", "awb_response": {...} }
 * Failure:  { "success": false, "message": "Duplicate order ID." }
 *
 * Shipway can accept the order but still fail to assign an AWB; check
 * {@see OrderResponse::hasError()} / {@see OrderResponse::getErrorMessage()}, or
 * call {@see OrderResponse::throwIfFailed()} to turn either failure into an exception.
 */
class OrderResponse
{
    public bool $success = false;
    public string $message = '';
    public ?AwbResponse $awbResponse = null;

    /** Raw payload as returned by Shipway, for debugging/logging. */
    public array $raw = [];

    public static function fromArray(array $data): self
    {
        $self = new self();
        $self->raw         = $data;
        $self->success     = Payload::bool($data['success'] ?? $data['status'] ?? false);
        $self->message     = Payload::message($data['message'] ?? '');
        $self->awbResponse = AwbResponse::fromValue($data['awb_response'] ?? null);

        if ($self->message === '' && !$self->success) {
            $self->message = Payload::message($data['error'] ?? $data['errors'] ?? '');
        }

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
        return $this->awbResponse !== null
            && $this->awbResponse->success
            && $this->awbResponse->awb !== null;
    }

    /**
     * True when Shipway rejected the order, or accepted it but reported an AWB
     * assignment failure.
     */
    public function hasError(): bool
    {
        return $this->getErrorMessage() !== null;
    }

    /**
     * Shipway's explanation of what went wrong, or null when nothing did.
     */
    public function getErrorMessage(): ?string
    {
        if (!$this->success) {
            $awbError = $this->awbResponse?->getErrorMessage();
            $text     = $this->message !== '' ? $this->message : (string) $awbError;

            return $text !== '' ? $text : 'Shipway rejected the order.';
        }

        return $this->awbResponse?->getErrorMessage();
    }

    /**
     * Throw an ApiException carrying Shipway's message if the booking failed.
     *
     * @throws ApiException
     */
    public function throwIfFailed(): self
    {
        $error = $this->getErrorMessage();

        if ($error !== null) {
            throw new ApiException(
                'Shipway booking failed: ' . $error,
                0,
                null,
                [],
                'SHIPWAY_BOOKING_FAILED',
                $this->raw
            );
        }

        return $this;
    }
}
