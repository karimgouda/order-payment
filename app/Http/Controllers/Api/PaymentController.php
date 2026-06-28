<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    protected PaymentGatewayManager $gatewayManager;

    public function __construct(PaymentGatewayManager $gatewayManager)
    {
        $this->gatewayManager = $gatewayManager;
    }

    public function index(Request $request): JsonResponse
    {
        $payments = Payment::whereHas('order', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->paginate(15);

        return response()->json($payments, 200);
    }

    public function orderPayments(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $payments = $order->payments()->paginate(15);

        return response()->json($payments, 200);
    }

    public function store(ProcessPaymentRequest $request): JsonResponse
    {
        $order = Order::findOrFail($request->order_id);

        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($order->status !== 'confirmed') {
            return response()->json([
                'message' => 'Unprocessable Entity',
                'error' => 'Payments can only be processed for orders in the "confirmed" status. Current status: '.$order->status,
            ], 422);
        }

        try {
            $gateway = $this->gatewayManager->getGateway($request->payment_method);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => 'Unprocessable Entity',
                'error' => $e->getMessage(),
            ], 422);
        }

        $details = $request->only('card_number', 'exp_month', 'exp_year', 'cvc');

        $result = $gateway->process((float) $order->total_amount, $details);

        $paymentId = 'pay_'.Str::uuid()->toString();

        $payment = Payment::create([
            'id' => $paymentId,
            'order_id' => $order->id,
            'status' => $result->status,
            'payment_method' => $request->payment_method,
            'transaction_id' => $result->transactionId,
            'amount' => $order->total_amount,
            'gateway_response' => $result->responsePayload,
        ]);

        if (! $result->success) {
            return response()->json([
                'message' => 'Payment processing failed',
                'payment' => $payment,
            ], 402);
        }

        return response()->json([
            'message' => 'Payment processed successfully',
            'payment' => $payment,
        ], 200);
    }
}
