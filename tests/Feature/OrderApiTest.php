<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Auth\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = app(JwtService::class)->generateToken($this->user);
    }

    protected function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.$this->token,
        ];
    }

    /**
     * Test successful order creation.
     */
    public function test_user_can_create_order_with_items()
    {
        $payload = [
            'customer_name' => 'Jane Smith',
            'customer_email' => 'jane@example.com',
            'items' => [
                ['product_name' => 'Laptop', 'quantity' => 1, 'price' => 1200.00],
                ['product_name' => 'Mouse', 'quantity' => 2, 'price' => 25.50],
            ],
        ];

        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/orders', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Order created successfully',
                'order' => [
                    'customer_name' => 'Jane Smith',
                    'customer_email' => 'jane@example.com',
                    'status' => 'pending',
                    'total_amount' => 1251.00, // 1200 + (25.50 * 2)
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Jane Smith',
            'total_amount' => 1251.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_name' => 'Laptop',
            'price' => 1200.00,
        ]);
    }

    /**
     * Test paginated order retrieval.
     */
    public function test_user_can_retrieve_their_orders_paginated()
    {
        Order::factory()->count(20)->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'current_page',
                'first_page_url',
                'last_page',
                'per_page',
                'total',
            ]);

        $this->assertCount(15, $response->json('data')); // default pagination is 15
    }

    /**
     * Test status filtering.
     */
    public function test_user_can_filter_orders_by_status()
    {
        Order::factory()->create(['user_id' => $this->user->id, 'status' => 'confirmed']);
        Order::factory()->create(['user_id' => $this->user->id, 'status' => 'pending']);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);
        $orders = $response->json('data');
        $this->assertCount(1, $orders);
        $this->assertEquals('confirmed', $orders[0]['status']);
    }

    /**
     * Test updating order info and recalculating items total.
     */
    public function test_user_can_update_order_details_and_items()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        $order->items()->create(['product_name' => 'Old Item', 'quantity' => 1, 'price' => 10.00]);

        $payload = [
            'customer_name' => 'Jane Updated',
            'status' => 'confirmed',
            'items' => [
                ['product_name' => 'New Item', 'quantity' => 3, 'price' => 15.00],
            ],
        ];

        $response = $this->withHeaders($this->authHeaders())
            ->putJson("/api/orders/{$order->id}", $payload);

        $response->assertStatus(200)
            ->assertJson([
                'order' => [
                    'customer_name' => 'Jane Updated',
                    'status' => 'confirmed',
                    'total_amount' => 45.00,
                ],
            ]);

        $this->assertDatabaseMissing('order_items', ['product_name' => 'Old Item']);
        $this->assertDatabaseHas('order_items', ['product_name' => 'New Item', 'quantity' => 3]);
    }

    /**
     * Test successful delete.
     */
    public function test_user_can_delete_order_without_payments()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders($this->authHeaders())
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    /**
     * Test deleting order with payment fails.
     */
    public function test_user_cannot_delete_order_with_payments()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id, 'status' => 'confirmed']);

        Payment::create([
            'id' => 'pay_123',
            'order_id' => $order->id,
            'status' => 'successful',
            'payment_method' => 'credit_card',
            'transaction_id' => 'tx_abc',
            'amount' => $order->total_amount,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Unprocessable Entity',
                'error' => 'Cannot delete order with associated payments.',
            ]);

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }
}
