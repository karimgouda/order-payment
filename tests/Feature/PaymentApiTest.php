<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Auth\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentApiTest extends TestCase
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
     * Test successful credit card payment process simulation.
     */
    public function test_user_can_process_successful_credit_card_payment()
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
            'total_amount' => 150.00,
        ]);

        $payload = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'card_number' => '1234567812344242',
        ];

        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/payments', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment processed successfully',
                'payment' => [
                    'order_id' => $order->id,
                    'status' => 'successful',
                    'payment_method' => 'credit_card',
                    'amount' => 150.00,
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'successful',
            'amount' => 150.00,
        ]);
    }

    /**
     * Test failed credit card payment simulation.
     */
    public function test_user_can_process_failed_credit_card_payment()
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
            'total_amount' => 150.00,
        ]);

        $payload = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'card_number' => '1234567812345000', // triggers fail simulation
        ];

        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/payments', $payload);

        $response->assertStatus(402) // Payment Required
            ->assertJson([
                'message' => 'Payment processing failed',
                'payment' => [
                    'order_id' => $order->id,
                    'status' => 'failed',
                    'payment_method' => 'credit_card',
                    'amount' => 150.00,
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'failed',
            'amount' => 150.00,
        ]);
    }

    /**
     * Test business rule: payments allowed only for confirmed orders.
     */
    public function test_user_cannot_process_payment_for_non_confirmed_order()
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'pending', // not confirmed
            'total_amount' => 150.00,
        ]);

        $payload = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'card_number' => '1234567812344242',
        ];

        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/payments', $payload);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Unprocessable Entity',
                'error' => 'Payments can only be processed for orders in the "confirmed" status. Current status: pending',
            ]);

        $this->assertDatabaseMissing('payments', [
            'order_id' => $order->id,
        ]);
    }

    /**
     * Test retrieving payments list.
     */
    public function test_user_can_retrieve_payments_list()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::create([
            'id' => 'pay_1',
            'order_id' => $order->id,
            'status' => 'successful',
            'payment_method' => 'credit_card',
            'transaction_id' => 'tx_1',
            'amount' => 100.00,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'current_page',
                'total',
            ]);

        $this->assertCount(1, $response->json('data'));
    }

    /**
     * Test retrieving order specific payments.
     */
    public function test_user_can_retrieve_order_specific_payments()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::create([
            'id' => 'pay_1',
            'order_id' => $order->id,
            'status' => 'successful',
            'payment_method' => 'credit_card',
            'transaction_id' => 'tx_1',
            'amount' => 100.00,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson("/api/orders/{$order->id}/payments");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }
}
