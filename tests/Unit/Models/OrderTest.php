<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Models;

use MimicAk\ShipwayPhpSdk\Models\Order;
use MimicAk\ShipwayPhpSdk\Models\Product;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class OrderTest extends TestCase
{
    public function testToArrayContainsRequiredFields(): void
    {
        $order = $this->makeMinimalOrder();
        $array = $order->toArray();

        $this->assertArrayHasKey('order_id', $array);
        $this->assertArrayHasKey('products', $array);
        $this->assertArrayHasKey('payment_type', $array);
        $this->assertArrayHasKey('shipping_phone', $array);
        $this->assertArrayHasKey('shipping_zipcode', $array);
        $this->assertArrayHasKey('shipping_country', $array);
    }

    public function testToArrayExcludesNullOptionalFields(): void
    {
        $order = $this->makeMinimalOrder();
        $array = $order->toArray();

        $this->assertArrayNotHasKey('ewaybill', $array);
        $this->assertArrayNotHasKey('billing_address2', $array);
        $this->assertArrayNotHasKey('order_weight', $array);
    }

    public function testToArrayIncludesOptionalFieldsWhenSet(): void
    {
        $order               = $this->makeMinimalOrder();
        $order->order_weight = '1.5';
        $order->box_length   = '20';
        $order->ewaybill     = 'EWB123';

        $array = $order->toArray();

        $this->assertSame('1.5', $array['order_weight']);
        $this->assertSame('20', $array['box_length']);
        $this->assertSame('EWB123', $array['ewaybill']);
    }

    public function testFromArrayHydratesAllFields(): void
    {
        $data = [
            'order_id'           => 'ORD-001',
            'payment_type'       => 'P',
            'order_total'        => '999',
            'billing_address'    => '12 MG Road',
            'billing_city'       => 'Bangalore',
            'billing_state'      => 'Karnataka',
            'billing_country'    => 'India',
            'billing_firstname'  => 'Ravi',
            'billing_lastname'   => 'Kumar',
            'billing_phone'      => '9876543210',
            'billing_zipcode'    => '560001',
            'shipping_address'   => '12 MG Road',
            'shipping_city'      => 'Bangalore',
            'shipping_state'     => 'Karnataka',
            'shipping_country'   => 'India',
            'shipping_firstname' => 'Ravi',
            'shipping_lastname'  => 'Kumar',
            'shipping_phone'     => '9876543210',
            'shipping_zipcode'   => '560001',
            'products'           => [
                ['product' => 'T-Shirt', 'price' => '499', 'product_quantity' => '1', 'discount' => '0'],
            ],
        ];

        $order = Order::fromArray($data);

        $this->assertSame('ORD-001', $order->order_id);
        $this->assertSame('P', $order->payment_type);
        $this->assertCount(1, $order->products);
        $this->assertInstanceOf(Product::class, $order->products[0]);
    }

    public function testProductsSerialise(): void
    {
        $product                   = new Product();
        $product->product          = 'Mug';
        $product->price            = '299';
        $product->product_quantity = '3';
        $product->product_code     = 'MUG-BLK';

        $array = $product->toArray();

        $this->assertSame('Mug', $array['product']);
        $this->assertSame('299', $array['price']);
        $this->assertSame('3', $array['product_quantity']);
        $this->assertSame('MUG-BLK', $array['product_code']);
    }

    private function makeMinimalOrder(): Order
    {
        $product          = new Product();
        $product->product = 'Widget';
        $product->price   = '100';

        $order                     = new Order();
        $order->order_id           = 'ORD-001';
        $order->products           = [$product];
        $order->payment_type       = 'P';
        $order->order_total        = '100';
        $order->email              = 'test@example.com';
        $order->billing_address    = '1 Street';
        $order->billing_city       = 'Mumbai';
        $order->billing_state      = 'Maharashtra';
        $order->billing_country    = 'India';
        $order->billing_firstname  = 'Test';
        $order->billing_lastname   = 'User';
        $order->billing_phone      = '9000000000';
        $order->billing_zipcode    = '400001';
        $order->shipping_address   = '1 Street';
        $order->shipping_city      = 'Mumbai';
        $order->shipping_state     = 'Maharashtra';
        $order->shipping_country   = 'India';
        $order->shipping_firstname = 'Test';
        $order->shipping_lastname  = 'User';
        $order->shipping_phone     = '9000000000';
        $order->shipping_zipcode   = '400001';
        return $order;
    }
}
