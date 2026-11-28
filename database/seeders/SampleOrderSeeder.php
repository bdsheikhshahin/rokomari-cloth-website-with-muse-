<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;

class SampleOrderSeeder extends Seeder
{
    public function run(): void
    {
        $this->createOrder(
            orderKey: 'RC-20261122-001',
            customer: ['name' => 'Rahima Khatun', 'phone' => '01711111111', 'address' => 'House 12, Road 5, Dhanmondi, Dhaka', 'delivery_area' => 'inside_dhaka'],
            source: 'website',
            status: 'pending',
            deliveryCharge: 60,
            items: [
                ['code' => 'TAN-001', 'qty' => 2],
                ['code' => 'TAN-002', 'qty' => 1],
            ],
            activities: [
                ['order_created', 'Order created from website.'],
            ],
        );

        $this->createOrder(
            orderKey: 'RC-20261122-002',
            customer: ['name' => 'Karim Uddin', 'phone' => '01822222222', 'address' => 'Village: Charfassion, Bhola', 'delivery_area' => 'outside_dhaka'],
            source: 'website',
            status: 'confirmed',
            deliveryCharge: 120,
            items: [
                ['code' => 'JAM-001', 'qty' => 1],
            ],
            activities: [
                ['order_created', 'Order created from website.'],
                ['status_changed', 'Order confirmed.'],
            ],
        );

        $this->createOrder(
            orderKey: 'RC-20261122-003',
            customer: ['name' => 'Shamima Akter', 'phone' => '01933333333', 'address' => 'Flat 3B, Mirpur 10, Dhaka', 'delivery_area' => 'inside_dhaka'],
            source: 'messenger',
            status: 'confirmed',
            deliveryCharge: 60,
            items: [
                ['code' => 'COT-001', 'qty' => 1],
                ['code' => 'SIL-001', 'qty' => 1],
            ],
            activities: [
                ['order_created', 'Order created from Messenger.'],
                ['status_changed', 'Order confirmed.'],
            ],
        );
    }

    private function createOrder(
        string $orderKey,
        array $customer,
        string $source,
        string $status,
        int $deliveryCharge,
        array $items,
        array $activities,
    ): void {
        Customer::updateOrCreate(
            ['phone' => $customer['phone']],
            ['name' => $customer['name'], 'address' => $customer['address'], 'delivery_area' => $customer['delivery_area']]
        );

        $subtotal = 0;
        $orderItems = [];

        foreach ($items as $item) {
            $product = Product::where('code', $item['code'])->firstOrFail();
            $subtotal += (float) $product->price * $item['qty'];
            $orderItems[] = [
                'product_id' => $product->id,
                'snapshot_code' => $product->code,
                'snapshot_price' => $product->price,
                'snapshot_category' => $product->category->name,
                'snapshot_image_path' => $product->image_path,
                'quantity' => $item['qty'],
            ];
        }

        $order = Order::updateOrCreate(
            ['order_key' => $orderKey],
            [
                'customer_name' => $customer['name'],
                'phone' => $customer['phone'],
                'order_source' => $source,
                'address' => $customer['address'],
                'delivery_area' => $customer['delivery_area'],
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'manual_adjustment' => 0,
                'total' => $subtotal + $deliveryCharge,
                'status' => $status,
                'confirmed_at' => $status === 'confirmed' ? now() : null,
            ]
        );

        foreach ($orderItems as $item) {
            $order->items()->updateOrCreate(
                ['snapshot_code' => $item['snapshot_code']],
                $item
            );
        }

        foreach ($activities as [$type, $message]) {
            $order->activities()->updateOrCreate(
                ['activity_type' => $type, 'message' => $message],
                ['created_by' => 'seeder']
            );
        }
    }
}
