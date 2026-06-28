<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /**
     * Registered strategies registry.
     */
    protected array $gateways = [];

    /**
     * Register a payment gateway.
     */
    public function registerGateway(string $name, PaymentGatewayInterface $gateway): void
    {
        $this->gateways[$name] = $gateway;
    }

    /**
     * Get a payment gateway by name.
     */
    public function getGateway(string $name): PaymentGatewayInterface
    {
        if (! isset($this->gateways[$name])) {
            throw new InvalidArgumentException("Payment gateway [{$name}] is not supported.");
        }

        return $this->gateways[$name];
    }

    /**
     * Get list of registered gateway names.
     */
    public function getRegisteredGateways(): array
    {
        return array_keys($this->gateways);
    }
}
