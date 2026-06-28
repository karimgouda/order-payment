<?php

namespace App\Services\Payments;

class PaymentResult
{
    /**
     * Create a new PaymentResult instance.
     */
    public function __construct(
        public bool $success,
        public string $transactionId,
        public string $status,
        public array $responsePayload = []
    ) {}
}
