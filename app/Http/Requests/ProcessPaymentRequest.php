<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'payment_method' => ['required', 'string', 'in:credit_card'],
            'card_number' => ['required_if:payment_method,credit_card', 'string'],
            'exp_month' => ['sometimes', 'integer', 'min:1', 'max:12'],
            'exp_year' => ['sometimes', 'integer'],
            'cvc' => ['sometimes', 'string', 'min:3', 'max:4'],
        ];
    }
}
