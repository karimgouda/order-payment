<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public $incrementing = false;

        protected $keyType = 'string';


    protected $fillable = [
        'id',
        'order_id',
        'status',
        'payment_method',
        'transaction_id',
        'amount',
        'gateway_response',
    ];


    protected $casts = [
        'gateway_response' => 'array',
        'amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
