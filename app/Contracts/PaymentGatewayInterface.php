<?php

namespace App\Contracts;

use App\Services\Payments\PaymentResult;

interface PaymentGatewayInterface
{
    /**
     * Process a payment for the specified amount.
     */
    public function process(float $amount, array $details): PaymentResult;

    /**
     * Get the identifying name of the gateway.
     */
    public function getName(): string;
}
