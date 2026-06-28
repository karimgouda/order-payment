<?php

namespace Tests\Unit;

use App\Services\Payments\Gateways\CreditCardGateway;
use App\Services\Payments\PaymentGatewayManager;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    public function test_credit_card_gateway_simulation_success()
    {
        $gateway = new CreditCardGateway('test_secret');

        $result = $gateway->process(100.50, [
            'card_number' => '1234567812344242',
        ]);

        $this->assertTrue($result->success);
        $this->assertEquals('successful', $result->status);
        $this->assertStringStartsWith('ch_', $result->transactionId);
    }

    public function test_credit_card_gateway_simulation_failure()
    {
        $gateway = new CreditCardGateway('test_secret');

        $result = $gateway->process(100.50, [
            'card_number' => '1234567812345000',
        ]);

        $this->assertFalse($result->success);
        $this->assertEquals('failed', $result->status);
    }

    public function test_gateway_manager_resolves_registered_gateways()
    {
        $manager = new PaymentGatewayManager;
        $ccGateway = new CreditCardGateway;

        $manager->registerGateway('credit_card', $ccGateway);

        $this->assertEquals($ccGateway, $manager->getGateway('credit_card'));

        $this->expectException(\InvalidArgumentException::class);
        $manager->getGateway('unknown_gateway');
    }
}
