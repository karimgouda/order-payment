<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Payments\PaymentResult;
use Illuminate\Support\Facades\Http;

class CreditCardGateway implements PaymentGatewayInterface
{
    protected ?string $apiKey;

    public function __construct(?string $apiKey = null)
    {
        $this->apiKey = $apiKey;
    }

    public function process(float $amount, array $details): PaymentResult
    {
        if ($this->apiKey && app()->environment() !== 'testing') {
            try {
                $amountInCents = (int) round($amount * 100);
                $source = $details['card_number'] ?? 'tok_visa';

                $params = [
                    'amount' => $amountInCents,
                    'currency' => 'usd',
                    'description' => 'Order Payment API charge',
                ];

                if (is_numeric($source)) {
                    $params['source'] = [
                        'object' => 'card',
                        'number' => $source,
                        'exp_month' => $details['exp_month'] ?? 12,
                        'exp_year' => $details['exp_year'] ?? (date('Y') + 2),
                        'cvc' => $details['cvc'] ?? '123',
                    ];
                } else {
                    $params['source'] = $source;
                }

                $response = Http::withBasicAuth($this->apiKey, '')
                    ->asForm()
                    ->post('https://api.stripe.com/v1/charges', $params);

                $resBody = $response->json();

                if ($response->successful()) {
                    return new PaymentResult(
                        success: true,
                        transactionId: $resBody['id'] ?? 'real_tx_id',
                        status: 'successful',
                        responsePayload: $resBody
                    );
                } else {
                    $errorMessage = $resBody['error']['message'] ?? 'Declined by Stripe.';

                    return new PaymentResult(
                        success: false,
                        transactionId: $resBody['error']['charge'] ?? 'failed_charge',
                        status: 'failed',
                        responsePayload: [
                            'error' => $errorMessage,
                            'raw' => $resBody,
                        ]
                    );
                }
            } catch (\Exception $e) {
                return new PaymentResult(
                    success: false,
                    transactionId: 'error_charge',
                    status: 'failed',
                    responsePayload: [
                        'error' => 'API Connection Error: '.$e->getMessage(),
                    ]
                );
            }
        }

        $cardNumber = $details['card_number'] ?? '';
        $lastFour = substr($cardNumber, -4);

        $transactionId = 'ch_'.bin2hex(random_bytes(10));

        if ($lastFour === '5000') {
            return new PaymentResult(
                success: false,
                transactionId: $transactionId,
                status: 'failed',
                responsePayload: [
                    'error' => 'Card was declined (Simulation)',
                    'decline_code' => 'insufficient_funds',
                    'gateway' => 'credit_card',
                ]
            );
        }

        return new PaymentResult(
            success: true,
            transactionId: $transactionId,
            status: 'successful',
            responsePayload: [
                'receipt_url' => 'https://stripe.com/receipt/'.$transactionId,
                'gateway' => 'credit_card',
                'amount_captured' => $amount,
            ]
        );
    }

    public function getName(): string
    {
        return 'credit_card';
    }
}
