<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Exceptions\ApiException;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\AwbResponse;
use MimicAk\ShipwayPhpSdk\Models\Response\ShipmentBooking\OrderResponse;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class OrderResponseTest extends TestCase
{
    public function testFromArraySuccess(): void
    {
        $data = [
            'success' => true,
            'message' => 'Order has been added successfully.',
            'awb_response' => [
                'success'      => true,
                'message'      => 'AWB No. assigned Successfully',
                'AWB'          => '1333110020164',
                'carrier_id'   => '3411',
                'shipping_url' => 'https://app.shipway.com/shipping_labels/label.pdf',
            ],
        ];

        $response = OrderResponse::fromArray($data);

        $this->assertTrue($response->success);
        $this->assertSame('Order has been added successfully.', $response->message);
        $this->assertInstanceOf(AwbResponse::class, $response->awbResponse);
        $this->assertSame('1333110020164', $response->getAwbNumber());
        $this->assertSame('https://app.shipway.com/shipping_labels/label.pdf', $response->getShippingLabelUrl());
        $this->assertTrue($response->isAwbAssigned());
    }

    public function testFromArrayFailure(): void
    {
        $data = [
            'success' => false,
            'message' => 'Duplicate order ID.',
        ];

        $response = OrderResponse::fromArray($data);

        $this->assertFalse($response->success);
        $this->assertNull($response->awbResponse);
        $this->assertNull($response->getAwbNumber());
        $this->assertFalse($response->isAwbAssigned());
    }

    public function testToArrayRoundTrip(): void
    {
        $data = [
            'success' => true,
            'message' => 'OK',
            'awb_response' => [
                'success'      => true,
                'message'      => 'Assigned',
                'AWB'          => 'TEST123',
                'carrier_id'   => '1',
                'shipping_url' => 'http://label.url',
            ],
        ];

        $response = OrderResponse::fromArray($data);
        $array    = $response->toArray();

        $this->assertTrue($array['success']);
        $this->assertSame('TEST123', $array['awb_response']['awb']);
    }

    // --- awb_response shape tolerance (regression: TypeError "string given") ---

    public function testAwbResponseAsPlainAwbString(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'Order has been added successfully.',
            'awb_response' => '7D110215869',
        ]);

        $this->assertInstanceOf(AwbResponse::class, $response->awbResponse);
        $this->assertSame('7D110215869', $response->getAwbNumber());
        $this->assertTrue($response->isAwbAssigned());
        $this->assertFalse($response->hasError());
        $this->assertNull($response->getErrorMessage());
    }

    public function testAwbResponseAsNumericAwb(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'OK',
            'awb_response' => 1333110020164,
        ]);

        $this->assertSame('1333110020164', $response->getAwbNumber());
        $this->assertTrue($response->isAwbAssigned());
    }

    public function testAwbResponseAsMessageString(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'Order has been added successfully.',
            'awb_response' => 'AWB already assigned for this order',
        ]);

        $this->assertTrue($response->success);
        $this->assertInstanceOf(AwbResponse::class, $response->awbResponse);
        $this->assertFalse($response->awbResponse->success);
        $this->assertNull($response->getAwbNumber());
        $this->assertFalse($response->isAwbAssigned());
        $this->assertTrue($response->hasError());
        $this->assertSame('AWB already assigned for this order', $response->getErrorMessage());
        $this->assertSame('AWB already assigned for this order', $response->awbResponse->message);
    }

    public static function emptyAwbResponseProvider(): array
    {
        return [
            'null'         => [null],
            'empty string' => [''],
            'whitespace'   => ['   '],
            'empty array'  => [[]],
            'false'        => [false],
        ];
    }

    #[DataProvider('emptyAwbResponseProvider')]
    public function testEmptyAwbResponseBecomesNull(mixed $value): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'Order has been added successfully.',
            'awb_response' => $value,
        ]);

        $this->assertNull($response->awbResponse);
        $this->assertNull($response->getAwbNumber());
        $this->assertFalse($response->isAwbAssigned());
        $this->assertFalse($response->hasError());
    }

    public function testAwbResponseArrayWithErrorList(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'Order has been added successfully.',
            'awb_response' => [
                'success' => false,
                'error'   => ['Pincode not serviceable by DTDC', 'Weight exceeds limit'],
            ],
        ]);

        $this->assertFalse($response->isAwbAssigned());
        $this->assertSame('Pincode not serviceable by DTDC; Weight exceeds limit', $response->getErrorMessage());
    }

    public function testAwbResponseArrayWithErrorString(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'OK',
            'awb_response' => ['success' => false, 'message' => 'Failed', 'error' => 'Carrier not active'],
        ]);

        $this->assertSame(['Carrier not active'], $response->awbResponse->error);
        $this->assertSame('Carrier not active', $response->getErrorMessage());
    }

    public function testAwbResponseArrayWithMessageArray(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'OK',
            'awb_response' => ['success' => 'false', 'message' => ['Invalid warehouse']],
        ]);

        $this->assertFalse($response->awbResponse->success);
        $this->assertSame('Invalid warehouse', $response->getErrorMessage());
    }

    public function testFailedOrderSurfacesShipwayMessage(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => false,
            'message'      => 'Duplicate order ID.',
            'awb_response' => 'Order already exists',
        ]);

        $this->assertTrue($response->hasError());
        $this->assertSame('Duplicate order ID.', $response->getErrorMessage());
    }

    public function testFailedOrderWithErrorKeyOnly(): void
    {
        $response = OrderResponse::fromArray([
            'success' => false,
            'error'   => ['order_id' => ['The order id field is required.']],
        ]);

        $this->assertSame('The order id field is required.', $response->message);
        $this->assertSame('The order id field is required.', $response->getErrorMessage());
    }

    public function testThrowIfFailedThrowsWithShipwayMessage(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'Order has been added successfully.',
            'awb_response' => 'Pincode not serviceable',
        ]);

        try {
            $response->throwIfFailed();
            $this->fail('Expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame('Shipway booking failed: Pincode not serviceable', $e->getMessage());
        }
    }

    public function testThrowIfFailedReturnsSelfOnSuccess(): void
    {
        $response = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'OK',
            'awb_response' => ['success' => true, 'AWB' => 'AWB123'],
        ]);

        $this->assertSame($response, $response->throwIfFailed());
    }

    public function testStringAwbResponseToArray(): void
    {
        $array = OrderResponse::fromArray([
            'success'      => true,
            'message'      => 'OK',
            'awb_response' => 'Carrier not serviceable',
        ])->toArray();

        $this->assertFalse($array['awb_response']['success']);
        $this->assertNull($array['awb_response']['awb']);
        $this->assertSame(['Carrier not serviceable'], $array['awb_response']['error']);
    }
}
