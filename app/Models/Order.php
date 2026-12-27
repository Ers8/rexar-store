<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'order_code', 'user_id', 'game_account_id', 'service_type', 'customer', 'phone', 'item',
        'target', 'subtotal', 'fee', 'discount', 'total', 'voucher_code',
        'payment_method', 'payment_gateway', 'payment_status', 'payment_reference',
        'snap_token', 'payment_url', 'paid_at', 'payment_payload',
        'proof_code', 'status', 'notes', 'account_password', 'expires_at',
    ];

    protected $hidden = [
        'account_password',
    ];

    protected function casts(): array
    {
        return [
            'game_account_id' => 'integer',
            'subtotal' => 'integer',
            'fee' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'account_password' => 'encrypted',
            'paid_at' => 'datetime',
            'payment_payload' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class, 'game_account_id');
    }

    public function isExpired(): bool
    {
        return $this->status === 'PENDING'
            && $this->proof_code === null
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }
}
